# Laporan Bug LapangIn — Operator Kasir
Tanggal pengujian: 13 Desember 2026 (shift pagi)
Cakupan: check-in & scan kamera, jadwal & walk-in, transaksi & tutup shift, approval reschedule.
Catatan: tidak ada check-in/pembayaran/pembatalan booking nyata yang dilakukan dan tidak ada data uji yang tertinggal.
Ringkasan: 1 kritis, 6 sedang, 6 ringan.

## Kritis
1. **Status pembayaran booking yang sama tidak konsisten antarhalaman.**
   Booking hari ini pukul 10.00–11.00 tampil "Lunas Online" di halaman check-in, tetapi di antrean tertulis "DP 50% · Sisa Rp175.000", di detail DP masuk Rp0 dengan sisa penuh Rp175.000, dan di jadwal berstatus "DRAFT PESANAN". Kasir bisa salah mengira booking sudah lunas. Selama pengujian booking tersebut berubah menjadi "Dibatalkan" tanpa submit dari penguji (kemungkinan draft kedaluwarsa/dibatalkan pihak lain).

## Sedang
2. **Tutup shift mengikuti filter periode riwayat.** Mengganti periode ke 7 hari/semua mengubah "Kas Tunai di Sistem" menjadi Rp75.000/Rp315.000 dan "Uang Fisik di Laci" ikut terisi otomatis angka yang sama; rekonsiliasi shift bisa kacau.
3. **Scanner kamera macet.** Di `/kasir/scan` status hijau "Kamera Menghubungkan..." tidak pernah berubah, klik Mulai tanpa umpan balik, tidak ada pesan izin/error dan tidak ada tombol berhenti.
4. **Panel detail basi.** Pencarian dengan hasil 0 pesanan tetap menampilkan detail booking sebelumnya di panel kanan; di reschedule hitungan tetap "(7)" walau filter kosong.
5. **Klik antrean merusak pencarian & pencarian nama bocor historis.** Klik antrean mengisi kotak cari dengan UUID internal sehingga hasil menjadi 0 pesanan. Pencarian nama memunculkan 20 pesanan historis Okt–Des di halaman "antrean hari ini", lengkap dengan token tiket dan nomor telepon.
6. **Walk-in tanggal lampau tetap bisa diisi.** Memilih tanggal kemarin, form "Booking Walk-in Baru" dan tombol simpan tetap aktif penuh.
7. **"Uang Diterima" terisi bawaan 200000** di detail pelunasan; kembalian Rp25.000 terhitung dan tombol konfirmasi aktif sebelum kasir menerima uang apa pun.

## Ringan
8. Angka negatif diam-diam berubah jadi positif (−5 menjadi 5, −1000 menjadi 1000).
9. Toast token kosong putih di atas putih, nyaris tak terbaca; token salah tidak membersihkan input.
10. Kode ±500 karakter membuat pesan peringatan meluber keluar kotak.
11. Label/placeholder banyak terpotong; format Rupiah campur "Rp205.000" vs "Rp 205.000".
12. Menu "Scanner & Struk POS" membuka halaman check-in, bukan POS/struk.
13. Antrean hari ini memuat booking "Dibatalkan"; catatan keputusan reschedule terisi bawaan teks persetujuan.

## Yang lulus
- Kode kosong/spasi/acak/karakter khusus-emoji ditolak dengan pesan jelas dan input dibersihkan.
- Hitung pelunasan + rompi benar (Rp175.000 → Rp205.000, kurang bayar terdeteksi).
- Hitung walk-in dan DP 50% benar.
- Total transaksi 7 hari Rp1.955.000 cocok hitung ulang.
- Reschedule kedaluwarsa: tombol setuju nonaktif dengan alasan jelas.
- Tidak ada menu kasir yang berujung 403.

## Belum diuji (mengubah data operasional)
Check-in dan pelunasan booking nyata, scan QR asli, tutup shift sebenarnya, dan pesan "sudah check-in" vs "kedaluwarsa". Perlu booking/tiket dummy yang boleh dikorbankan untuk membuktikan alur check-in sampai tuntas.

---

# Laporan Bug LapangIn — Admin: Pengaturan Harga Khusus
Tanggal pengujian: 13 Desember 2026 (sore, sesi Owner Admin, `/admin/harga-khusus`)
Catatan: tidak ada aturan yang disimpan/diubah/dihapus; hitungan tetap 0 aturan aktif/mendatang dan 22 riwayat, sama seperti sebelum pengujian.
Ringkasan bagian ini: 1 kritis, 6 sedang, 5 ringan.

