# Daftar Bug & Panduan Perbaikan — LapanganKu

Dokumen ini berisi daftar bug yang ditemukan di seluruh role (**Admin**, **Owner**, **Customer**, dan **Shared/Public**) beserta langkah perbaikan yang jelas untuk dikerjakan oleh junior programmer.

---

## Persiapan Sebelum Mulai

1. **Jalankan Test Suite**
   Pastikan ekstensi PHP `pdo_sqlite` aktif di environment lokal kamu agar test berjalan dengan database `:memory:`:
   ```bash
   php artisan test
   ```
2. **Aturan Umum**
   - Jangan mengubah logika otorisasi (`RequireRole`, `BookingPolicy`) atau transaksi atomik (`BookingService`) di luar cakupan bug.
   - Setiap selesai memperbaiki satu bug, tulis atau perbarui feature test di `tests/Feature/` untuk memastikan bug tidak muncul kembali.

---

## Prioritas Tinggi (High)

### [BUG-01] Admin Bisa Mempromosikan User Menjadi `ADMIN` Secara Permanen (Tidak Bisa Diubah Lagi)
- **Role**: `ADMIN`
- **Lokasi**:
  - `app/Http/Controllers/AdminController.php` (baris 42, 45, 47)
  - `resources/views/management/users.blade.php` (baris 6)
- **Masalah**:
  `AdminController::updateUser()` menolak edit akun yang sudah ber-role `ADMIN` dengan pesan `'Akun admin dikelola melalui provisioning.'` (baris 45). Namun validasi pada baris 42 (`'role' => ['required', 'in:CUSTOMER,OWNER,ADMIN']`) dan dropdown `<select>` di `users.blade.php` tetap mengizinkan mengubah `CUSTOMER` atau `OWNER` menjadi `ADMIN`. Akibatnya, admin yang baru dipromosikan tidak bisa diturunkan atau dinonaktifkan lagi.
- **Cara Perbaikan**:
  1. Di `app/Http/Controllers/AdminController.php` baris 42, hapus `ADMIN` dari aturan validasi `role`:
     ```php
     'role' => ['required', 'in:CUSTOMER,OWNER'],
     ```
  2. Di `resources/views/management/users.blade.php` baris 6, hapus opsi `ADMIN` dari `<select>` untuk user non-admin (atau tampilkan label statis jika `$user->role === 'ADMIN'`).
  3. Tambahkan test di `tests/Feature/` untuk memastikan request `PATCH /admin/users/{user}` dengan `role=ADMIN` ditolak dengan status `422`.
- **Kriteria Selesai**:
  - Admin hanya bisa mengubah role antara `CUSTOMER` dan `OWNER`.
  - Mengirim `role=ADMIN` lewat form atau API mengembalikan error validasi `422`.

---

## Prioritas Menengah (Medium)

### [BUG-02] API Notifikasi Memblokir Role `OWNER` dan `ADMIN` (403 Forbidden)
- **Role**: `OWNER`, `ADMIN` (Shared Authenticated)
- **Lokasi**:
  - `routes/web.php` (baris 57–58 vs baris 94–97 & 109–110)
- **Masalah**:
  Route web `/notifikasi` dan `/notifikasi/{notification}` berada di middleware `RequireRole::class` (semua role aktif bisa akses). Namun route API `/api/notifications` dan `PATCH /api/notifications/{notification}` diletakkan di dalam grup `RequireRole::class.':CUSTOMER'`, sehingga `OWNER` dan `ADMIN` mendapat `403` saat memanggil API notifikasi.
- **Cara Perbaikan**:
  1. Buka `routes/web.php`.
  2. Pindahkan baris 109–110:
     ```php
     Route::get('/notifications', [Account::class, 'notifications']);
     Route::patch('/notifications/{notification}', [Account::class, 'read']);
     ```
     ke dalam grup `Route::middleware(['auth', RequireRole::class])->group(...)` pada baris 94–97 (sejajar dengan `/me`).
  3. Tambahkan feature test bahwa `OWNER` dan `ADMIN` bisa `GET /api/notifications` dan `PATCH /api/notifications/{id}` dengan status `200`.
