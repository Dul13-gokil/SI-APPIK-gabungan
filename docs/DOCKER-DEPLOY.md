# Deploy SI-APPIK dengan Docker

Panduan ini memakai susunan yang sudah diuji di mesin ini:
aplikasi Laravel + Apache + Python (AI) dalam satu image, PostgreSQL 18 sebagai layanan terpisah,
data dan foto disimpan di volume Docker.

```
┌─────────────────────────────┐      ┌──────────────────────────┐
│ app  (php:8.5-apache)       │      │ db (postgres:19-alpine)  │
│ - Laravel + Vite build      │─────▶│ - database "sik"         │
│ - python3 + opencv + numpy  │      │ - volume db-data         │
│ - volume app-storage (foto) │      │ - port host 5433         │
│ - port host 8080 -> 80      │      └──────────────────────────┘
└─────────────────────────────┘
```

---

## Versi stack (Desember 2026)

- PHP 8.5 (OPcache sudah menyatu, tidak lagi dipasang lewat docker-php-ext-install),
  Laravel 13.48, Node 26 untuk build aset, PostgreSQL 19, cloudflared latest.
- Volume lama dari PostgreSQL 17 dinaikkan otomatis oleh service `db-upgrade`
  (`tianon/postgres-upgrade:17-to-19`) sebelum `db` start, jadi `docker compose up -d`
  cukup satu perintah. Butuh ruang disk ~2x ukuran data selama upgrade (mode copy),
  dan otomatis dilewati bila data sudah versi 19 atau volume masih kosong.
- PostgreSQL 18+ mengubah tata letak data: mount volume harus di
  /var/lib/postgresql (bukan /var/lib/postgresql/data) karena data disimpan
  di subfolder versi. Volume lama dari PG17 tidak bisa dipakai langsung;
  migrasi wajib lewat pg_dump lalu pg_restore.

## 1. Prasyarat

- Docker Engine 24+ dan Docker Compose v2 (`docker compose version`)
- RAM minimal 4 GB untuk build (opencv + composer)
- Port host 8080 dan 5433 kosong
- File yang dipakai: `docker-compose.yml`, `backend/Dockerfile`, `backend/docker-entrypoint.sh`,
  `backend/requirements.txt`, `.env` (root, tidak di-commit), `backend/database/si-appik-latest.sql` (dump terbaru)

---

## 2. Deploy lokal (langkah lengkap)

### 2.1 Siapkan `.env` root

```bash
cd "D:/Servers AIS/SI-APPIK"
php -r "echo 'base64:'.base64_encode(random_bytes(32));"
```

Buat file `.env` di root:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8080
APP_PORT=8080
APP_KEY=base64:HASIL_GENERATE_DI_ATAS

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=sik
DB_USERNAME=postgres
DB_PASSWORD=ganti-dengan-sandi-kuat

