# Audit keamanan dan bug — status parsial

Audit berbasis sumber dengan perbaikan yang sudah dijalankan pada stack Docker lokal.
Belum di-commit, belum di-push, dan tidak ada endpoint produksi atau data warga yang diuji.

## Pemeriksaan publik domain (2026-12-19)

Pemeriksaan GET/HEAD non-mutatif pada `aduan.aispektra.com`:

- HTTP dialihkan ke HTTPS; beranda dan `/up` menjawab 200.
- `/admin` dan `/operator` tanpa sesi menjawab 302 menuju `/login`.
- Cloudflare berada di depan origin; respons tidak mengekspos versi server aplikasi.
- Cookie sesi memakai `Secure`, `HttpOnly`, dan `SameSite=Lax`; cookie XSRF memakai
  `Secure` dan `SameSite=Lax`.
- HSTS aktif dengan `max-age=15552000`; X-Frame-Options, X-Content-Type-Options,
  Referrer-Policy, dan Permissions-Policy juga terkirim.
- Content-Security-Policy belum terkirim. Perlu inventarisasi skrip inline dan CDN
  sebelum mengaktifkannya agar halaman yang ada tidak rusak.
- Probe awal menghasilkan Cloudflare 530/1033, kemudian probe berikutnya pulih ke 200.
  Ini menunjukkan gangguan konektor Tunnel sementara; pantau status dan log `cloudflared`.

Per dokumentasi Cloudflare, 1033 berarti jaringan Cloudflare tidak menemukan konektor
`cloudflared` yang sehat. Lihat [panduan error tunnel 1033](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/troubleshoot-tunnels/common-errors/).
Pemeriksaan ini tidak menguji akun terautentikasi, konfigurasi WAF, sertifikat origin,
rate limit produksi, atau akses origin dari luar.

## Perbaikan yang sudah diuji

- Penugasan individu tidak dapat direbut dalam mode HYBRID/CLAIM.
- Klaim laporan VERIFIED membuat disposisi dan mencatat pemegang tugas.
- Otorisasi pekerjaan menolak aktor kosong dan penyelesaian tanpa penugasan.
- Penyelesaian wajib memiliki foto baru.
- Resolusi token endpoint publik menghormati batas usia global Sanctum.
- Avatar wajib gambar raster JPG/PNG/WebP, maksimal 2 MiB.
- Lookup peran publik tidak mengembalikan nama/email warga.
- Respons laporan anonim tidak mengungkap user_id kepada publik.
- Nomor personal petugas/ketua dan instruksi disposisi tidak dikirim ke publik.
- Foto bukan infrastruktur dan kerusakan ringan tidak diluluskan fallback AI.
- Klien Gemini tidak lagi mematikan verifikasi TLS pada Windows.
- Field foto legacy ikut divalidasi; gabungan photos[] + photo dibatasi sepuluh per laporan.
- Hasil AI diteruskan ke closure transaksi agar kewenangan jalan tidak hilang.
- Batas login web dikembalikan menjadi lima percobaan per menit.
- Endpoint lupa sandi (web & API) menjawab seragam: tidak terdaftar, akun Warga, dan
  akun kedinasan semuanya 200 dengan pesan yang sama, tanpa nama atau role.
- Image produksi mematikan `expose_php`, `ServerTokens Prod`, `ServerSignature Off`,
  `TraceEnable Off`, dan `LimitRequestBody` 70 MB di level Apache.

## Bukti verifikasi

`bash backend/tests/run-security-regression.sh`

Hasil terakhir: 22 checks, 0 failures. Status AI diperiksa persis
(`REVISION_REQUIRED` untuk foto bukan infrastruktur dan kerusakan ringan,
`WAITING_VERIFICATION` untuk keluaran AI yang tidak terbaca). Uji unggahan
komplain dan avatar berjalan lewat HTTP kernel dengan route, middleware, config,
dan provider dari checkout, bukan dari image. Limiter login diuji dari limiter
terdaftar, bukan dari teks sumber. Batas foto gabungan dibuktikan merah lebih dulu
dengan menaikkan batas ke 99 (201), lalu hijau setelah batas dikembalikan ke 10.

