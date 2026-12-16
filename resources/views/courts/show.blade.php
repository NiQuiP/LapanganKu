<x-layouts.site :title="$court->name">
<div class="court-detail-page">
    <h1>{{ $court->name }}</h1><p class="muted lead">{{ $court->venue->address }} · {{ $court->sport->name }}</p>
    <x-progress :step="1" />
    <div class="split detail">
        <section>
            @if($court->images->first())<div class="venue-hero">
                <img src="{{ $court->images->first()->image_url }}" alt="Foto {{ $court->name }}">
                <div><p class="eyebrow">{{ $court->sport->name }} · {{ $court->venue->address }}</p><h2>{{ $court->name }}</h2></div>
            </div>@endif
            <div class="mobile-copy mobile-court-title"><x-progress :step="1" /><h1>{{ $court->name }}</h1><p class="muted">{{ $court->venue->address }}</p></div>
            <h2 class="section-heading">Fasilitas tersedia</h2>
            <div class="chips">@forelse($court->facilities as $facility)<span class="pill positive">{{ $facility }}</span>@empty<span class="muted">Fasilitas belum ditambahkan.</span>@endforelse</div>
            <article class="panel"><h2>Tentang lapangan</h2><p>{{ $court->description }}</p></article>
        </section>
        <aside class="panel summary">
            <p class="muted">Mulai dari</p><h2><x-idr :amount="$court->price_per_hour" /> / jam</h2>
            <a class="button wide" href="#jadwal"><span class="desktop-copy">Lihat slot tersedia</span><span class="mobile-copy">Pilih jadwal</span></a>
            @if(auth()->user()?->role === 'CUSTOMER')
                <form method="post" action="{{ route('favorites.save') }}">@csrf @method($saved ? 'DELETE' : 'PUT')
                    <input type="hidden" name="courtId" value="{{ $court->id }}"><button class="button secondary wide">{{ $saved ? 'Hapus dari favorit' : 'Simpan ke favorit' }}</button>
                </form>
            @endif
        </aside>
    </div>
    <section id="jadwal" class="schedule-section">
        <h2><span class="desktop-copy">Pilih jadwal bermain</span><span class="mobile-copy">Pilih jadwal</span></h2><p class="muted lead">Pilih satu atau beberapa jam yang berurutan.</p><x-progress :step="2" />
        <div class="mobile-date-rail">
            <h3>{{ \Carbon\CarbonImmutable::parse($today, 'Asia/Jakarta')->locale('id')->isoFormat('MMMM YYYY') }}</h3>
            <nav class="chips" aria-label="Tanggal bermain">
                @foreach(range(0, 6) as $offset)
                    @php($day = \Carbon\CarbonImmutable::parse($today, 'Asia/Jakarta')->addDays($offset)->locale('id'))
                    <a @class(['pill', 'positive' => $date === $day->toDateString()]) href="{{ route('courts.show', [$court, 'date' => $day->toDateString()]) }}#jadwal" @if($date === $day->toDateString()) aria-current="date" @endif>{{ $day->isoFormat('D ddd') }}</a>
                @endforeach
            </nav>
        </div>
        <div class="split" data-schedule="{{ $court->id }}:{{ $date }}">
            <section class="panel schedule-picker"><h3 class="desktop-copy">Pilih tanggal dan waktu</h3>
                <form class="inline-form date-form" method="get" action="{{ route('courts.show', $court) }}#jadwal">
                    <label>Tanggal <input type="date" name="date" value="{{ $date }}" min="{{ $today }}" max="{{ $maxDate }}" required></label><button class="button secondary">Lihat jadwal</button>
                </form>
                <form method="post" action="{{ route('booking.store') }}" data-slot-form @guest data-login="{{ route('login', ['court' => $court->id, 'date' => $date]) }}" @endguest>
                    @csrf<input type="hidden" name="idempotencyKey" value="{{ old('idempotencyKey', (string) \Illuminate\Support\Str::uuid()) }}">
                    <fieldset><legend><span class="sr-only">Jam bermain dalam WIB</span><span class="mobile-copy" aria-hidden="true">Slot tersedia</span></legend><div class="slot-grid">
                        @forelse($slots as $slot)
                            <label class="slot"><input type="checkbox" name="slotIds[]" value="{{ $slot->id }}" data-price="{{ $slot->price }}" data-start="{{ $slot->start_at->timestamp }}" @disabled(! $slot->selectable) @checked(in_array($slot->id, old('slotIds', []), true))>
                            <span>{{ $slot->start_at->tz('Asia/Jakarta')->format('H:i') }}–{{ $slot->end_at->tz('Asia/Jakarta')->format('H:i') }} @unless($slot->selectable)<small>{{ $slot->status === 'BLOCKED' ? 'Diblokir' : 'Terisi' }}</small>@endunless</span></label>
                        @empty <p class="muted">Belum ada slot untuk tanggal ini.</p>@endforelse
                    </div></fieldset>
                    <p data-slot-error class="muted" role="status"></p>
                    @if($slots->contains('selectable', true) && (!auth()->check() || auth()->user()->role === 'CUSTOMER'))
                        <button class="button wide" type="submit">{{ auth()->check() ? 'Lanjut ke ringkasan booking' : 'Masuk untuk booking' }}</button>
                    @endif
                </form>
            </section>
            <aside class="panel summary"><h3>Ringkasan biaya</h3><dl><div><dt>Total pembayaran</dt><dd data-slot-total>Rp 0</dd></div></dl></aside>
        </div>
    </section>
</div>
</x-layouts.site>