MAIL_MAILER=log
```

`.env` sudah masuk `.gitignore`, jadi tidak akan ter-commit.

Sejak konsolidasi, **hanya ada satu berkas `.env`** untuk seluruh proyek, yaitu di root
repo (`D:/Servers AIS/SI-APPIK/.env`). `backend/.env` tidak dipakai lagi dan tidak
perlu dibuat:

- `backend/bootstrap/app.php` mengarahkan Laravel ke `.env` root bila berkas itu ada,
  sehingga `php artisan ...` di host dan aplikasi di container memakai nilai yang sama.
- Di container, variabel dari `docker-compose.yml` (`environment:`) tetap menang atas isi
  berkas, jadi `DB_HOST=db` tidak tertimpa oleh `DB_HOST=127.0.0.1` yang dipakai di host.
- `DB_HOST=127.0.0.1` dan `DB_PORT=5433` di `.env` root hanya untuk menjalankan artisan
  di komputer host (port 5433 adalah port Postgres yang dibuka container ke host).

### 2.2 Build image

```bash
docker compose build
```

Yang terjadi: npm build aset Vite, install 81 paket Composer tanpa dev, install
opencv-python-headless + numpy, set batas upload PHP (12 MB file / 64 MB post).

### 2.3 Jalankan

```bash
docker compose up -d
docker compose ps
```

Tunggu sampai `db` dan `app` berstatus **healthy** (sekitar 30-60 detik).

### 2.4 Verifikasi

```bash
curl http://localhost:8080/up
curl -o /dev/null -w "%{http_code}\n" http://localhost:8080/
curl -o /dev/null -w "%{http_code}\n" http://localhost:8080/login
```

Semua harus 200. Login staf memakai akun hasil dump: `admin@kabupaten.go.id` / `password`.

### 2.5 Isi database

Pada volume database yang masih kosong, entrypoint otomatis:
1. menunggu PostgreSQL siap,
2. mengimpor `backend/database/si-appik-latest.sql` secara otomatis saat volume `db-data` masih kosong,
3. menjalankan `php artisan migrate --force`,
4. membuat symlink storage dan cache produksi.

Pada start berikutnya, volume `db-data` sudah berisi data sehingga PostgreSQL tidak akan menimpa data Anda.

Ingin database kosong tanpa data dump? Hapus baris mount `./backend/database/si-appik-latest.sql` dari `docker-compose.yml`
sebelum `up`, lalu isi lewat aplikasi atau `php artisan db:seed`:

```bash
docker compose exec app php artisan db:seed --force
```

---

## 3. Deploy ke VPS (domain + HTTPS)

Panduan ini memindahkan layanan dari komputer lokal ke VPS Linux sehingga aplikasi
tidak lagi bergantung pada PC yang harus selalu menyala.

Contoh: VPS Ubuntu 24.04, IP publik `203.0.113.10`, domain `aduan.aispektra.com`.
Ganti IP, domain, dan nama pengguna sesuai milik Anda.

### 3.0 Persiapan yang harus ada

| Kebutuhan | Keterangan |
| :--- | :--- |
| VPS | Ubuntu 22.04/24.04, minimal 2 vCPU / 2 GB RAM / 25 GB disk |
| Akses DNS | Panel Cloudflare domain `aispektra.com` |
| Akses SSH | `ssh root@IP_VPS` |

### 3.1 Pasang Docker di VPS

```bash
ssh root@IP_VPS
curl -fsSL https://get.docker.com | sh
docker compose version          # harus muncul versi, bukan error
```

### 3.2 Ambil kode

Kode SI-APPIK terbaru (Web & Mobile `v1.1.3+5`, desain Deep Midnight Navy & Royal Blue) berada di branch **`main`**:

```bash
cd /opt
git clone -b main https://github.com/Dul13-gokil/SI-APPIK-gabungan.git
cd SI-APPIK-gabungan
```

Jika sebelumnya sudah clone di branch lain atau ingin memperbarui image Docker setelah `git pull`:

```bash
git checkout main
git pull origin main
docker compose up -d --build
```

### 3.3 Buat berkas .env produksi

Repo sengaja tidak menyimpan template `.env` apa pun: satu-satunya berkas konfigurasi adalah
`.env` di root repo (sudah masuk `.gitignore`). Buat berkas itu dengan isi berikut:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://aduan.aispektra.com
APP_PORT=8080
APP_BIND=127.0.0.1
APP_KEY=

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=sik
DB_USERNAME=postgres
DB_PASSWORD=

MAIL_MAILER=log
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=
MAIL_FROM_ADDRESS=no-reply@kabupaten.go.id
MAIL_FROM_NAME="Aduan Infrastruktur Kolaka Utara"

TUNNEL_TOKEN=
```

Lalu isi dua nilai:

```bash
# APP_KEY
echo "base64:$(openssl rand -base64 32)"
# DB_PASSWORD
echo "$(openssl rand -base64 24)"
```

`APP_BIND=127.0.0.1` untuk VPS di belakang Caddy; pakai `0.0.0.0` bila PC ini yang dilayani
Cloudflare Tunnel. Simpan `DB_PASSWORD` di password manager karena nilainya juga dipakai saat
memulihkan cadangan.

### 3.4 Jalankan layanan

```bash
docker compose build            # membangun app dan scheduler
docker compose up -d            # app, db, worker, scheduler
docker compose ps               # app dan db harus "healthy"

# Akun pertama dibuat otomatis saat tabel users masih kosong (entrypoint menjalankan
# db:seed sekali). Login awal: superadmin@gmail.com / password, lalu ganti sandi.

# Khusus PC yang melayani domain lewat Cloudflare Tunnel (butuh TUNNEL_TOKEN di .env):
docker compose --profile tunnel up -d

# Agar tidak lupa setiap deploy, simpan pilihan profil di .env server:
#   COMPOSE_PROFILES=tunnel
# Setelah itu `docker compose up -d` biasa ikut menyalakan tunnel.
curl -s -o /dev/null -w "%{http_code}
" http://127.0.0.1:8080/up   # harus 200
```

