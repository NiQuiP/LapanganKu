# Inventaris desain

Figma menolak akses file sumber. Implementasi memakai ekspor PNG lokal di `DESIGN/` dan tujuh diagram di `diagram/`. ID di sini mengikuti awalan nama file ekspor. Node Figma `10:121` diketahui sebagai C13 dari tangkapan layar menu Share. ID node untuk frame lain belum terverifikasi.

| Rute | Frame PNG | Implementasi |
| --- | --- | --- |
| / | C04 Beranda Customer | Header, hero, dan tiga kartu pilihan |
| /open-mabar | F01 Open Mabar | Tautan top bar dan halaman dengan kondisi kosong. Buat sesi dan gabung belum tersedia. |
| /login, /register | C01 Selamat Datang, C02 Masuk, C03 Daftar | Layout autentikasi dua kolom, formulir dengan validasi |
| /lapangan | C05 Cari Lapangan, C06 Filter, E05 Tidak Ada Hasil | Pencarian, kategori, lokasi, tarif maksimum, empty state |
| /lapangan/{court} | C07 Detail Lapangan, C08 varian jadwal, E01 Slot Tidak Tersedia | Detail dan date picker pada halaman yang sama, slot real-time dari database |
| /checkout/{booking} | C09 Ringkasan, C10 Metode, C11 Menunggu, E02 Kedaluwarsa, E03 Gagal | Ringkasan dan metode dirangkai dalam satu rute, countdown dan simulator |
| /booking | C13 Riwayat Booking | Riwayat terfilter dengan badge status |
| /booking/{booking} | C12 Booking Berhasil, C14 E-Ticket, E06 Dibatalkan | Tiket yang bisa dicetak dengan kode booking, status terminal |
| /owner, /owner/pendapatan | M04 Dashboard, M09 Pendapatan | Metrik dan grafik berdasarkan pembayaran terverifikasi |
| /owner/lapangan | M05 Daftar Venue, M06 Formulir | Form venue dan inventaris lapangan milik mitra |
| /owner/jadwal, /owner/reservasi | M07 Kelola Jadwal, M08 Daftar Booking | Rentang slot, blokir jadwal, tarif dan daftar reservasi |
| /admin, /admin/users, /admin/mitra | A02 Dashboard, A03 Verifikasi Mitra, A04 Moderasi Venue | Dashboard, akun dan keputusan moderasi venue |
| /admin/transaksi, /admin/audit | A05 Monitoring Transaksi, A06 Audit Log | Riwayat pembayaran dan perubahan admin |
| /profil, /notifikasi, /bantuan | S01–S04, S06, S09 | Edit profil, inbox booking, bantuan |

Palet hijau, panel putih, latar `#f5f8f6`, sidebar biru tua, dan komposisi desktop diturunkan dari PNG. Tipografi menggunakan fallback sistem. Foto demo WebP menggunakan area foto dari tiga kartu C04. Semua teks, kontrol, garis, panel, dan lingkaran hero dirender dengan HTML/CSS. Layout disusun ulang pada layar sempit. Prototype Figma, token aslinya, dan aset resolusi penuh masih belum tersedia.

Filter visual tambahan, buat dan gabung sesi Open Mabar, split bill, check-in QR, loyalitas, penerapan preferensi personalisasi, dan fitur komunitas berada di luar MVP issue. Tidak ada tombol tanpa handler untuk fitur tersebut.

### Acuan mobile

Ekspor `DESIGN MOBILE/` menyediakan frame 390 ? 844 px. C04?C08 menjadi acuan navigasi bawah, hero, kartu venue, dan jadwal. C09?C14 menjadi acuan ringkasan biaya, metode pembayaran, riwayat, dan tiket. S04?S09 menjadi acuan formulir pengaturan, sementara menu pengaturan tetap terlihat sesuai permintaan proyek. M04?M09 dan A02?A06 menjadi acuan header, navigasi mitra/admin, dan kartu ringkasan. Data, pembayaran simulasi, dan kode booking tetap berasal dari alur aplikasi. Tampilan visual diterapkan pada rute yang tersedia, termasuk kondisi kosong Open Mabar.
