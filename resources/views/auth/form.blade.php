@php
    $register = request()->routeIs('register');
    $continuation = request()->only('court', 'date');
@endphp
<!doctype html><html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $register ? 'Daftar' : 'Masuk' }} · LapanganKu</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="auth-page">
<section class="auth-intro">
    <a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true"></span> LapanganKu</a>
    <div class="desktop-copy"><h1>Olahraga lebih dekat.<br>Booking lebih cepat.</h1><p>Dari cari lapangan sampai check-in, semuanya terhubung dalam satu pengalaman.</p></div>
    <div class="mobile-copy"><h1>{{ $register ? 'Daftar Akun' : 'Masuk Customer' }}</h1><p>Platform olahraga terhubung untuk semua.</p></div>
    <ul><li>✓ Booking instan &amp; aman</li><li>✓ Pilihan venue tepercaya</li><li>✓ E-ticket tanpa antre</li></ul>
</section>
<main class="auth-main">
    <h2><span class="desktop-copy">{{ $register ? 'Buat akun baru' : 'Masuk ke LapanganKu' }}</span><span class="mobile-copy">{{ $register ? 'Daftar Akun' : 'Masuk Customer' }}</span></h2>
    <p class="muted lead">{{ $register ? 'Daftar gratis dan mulai aktivitas olahraga kamu.' : 'Masukkan email dan kata sandi untuk melanjutkan.' }}</p>
    <x-messages />
    @isset($loginAlert)<p class="notice error" role="alert">{{ $loginAlert }}</p>@endisset
    <form method="post" action="{{ $register ? route('register', $continuation) : route('login', $continuation) }}" class="stack">
        @csrf
        @if($register)<label>Nama lengkap <input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120"></label>@endif
        <label>Email aktif <input name="email" type="email" value="{{ $loginEmail ?? old('email') }}" autocomplete="email" required></label>
        <x-password-field name="password" label="Kata sandi" :autocomplete="$register ? 'new-password' : 'current-password'" required />
        @if($register)
            <x-password-field name="password_confirmation" label="Ulangi kata sandi" autocomplete="new-password" required />
        @else
            <a class="text-link" href="{{ route('password.request') }}">Lupa password?</a>
        @endif
        <button class="button wide">{{ $register ? 'Daftar sekarang' : 'Masuk' }}</button>
    </form>
    <p class="muted">{{ $register ? 'Sudah punya akun?' : 'Belum punya akun?' }} <a class="text-link" href="{{ $register ? route('login', $continuation) : route('register', $continuation) }}">{{ $register ? 'Masuk' : 'Daftar akun' }}</a></p>
</main></body></html>
