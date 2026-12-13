@props(['title' => 'LapanganKu'])
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} · LapanganKu</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="mobile-site">
<header class="topbar"><div class="shell topbar-inner">
    <a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true"></span> LapanganKu</a>
    <button class="mobile-menu-toggle" type="button" aria-controls="site-navigation" aria-expanded="false" aria-label="Buka menu" data-mobile-menu>
        <i data-lucide="menu" aria-hidden="true"></i>
    </button>
    <nav id="site-navigation" aria-label="Navigasi utama">
        <a href="{{ route('courts.index') }}" @if(request()->routeIs('courts.*')) aria-current="page" @endif>Cari Lapangan</a>
        <a href="{{ route('mabar') }}" @if(request()->routeIs('mabar')) aria-current="page" @endif>Open Mabar</a>
        @switch(auth()->user()?->role)
            @case('CUSTOMER') <a href="{{ route('booking.index') }}" @if(request()->routeIs('booking.*')) aria-current="page" @endif>Booking Saya</a> @break
            @case('OWNER') <a href="{{ route('owner.dashboard') }}">Portal Mitra</a> @break
            @case('ADMIN') <a href="{{ route('admin.dashboard') }}">Portal Admin</a> @break
            @default <a href="{{ route('login') }}">Booking Saya</a>
        @endswitch
        <a href="{{ route('help') }}" @if(request()->routeIs('help')) aria-current="page" @endif>Bantuan</a>
    </nav>
    <a class="account-link" href="{{ auth()->check() ? route('profile') : route('login') }}">{{ auth()->check() ? 'Akun Saya' : 'Masuk' }}</a>
</div></header>
<main class="shell page"><x-messages />{{ $slot }}</main>
<x-mobile-nav />
</body></html>