Pemeriksaan lain memanggil layanan/controller/resource dengan database SQLite
in-memory dan fixture dummy. Model AI diganti stub untuk menguji keputusan,
bukan mengukur akurasi model. Tidak menggunakan layanan Gemini nyata.
Dua pemeriksaan tetap guard sumber: klien Gemini tidak memakai `withoutVerifying`,
dan field `photo` legacy divalidasi. Guard itu menyatakan bentuk kode, bukan
perilaku HTTP.

Runtime berasal dari image lokal si-appik-app:latest: PHP 8.3.37,
Laravel v13.43.0, Sanctum v4.5.0. Vendor host tidak tersedia; dependensi image
belum dicocokkan sepenuhnya terhadap composer.lock saat ini. Bootstrap, routes,
config, dan provider dimuat dari checkout agar yang diuji adalah kode repo, bukan
kode image; classmap Composer ditimpa karena image memakai autoload optimized.
Container: tanpa jaringan, root filesystem read-only, UID 65534, semua capability
dicabut, no-new-privileges, CPU 1, RAM 512 MiB, PID 64, scratch tmpfs 128 MiB,
batas file 64 MiB, max_execution_time 60 detik. Source dipasang read-only.
Tidak menjalankan entrypoint produksi dan tidak memasang volume data produksi.

Lint PHP terhadap app/ dan script regresi: 68 berkas, 0 kegagalan.
`git diff --check`: bersih.
PHPUnit asli belum dijalankan: tidak tersedia pada host atau image produksi.

## Uji terhadap aplikasi yang berjalan

Stack lokal (db, app, worker, scheduler) diuji lewat HTTP dari host, bukan hanya suite.

- `/admin`, `/operator`, `/bupati`, `/petugas`, `/monitoring` tanpa sesi menjawab 302 ke
  `/login`; tidak ada halaman yang terbuka.
- `/storage/../../.env`, `/storage/..%2f..%2f.env`, `/storage/%2e%2e%2f...`, dan
  `/api/v1/media/..%2f..%2f.env` dijawab 400/403/404, bukan isi berkas.
- `/api/v1/complaints?per_page=99999` dipotong menjadi 200.
- `/api/v1/does-not-exist` menjawab 404 JSON tanpa stack trace (APP_DEBUG=false).
- Laporan anonim sintetis: `user_id`, `reporter`, dan `reporter_phone` bernilai null pada
  feed maupun detail; nomor ketua regu dan instruksi disposisi juga null.
- `POST /api/v1/complaints` dengan berkas non-gambar dijawab 422 pada `photos.0`.
- Lupa sandi API: email tidak terdaftar dan email staf menjawab 200 dengan pesan identik.
- Header: `Server: Apache` tanpa versi dan `X-Powered-By` hilang setelah hardening.
- Analyzer CV lokal benar-benar berjalan di container (`/usr/bin/python3` + OpenCV),
  bukan jawaban pabrikan: foto aduan nyata menghasilkan kategori dan confidence.
- Fixture sintetis dihapus kembali; `complaints`, `complaint_photos`, dan `audit_logs`
  kembali 0 baris, nomor telepon akun dikembalikan ke NULL.

Catatan: `ServerTokens` dari `conf-available/hardening.conf` kalah oleh
`conf-enabled/security.conf` milik Debian yang memuat `ServerTokens OS`; karena itu
Dockerfile memakai nama `zz-hardening.conf` agar dimuat terakhir.

## Mobile (Flutter)

- Build rilis hanya memakai HTTPS: `AppConfig.defaultBaseUrl` menjadi
  `https://aduan.aispektra.com` (alamat dev Tailscale/LAN hanya aktif saat debug),
  dan alamat kustom `http://` diabaikan pada build rilis sehingga token, sandi,
  serta foto tidak pernah dikirim tanpa TLS.
