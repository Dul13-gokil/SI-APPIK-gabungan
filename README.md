# SI-APPIK — Sistem Informasi Pengaduan & Penanganan Kerusakan Infrastruktur

Platform terpadu Dinas Pekerjaan Umum dan Penataan Ruang (PUPR) Kabupaten Kolaka Utara untuk menerima laporan kerusakan infrastruktur dari warga, memverifikasi foto secara otomatis berbasis AI, menugaskan regu lapangan, memvalidasi hasil perbaikan, serta memantau sebaran penanganan secara terbuka lewat peta GIS.

| Komponen | Teknologi |
| --- | --- |
| **Backend & Portal Web** | Laravel 13 (PHP 8.3+), Blade + Tailwind CSS + Vite, Leaflet.js, PostgreSQL 18 (kompatibel 15–18) |
| **Aplikasi Mobile (`v1.1.3+5`)** | Flutter (BLoC), OpenStreetMap (`flutter_map`), Android APK siap instal lewat QR Code website |
| **Layanan AI** | Computer Vision (YOLOv8 ONNX + Gemini Vision) untuk verifikasi & validasi foto, Gemini untuk Asisten Chat |
| **Kontainer & Deploy** | Docker Compose (`db`, `app`, `scheduler`, `worker`, serta `tunnel` Cloudflare opt-in) |

---

## Fitur Utama

- **Laporan Titik & Ruas Panjang:** Mendukung kerusakan titik (1 koordinat GPS) maupun ruas panjang (titik awal–akhir, estimasi panjang, dan rute polyline) pada dua kategori aktif: **Jalan & Jembatan** dan **Fasilitas Umum Lainnya**.
- **Alur State Machine Terkendali:** Seluruh perubahan status berjalan melalui `ComplaintStateMachine` & `WorkflowService`:
  `SUBMITTED` → `VERIFIED` / `REJECTED` → `DISPATCHED` → `IN_PROGRESS` → `WAITING_VERIFICATION` → (`REVISION_REQUIRED` ↔ perbaikan) → `COMPLETED` → `CLOSED` *(arsip otomatis 14 hari)*.
- **Portal Multi-Peran (Web & Mobile):**
  - **Web Portal:** Landing Publik + Peta GIS, Super Admin, Kepala Daerah/Dinas, Operator PUPR, serta monitoring Pengawas/Personil Lapangan.
  - **Mobile Flutter:** Beranda Warga (`Aduan Warga` & `Aduan Saya`), Beranda Personil/Pengawas Lapangan (`Semua Tugas` & `Tugas Regu`), Peta Sebaran GIS seragam (`Semua`, `Terverifikasi`, `Diproses`, `Selesai`), Asisten AI, dan Notifikasi.
- **Proteksi Regu & Kuota:** Regu lapangan hanya dapat mengerjakan tugas miliknya (validasi ganda di backend & UI), batas maksimal 3 tugas aktif per regu, dan radius foto pengerjaan 20 meter.
- **Distribusi APK Otomatis via QR Code:** Berkas rilis di `backend/public/downloads/SI-APPIK.APK` otomatis disajikan di endpoint `/download-apk` dan terhubung ke QR Code pada halaman landing & login.

---

## Mulai Cepat dengan Docker Compose

### 1. Buat berkas `.env` di root proyek

Salin konfigurasi berikut ke `.env` di root repositori (berkas ini sudah masuk `.gitignore` sehingga tidak ikut ter-commit):

```dotenv
APP_NAME=SI-APPIK
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8080
APP_PORT=8080
APP_BIND=127.0.0.1
SESSION_SECURE_COOKIE=true
# Generate dengan: php -r "echo 'base64:'.base64_encode(random_bytes(32));"
APP_KEY=base64:ISI_APP_KEY_ANDA

# URL host jaringan/domain untuk QR Code unduh APK di HP (opsional saat localhost)
MOBILE_APK_BASE_URL=http://localhost:8080

# PostgreSQL (DB_HOST=127.0.0.1 & DB_PORT=5433 dipakai artisan di host; di container otomatis ke service db:5432)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_HOST_PORT=5433
DB_DATABASE=sik
DB_USERNAME=postgres
DB_PASSWORD=ganti_dengan_sandi_kuat

# Email SMTP (untuk OTP pendaftaran & reset kata sandi; default 'log' untuk uji lokal)
MAIL_MAILER=log
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@kabupaten.go.id
MAIL_FROM_NAME="SI-APPIK Dinas PUPR"

# AI Computer Vision & Chatbot Asisten
AI_CV_PROVIDER=gemini
AI_CV_CONFIDENCE_THRESHOLD=0.55
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash-lite

# Cloudflare Tunnel untuk aduan.aispektra.com
TUNNEL_TOKEN=
```

### 2. Bangun & jalankan seluruh layanan

```bash
docker compose up -d --build
docker compose ps
```

Saat pertama kali dijalankan dengan volume `db-data` kosong, container `db` (PostgreSQL 18) otomatis mengimpor skema & data awal terbaru dari `backend/database/si-appik-latest.sql`, kemudian `app` menjalankan `php artisan migrate --force` dan menyiapkan storage symlink. Pada restart berikutnya, data yang sudah ada tidak pernah tertimpa.

