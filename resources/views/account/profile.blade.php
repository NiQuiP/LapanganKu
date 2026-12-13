<x-layouts.dashboard settings title="Edit profil" subtitle="Perbarui informasi yang terlihat pada aktivitas LapanganKu.">
    <form method="post" action="{{ route('profile.save') }}" class="panel stack profile-form">
        @csrf @method('PATCH')
        <label>Nama lengkap <input name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="120" required></label>
        <label>Email <input name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required></label>
        <label>Nomor HP <input name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" maxlength="30"></label>
        <label>Kata sandi saat ini <input name="current_password" type="password" autocomplete="current-password"><small class="muted">Diperlukan jika mengubah email.</small></label>
        <button class="button wide">Simpan perubahan</button>
    </form>
</x-layouts.dashboard>