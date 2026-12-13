# Arsitektur

Browser mengirim formulir Blade atau JSON same-origin ke Laravel. Rute API memakai sesi Laravel dan CSRF yang sama dengan halaman. Policy booking memeriksa pelanggan dan kepemilikan. Middleware memeriksa akun aktif dan peran. Query mitra membatasi data lewat pemilik venue. Admin mengubah akun dan venue bersama rekaman audit dalam satu transaksi.

Reservasi mengunci pelanggan untuk menyerialkan idempotency key. Slot dikunci dalam urutan UUID. Harga dihitung dari slot, lalu harga snapshot dan hold ditulis atomik. Slot berisi rujukan ke booking pemegang saat ini. Constraint MySQL memeriksa slot satu jam dan konsistensi hold. Booking dan payment dikunci ketika simulasi atau pelepasan dijalankan. Indeks unik atas kolom MySQL yang dihasilkan membatasi satu pembayaran PAID per booking.

Pembayaran simulasi dikonfirmasi di server dan dibatasi ke akun pemilik booking aktif. Konfirmasi mengantrikan notifikasi di database dalam transaksi yang sama. Job menggunakan kunci event unik untuk mencegah duplikasi. Scheduler melepas hold yang kedaluwarsa dan menyelesaikan booking setelah seluruh slot berakhir. Permintaan reservasi membersihkan hold kedaluwarsa yang menyangkut slot pilihannya.

ERD, alur aktivitas dan urutan request tersedia di `diagram/`. Status refund pada diagram bersifat opsional dan tidak termasuk mode simulasi ini.