### 3.5 Pindahkan data yang sudah ada di komputer lokal

Jangan mulai dari nol: aduan, pengguna, dan foto saat ini ada di mesin lokal.
Di **komputer lokal** (Windows, dari folder repo):

```bash
docker compose exec app php artisan db:backup
docker compose cp app:/var/www/html/storage/app/backups ./vps-backup
ls vps-backup                    # ada db-*.sql.gz dan foto-*.tar.gz
```

Salin ke VPS (ganti `root` dan IP bila berbeda):

```bash
scp -r vps-backup root@203.0.113.10:/opt/SI-APPIK-gabungan/
```

Di **VPS**, pulihkan. Tabel hasil migrasi otomatis harus dikosongkan dulu, karena
dump sudah membawa strukturnya sendiri:

```bash
cd /opt/SI-APPIK-gabungan
docker compose exec db psql -U postgres -d sik -c 'DROP SCHEMA public CASCADE; CREATE SCHEMA public;'
docker compose cp vps-backup app:/tmp/vps-backup
docker compose exec app sh -c 'gunzip -c /tmp/vps-backup/db-*.sql.gz | PGPASSWORD="$DB_PASSWORD" psql -h db -U postgres -d sik -v ON_ERROR_STOP=1' | tail -3
docker compose exec app sh -c 'tar -xzf /tmp/vps-backup/foto-*.tar.gz -C storage/app/public && ls storage/app/public/complaints | wc -l'
docker compose restart app scheduler
```

Periksa jumlahnya cocok dengan sumber (saat panduan ini ditulis: 12 aduan, 20 pengguna,
16 foto, 7 berkas di `complaints/`).

### 3.6 HTTPS dengan Caddy

Tanpa proxy, aplikasi tetap HTTP. Caddy mengurus sertifikat Let's Encrypt otomatis.

```bash
sudo apt install -y caddy
sudo tee /etc/caddy/Caddyfile > /dev/null <<'EOF'
aduan.aispektra.com {
    reverse_proxy 127.0.0.1:8080
    request_body {
        max_size 64MB
    }
}
EOF
sudo systemctl reload caddy
```

`max_size 64MB` wajib: tanpa itu unggahan foto 10 MB ditolak sebelum sampai ke aplikasi.

### 3.7 Arahkan domain ke VPS

Saat ini `aduan.aispektra.com` dilayani Cloudflare Tunnel dari PC lokal. Ganti rutenya:

1. Buka Cloudflare Dashboard -> DNS -> Records.
2. Hapus record CNAME yang menunjuk ke `<id-tunnel>.cfargotunnel.com`.
3. Tambah record: tipe `A`, name `aduan`, IPv4 `203.0.113.10`.
4. Untuk penerbitan sertifikat pertama, matikan proxy (ikon awan abu-abu).
   Setelah `https://aduan.aispektra.com` melayani dengan sertifikat sah, proxy boleh
   dinyalakan lagi.
5. Hapus juga rute publik tunnel di Zero Trust -> Networks -> Tunnels agar tidak
   ada dua jalur yang berebut domain.

### 3.8 Firewall

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80,443/tcp
sudo ufw enable
sudo ufw status
```

Port 8080 dan 5433 sengaja tidak dibuka. Dengan `APP_BIND=127.0.0.1` di `.env`,
keduanya hanya bisa diakses dari dalam VPS.

### 3.9 Verifikasi setelah pindah

```bash
curl -s -o /dev/null -w "%{http_code}
" https://aduan.aispektra.com/up          # 200
curl -s -o /dev/null -w "%{http_code}
" https://aduan.aispektra.com/login       # 200
docker compose exec app php artisan schedule:list                                 # impor jalan + cadangan
docker compose exec app php artisan db:backup                                     # berjalan tanpa error
```

Lalu periksa lewat browser: masuk sebagai operator, buka satu aduan, dan pastikan
foto lama tetap tampil. Terakhir, login aplikasi mobile memakai domain ini.

### 3.10 Matikan mesin lokal (setelah VPS terbukti baik)

Jangan langsung dimatikan. Jalankan keduanya beberapa hari, lalu:

```bash
# di komputer lokal
docker compose --profile tunnel down
```

Volume `db-data` dan `app-storage` tetap ada, jadi data lokal masih bisa dipakai
sebagai cadangan terakhir.

### 3.11 Bila terjadi masalah (rollback)

1. Kembalikan DNS ke CNAME tunnel lama dan nyalakan lagi tunnel di PC:
   `docker compose --profile tunnel up -d`.
2. Data di VPS tidak hilang; perbaiki di sana lalu ulangi 3.7.

---

## 4. Deploy ke Railway

1. Buat project baru, hubungkan repo `Dul13-gokil/SI-APPIK`.
2. Set **Root Directory** ke `backend`. Railway akan memakai `backend/Dockerfile`.
3. Tambahkan plugin **PostgreSQL**; Railway memberi `DATABASE_URL`.
4. Isi Variables: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=...`,
   `APP_URL=https://<domain-railway>`, `MAIL_MAILER=log`, `AI_PYTHON_BINARY=/usr/bin/python3`.