- **Kriteria Selesai**:
  - `CUSTOMER`, `OWNER`, dan `ADMIN` sama-sama bisa mengakses `/api/notifications` dan menandai notifikasi sebagai terbaca.

---

### [BUG-03] Pembayaran Manual Kedaluwarsa yang Masih `PENDING` Menyembunyikan Peringatan di UI Admin
- **Role**: `ADMIN`
- **Lokasi**:
  - `app/Http/Controllers/AdminController.php` (baris 75–80)
  - `resources/views/components/manual-payment-admin.blade.php` (baris 2, 28–29)
- **Masalah**:
  Di `AdminController::transactions()`, transaksi ditampilkan langsung tanpa mengecek booking yang sudah lewat `expires_at` (berbeda dengan `BookingController::index()`). Di view `manual-payment-admin.blade.php`:
  - Baris 2 hanya tampil jika `$payment->status === 'PENDING' && $payment->booking->expires_at->isFuture()`
  - Baris 28 hanya tampil jika `$payment->status === 'EXPIRED'`
  Jika scheduler `bookings:expire` belum sempat berjalan, `$payment->status` masih `'PENDING'` padahal `expires_at` sudah lewat (`isFuture() === false`). Akibatnya, kedua kondisi `@if`/`@elseif` tidak terpenuhi dan admin tidak melihat peringatan maupun tombol aksi.
- **Cara Perbaikan**:
  1. Di `resources/views/components/manual-payment-admin.blade.php` baris 28, ubah kondisi `@elseif` agar juga menangani status `PENDING` yang sudah kedaluwarsa:
     ```blade
     @elseif($payment->provider === 'manual' && $payment->payer_reference && ($payment->status === 'EXPIRED' || ($payment->status === 'PENDING' && $payment->booking->expires_at->isPast())))
     ```
  2. *(Opsional/Disarankan)* Jika `BookingService` memiliki method untuk expire booking overdue (seperti yang dipakai di `BookingController::index()`), panggil juga sebelum query di `AdminController::transactions()`.
  3. Buat test untuk transaksi manual dengan `expires_at` di masa lalu dan `status = PENDING` + `payer_reference` terisi, pastikan pesan `"Booking kedaluwarsa"` muncul.
- **Kriteria Selesai**:
  - Admin tetap melihat peringatan `"Booking kedaluwarsa..."` meskipun scheduler belum menjalankan `bookings:expire`.

---

### [BUG-04] Tidak Ada Audit Log Saat Admin Mengirim Instruksi Pembayaran Manual
- **Role**: `ADMIN`
- **Lokasi**:
  - `app/Http/Controllers/ManualPaymentController.php` (baris 18–45)
  - `app/Models/AuditLog.php` (referensi struktur log dari `AdminController.php` baris 48 & 69)
- **Masalah**:
  `AdminController::updateUser()`, `AdminController::updateVenue()`, dan `BookingService::verifyManual()` semuanya mencatat aksi ke `AuditLog`, tetapi `ManualPaymentController::instructions()` tidak membuat record `AuditLog` saat admin mengisi instruksi transfer/VA atau mengunggah foto QRIS.
- **Cara Perbaikan**:
  1. Di dalam transaksi pada `ManualPaymentController::instructions()` (setelah `$pending->update($data);`), tambahkan pencatatan `AuditLog::create([...])` dengan format yang konsisten dengan `AdminController::record()` (misalnya action `'PAYMENT_INSTRUCTIONS_SET'`, target `$pending->id`, dan metadata tanpa menyimpan data gambar base64 mentah — cukup simpan `method` dan `instruction_digest` / `has_qris`).
  2. Tambahkan test yang memverifikasi `audit_logs` bertambah setelah admin mengirim instruksi pembayaran manual.
- **Kriteria Selesai**:
  - Setiap pengisian instruksi pembayaran manual tercatat di halaman `/admin/audit`.

---

