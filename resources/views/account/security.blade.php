<x-layouts.dashboard settings title="Keamanan Akun" subtitle="Atur kata sandi dan keamanan akses akun.">
    <form method="post" action="{{ route('profile.security.save') }}" class="settings-form">
        @csrf
        @method('PATCH')
        <label>Password saat ini
            <input type="password" name="current_password" autocomplete="current-password" required>
        </label>
        <label>Password baru
            <input type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required>
        </label>
        <label>Konfirmasi password
            <input type="password" name="password_confirmation" autocomplete="new-password" placeholder="Masukkan kembali password" minlength="8" required>
        </label>
        <button class="button wide settings-submit">Ubah Password</button>
    </form>
</x-layouts.dashboard>