## Kritis
1. **Titik ribuan tarif dibaca sebagai desimal.** Mengisi field tarif `175.000` tampil sebagai "175.000", tetapi nilai internalnya 175 — 1.000× lebih kecil. Menempel `Rp150.000` juga menjadi 150. Tidak ada peringatan atau pratinjau format Rupiah, padahal menulis titik ribuan adalah kebiasaan umum. Jika tersimpan, harga khusus bisa menjadi Rp175/jam. **Prioritas perbaikan tertinggi; hindari menyimpan aturan harga khusus dengan format titik ribuan sebelum ini diperbaiki.**

## Sedang
2. **Tanggal lampau bisa dipilih** dan tidak ditolak validasi — error server hanya soal lapangan dan jam, tanggal lampau lolos diam-diam.
3. **Tarif 0 dan desimal sen lolos validasi browser** (`150000,50` diterima menjadi 150000.5). Belum dibuktikan sampai tersimpan; jika lolos server, booking bisa gratis atau bertarif pecahan.
4. **Tidak ada pencarian/filter/sortir/pagination** — 22 riwayat tampil sekaligus. Tab Aktif/Riwayat tidak sinkron URL: reload selalu kembali ke tab Aktif dan tombol back tidak mengembalikan tab.
5. **Tidak ada pratinjau jumlah aturan atau peringatan tumpang tindih.** Memilih 3 tanggal + "Semua Lapangan" hanya menampilkan tombol "Simpan untuk 3 Tanggal", tanpa menyebut itu membuat ±24 aturan (8 lapangan × 3 tanggal); label tarif juga tidak menyebut "per jam".
6. **Layout terpotong** di lebar jendela ±1369px: kolom Status/Aksi tabel riwayat terpotong di kanan dan harus digeser horizontal. Teks bantuan menyebut "kalender di kiri", padahal pada lebar ini kalender bertumpuk di atas form.
7. **Validasi bertahap dan campur bahasa.** Form kosong hanya mengeluh soal tarif; banner error muncul di atas halaman jauh dari form dan tetap tampil walau sudah diperbaiki; ada pesan internal "Lapangan id wajib diisi." dan pesan bahasa Inggris soal jam selesai.

## Ringan
8. Dialog hapus riwayat generik, tidak menyebut lapangan/tanggal/tarif yang akan dihapus — rawan salah hapus.
9. Tanggal riwayat berstatus Selesai tetap berjudul "Tarif Aktif pada…"; legenda kalender "Dipilih/Hari Ini" penandanya sama.
10. Keterangan sangat panjang terpotong diam-diam tanpa penghitung karakter.
11. Pilihan cepat jam mentok 23:59 padahal riwayat memakai sampai 24:00; menempel jam `24:00` tampil menjadi `24::0`.
12. Pagination halaman Laporan menampilkan `&laquo; Previous / Next &raquo;` mentah.

## Yang lulus
- Hitungan 0 aktif/mendatang + 22 riwayat konsisten dengan isi kalender bulan-bulan lampau.
- Dropdown 8 lapangan cocok dengan master; multi-tanggal menjadi chip dan bisa di-reset.
- Tarif negatif dan tarif raksasa ditolak; jam mulai = jam selesai ditolak server.
- Konfirmasi hapus ada dan tombol Batal bekerja.
- Semua menu Admin lain (Dashboard, Lapangan, Perlengkapan, Pegawai, Laporan) termuat tanpa 404.

## Belum diuji (mengubah harga nyata)
Simpan/edit/hapus aturan sungguhan dan dampak harga khusus ke harga booking kasir/online. Form edit juga tidak bisa diamati karena saat pengujian tidak ada aturan aktif.

---

# Laporan Bug LapangIn — Admin: Dashboard, Lapangan, Perlengkapan, Pegawai, Laporan
Tanggal pengujian: 13 Desember 2026 (sore, sesi Owner Admin yang sama)
Cakupan: Dashboard (`/admin`), Kelola Lapangan & Tarif (`/admin/lapangan`), Kelola Perlengkapan (`/admin/perlengkapan`), Kelola Pegawai/Kasir (`/admin/pegawai`), Laporan & Analitik (`/admin/laporan`), termasuk halaman Harga Master (`/admin/harga`) yang terhubung dari Dashboard.
Catatan: tidak ada data yang disimpan/diubah/dihapus/diaktifkan-dinonaktifkan dan tidak ada laporan yang diunduh; semua form uji berhenti di validasi lalu dibatalkan. Hitungan sebelum dan sesudah sama: 8 lapangan, 1 perlengkapan, 4 pegawai, 19 transaksi Desember, 38 aturan tarif master.
Ringkasan bagian ini: 2 kritis, 7 sedang, 3 ringan.