- **Portal Web:** `http://localhost:8080`
- **Unduh APK Android:** `http://localhost:8080/download-apk`
Cloudflare Tunnel ikut berjalan untuk domain `aduan.aispektra.com`; isi `TUNNEL_TOKEN` pada `.env`.

---

## Database SQL Terbaru & Impor Manual

Dump PostgreSQL terbaru (kompatibel PostgreSQL 15–18, sudah disanitasi tanpa token sesi, OTP, cache, maupun API key) tersedia di:

- [`backend/database/si-appik-latest.sql`](backend/database/si-appik-latest.sql) *(disalin identik ke [`backend/database/si-appik.sql`](backend/database/si-appik.sql))*

### Impor manual ke PostgreSQL lokal / Laragon

```bash
createdb -h 127.0.0.1 -p 5432 -U postgres sik
psql -h 127.0.0.1 -p 5432 -U postgres -d sik -f backend/database/si-appik-latest.sql
```

### Impor manual ke container Docker yang sudah berjalan

```bash
docker compose exec -T db psql -U postgres -d sik < backend/database/si-appik-latest.sql
docker compose exec app php artisan migrate --force
```

---

## Pengembangan Lokal (Host + Flutter Mobile)

### Backend Laravel (Laragon / PHP 8.3+)

```bash
cd backend
composer install
php artisan migrate
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

### Aplikasi Mobile Flutter

```bash
cd mobile
flutter pub get
flutter run -d chrome
```

Untuk membangun ulang APK rilis Android dan memperbarui berkas QR Code website:

```bash
cd mobile
flutter build apk --release
cp build/app/outputs/flutter-apk/app-release.apk ../backend/public/downloads/SI-APPIK.APK
```

---

## Struktur Proyek

```text
.
├── backend/                     Laravel 13: API v1, portal web Blade, AI & migrasi
│   ├── app/
│   │   ├── Console/Commands/    db:backup, db:restore, user:password, impor jalan OSM
│   │   ├── Domain/              Logika inti (Complaints, AI YOLOv8/Gemini, Chatbot)
│   │   ├── Http/Controllers/    Api/v1/ (mobile) dan Web/ (portal Blade)
│   │   ├── Models/              Model Eloquent
│   │   └── Services/            OTP, watermark foto, email keamanan
│   ├── database/
│   │   ├── migrations/          Skema migrasi PostgreSQL
│   │   ├── seeders/             Seeder data acuan wilayah, kategori & akun awal
│   │   ├── si-appik-latest.sql  Dump SQL PostgreSQL terbaru (siap impor)
│   │   └── si-appik.sql         Salinan sinkron dump SQL terbaru
│   ├── public/
│   │   ├── downloads/           SI-APPIK.APK (rilis Android untuk QR Code website)
│   │   ├── geojson/             Jaringan jalan Kabupaten
│   │   └── images/              Logo SI-APPIK (dark/white SVG) & aset hero
│   ├── resources/views/         Landing, login, panel peran, dan modal terpadu
│   ├── routes/                  web.php, api.php, console.php
│   ├── Dockerfile               Multi-stage Vite + PHP 8.3 Apache + Python AI
│   └── docker-entrypoint.sh     Entrypoint migrasi, storage link, & cache produksi
├── mobile/                      Flutter (core/, features/<nama>/, shared/)
├── docs/                        Dokumentasi teknis lengkap (indeks: docs/README.md)
├── scripts/                     Skrip bantu Windows (server lokal, tunnel, ADB)
├── DESIGN.md                    Panduan sistem desain modern minimalis SI-APPIK
├── AGENTS.md                    Aturan baku arsitektur & alur kerja proyek
└── docker-compose.yml           Orkestrasi db, app, scheduler, worker, & tunnel
```

---

## Operasional & Pemulihan Akun

```bash
docker compose ps                                 # cek status semua container
docker compose logs -f app worker                 # pantau log aplikasi & antrean
docker compose exec app php artisan db:backup     # cadangkan DB PostgreSQL + foto
docker compose exec app php artisan db:restore    # pulihkan dari cadangan
```

### Reset sandi akun dari server (tanpa SMTP)

```bash
docker compose exec app php artisan user:password superadmin@gmail.com --password=SandiBaru2026
```

---

## Dokumentasi Terkait

- [DESIGN.md](DESIGN.md) — sistem desain visual, palet warna, tipografi, dan komponen SI-APPIK
- [AGENTS.md](AGENTS.md) — aturan wajib arsitektur, keamanan RBAC, dan alur state machine
- [docs/README.md](docs/README.md) — indeks lengkap seluruh dokumen teknis
- [docs/ALUR-WORKFLOW.md](docs/ALUR-WORKFLOW.md) — detail siklus status dan validasi AI
- [docs/MATRIKS-PERAN.md](docs/MATRIKS-PERAN.md) — matriks hak akses tiap peran
- [docs/DOCKER-DEPLOY.md](docs/DOCKER-DEPLOY.md) — panduan lengkap deploy lokal & VPS
- [docs/FLUTTER-SETUP.md](docs/FLUTTER-SETUP.md) — penyiapan toolchain Flutter & build APK
- [docs/api/openapi.yaml](docs/api/openapi.yaml) — spesifikasi REST API v1
