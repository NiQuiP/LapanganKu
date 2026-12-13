@props(['value'])
@php
    $label = match ($value) {
        'PENDING' => 'Menunggu', 'PAID' => 'Lunas', 'CONFIRMED' => 'Dikonfirmasi', 'COMPLETED' => 'Selesai',
        'CANCELLED' => 'Dibatalkan', 'EXPIRED' => 'Kedaluwarsa', 'FAILED' => 'Gagal', 'APPROVED' => 'Aktif',
        'SUSPENDED' => 'Ditangguhkan', 'AVAILABLE' => 'Tersedia', 'BLOCKED' => 'Diblokir', 'BOOKED' => 'Terpesan',
        'HELD' => 'Ditahan', default => $value,
    };
@endphp
<span @class(['pill', 'positive' => in_array($value, ['CONFIRMED','COMPLETED','APPROVED','AVAILABLE','PAID'], true)])>{{ $label }}</span>