# LapanganKu

Aplikasi reservasi lapangan olahraga berbasis Laravel 13, Blade, Tailwind CSS, Alpine.js, Lucide, Vite, dan MySQL. Waktu tersimpan dalam UTC dan ditampilkan dalam WIB. Nilai uang disimpan sebagai bilangan bulat rupiah.

## Menjalankan secara lokal

Diuji dengan PHP 8.3.35, Composer 2, MySQL 8.0.30, Laravel 13.46, Node 26, dan npm 11. Aktifkan ekstensi PHP PDO MySQL, OpenSSL, Mbstring, Fileinfo, DOM/XML, Ctype, Tokenizer, dan Session. GD disarankan untuk pemrosesan gambar. Untuk suite SQLite opsional, aktifkan PDO SQLite. Vite 8 membutuhkan Node 20.19+ atau 22.12+.

Buat database MySQL 8 kosong dengan InnoDB. Isi kredensial, host, port, dan nama database di `.env`.

```powershell
composer install
npm.cmd ci
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm.cmd run build
php artisan serve
```

Perintah `Copy-Item` hanya diperlukan untuk instalasi pertama. Buka **http://127.0.0.1:8000**. Pada workspace ini, instance MySQL lokal terisolasi berjalan di `127.0.0.1:3307`. Instalasi baru dapat memakai port MySQL standar 3306.

Jalankan scheduler dan worker di terminal terpisah.

```powershell
php artisan schedule:work
php artisan queue:work --tries=3
```

Scheduler melepas slot pesanan kedaluwarsa dan menyelesaikan booking yang jam bermainnya sudah lewat. Worker memproses notifikasi konfirmasi. Gunakan `npm.cmd run dev` jika membutuhkan Vite HMR.

## Akun demo

Gunakan kredensial berikut pada database demo lokal yang sudah diperbarui. Instalasi baru memakai kata sandi awal dari `DatabaseSeeder` sampai kredensial akun demo diperbarui.

| Peran | Email | Kata sandi | Halaman |
| --- | --- | --- | --- |
| Pelanggan | customer@lapanganku.test | `Lapanganku-Customer123` | /lapangan |
| Mitra | mitra@lapanganku.test | `Lapanganku-Mitra123` | /owner |
| Admin | admin@lapanganku.test | `Lapanganku-Admin123` | /admin |

Daftar dengan email baru untuk menguji registrasi. Seeder menyiapkan slot dua minggu ke depan dan bisa dijalankan ulang. Pembayaran memakai mode manual (`PAYMENT_MODE=manual`). Pelanggan memilih metode, admin menyiapkan instruksi dari **Monitoring Transaksi**, pelanggan mengirim referensi pembayaran, lalu admin mencocokkan nominal dan referensi dengan mutasi merchant sebelum mengonfirmasi booking.

- **QRIS** ? buat QRIS dinamis resmi di aplikasi merchant dengan nominal persis total booking. Masukkan payload teks hasil pemindaian ke form admin. Sistem mengecek format, checksum, mata uang, nominal, serta pemakaian ulang payload. Aplikasi menampilkan QR dari payload tersebut.
- **Transfer bank dan e-wallet** ? masukkan nomor tujuan, nama penerima, dan nominal dalam instruksi admin.
- **Virtual Account** ? masukkan nomor VA yang sudah diterbitkan bank. LapanganKu tidak menerbitkan VA.

Selesaikan verifikasi sebelum batas pemesanan habis. Untuk laporan pembayaran yang terlambat, periksa mutasi dan selesaikan secara manual tanpa mengaktifkan kembali slot kedaluwarsa. Mode `mock` hanya tersedia di lingkungan lokal dan pengujian otomatis.

## Lupa password

Klik **Lupa password?** di halaman masuk dan masukkan email akun. Tautan reset berlaku 5 menit dan hanya dapat digunakan sekali. Setel `APP_URL` ke alamat aplikasi yang dibuka pengguna agar tautan mengarah ke host yang benar.

