<x-layouts.dashboard :title="$venue ? 'Edit venue' : 'Tambah venue baru'" subtitle="Lengkapi profil venue sebelum mengelola lapangan.">
    <form class="panel form-grid spaced" method="post" action="{{ $venue ? route('owner.venues.update', $venue) : route('owner.venues.store') }}">
        @csrf @if($venue) @method('PATCH') @endif
        <label>Nama venue <input name="name" value="{{ old('name', $venue?->name) }}" maxlength="120" required></label>
        <label>Alamat dan kota <input name="address" value="{{ old('address', $venue?->address) }}" maxlength="255" required></label>
        <label class="full">Deskripsi <textarea name="description" maxlength="3000" required>{{ old('description', $venue?->description) }}</textarea></label>
        <button class="button">Simpan venue</button>
    </form>
</x-layouts.dashboard>