### [BUG-05] Mismatch Validasi `facilities` pada API Owner (`string` vs `array`)
- **Role**: `OWNER`
- **Lokasi**:
  - `app/Http/Controllers/OwnerController.php` (baris 103, 108)
  - `app/Models/Court.php` (baris 16)
- **Masalah**:
  `Court::$casts` mendefinisikan `'facilities' => 'array'`, sehingga response `GET /api/owner/courts` mengembalikan `facilities` sebagai JSON array (contoh: `["Parkir", "Toilet"]`). Namun `OwnerController::saveCourt()` memvalidasi `'facilities' => ['nullable', 'string', 'max:500']` dan memecahnya dengan `explode(',', ...)`. Klien API yang mengirim `facilities` sebagai array JSON akan terkena error `422`.
- **Cara Perbaikan**:
  1. Di `OwnerController::saveCourt()`, dukung kedua format:
     - Jika `$request->is('api/*')` atau `is_array($request->input('facilities'))`: validasi sebagai `['nullable', 'array', 'max:20']` dengan item `['string', 'max:50']`, lalu trim dan filter nilai kosong.
     - Jika dikirim sebagai string (dari form web): tetap pecah dengan `explode(',', ...)` seperti sebelumnya.
  2. Tambahkan feature test untuk `POST /api/owner/courts` dengan payload `facilities: ["Parkir", "WiFi"]`.
- **Kriteria Selesai**:
  - Form web tetap berfungsi dengan input teks dipisah koma, dan endpoint API menerima array JSON dengan normal.

---

### [BUG-06] Slot `HELD` yang Sudah Kedaluwarsa Memblokir Edit Jadwal Owner
- **Role**: `OWNER`
- **Lokasi**:
  - `app/Http/Controllers/OwnerController.php` (baris 184)
  - `resources/views/management/schedule.blade.php` (baris 15)
- **Masalah**:
  `OwnerController::updateSlot()` hanya mengizinkan ubah slot jika statusnya `'AVAILABLE'` atau `'BLOCKED'`. Jika ada slot berstatus `'HELD'` yang `hold_expires_at`-nya sudah lewat (tetapi scheduler `bookings:expire` belum jalan), owner mendapat error `409` dan form edit di `schedule.blade.php` tetap tersembunyi.
- **Cara Perbaikan**:
  1. Di `OwnerController::updateSlot()` (baris 184), cek apakah slot `HELD` sudah melewati `hold_expires_at` (`$locked->status === 'HELD' && $locked->hold_expires_at?->isPast()`), atau panggil logika release hold yang sama dengan `BookingService::reserve()`. Jika sudah expired, lepaskan booking hold terkait (atau izinkan diubah jika hold sudah kedaluwarsa) di dalam transaksi `lockForUpdate()`.
  2. Di `resources/views/management/schedule.blade.php` baris 15, perbarui kondisi tampilan form edit agar konsisten.
  3. Tambahkan test untuk slot `HELD` yang `hold_expires_at`-nya sudah lewat.
- **Kriteria Selesai**:
  - Owner dapat langsung mengedit/memblokir slot yang masa hold-nya sudah habis tanpa harus menunggu cron `bookings:expire`.

---

### [BUG-07] Potensi Error `500` (Null Dereference) di Halaman Reservasi Owner
- **Role**: `OWNER`
- **Lokasi**:
  - `resources/views/management/reservations.blade.php` (baris 3)
- **Masalah**:
  Kode Blade memanggil `{{ $booking->items->first()->slot->court->name }}` tanpa null-safe operator (`?->`). Jika ada data booking dengan `items` kosong atau relasi `slot`/`court` bernilai `null`, halaman `/owner/reservasi` akan crash dengan error `Attempt to read property "slot" on null`.
- **Cara Perbaikan**:
  1. Ubah baris 3 di `resources/views/management/reservations.blade.php` menjadi:
     ```blade
     {{ $booking->items->first()?->slot?->court?->name ?? 'Lapangan tidak tersedia' }}
     ```
- **Kriteria Selesai**:
  - Halaman `/owner/reservasi` tidak error `500` meskipun ada booking tanpa item/slot.