Untuk pengujian lokal dengan `MAIL_MAILER=log`, ambil tautan dari `storage/logs/laravel.log`. Pada deployment, gunakan mailer pengiriman seperti `MAIL_MAILER=smtp` dan isi `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, serta `MAIL_FROM_ADDRESS` sesuai penyedia email. Simpan kredensial di environment deployment.

## Midtrans Snap Sandbox

Aktifkan ekstensi PHP cURL. Dari Dashboard **Midtrans Sandbox**, salin Server Key dan Client Key ke `.env` lokal.

```dotenv
PAYMENT_MODE=midtrans
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
```

Gunakan kunci dengan awalan `SB-Mid-server-` dan `SB-Mid-client-`. Server Key hanya dipakai di backend. Integrasi selalu memakai endpoint Sandbox dan memaksa `is_production` ke `false`. Mode `manual` tetap menjadi bawaan untuk instalasi yang sudah memakai alur tersebut.

```powershell
composer install
php artisan config:clear
php artisan migrate
npm.cmd run build
php artisan serve
```

Di terminal terpisah, jalankan `php artisan schedule:work` dan worker antrean seperti petunjuk di atas.

1. Masuk sebagai pelanggan, pilih slot, lalu lanjutkan ke checkout berlabel **Sandbox – Simulasi Pembayaran**.
2. Klik **Bayar dengan Midtrans**, pilih Virtual Account Sandbox yang tersedia, lalu masukkan nomor VA di [Midtrans Sandbox Simulator](https://simulator.midtrans.com/). Gunakan simulator untuk seluruh pembayaran.
3. Pada localhost, klik **Periksa status pembayaran** setelah menyelesaikan simulasi. Aplikasi juga memeriksa status dari backend saat popup Snap selesai atau ditutup. Pembayaran lunas mengonfirmasi booking dan muncul pada riwayat pelanggan serta Monitoring Transaksi dan ringkasan admin.
4. Untuk menguji alur lain, biarkan pembayaran belum selesai untuk melihat status menunggu, batalkan dari checkout, atau tunggu sampai kedaluwarsa lalu jalankan `php artisan bookings:expire`. Snap dapat mengizinkan percobaan ulang melalui token yang sama setelah satu pembayaran gagal.

Untuk menguji webhook, atur **Payment Notification URL** pada Dashboard Midtrans Sandbox ke `https://<host-uji>/payments/midtrans/webhook`. Gunakan host pengujian HTTPS yang dapat dijangkau Midtrans. Aplikasi memvalidasi signature, membaca status langsung dari Midtrans, lalu mencocokkan order dan nominal sebelum memperbarui booking. Localhost dapat memakai tombol sinkronisasi tanpa webhook.

Status pembayaran disimpan sebagai `PENDING`, `PAID`, `FAILED`, `EXPIRED`, atau `CANCELLED`. Scheduler menahan slot selama status Midtrans masih terbuka atau sementara gagal diverifikasi. Jika pelanggan belum memilih kanal, API status dapat mengembalikan 404. Scheduler melepas sesi tersebut setelah batas waktu ditambah 90 detik untuk memberi waktu propagasi status. Uji otomatis tersedia dengan `php artisan test --filter=MidtransPaymentTest`.

## Verifikasi

Gunakan database MySQL terpisah dengan akhiran `_test`. Suite Laravel dapat membangun ulang skema database pengujian. Pastikan variabel di bawah menunjuk ke database pengujian kosong yang memang disediakan untuk suite ini.

```powershell
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'lapanganku_test'
$env:DB_PORT = '3306' # Samakan dengan port instance MySQL
php artisan test
php tests/mysql/concurrency.php
```

Hapus override DB pada terminal pengujian atau gunakan terminal lain untuk server demo dan browser. Jalankan E2E di database demo yang sudah di-seed karena alur pembayaran membuat booking.

```powershell
npx.cmd playwright install chromium
npx.cmd playwright test
php vendor/bin/pint --test
npm.cmd run build
```

Untuk Microsoft Edge yang sudah terpasang, set `E2E_BROWSER_CHANNEL=msedge` sebelum Playwright. Gunakan `E2E_BASE_URL` untuk server dengan port berbeda.

## Deployment

Arahkan document root ke `public/`, gunakan HTTPS, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, database dengan user khusus, dan penyimpanan yang persisten. Jalankan build Vite, `php artisan migrate --force`, dan `php artisan storage:link`. Jalankan `php artisan schedule:run` setiap menit dan supervisi `php artisan queue:work` dengan supervisor layanan. Sediakan akun admin melalui proses provisioning yang berwenang. Jangan gunakan akun demo di deployment publik.

[Inventaris desain](docs/design-inventory.md) · [Arsitektur](docs/architecture.md) · [Keputusan dan batasan](docs/decisions.md)
