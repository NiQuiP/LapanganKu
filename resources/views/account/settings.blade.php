<x-layouts.dashboard settings overview :title="match(auth()->user()->role) { 'OWNER' => 'Pengaturan Akun Mitra', 'ADMIN' => 'Pengaturan Akun Admin', default => 'Pengaturan Akun Customer' }"
    subtitle="Atur profil, keamanan, dan preferensi penggunaan.">
    <div class="settings-identity">
        <span class="settings-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
        <div><h2>{{ auth()->user()->name }}</h2><p class="muted">Akun aktif</p></div>
    </div>
    <nav class="settings-links" aria-label="Pilihan pengaturan akun">
        @php
            $accountLinks = [
            ['profile', 'Profil Saya', 'Nama, email, dan nomor HP'],
            ['profile.security', 'Keamanan Akun', 'Kata sandi dan akses akun'],
            ['notifications', 'Notifikasi', 'Pembaruan booking dan pembayaran'],
            ['profile.privacy', 'Privasi', 'Preferensi dan perlindungan data'],
            ['profile.help', 'Bantuan', 'Panduan dan pertanyaan umum'],
            ];
            if (auth()->user()->role === 'CUSTOMER') {
                array_splice($accountLinks, 1, 0, [['favorites', 'Favorit', 'Lapangan yang lo simpan']]);
            }
        @endphp
        @foreach($accountLinks as [$routeName, $label, $description])
            <a class="panel" href="{{ route($routeName) }}">
                <span class="settings-link-icon" aria-hidden="true"><span class="brand-icon"></span></span>
                <span><strong>{{ $label }}</strong><small class="muted">{{ $description }}</small></span>
                <i data-lucide="chevron-right" aria-hidden="true"></i>
            </a>
        @endforeach
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="panel" type="submit">
                <span class="settings-link-icon" aria-hidden="true"><span class="brand-icon"></span></span>
                <span><strong>Keluar Akun</strong></span>
                <i data-lucide="chevron-right" aria-hidden="true"></i>
            </button>
        </form>
    </nav>
</x-layouts.dashboard>