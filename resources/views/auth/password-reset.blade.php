@php($resetting = isset($token))
@php($title = $resetting ? 'Atur ulang kata sandi' : 'Lupa password')
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · LapanganKu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
<section class="auth-intro">
    <a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true"></span> LapanganKu</a>
</section>
<main class="auth-main">
    <h1>{{ $title }}</h1>
    <p class="muted lead">{{ $resetting ? 'Masukkan kata sandi baru minimal 8 karakter.' : 'Masukkan email akunmu untuk menerima tautan reset.' }}</p>
    <x-messages />
    <form class="stack" method="post" action="{{ route($resetting ? 'password.update' : 'password.email') }}">
        @csrf
        @if($resetting)
            <input type="hidden" name="token" value="{{ $token }}">
        @endif
        <label>Email aktif
            <input name="email" type="email" autocomplete="email" value="{{ old('email', $email ?? '') }}" maxlength="255" required>
        </label>
        @if($resetting)
            <x-password-field name="password" label="Kata sandi baru" autocomplete="new-password" required minlength="8" />
            <x-password-field name="password_confirmation" label="Ulangi kata sandi baru" autocomplete="new-password" required minlength="8" />
        @endif
        <button class="button wide">{{ $resetting ? 'Simpan kata sandi baru' : 'Kirim tautan reset' }}</button>
    </form>
    <nav class="password-reset-links" aria-label="Pilihan akun">
        <a class="text-link" href="{{ route('login') }}">Kembali ke halaman masuk</a>
        @if($resetting)
            <a class="text-link" href="{{ route('password.request') }}">Minta tautan reset baru</a>
        @endif
    </nav>
</main>
</body>
</html>