---

### [BUG-08] Endpoint API Admin Belum Lengkap & Data Penting Tersembunyi di `Payment`
- **Role**: `ADMIN`
- **Lokasi**:
  - `routes/web.php` (baris 77–87 vs baris 127–133)
  - `app/Http/Controllers/AdminController.php` (baris 15–30, 82–85)
  - `app/Http/Controllers/ManualPaymentController.php` (baris 18, 63)
  - `app/Models/Payment.php` (baris 16)
- **Masalah**:
  - Grup `/api/admin/*` belum menyediakan endpoint untuk `dashboard`, `audit`, `instructions`, dan `verify` (hanya ada di web routes).
  - `AdminController::dashboard()` dan `audit()` hanya mereturn `view(...)` tanpa cabang `$request->is('api/*') ? response()->json(...)`.
  - `Payment::$hidden` menyembunyikan `verified_reference`, `instruction_digest`, dan `qris_image`, padahal admin membutuhkannya di `/api/admin/transactions`.
- **Cara Perbaikan**:
  1. Diskusikan/cek apakah klien API admin memang membutuhkan endpoint tersebut. Jika ya:
     - Tambahkan cabang `$request->is('api/*')` di `AdminController::dashboard()`, `audit()`, dan `ManualPaymentController::instructions()`, `verify()`.
     - Daftarkan route-nya di grup `/api/admin` pada `routes/web.php`.
     - Untuk admin, gunakan `makeVisible(['verified_reference', 'qris_image', 'instruction_digest'])` pada response JSON `AdminController::transactions()` (jangan hapus dari `$hidden` secara global agar tidak bocor ke customer).
- **Kriteria Selesai**:
  - Semua fitur admin di web memiliki paritas di `/api/admin/*` tanpa membocorkan field sensitif ke role lain.

---

## Prioritas Rendah (Low)

### [BUG-09] Parameter Query `court` Tidak Divalidasi Kepemilikannya di Jadwal Owner
- **Role**: `OWNER`
- **Lokasi**:
  - `app/Http/Controllers/OwnerController.php` (baris 138–145)
  - `resources/views/management/schedule.blade.php` (baris 30)
- **Masalah**:
  `schedule()` hanya memvalidasi `'court' => ['nullable', 'uuid']` lalu langsung memakai `$data['court']` tanpa memastikan UUID tersebut milik `$courts` sang owner. Jika user membuka `/owner/jadwal?court=<uuid-sembarang>`, form tambah slot mengirim `court_id` yang salah dan gagal `404` saat disubmit.
- **Cara Perbaikan**:
  1. Di `OwnerController::schedule()`, pastikan `$courtId` valid milik owner:
     ```php
     $courtId = $courts->firstWhere('id', $data['court'] ?? null)?->id ?? $courts->first()?->id;
     ```
     (atau return `404` jika `$data['court']` diisi tetapi tidak ditemukan di `$courts`).

---

### [BUG-10] Form Tambah/Edit Lapangan Kehilangan Input Saat Validasi Gagal
- **Role**: `OWNER`
- **Lokasi**:
  - `resources/views/components/court-form.blade.php` (baris 5–11)
- **Masalah**:
  Berbeda dengan `venue-form.blade.php` yang memakai `old('name', $venue?->name)`, `court-form.blade.php` langsung memakai `$court?->name` dll. Saat validasi gagal, semua ketikan user hilang.
- **Cara Perbaikan**:
  1. Ganti setiap value input di `resources/views/components/court-form.blade.php` menggunakan helper `old('field', $court?->field)`.

---

### [BUG-11] Validasi Berjalan Sebelum Pengecekan Kepemilikan pada Update Owner
- **Role**: `OWNER`
- **Lokasi**:
  - `app/Http/Controllers/OwnerController.php` (baris 78–84 `saveVenue`, baris 99–111 `saveCourt`, baris 181–183 `updateSlot`)
- **Masalah**:
  `$request->validate(...)` dipanggil sebelum mengecek apakah `{venue}`, `{court}`, atau `{slot}` dimiliki oleh owner yang login. Mengirim data invalid ke ID milik owner lain mengembalikan `422` alih-alih `404`.
