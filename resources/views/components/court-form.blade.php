@props(['court', 'venue', 'sports'])
<form method="post" enctype="multipart/form-data" action="{{ $court ? route('owner.courts.update', $court) : route('owner.courts.store') }}" class="form-grid spaced">
    @csrf @if($court) @method('PATCH') @endif
    <input type="hidden" name="venue_id" value="{{ $venue->id }}">
    <label>Nama lapangan <input name="name" value="{{ $court?->name }}" maxlength="120" required></label>
    <label>Kategori olahraga <select name="sport_type_id" required>@foreach($sports as $sport)<option value="{{ $sport->id }}" @selected($court?->sport_type_id === $sport->id)>{{ $sport->name }}</option>@endforeach</select></label>
    <label>Tarif per jam (Rp) <input type="number" min="0" max="100000000" name="price_per_hour" value="{{ $court?->price_per_hour }}" required></label>
    <label>Fasilitas <input name="facilities" value="{{ implode(', ', $court?->facilities ?? []) }}" placeholder="Parkir, toilet, ruang ganti"></label>
    <label>Deskripsi <textarea name="description" maxlength="3000" required>{{ $court?->description }}</textarea></label>
    <label>Foto JPEG, PNG atau WebP <input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
    <label>Status <select name="is_active"><option value="1">Aktif</option><option value="0" @selected($court && !$court->is_active)>Nonaktif</option></select></label>
    <button class="button">Simpan lapangan</button>
</form>