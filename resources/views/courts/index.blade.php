<x-layouts.site title="Cari lapangan">
    <h1>Cari lapangan favoritmu</h1><p class="muted lead">Gunakan kategori, lokasi, dan harga untuk menemukan lapangan.</p>
    <form action="{{ route('courts.index') }}" class="search panel">
        <label>Pencarian <input name="q" value="{{ request('q') }}" placeholder="Cari lapangan / lokasi"></label>
        <label>Lokasi <input name="city" value="{{ request('city') }}" placeholder="Jakarta Selatan"></label>
        <label>Harga maksimum per jam <input type="number" name="price" min="0" value="{{ request('price') }}" placeholder="Semua harga"></label>
        @if(request('sport'))<input type="hidden" name="sport" value="{{ request('sport') }}">@endif
        <button class="button">Cari venue</button>
    </form>
    <nav class="chips" aria-label="Jenis olahraga">
        <a @class(['pill', 'positive' => !request('sport')]) href="{{ route('courts.index', request()->only('q','city','price')) }}">Semua</a>
        @foreach($sports as $sport)<a @class(['pill', 'positive' => request('sport') === $sport->id]) href="{{ route('courts.index', ['sport' => $sport->id] + request()->only('q','city','price')) }}">{{ $sport->name }}</a>@endforeach
    </nav>
    <div class="card-grid">
        @forelse($courts as $court)<x-court-card :court="$court" photo-first />
        @empty <div class="panel empty"><i data-lucide="search-x"></i><h2>Tidak ada hasil</h2><p>Coba lokasi, olahraga, atau harga yang lain.</p><a class="text-link" href="{{ route('courts.index') }}">Reset pencarian</a></div>@endforelse
    </div>
    <div class="pager">{{ $courts->links() }}</div>
</x-layouts.site>