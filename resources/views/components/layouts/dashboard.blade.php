@props(['title', 'subtitle' => null, 'settings' => false, 'overview' => false])
<!doctype html><html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} · LapanganKu</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body @class(['dashboard', 'mobile-settings' => $settings, 'mobile-portal' => !$settings])>
@php
    $role = auth()->user()->role;
    $settingsLinks = ['profile' => 'Profil Akun', 'profile.security' => 'Keamanan', 'notifications' => 'Notifikasi', 'profile.privacy' => 'Privasi & Bantuan'];
    if ($role === 'CUSTOMER') {
        $settingsLinks['favorites'] = 'Favorit';
    }
    $links = $settings ? $settingsLinks : match($role) {
        'OWNER' => ['owner.dashboard' => 'Dashboard', 'owner.venues' => 'Daftar venue', 'owner.slots' => 'Jadwal & slot', 'owner.reservations' => 'Reservasi', 'owner.revenue' => 'Pendapatan', 'profile' => 'Profil mitra'],
        'ADMIN' => ['admin.dashboard' => 'Dashboard', 'admin.users' => 'Kelola pengguna', 'admin.venues' => 'Moderasi venue', 'admin.transactions' => 'Transaksi', 'admin.audit' => 'Audit log', 'profile' => 'Profil admin'],
        default => $settingsLinks,
    };
@endphp
<aside @class(['sidebar', 'settings-overview-sidebar' => $overview])>
    @if($settings)
        <div class="mobile-settings-header">
            <a href="{{ route($overview ? 'home' : 'profile.settings') }}" aria-label="{{ $overview ? 'Kembali ke LapanganKu' : 'Kembali ke Pengaturan Akun' }}"><i data-lucide="chevron-left" aria-hidden="true"></i></a>
            <span>Pengaturan Akun</span>
        </div>
    @else
        <span class="mobile-portal-role">{{ $role === 'OWNER' ? 'Mitra' : 'Admin' }}</span>
    @endif
    <a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true"></span> LapanganKu</a>
    <p>{{ $settings ? 'Pengaturan' : match($role) { 'OWNER' => 'Portal Mitra', 'ADMIN' => 'Portal Admin', default => 'Pengaturan' } }}</p>
    <nav aria-label="{{ $settings ? 'Menu pengaturan' : 'Navigasi dashboard' }}">
        @foreach($links as $name => $label)
            <a href="{{ route($name) }}" @if(request()->routeIs($name) || ($name === 'profile.privacy' && request()->routeIs('profile.help'))) aria-current="page" @endif>@unless($settings)<i data-lucide="{{ $loop->first ? 'layout-dashboard' : 'chevron-right' }}"></i>@endunless{{ $label }}</a>
        @endforeach
    </nav>
    @if($settings)
        <a class="sidebar-logout" href="{{ route('home') }}"><span aria-hidden="true">←</span> Kembali ke LapanganKu</a>
    @endif
    <form method="post" action="{{ route('logout') }}">@csrf <button class="sidebar-logout">Keluar</button></form>
</aside>
<main class="dashboard-content"><x-messages /><h1>{{ $title }}</h1>@if($subtitle)<p class="muted lead">{{ $subtitle }}</p>@endif{{ $slot }}</main>
@if(!$settings)<x-mobile-nav :portal="$role" />@endif
</body></html>