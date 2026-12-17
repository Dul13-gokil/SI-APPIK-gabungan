# DESIGN.md — SI-APPIK Modern Minimal Government System

## 1. Visual Theme & Atmosphere
- **Identity:** Portal Resmi Layanan Pengaduan & Pemantauan Infrastruktur Kabupaten (Dinas PUPR).
- **Mood:** Modern minimalis, berwibawa, bersih, tenang, dan profesional — mengadopsi siluet korporat-pemerintahan kontemporer dengan kontras tajam antara Deep Midnight Navy, Royal Blue, Pure White, dan Soft Ice Tint.
- **Design Philosophy:** Sedikit elemen UI, tipografi bersih, ruang kosong lapang, tanpa teks deskripsi panjang yang menumpuk di bawah judul, dan setiap elemen interaktif berfungsi penuh.

## 2. Color Palette & Roles
| Role | Color Name | Hex Code | Usage |
| :--- | :--- | :--- | :--- |
| **Primary Accent** | Royal Institutional Blue | `#1E4FA8` | Tombol CTA pil (`Masuk Portal`), garis vertikal kiri judul hero, badge kategori, tab aktif, ikon lingkaran footer |
| **Primary Hover** | Deep Royal Blue | `#163E8A` | Hover state tombol primer |
| **Dark Anchor** | Deep Midnight Navy | `#061B44` | Scrim hero, header panel daftar aduan, seksi unduh aplikasi |
| **Footer Base** | Abyss Navy | `#051430` | Latar belakang footer terstruktur 3 kolom |
| **Canvas Pure** | Pure White | `#FFFFFF` | Latar seksi utama, kartu, navbar saat scroll |
| **Canvas Alternate** | Soft Ice Tint | `#EEF3FA` | Latar seksi selang-seling (Peta Sebaran) |
| **Primary Ink** | Deep Slate | `#0F172A` | Judul & teks utama di latar terang |
| **Muted Ink** | Slate Gray | `#64748B` | Metadata, tanggal, deskripsi singkat |
| **Border** | Crisp Hairline | `#E2E8F0` | Garis pembatas `1px` |

## 3. Typography
- **Font Family:** `Plus Jakarta Sans` (400, 500, 600, 700, 800) untuk seluruh heading dan body; `ui-monospace` khusus kode tiket (`#0008/titik/2026`).
- **Wordmark Logo:** `logo-siappik-white.svg` (latar gelap) & `logo-siappik-dark.svg` (latar terang) menampilkan tipografi `SI-APPIK · DINAS PUPR` dengan garis lengkung orbital.

## 4. Key Components & Signature Motifs
- **Adaptive Minimalist Navbar:** Transparan dengan logo & teks putih di atas hero; berubah menjadi putih bersih (`#FFFFFF`) dengan logo gelap, teks `#0F172A`, link aktif `#1E4FA8`, ikon pencarian bulat, dan tombol pil biru `#1E4FA8` saat scroll.
- **Upper-Center Editorial Hero:** Label instansi ringkas + garis vertikal biru `#1E4FA8` (`5px`) di sisi kiri judul 2 baris di posisi tengah-atas hero, tanpa subjudul panjang dan tanpa kotak pencarian besar.
- **Minimal Horizontal Cards & Alternating Bands:** Kartu putih bersih dengan bayangan lembut (`0 6px 24px rgba(15,23,42,0.05)`), badge pil biru di sudut foto, dan pergantian ritme latar `#FFFFFF` ↔ `#EEF3FA` ↔ `#061B44`.
