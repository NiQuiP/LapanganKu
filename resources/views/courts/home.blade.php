<x-layouts.site>
    <section class="hero" @if($courts->first()?->images->first()) style="--hero-image: url('{{ asset($courts->first()->images->first()->image_url) }}')" @endif>
        <div class="hero-content"><p class="eyebrow"><span class="desktop-copy">Platform reservasi olahraga</span><span class="mobile-copy">Temukan lapangan</span></p><h1><span class="desktop-copy">Main kapan saja, di mana saja</span><span class="mobile-copy">Main kapan saja,<br>di mana saja.</span></h1><p><span class="desktop-copy">Temukan lapangan terbaik dengan booking instan.</span><span class="mobile-copy">Booking cepat · Jadwal real-time</span></p><a class="button desktop-copy" href="{{ route('courts.index') }}">Cari Lapangan</a></div>
        <span class="hero-circle" aria-hidden="true"></span>
    </section>
    <section class="mobile-home-search">
        <form method="get" action="{{ route('courts.index') }}" role="search">
            <label class="sr-only" for="home-court-search">Cari lapangan, olahraga, lokasi</label>
            <input id="home-court-search" name="q" type="search" placeholder="Cari lapangan, olahraga, lokasi">
            <button type="submit" aria-label="Cari lapangan"><i data-lucide="search" aria-hidden="true"></i></button>
        </form>
        @if($courts->isNotEmpty())
            <h2>Olahraga favorit</h2>
            <nav class="chips" aria-label="Olahraga favorit">
                @foreach($courts->pluck('sport')->unique('id') as $sport)
                    <a @class(['pill', 'positive' => $loop->first]) href="{{ route('courts.index', ['sport' => $sport->id]) }}">{{ $sport->name }}</a>
                @endforeach
            </nav>
        @endif
    </section>
    <section class="home-courts"><h2><span class="desktop-copy">Lapangan pilihan minggu ini</span><span class="mobile-copy">Rekomendasi untuk kamu</span></h2><div class="card-grid">
        @forelse($courts as $court)<x-court-card :court="$court" />@empty <p class="panel">Belum ada lapangan yang tersedia.</p>@endforelse
    </div></section>
</x-layouts.site>