- `android:usesCleartextTraffic="false"` pada manifest utama; hanya manifest debug
  yang mengizinkannya untuk server pengembangan.
- Antrean bukti pekerjaan offline dipisah per akun (`..._queue_v1_<user_id>`) dan
  dihapus saat logout, agar bukti milik satu petugas tidak terbaca atau terkirim
  oleh akun berikutnya di perangkat yang sama.
- Smoke test Flutter yang sebelumnya merah (pending timer 650 ms di `_checkAuth`)
  sekarang menguji boot aplikasi pada ukuran layar ponsel.

## Temuan yang belum diperbaiki / perlu validasi lanjutan

1. Reset sandi web dan API sekarang mencabut token Sanctum, merotasi `remember_token`,
   dan menghapus sesi database dalam transaksi yang sama dengan perubahan sandi.
   Uji lintas perangkat belum dijalankan.
2. must_change_password belum menjadi gerbang server menyeluruh. Perlu sinkronisasi
   pengecualian setup/logout dan alur mobile agar pengguna tidak terkunci.
3. Generasi OTP memakai cache lock bersama; verifikasi mengunci baris OTP dan menjaga
   batas percobaan secara transaksional. Registrasi/reset sandi menggabungkan konsumsi
   OTP dengan efek database. Hasil kirim email tetap generik untuk mencegah enumerasi;
   kegagalan SMTP perlu dipantau dari log.
4. Start/finish, ubah regu, updateStatus, cancel, dan keputusan akhir AI kini mengunci
   atau membandingkan status terbaru sebelum menulis. Uji balapan multi-koneksi PostgreSQL
   belum dijalankan; jalur mutasi lain masih perlu ditinjau.
5. GPS bukti bersifat opsional pada konfigurasi default; koordinat belum disimpan,
   pemeriksaan ruas panjang dilewati, tetapi audit dapat menyatakan radius lolos.
6. Validasi AI masih membaca foto resolution_after historis, bukan hanya batch baru;
   fallback klasifikasi tunggal tidak membuktikan kesamaan lokasi sebelum/sesudah.
7. Status awal laporan tidak membedakan infrastruktur baik dari rusak secara cukup;
   mode ruas panjang dapat berubah kategori sesudah AI. Perlu keputusan kontrak fallback.
8. Detail/timeline publik tidak menerapkan penyaringan status yang sama dengan feed;
   timeline memuat catatan dan nama aktor. Cakupan informasi publik perlu ditegaskan.
9. Antrean offline mobile belum terikat pengguna dan belum merekonsiliasi timeout
   setelah server commit. Kegagalan AI mobile dapat disamakan dengan foto invalid.
10. Google audience kosong masih perlu dibuat fail-closed; konfigurasi deployment
    tidak diperiksa.
11. Mode dispatch web, API, dan petugas kini memakai `CLAIM`; nilai tersimpan legacy
    `SELF_CLAIM_ONLY` tetap diterima agar deployment lama tidak berubah perilaku.
12. UI login Flutter: dua `Row` di `login_screen.dart` (sekitar baris 1253 dan 1276)
    overflow pada layar ponsel sempit (23–87 px). Belum diperbaiki karena itu
    perubahan tata letak, bukan keamanan; smoke test mencatatnya lewat
    `takeException()` agar tidak menutupi kegagalan boot.

Tidak mengklaim proyek bebas bug/celah. UI, build APK, perangkat fisik, SMTP,
Gemini nyata, race PostgreSQL multi-koneksi, dependency advisory scan, dan konfigurasi
produksi belum diverifikasi. Perbaikan TLS mungkin memerlukan CA store Windows
valid; kegagalan sertifikat tidak boleh diatasi dengan menonaktifkan verifikasi.
