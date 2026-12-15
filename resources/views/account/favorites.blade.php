<x-layouts.dashboard settings title="Lapangan Favorit" subtitle="Buka kembali lapangan yang sudah lo simpan.">
    <div class="card-grid spaced">
        @forelse($items as $favorite)
            <article class="favorite-item">
                <x-court-card :court="$favorite->court" />
                <form method="post" action="{{ route('favorites.save') }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="courtId" value="{{ $favorite->court->id }}">
                    <button class="button secondary wide" type="submit" aria-label="Hapus {{ $favorite->court->name }} dari Favorit">Hapus dari Favorit</button>
                </form>
            </article>
        @empty
            <div class="panel empty">
                <h2>Belum ada lapangan favorit</h2>
                <p class="muted">Simpan lapangan dari halaman detail untuk menemukannya lagi di sini.</p>
                <a class="button" href="{{ route('courts.index') }}">Cari Lapangan</a>
            </div>
        @endforelse
    </div>
    <div class="pager">{{ $items->links() }}</div>
</x-layouts.dashboard>