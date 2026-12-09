# LapangIn — Platform Manajemen & Reservasi Venue Olahraga

**LapangIn** adalah aplikasi web manajemen dan reservasi venue olahraga multifungsi (*Futsal, Badminton, Basket, dan Mini Soccer*) berbasis **Laravel** yang mendukung reservasi online pelanggan, pembayaran digital **Midtrans**, *check-in* QR Code/Token di meja **Kasir POS**, manajemen perlengkapan *add-on*, pengajuan *reschedule*/pembatalan otomatis, serta laporan rekonsiliasi keuangan untuk **Admin Venue**.

- **Aplikasi Live (Production):** https://lapangin.biz.id
- **Program Studi:** D-IV Sistem Informasi Bisnis — Kelas SIB-3A, Jurusan Teknologi Informasi, Politeknik Negeri Malang
- **Kelompok 4 (PBL Semester 5 — 2026/2027):**
  1. **Yosep Bima Aprillian** (244107060027)
  2. **M Wildan Wibisono** (244107060039)
  3. **Widi Widayanti** (244107060015)
  4. **Nadia Minatul Salma** (244107060013)
  5. **Sharon Avrilunnajwa Sajidah** (244107060021)

---

## Fitur Utama

### 1. Pelanggan & Tamu (*Guest*)
- **Katalog & Matriks Jadwal Real-Time:** Pencarian lapangan berdasarkan kategori, cek ketersediaan slot per jam dengan proteksi anti *double-booking*.
- **Checkout Fleksibel & Add-On Perlengkapan:** Pilihan pembayaran **DP 50%** atau **Lunas 100%** via **Midtrans Snap** (QRIS, e-Wallet, Virtual Account) serta penyewaan perlengkapan tambahan (*Rompi, Bola, Shuttlecock, Raket*).
- **E-Tiket Digital & PDF:** E-Tiket lengkap dengan QR Code dan token 6-karakter yang dapat diunduh sebagai PDF.
- **Autentikasi & SSO Google:** Registrasi/login standar, verifikasi email, reset password, Google OAuth, serta *auto-claim* pesanan tamu.
- **Riwayat, Reschedule & Pembatalan:** Pengajuan ubah jadwal (H-1) dan pembatalan dengan kalkulasi denda otomatis.

### 2. Kasir POS
- **Scan QR / Input Token Check-In & Pelunasan:** Validasi E-Tiket pelanggan, pelunasan sisa tagihan (*Tunai / QRIS / Debit*), validasi kecukupan uang diterima, tambahan sewa perlengkapan di lokasi, dan cetak struk thermal.
- **Booking Walk-In:** Pembuatan reservasi langsung untuk tamu *on-site*.
- **Kelola Transaksi & Approval Reschedule:** Pemantauan jadwal harian, riwayat transaksi, dan persetujuan pengajuan *reschedule*.

### 3. Admin Venue
- **Dashboard Analitik & Operasional:** Ringkasan pendapatan, transaksi, dan utilisasi lapangan.
- **Manajemen Master Data:** CRUD data lapangan, tarif *weekday/weekend*, **Harga Khusus** (tanggal libur/event), master perlengkapan *add-on*, dan manajemen akun kasir.
- **Laporan & Rekonsiliasi Finansial PDF:** Audit omzet digital (Midtrans) vs tunai fisik kasir dengan filter periode dan ekspor PDF resmi.

---

## Teknologi yang Digunakan

- **Backend:** PHP `^8.3`, Laravel `^13.17`
- **Database:** PostgreSQL (Production/Staging) / SQLite (Pengembangan lokal & Automated Testing)
- **Frontend:** Blade Templates, Tailwind CSS, Alpine.js, Vite `^8.0`
- **Integrasi & Paket:** Midtrans PHP SDK (`midtrans/midtrans-php`), Laravel Socialite (Google OAuth), DomPDF (`barryvdh/laravel-dompdf`), Simple QRCode (`simplesoftwareio/simple-qrcode`)
- **Deployment & CI/CD:** Docker, Docker Compose, Nginx, GitHub Actions

---

