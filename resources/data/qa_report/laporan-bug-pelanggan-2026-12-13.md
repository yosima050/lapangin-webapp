# Laporan Bug LapangIn — Pelanggan
Tanggal pengujian: 13 Desember 2026 (sore, sesi akun yang sama masih aktif di sisi pelanggan; tidak logout, tidak membuat akun, tidak membayar)
Cakupan: beranda (`/`), katalog (`/katalog`), jadwal (`/jadwal`), detail Badminton dan Lapangan 1, checkout sampai sebelum tombol bayar final, riwayat (`/pelanggan/booking`), profil (`/pelanggan`), bantuan/kontak/kebijakan reschedule/syarat-ketentuan/kebijakan-privasi, dan satu URL ngawur untuk 404. Pencarian katalog/jadwal/riwayat, filter kategori, pagination katalog, slot hari ini/lampau/25 Desember 2026/25 Desember 2027, slot tidak berurutan, perlengkapan Rompi, total dan DP 50% diverifikasi.
Ringkasan bagian ini: 3 kritis, 6 sedang, 3 ringan.

## Kritis
1. **Slot tidak berurutan diam-diam diubah menjadi berurutan.** Di detail Badminton (`/lapangan/01a17e9f-2b6e-7014-82e9-d5078faf2792?tanggal=2026-12-13`), memilih slot 16.00–17.00 dan 20.00–21.00 (total tampil 2 jam Rp150.000) lalu menekan Lanjut menghasilkan checkout 16.00–18.00 (`jam_mulai=16:00&durasi=2`), bukan dua slot terpisah dan tanpa peringatan. Pelanggan bisa membayar jam yang tidak dipilih. Slot tidak berurutan harus ditolak atau dipertahankan persis.
2. **Menekan "Lanjut" langsung membuat booking pending dan mengunci slot**, sebelum konfirmasi/pembayaran. Setelah kembali dari checkout, slot 16.00–17.00 berubah "Terisi", katalog Badminton turun dari 7 menjadi 5 slot, dan Riwayat memuat booking "Menunggu Pembayaran" dengan hitung mundur ±10 menit. Booking uji itu tidak dibayar dan otomatis "Dibatalkan" setelah batas waktu; riwayat bertambah 1 catatan batal dan tidak ada booking aktif hasil pengujian yang tersisa. Tahap ringkasan seharusnya tidak membuat booking/mengunci slot sebelum pengguna menekan konfirmasi, atau harus ada peringatan jelas sebelum Lanjut. Ini kelanjutan risiko status pembayaran tidak konsisten yang ditemukan di kasir.
3. **Tarif Tanggal Merah tidak berlaku di pelanggan.** Tarif 25 Desember 2026 Rp10.000 untuk Badminton (dari Admin) tidak tampil di detail pelanggan (`/lapangan/01a17e9f-2b6e-7014-82e9-d5078faf2792?tanggal=2026-12-25`): slot berharga Rp50.000/jam (tarif weekday biasa) tanpa label Tanggal Merah/promo. Ini kelanjutan temuan Admin bahwa Harga Khusus aktif tampil 0 — dua subsistem tarif tampak tidak terhubung ke harga online.

