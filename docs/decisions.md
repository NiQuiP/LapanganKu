# Keputusan dan batasan

- Desain visual menggunakan ekspor PNG yang tersedia. Teks dan tata letak dinamis mengikuti data aktual. Biaya layanan dan diskon pada contoh checkout tidak dikenakan karena issue belum menetapkan aturannya.
- Tiket menampilkan kode booking yang bisa dicetak. Scan QR dan integrasi perangkat venue belum tersedia.
- Midtrans Sandbox, webhook provider, rekonsiliasi pembayaran eksternal, dan refund merupakan perluasan yang belum diaktifkan. Simulator memverifikasi harga snapshot, status, dan hold server, tanpa menerima detail kartu.
- Kategori, lokasi, nama, dan harga maksimum tersedia sebagai filter. Varian filter prototipe untuk jarak dan rating tidak terhubung dengan layanan geolokasi.
- Aset unggahan court disimpan di disk public setelah validasi jenis dan ukuran. Menambah gambar tidak mengubah foto yang sudah dipakai pada booking historis.
- Skema memakai UUID sejak instalasi awal. Workspace awal berisi skeleton Laravel tanpa data aplikasi. Penyesuaian UUID pada migrasi dasar berlaku untuk database proyek baru.