## Kritis
1. **[Lapangan & Perlengkapan] Bug titik ribuan yang sama seperti Harga Khusus.**
   Di form tambah lapangan (`/admin/lapangan/create`), tarif `175.000` tampil "175.000" tetapi nilai internalnya 175. Di panel Atur Tarif lapangan (`/admin/lapangan`), `175.000` bahkan menjadi "000" alias 0. Di form perlengkapan (`/admin/perlengkapan/create`), harga `175.000` menjadi 175 dan ditampilkan ulang "175,000" gaya Inggris. Jika tersimpan, tarif/harga bisa 1.000× lebih kecil atau gratis. **Perbaiki parsing field uang di semua form Admin, bukan hanya Harga Khusus.**
2. **[Laporan] Kartu ringkasan tidak mengikuti filter saluran.**
   Filter tunai (`/admin/laporan?periode=custom&start_date=2020-01-01&end_date=2027-12-13&metode=tunai`) menampilkan tabel 2 baris tunai, tetapi kartu tetap Total Omset Rp5.755.000/43 transaksi (semua saluran), Online Rp5.580.000/41, Tunai Rp175.000/2, dengan status "Sesuai (Balanced)". Kartu seharusnya menghitung data terfilter atau diberi label jelas bahwa itu total semua saluran. Ini menyesatkan rekonsiliasi kas.

## Sedang
3. **[Dashboard/Harga Master] Filter jenis hari bocor.** Filter Weekend (`/admin/harga?lapangan_id=&jenis_hari=weekend`) menghasilkan 28 baris dan halaman pertama ikut memuat baris "Tanggal Merah". Opsi filter juga tidak menyediakan "Tanggal Merah" meski jenis itu ada di tabel. Angka 38 aturan di Dashboard cocok dengan tabel ini, tetapi komposisinya tidak dijelaskan.
4. **[Konsistensi antarhalaman] Dua subsistem tarif khusus tidak sinkron.** Tarif Tanggal Merah mendatang 25 Desember 2026 sebesar Rp10.000 untuk Badminton tampil di Harga Master dan di edit lapangan, tetapi halaman Harga Khusus menunjukkan "Tarif Aktif & Mendatang 0". Admin bisa mengira tidak ada harga khusus yang akan berlaku.
5. **[Lapangan] Validasi longgar.** Tarif 0 tidak ditolak; tarif 999.999.999.999.999 tidak kena batas maksimum (berbeda dengan Harga Khusus); nama duplikat persis lapangan yang sudah ada tidak diperingatkan; jam buka 23:00 tutup 08:00 diterima tanpa peringatan semalam/terbalik; desimal `150000,50` diam-diam menjadi 150000; form kosong hanya memvalidasi nama, kategori bertanda * baru error di server; tarif awal terisi otomatis (150.000/190.000/175.000/215.000) sehingga rawan tersimpan tanpa disadari.
6. **[Perlengkapan] Harga dan nama longgar, tidak ada stok.** Harga 0 dan harga sangat besar tidak ditolak; nama duplikat persis tidak diperingatkan; nama panjang/karakter khusus terpotong diam-diam tanpa penghitung. Tidak ada field stok sama sekali, jadi ketersediaan perlengkapan tidak bisa dikelola dari menu ini. Chip lapangan pada kartu terpotong ("Lapangan 2 - Interlock Premiu…").
7. **[Pegawai] Pencarian, domain email, dan role.** Pencarian tanpa hasil hanya menyisakan header tabel kosong tanpa pesan "tidak ditemukan"; pencarian dan tab filter tidak tercermin di URL dan reload mengembalikan filter ke Semua. Label email "@lapangin.id" tetapi email domain bebas lolos validasi browser dan placeholder memakai email.com, sementara akun lama memakai domain lain. Nama spasi saja tidak diberi error di browser. Role "Super Admin" bisa dipilih saat membuat akun tanpa peringatan khusus. Dialog Nonaktifkan generik ("Hapus Data Ini? Ya, Lanjutkan") tanpa menyebut nama/peran pegawai.
8. **[Laporan] Rentang tanggal tidak divalidasi.** Rentang terbalik Dari 20 Desember 2026 Sampai 13 Desember 2026 diterima diam-diam menjadi 0 transaksi tanpa pesan kesalahan. Periode "Semua" memakai rentang 1 Januari 2020–13 Desember 2027 (setahun ke depan). Tidak ada pencarian per pelanggan/ID/lapangan.
9. **[Semua menu] Layout melebar dan banner error basi.** Pada lebar jendela ±1369px kolom kanan tabel/kartu terpotong (tarif & aksi Dashboard, status rekonsiliasi Laporan, tabel Pegawai) dan perlu scroll horizontal; beberapa judul/subjudul header terpotong. Dialog hapus perlengkapan generik tanpa nama barang. Banner error lama kadang tetap tampil setelah field diperbaiki (Perlengkapan/Pegawai).

