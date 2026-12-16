@props(['role', 'settings' => false, 'overview' => false])

@php
    $backRoute = match ($role) {
        'ADMIN' => 'admin.dashboard',
        'OWNER' => 'owner.dashboard',
        default => 'home',
    };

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
            <a href="{{ route($backRoute) }}" aria-label="Kembali"><i data-lucide="chevron-left" aria-hidden="true"></i></a>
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
        @unless($settings)
            <a href="{{ route('home') }}"><i data-lucide="chevron-right" aria-hidden="true"></i>LapanganKu</a>
        @endunless
        @if($settings)
            <a href="{{ route($backRoute) }}"><span aria-hidden="true">&larr;</span> Kembali</a>
        @endif
    </nav>
    <form method="post" action="{{ route('logout') }}">@csrf <button class="sidebar-logout">Logout</button></form>
</aside>