## Sedang
4. **Pencarian Riwayat Booking tidak bekerja.** Mengisi `xyz😀` di `/pelanggan/booking` tetap menampilkan semua riwayat dan hitungan tab tidak berubah, tanpa keadaan kosong. Berbeda dengan pencarian katalog/jadwal yang bekerja.
5. **Jumlah Rompi tidak dibatasi stok.** Di detail Lapangan 1, tombol + bisa ditekan sampai 23 set dan total terus naik (2 jam Rp400.000 + 23×Rp15.000 = Rp745.000), padahal Admin tidak punya field stok perlengkapan. Nama juga tidak konsisten: Admin "Rompi Tim (Satu Set 10 Pcs)", pelanggan hanya "Rompi" per sesi, sehingga satuan set/pcs membingungkan.
6. **Booking sangat jauh ke depan diizinkan.** Kalender bisa maju 12 bulan dan memilih 25 Desember 2027 dengan slot tampil tersedia; tidak ada batas horizon booking yang terlihat.
7. **Navigasi katalog tidak sinkron.** Pencarian bersifat lokal dan tidak tercermin di URL; setelah filter kategori Padel (`?kategori=Padel`), tombol back melompat ke beranda, bukan kembali ke katalog tanpa filter. Filter kategori sendiri tercermin di URL.
8. **Label pembayaran membingungkan.** Sebelum membayar, bilah bawah detail menulis "Total Bayar (Lunas)" dan checkout menulis slot "dikunci 10 menit", padahal status sebenarnya menunggu pembayaran. Ini memperparah inkonsistensi status pembayaran antarhalaman.
9. **Harga katalog "Mulai dari" tidak menjelaskan dasarnya.** Harga mulai dari tidak selalu sama dengan tarif slot hari berjalan dan tidak menyebut weekday/weekend/sesi. Contoh Badminton tampil mulai Rp75.000 pada Minggu, sedangkan slot 25 Desember Rp50.000/jam; Lapangan 1 mulai Rp200.000. Pelanggan sulit membandingkan tanpa membuka detail.

## Ringan
10. Teks hitungan tanpa spasi: "Menampilkan6dari8venue", "57Slot Kosong", "4Slot Terisi".
11. Judul tab berulang merek, mis. "Katalog Lapangan • LapangIn" dan beranda memuat "LapangIn" dua kali.
12. Di checkout data pemesan terisi otomatis dari akun dan tidak ada field email; validasi nama/telepon tidak diuji sampai submit karena tombol final adalah tombol pembayaran/booking.

## Yang lulus
- Katalog menampilkan 8 venue, pagination 6+2, filter kategori bekerja dan masuk URL, pencarian tidak peka kapitalisasi (`BADMINTON` menemukan 2 venue), pencarian ngawur/emoji memberi keadaan kosong yang jelas dengan tombol reset.
- Jadwal: pencarian ngawur memberi keadaan kosong; hitungan slot kosong/terisi berubah konsisten setelah slot terkunci lalu kedaluwarsa.
- Detail: slot yang sudah lewat dan terisi dinonaktifkan, tanggal lampau dinonaktifkan di kalender, harga per jam dan jam operasional tampil, fasilitas tampil.
- Aritmetika benar: Badminton 2×Rp75.000 = Rp150.000, DP 50% Rp75.000 dan sisa Rp75.000; Lapangan 1 2×Rp200.000 + 3 Rompi×Rp15.000 = Rp445.000.
- Riwayat/profil bisa diakses dengan sesi yang ada; tab status riwayat dan hitungannya tampil; booking pending otomatis batal setelah batas waktu.
- Bantuan, kontak, kebijakan reschedule, syarat-ketentuan, dan kebijakan privasi termuat dengan isi nyata; tidak ditemukan href "#" pada tautan footer utama yang diperiksa; URL ngawur memberi 404 yang jelas dan otomatis mengalihkan ke beranda dalam 10 detik — perilaku ini memang disengaja oleh pemilik (dikonfirmasi 13 Desember 2026), jadi bukan temuan bug.

## Belum diuji
Konfirmasi booking final, pembayaran/DP, e-tiket setelah bayar, reschedule/batalkan booking aktif. Login/daftar pelanggan dan validasi form pemesan sampai submit (sesi sedang login, tidak boleh logout/membuat akun/menekan tombol final). Tampilan mobile khusus dan akun pelanggan murni (bukan sesi Owner).

## Catatan efek samping pengujian
Tidak ada pembayaran/DP, akun baru, pesan/chat, atau perubahan data Admin. Satu-satunya efek samping adalah booking pending yang tercipta saat menekan Lanjut ke checkout (temuan kritis nomor 2); booking itu tidak dibayar, slotnya terkunci ±10 menit, lalu otomatis dibatalkan dan kini berstatus Dibatalkan di riwayat.