## Cara Menjalankan Produk (Lokal)

### Prasyarat
- **PHP** `>= 8.3` dengan ekstensi: `pdo_pgsql` (atau `pdo_sqlite`), `mbstring`, `xml`, `ctype`, `bcmath`, `gd`, `zip`, `intl`
- **Composer** `>= 2.x`
- **Node.js** `>= 20.x` / `22.x` & **NPM**
- **PostgreSQL** (opsional; secara default `.env.example` menggunakan **SQLite** agar langsung bisa dijalankan dengan cepat)

### Langkah Instalasi

1. **Clone repositori**
   ```bash
   git clone https://github.com/yosima050/lapangin-webapp.git
   cd lapangin-webapp
   ```

2. **Install dependensi backend dan frontend**
   ```bash
   composer install
   npm install
   ```

3. **Siapkan berkas konfigurasi lingkungan (`.env`)**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   - Jika menggunakan **SQLite** (default di `.env.example`), buat file database kosong terlebih dahulu:
     - **Linux / macOS:** `touch database/database.sqlite`
     - **Windows (PowerShell):** `New-Item -ItemType File -Path database/database.sqlite -Force`
   - Jika menggunakan **PostgreSQL**, ubah `DB_CONNECTION=pgsql` dan isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di `.env`.
   - Untuk menguji pembayaran online secara penuh, isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` (Sandbox) pada `.env`.

4. **Jalankan migrasi database, seeder data awal, dan symlink storage**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Build aset frontend dan jalankan server**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka aplikasi di browser pada alamat: **http://127.0.0.1:8000**

> Untuk mode pengembangan (*hot reload* Vite), jalankan `npm run dev` pada terminal terpisah bersamaan dengan `php artisan serve`.

### Menjalankan Pengujian Otomatis (Automated Tests)
```bash
composer test
```
atau jalankan langsung dengan PHPUnit / Artisan:
```bash
php artisan test
```

---

## Akun Uji (*Dummy Seed Accounts*)

Setelah menjalankan `php artisan migrate --seed` (atau saat menguji di aplikasi demo), berikut akun contoh yang tersedia untuk setiap peran:

| Peran | Email | Kata Sandi | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin Venue** | `admin@lapangin.com` | `admin1` | Akses penuh dashboard, master lapangan, tarif, kasir, & laporan PDF |
| **Kasir POS** | `kasir@lapangin.com` | `kasir1` | Akses scan QR/token check-in, pelunasan, walk-in, & approval reschedule |
| **Pelanggan (Member)** | `dimas.pratama@gmail.com` | `password` | Akses katalog, booking online, E-Tiket PDF, reschedule, & pembatalan |

*Catatan: Seluruh akun di atas adalah akun uji contoh dari `DatabaseSeeder` (bukan akun pribadi sungguhan). Penguji juga dapat mendaftar akun pelanggan baru atau menggunakan mode Tamu (Guest).*

---

## Struktur Direktori Utama

```text
lapangin-webapp/
├── app/                # Controllers, Models, Services (JadwalService, Midtrans, dll.)
├── config/             # Konfigurasi aplikasi, auth, Midtrans, DomPDF
├── database/           # Migrations, Factories, dan DatabaseSeeder
├── deploy/             # Dockerfile, docker-compose, Nginx, deploy.sh, & template .env.*.example
├── docs/               # Dokumentasi skenario UAT
├── resources/views/    # Blade views (Pelanggan, Kasir, Admin, Auth, PDF E-Tiket & Laporan)
├── routes/             # Definisi rute web, API, dan webhook Midtrans
├── tests/              # Feature, Unit, dan E2E tests
└── .env.example        # Template konfigurasi lingkungan (tanpa rahasia/kunci API)
```

---

## Catatan Keamanan & Konfigurasi

- Repositori ini **tidak menyimpan** berkas `.env` aktif, kata sandi produksi, kunci API Midtrans, maupun kredensial Google OAuth.
- Seluruh template konfigurasi tersedia pada `.env.example`, `deploy/.env.staging.example`, dan `deploy/.env.production.example`.
