# Security Review — LapangIn (https://lapangin.biz.id)

Tanggal: 2026-12-09 · Metode: black-box, read-only (tanpa menghapus/mengubah data master)
Akun uji: admin@lapangin.com, kasir@lapangin.com, dimas.pratama@gmail.com, siti.member@gmail.com, budi.santoso@gmail.com

## Ringkasan
Stack: Laravel + Blade + Alpine.js, nginx, Midtrans Snap (sandbox), Google OAuth (Socialite).
Postur keamanan secara umum **bagus**: otorisasi per-role, CSRF, ownership check pada tiket, validasi signature Midtrans, cookie flags, dan security header semuanya aktif.

Ditemukan 1 IDOR (Medium) dan 3 isu enumerasi/rate-limit (Low–Medium), plus 2 bug fungsional.

---

## F-01 · IDOR pada POST /checkout/expire/{booking_id} — MEDIUM
Endpoint untuk melepas lock slot 10 menit tidak memverifikasi kepemilikan booking.

Bukti:
- dimas.pratama@gmail.com membuat pending booking `01a25cde-c67c-72ab-9a9a-e8b661f9d1dd`.
- siti.member@gmail.com (akun lain) mengirim `POST /checkout/expire/01a25cde-...` dengan CSRF token miliknya sendiri.
- Respons: `200 {"status":"cancelled","message":"Slot reservasi telah dibatalkan otomatis karena batas waktu 10 menit telah habis."}`

Dampak: user login mana pun dapat membatalkan hold slot milik user lain → menggagalkan checkout korban dan membebaskan slot agar bisa direbut. Booking ID memakai UUIDv7 (time-ordered) sehingga rentan enumerasi berdasarkan timestamp.

Remediasi:
```php
public function expire(string $bookingId)
{
    $booking = Booking::findOrFail($bookingId);
    abort_unless($booking->user_id === auth()->id(), 403);
    // ... logika expire
}
```

---

## F-02 · Enumerasi email tanpa rate limit — LOW/MEDIUM
Tiga titik membocorkan status pendaftaran email:

1. `POST /register/check-email` (tanpa login, tanpa throttle)
   - terdaftar → `{"available":false,"message":"Alamat email ini sudah terdaftar..."}`
   - bebas → `{"available":true,"message":"Email dapat digunakan."}`
   - 40 request beruntun → 40× HTTP 200, tidak ada 429.

2. `POST /forgot-password`
   - terdaftar → "Kami telah mengirimkan tautan atur ulang kata sandi ke email Anda"
   - tidak ada → "Kami tidak menemukan akun dengan alamat email tersebut"

3. `POST /register` — pesan flash berbeda untuk email terdaftar vs email baru.

Remediasi: balas pesan seragam ("Jika email terdaftar, kami telah mengirim kode.") dan pasang `throttle:10,1` pada ketiga route.

---

## F-03 · Tidak ada rate limit pada POST /register/verify-otp — LOW
30 percobaan OTP berurutan (nilai berbeda) → seluruhnya 302, tidak ada 429.
Selama sesi OTP valid, kode 6 digit dapat dicoba ±30×/menit tanpa hambatan.

Remediasi: `throttle:5,1` per IP+email, tambahkan counter percobaan di session dan invalidasi OTP setelah N kegagalan.

---

## F-04 · GET /admin/perlengkapan/{uuid} → HTTP 500 — LOW (fungsional)
Halaman detail perlengkapan error untuk admin. UUID valid maupun UUID acak sama-sama 500 (route cocok, handler gagal). Halaman daftar `/admin/perlengkapan` normal (200).
Tidak ada stack trace yang bocor (`APP_DEBUG=false`) — bagus.

---

## F-05 · Pesan error konfigurasi internal ke end-user — INFO
Registrasi dengan domain tidak valid (contoh `@example.com`) menghasilkan flash:
"Gagal mengirim email verifikasi. Pastikan konfigurasi email sudah benar."
Registrasi ke domain nyata (`@gmail.com`) berhasil dan lanjut ke form OTP, jadi SMTP berfungsi; pesan tersebut membocorkan detail internal. Sebaiknya pesan generik + log detail di server.

---

## Kontrol yang terverifikasi AMAN
- Pemisahan role: `/admin` ↔ `/kasir` ↔ `/pelanggan` → 403 (GET maupun POST/PATCH). Kasir tidak bisa memanggil route admin; pelanggan tidak bisa memanggil route kasir.
- CSRF: POST/PATCH tanpa `_token` → 419, termasuk `/checkout/pay` dan `/kasir/walkin`.
- Ownership tiket: `/pelanggan/booking/{id}/tiket-pdf` milik orang lain → 403; `/reschedule` → 404.
- Midtrans webhook `/midtrans/notification` memvalidasi signature → 403 `Invalid signature key` (tanpa signature valid).
- Google OAuth memakai parameter `state`.
- Session di-regenerate saat login (tidak ada session fixation); logout menginvalidasi sesi (replay cookie → 302 login).
- Cookie: `Secure`, `HttpOnly`, `SameSite=Lax`.
- Header: HSTS (preload), CSP ketat, X-Frame-Options SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy.
- Tidak ada artefak sensitif: `/.env`, `/.git/config`, log, `/_ignition`, `/telescope`, `/composer.json` → 404.
- Tidak ada indikasi SQLi pada `katalog?kategori=`, `jadwal?tanggal=` (invalid → 422) dan filter `/admin/laporan`.
- Tidak ada open redirect pada `?redirect=` / `?next=`.
- Mass assignment: `PATCH /profile` dengan `role=admin` / `is_admin=1` diabaikan (tetap 403 di `/admin`).
- Tidak ada kebocoran nama/no. HP pelanggan pada halaman publik `/jadwal` dan `/katalog`.
- Harga dihitung server-side — payload `/checkout/pay` tidak mengirim nominal (`lapangan_id, tanggal, jam_mulai, durasi, tipe_bayar, metode_bayar, booking_id, perlengkapan`).

## Belum diuji (butuh mutasi data / OTP nyata)
- Stored XSS lewat `name` pelanggan yang tampil di laporan admin dan meja kasir.
- Manipulasi nominal DP/lunas di `/checkout/pay`.
- Double booking lewat `walk-in` atau approval reschedule.
- Brute force token 6 karakter di `/kasir/scan`.

Catatan: selama pengujian dibuat beberapa hold slot sementara yang langsung dilepas kembali; tidak ada data master yang diubah dan riwayat booking akun uji tetap utuh.
