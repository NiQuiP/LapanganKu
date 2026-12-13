@props(['portal' => null])
@php
    $links = match ($portal) {
        'OWNER' => [
            ['owner.dashboard', 'Beranda', 'house', ['owner.dashboard', 'owner.revenue']],
            ['owner.venues', 'Venue', 'building-2', ['owner.venues*', 'owner.slots*']],
            ['owner.reservations', 'Booking', 'calendar-days', ['owner.reservations']],
            ['profile.settings', 'Akun', 'user-round', ['profile*', 'notifications*']],
        ],
        'ADMIN' => [
            ['admin.dashboard', 'Ringkasan', 'house', ['admin.dashboard']],
            ['admin.venues', 'Mitra', 'building-2', ['admin.venues*', 'admin.users*']],
            ['admin.audit', 'Audit', 'clipboard-list', ['admin.audit', 'admin.transactions']],
            ['profile.settings', 'Akun', 'user-round', ['profile*', 'notifications*']],
        ],
        default => [
            ['home', 'Beranda', 'house', ['home']],
            ['courts.index', 'Cari', 'search', ['courts.*']],
            [auth()->check() ? 'booking.index' : 'login', 'Booking', 'calendar-days', ['booking.*', 'checkout']],
            [auth()->check() ? 'profile.settings' : 'login', 'Profil', 'user-round', ['profile*', 'notifications*']],
        ],
    };
@endphp
<nav class="mobile-bottom-nav" aria-label="Navigasi bawah">
    @foreach($links as [$route, $label, $icon, $active])
        <a href="{{ route($route) }}" @if(request()->routeIs(...$active)) aria-current="page" @endif>
            <i data-lucide="{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
        </a>
    @endforeach
</nav>