5. Volume: tambahkan volume di `/var/www/html/storage/app` agar foto tidak hilang saat redeploy.
6. Dump terbaru sudah tersedia di `backend/database/si-appik-latest.sql` dan siap diimpor ke PostgreSQL Railway via `psql`.
7. Deploy. Port mengikuti variabel `PORT` yang diberikan Railway (entrypoint sudah menyesuaikan Apache).

---

## 5. Operasional

| Kebutuhan | Perintah |
| :--- | :--- |
| Lihat log | `docker compose logs -f app` |
| Masuk container | `docker compose exec app bash` |
| Artisan | `docker compose exec app php artisan about` |
| Restart | `docker compose restart app` |
| Hentikan | `docker compose down` |
| Hentikan + hapus data | `docker compose down -v` (DB dan foto hilang) |
| Update kode | `git pull && docker compose build app && docker compose up -d` |

### Penjadwal tugas (scheduler)

Service `scheduler` menjalankan `php artisan schedule:work`, sehingga tugas terjadwal
berjalan tanpa cron host:

- Impor jaringan jalan OSM (`roads:import`) setiap tanggal 1 pukul 02.00 WITA.
- Cadangan database + foto (`db:backup`) setiap hari pukul 01.00 WITA.
- Hasil impor ditulis ke volume `geojson-data` yang dipakai bersama oleh `app`,
  jadi peta langsung memakai data terbaru tanpa rebuild image.

### Cadangan (backup) dan pemulihan

Cadangan disimpan di `storage/app/backups` (volume `app-storage`) dan terdiri dari
dua berkas berpasangan untuk setiap kali jalan:

- `db-YYYYmmdd-HHMMSS.sql.gz` — dump PostgreSQL
- `foto-YYYYmmdd-HHMMSS.tar.gz` — folder `complaints/` dan `resolutions/`

Dump database saja tidak cukup: foto hidup di volume terpisah, sehingga laporan akan
kehilangan gambarnya bila hanya DB yang dipulihkan. Retensi bawaan 7 hari.

```bash
docker compose exec app php artisan db:backup                    # cadangkan sekarang
docker compose exec app php artisan db:backup --out=/mnt/usb     # ke drive eksternal
docker compose exec app php artisan db:restore storage/app/backups/db-20261124-010000.sql.gz
docker compose exec app php artisan db:restore <berkas> --force   # tanpa konfirmasi
```

**Cadangan di volume yang sama tidak melindungi dari kerusakan disk.** Untuk produksi,
jalankan `db:backup --out=/path/di-luar-server` (drive eksternal atau folder yang
disinkronkan) atau salin folder `storage/app/backups` ke mesin lain secara berkala.

Memulihkan foto (hanya bila berkasnya benar-benar hilang — aplikasi tidak pernah
menimpanya):

```bash
docker compose exec app tar -xzf storage/app/backups/foto-20261124-010000.tar.gz -C storage/app/public
```

`db:restore` selalu memulihkan ke database yang dikonfigurasi di `.env`. Konfigurasi
Laravel di-cache saat container start, jadi `docker compose exec -e DB_DATABASE=nama_lain`
**tidak** mengubah sasaran restore. Untuk mencoba dump ke database lain (mis. uji coba
pemulihan), pakai `psql` langsung:

```bash
docker compose exec db createdb -U postgres sik_uji
docker compose exec app sh -c 'cat storage/app/backups/db-*.sql.gz' \
  | docker compose exec -T db sh -c 'gunzip -c | psql -U postgres -d sik_uji -v ON_ERROR_STOP=1'
docker compose exec db dropdb -U postgres sik_uji
```

