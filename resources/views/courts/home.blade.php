<x-layouts.site>
    <section class="hero" @if($courts->first()?->images->first()) style="--hero-image: url('{{ asset($courts->first()->images->first()->image_url) }}')" @endif>
        <div class="hero-content"><p class="eyebrow">Platform reservasi olahraga</p><h1>Main kapan saja, di mana saja</h1><p>Temukan lapangan terbaik dengan booking instan.</p><a class="button" href="{{ route('courts.index') }}">Cari Lapangan</a></div>
        <span class="hero-circle" aria-hidden="true"></span>
    </section>
    <section class="home-courts"><h2>Lapangan pilihan minggu ini</h2><div class="card-grid">
        @forelse($courts as $court)<x-court-card :court="$court" />@empty <p class="panel">Belum ada lapangan yang tersedia.</p>@endforelse
    </div></section>
</x-layouts.site>