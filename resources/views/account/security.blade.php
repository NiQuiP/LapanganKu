<x-layouts.dashboard settings title="Keamanan Akun" subtitle="Atur kata sandi dan keamanan akses akun.">
    <form method="post" action="{{ route('profile.security.save') }}" class="settings-form">
        @csrf
        @method('PATCH')
        <x-password-field name="current_password" label="Password saat ini" autocomplete="current-password" required />
        <x-password-field name="password" label="Password baru" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required />
        <x-password-field name="password_confirmation" label="Konfirmasi password" autocomplete="new-password" placeholder="Masukkan kembali password" minlength="8" required />
        <button class="button wide settings-submit">Ubah Password</button>
    </form>
</x-layouts.dashboard>