- **Cara Perbaikan**:
  1. Pindahkan query ownership (`findOrFail`) ke awal method sebelum `$request->validate(...)`.

---

### [BUG-12] Race Condition Kirim Ulasan Bisa Mengembalikan `500` Alih-alih `409`
- **Role**: `CUSTOMER`
- **Lokasi**:
  - `app/Http/Controllers/AccountController.php` (baris 102–103)
- **Masalah**:
  `Review::firstOrCreate(['booking_id' => $booking->id], $data)` tidak menangani `UniqueConstraintViolationException`. Jika 2 request ulasan dikirim bersamaan untuk booking `COMPLETED` yang sama, salah satu bisa melempar HTTP `500`.
- **Cara Perbaikan**:
  1. Bungkus `Review::firstOrCreate(...)` dengan `try { ... } catch (UniqueConstraintViolationException) { abort(409, 'Booking ini sudah diulas.'); }`.

---

### [BUG-13] Input Tanggal di Halaman Detail Lapangan Tidak Memiliki Atribut `max`
- **Role**: `Guest`, `CUSTOMER`
- **Lokasi**:
  - `resources/views/courts/show.blade.php` (baris 40)
  - `app/Http/Controllers/CourtController.php` (baris 80)
- **Masalah**:
  Controller membatasi tanggal maksimal 90 hari ke depan (`422` jika lebih), tetapi `<input type="date">` di view hanya punya atribut `min="{{ $today }}"` tanpa `max`.
- **Cara Perbaikan**:
  1. Tambahkan `max="{{ \Carbon\CarbonImmutable::today('Asia/Jakarta')->addDays(90)->toDateString() }}"` pada `<input type="date">` di `resources/views/courts/show.blade.php` baris 40.

---

### [BUG-14] Wildcard `LIKE` Tidak Di-escape pada Pencarian Lapangan
- **Role**: `Guest`, `CUSTOMER`
- **Lokasi**:
  - `app/Http/Controllers/CourtController.php` (baris 36–42)
- **Masalah**:
  Input pencarian `q` dan `city` langsung digabungkan ke `'like', '%'.$term.'%'` tanpa meng-escape karakter `%`, `_`, dan `\`.
- **Cara Perbaikan**:
  1. Escape karakter wildcard sebelum dipakai di query `LIKE`, misalnya dengan helper:
     ```php
     $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term);
     ```

---

### [BUG-15] Chip Filter `'Semua'` di Moderasi Venue Tidak Aktif Saat `?status=` Kosong
- **Role**: `ADMIN`
- **Lokasi**:
  - `resources/views/management/moderation.blade.php` (baris 4)
- **Masalah**:
  `request('status', '') === $status` bernilai `false` saat URL memiliki `?status=` kosong karena middleware `ConvertEmptyStringsToNull` mengubah string kosong menjadi `null`.
- **Cara Perbaikan**:
  1. Ubah kondisi perbandingan menjadi `(request('status') ?? '') === $status`.

---

### [BUG-16] Paritas Route API Owner (`/api/owner/dashboard`)
- **Role**: `OWNER`
- **Lokasi**:
  - `routes/web.php` (baris 62, 74 vs baris 113–125)
- **Masalah**:
  Web memiliki `GET /owner` dan `GET /owner/pendapatan`, sedangkan API hanya memiliki `GET /api/owner/revenue` tanpa `GET /api/owner/dashboard`.
- **Cara Perbaikan**:
  1. Tambahkan `Route::get('/dashboard', [Owner::class, 'dashboard']);` di grup `/api/owner` jika dibutuhkan oleh klien API.

---

## Checklist Verifikasi Akhir

Setelah semua perbaikan selesai:
1. Jalankan seluruh test suite:
   ```bash
   php artisan test
   ```
2. Pastikan tidak ada error syntax atau lint pada Blade & PHP.
3. Jika projek memakai `graphify`, jalankan update graph:
   ```bash
   graphify update .
   ```
