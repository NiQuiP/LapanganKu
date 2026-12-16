<x-layouts.site title="Open Mabar">
    <h1>Open Mabar</h1>
    <p class="muted lead">Cari teman main dan bergabung dengan komunitas olahraga.</p>

    <section aria-labelledby="mabar-sessions">
        <h2 id="mabar-sessions">Sesi mabar</h2>
        <div class="card-grid">
            @forelse($sessions as $session)
                @php
                    $slots = $session->booking->items->pluck('slot');
                    $start = $slots->min('start_at')->tz('Asia/Jakarta');
                    $end = $slots->max('end_at')->tz('Asia/Jakarta');
                    $court = $slots->first()->court;
                @endphp
                <article class="panel stack">
                    <h3>{{ $court->name }}</h3>
                    <p>{{ $court->venue->name }}</p>
                    <p>{{ $start->format('d/m/Y H:i') }}?{{ $end->isSameDay($start) ? $end->format('H:i') : $end->format('d/m/Y H:i') }} WIB</p>
                    <p>{{ $session->participants_count }} dari {{ $session->guest_limit }} kuota pemain tambahan terisi</p>
                    @if($session->booking->user_id === auth()->id())
                        <p>Sesi yang kamu buka</p>
                        <form method="post" action="{{ route('mabar.cancel', $session) }}" onsubmit="return confirm('Batalkan sesi mabar? Booking lapangan tetap aktif.')">
                            @csrf @method('DELETE')
                            <button class="button secondary">Batalkan mabar</button>
                        </form>
                    @elseif($session->joined)
                        <p>Kamu sudah bergabung</p>
                        <form method="post" action="{{ route('mabar.leave', $session) }}">
                            @csrf @method('DELETE')
                            <button class="button secondary">Batalkan ikut mabar</button>
                        </form>
                    @elseif($session->participants_count >= $session->guest_limit)
                        <p>Kuota penuh</p>
                    @elseif(auth()->user()?->role === 'CUSTOMER' && auth()->user()->is_active)
                        <form method="post" action="{{ route('mabar.join', $session) }}">
                            @csrf
                            <button class="button">Gabung mabar</button>
                        </form>
                    @elseif(!auth()->check())
                        <a class="button secondary" href="{{ route('login') }}">Masuk untuk bergabung</a>
                    @endif
                </article>
            @empty
                <p class="muted">Belum ada sesi mabar yang bisa diikuti.</p>
            @endforelse
        </div>
        <div class="pager">{{ $sessions->links() }}</div>
    </section>

    <section class="spaced" aria-labelledby="mabar-courts">
        <h2 id="mabar-courts">Lapangan untuk mabar</h2>
        <div class="card-grid">
            @forelse($courts as $court)
                <x-court-card :court="$court" photo-first />
            @empty
                <p class="muted">Belum ada lapangan yang tersedia.</p>
            @endforelse
        </div>
        <div class="pager">{{ $courts->links() }}</div>
    </section>
</x-layouts.site>