## Ringan
10. Pagination Laporan & Harga Master menampilkan entitas mentah `&laquo; Previous / Next &raquo;` dan teks Inggris tanpa spasi "Showing1to15of19results". (Temuan pagination yang sama juga tercatat di bagian Harga Khusus.)
11. Campur bahasa/format: tombol unggah foto "Choose File / No file chosen", tanggal laporan "13 Dec 2026" (Inggris) vs header "13 Desember 2026", harga perlengkapan tampil "175,000" gaya Inggris.
12. Dashboard tidak punya grafik/filter periode; kartu "Jadwal Hari Ini 5" dan "Total Pelanggan 27" tidak bisa diklik untuk rincian; tarif di tabel Dashboard tanpa satuan "/jam" (di master lapangan ada "/jam"); penulisan jam tutup lapangan tidak seragam (23:59 vs 00:00 vs 24:00).

## Yang lulus
- Dashboard: 8 lapangan cocok master, 38 aturan cocok tabel Harga Master, rata-rata tarif lapangan Rp175.625 terhitung benar dari tarif weekday/weekend, tautan aksi cepat bekerja.
- Lapangan: nama/tarif/jam kartu cocok form edit dan dropdown Harga Khusus; dialog Nonaktifkan menyebut nama lapangan dan Batal bekerja; nama spasi dan tarif negatif ditolak; nilai form dipertahankan setelah error.
- Perlengkapan: form kosong memberi error nama+harga sekaligus; nama spasi dan harga negatif ditolak; edit konsisten dengan daftar (Rompi Rp15.000); Batal bekerja.
- Pegawai: hitungan 4 = 3 kasir + 1 admin konsisten; pencarian tidak peka kapitalisasi dan filter peran bekerja; email format salah dan password <8 karakter ditolak dengan pesan Bahasa Indonesia yang jelas.
- Laporan: total Bulan Ini Rp2.905.000/19 transaksi cocok penjumlahan 15 baris halaman 1 (Rp2.200.000) + 4 baris halaman 2 (Rp705.000); online + tunai cocok; Hari Ini 1 transaksi Rp350.000; filter/periode/pagination tercermin di URL dan back/forward memulihkan filter; format Rupiah rapi.

## Belum diuji (mengubah data operasional)
Simpan/tambah/edit/hapus/nonaktifkan sungguhan di semua menu, buat akun/reset password pegawai, unduh PDF/cetak laporan, transaksi/booking/tutup shift. Karena itu apakah tarif 0, nama duplikat, dan jam terbalik benar-benar diterima server sampai tersimpan belum terbukti (validasi diuji dengan satu field penghalang agar tidak tersimpan). Stok perlengkapan dan telepon pegawai tidak diuji karena field-nya tidak ada. Tampilan mobile dan peran kasir tidak diuji di bagian ini.

---

# Ringkasan Gabungan 13 Desember 2026
Total temuan dari tiga bagian (Operator Kasir pagi, Harga Khusus sore, menu Admin lain sore): **4 kritis, 19 sedang, 14 ringan** berdasarkan penjumlahan per bagian; temuan pagination Laporan tercatat di dua bagian, jadi jumlah uniknya 13 ringan.

Empat temuan kritis (dua di antaranya bug titik ribuan yang sama di form berbeda), urut prioritas perbaikan:
1. **Parsing titik ribuan field uang** (Harga Khusus, Lapangan, Perlengkapan): `175.000` dibaca 175 atau 0. Perbaiki sekali di komponen/parsing bersama, lalu uji semua form uang.
2. **Status pembayaran booking tidak konsisten antarhalaman kasir** ("Lunas Online" vs "DP 50% · Sisa Rp175.000" vs DP masuk Rp0).
3. **Kartu ringkasan Laporan tidak mengikuti filter saluran**, menyesatkan rekonsiliasi kas.

Catatan pengujian: seluruh pengujian hari ini tidak membuat transaksi/check-in nyata, tidak menyimpan/mengubah/menghapus data Admin, dan tidak mengunduh laporan. Yang masih menunggu data dummy yang boleh dikorbankan: alur check-in/pelunasan sampai tuntas, simpan aturan harga khusus dan dampaknya ke harga booking, serta simpan/edit/hapus data Admin sampai benar-benar tersimpan.