Cek status dan jalankan manual:

```bash
docker compose ps scheduler
docker compose exec scheduler php artisan schedule:list
docker compose exec app php artisan roads:import   # impor manual kapan saja
```

Bila memakai VPS tanpa service scheduler (mis. hanya cron host), tambahkan satu baris cron:

```
* * * * * cd /path/ke/proyek && docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
```

### Backup database

```bash
docker compose exec -T db pg_dump -U postgres -d sik -Fc > backup-$(date +%Y%m%d-%H%M).dump
```

### Restore

```bash
cat backup-20261121-1200.dump | docker compose exec -T db pg_restore -U postgres -d sik --clean --if-exists
```

### Backup foto

```bash
docker run --rm -v si-appik_app-storage:/data -v "$PWD":/backup alpine \
  tar czf /backup/storage-$(date +%Y%m%d).tar.gz -C /data .
```

---

## 5c. Layar monitoring ruang kendali

`/monitoring` dibuka tanpa login dan tanpa sidebar, untuk TV/monitor besar di ruang
kendali. Isinya agregat (tanpa nama, nomor HP, atau surel pelapor) dan diperbarui
otomatis tiap 30 detik:

- `/monitoring` — halaman layar penuh
- `/monitoring/data` — JSON sumber pembaruan

Bila perlu dibatasi, tambahkan middleware/token pada route group `monitoring` di
`routes/web.php`.

---

## 6. Menghubungkan aplikasi mobile

Aplikasi tidak perlu di-build ulang. Di aplikasi: **Profil -> Alamat Server API**,
isi alamat server (aplikasi menambahkan `/api/v1` sendiri). Alamat bawaan saat ini
`https://aduan.aispektra.com`; untuk build baru ubah `mobile/lib/core/config/app_config.dart`.

---

## 7. Log dan penyimpanan bukti foto

- Log ditulis ke `storage/logs/laravel.log` **dan** ke stderr container
  (`LOG_STACK=single,stderr`), sehingga error terlihat lewat `docker compose logs -f app`
  tanpa perlu masuk ke dalam container.
- Entrypoint mengembalikan kepemilikan `storage/logs` ke `www-data` setiap start.
  Tanpa itu, `php artisan migrate` yang berjalan sebagai root meninggalkan
  `laravel.log` milik root dan Apache gagal menulis log (error produksi tidak tercatat).
- Bukti foto hanya disimpan sebagai berkas di disk (`storage/app/public/complaints`).
  Kolom `complaint_photos.file_data` tidak lagi diisi karena duplikat base64 membuat
  tabel dan backup membengkak. Kolomnya tetap ada agar foto lama masih bisa disajikan
  bila berkasnya hilang. Dijaga oleh `tests/Feature/PhotoStorageTest.php`.

---

## 8. Troubleshooting

| Gejala | Penyebab dan solusi |
| :--- | :--- |
| `APP_KEY wajib diisi` saat `up` | File `.env` root belum ada atau `APP_KEY` kosong |
| Port 5432 bentrok | Compose sengaja memakai 5433 untuk host; ubah di `docker-compose.yml` bila perlu |
| `app` unhealthy | `docker compose logs app`; biasanya DB belum siap atau import dump gagal |
| Halaman 500 "Vite manifest not found" | Build aset gagal; jalankan `docker compose build --no-cache app` |
| Foto gagal diunggah | Pastikan reverse proxy mengizinkan 64 MB; image sudah set 12 MB per file |
| AI selalu "belum terverifikasi" | `AI_PYTHON_BINARY` harus `/usr/bin/python3` di container; cek `docker compose exec app python3 -c "import cv2"` |
| Data hilang setelah redeploy | Volume `app-storage` dan `db-data` belum dipasang |
| Email tidak terkirim | `MAIL_MAILER=log` hanya menulis ke log; isi SMTP untuk produksi |

---

## 9. Hasil uji di mesin ini

```
docker compose ps          app healthy (8080), db healthy (5433)
GET /                      200
GET /login                 200
GET /up                    200
GET /api/v1/complaints     200
POST /api/v1/auth/login    200 (admin@kabupaten.go.id / password)
POST /api/v1/ai/classify-image 200 "Kerusakan Trotoar" conf 0.94
Database                  19 user, 12 aduan, 15 region (impor dump otomatis)
PHP                        upload_max_filesize 12M, post_max_size 64M, max_file_uploads 15
```
