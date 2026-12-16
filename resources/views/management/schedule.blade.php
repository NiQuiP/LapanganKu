<x-layouts.dashboard title="Kelola jadwal lapangan" subtitle="Atur slot booking, jam operasional, dan ketersediaan.">
    @if($courts->isEmpty())
        <p class="panel spaced">Belum ada lapangan. <a class="text-link" href="{{ route('owner.venues') }}">Kelola venue</a></p>
    @else
        <form class="panel inline-form spaced" method="get">
            <label>Lapangan <select name="court">@foreach($courts as $court)<option value="{{ $court->id }}" @selected($courtId === $court->id)>{{ $court->name }}</option>@endforeach</select></label>
            <label>Tanggal <input name="date" type="date" value="{{ $date }}" required></label><button class="button">Lihat jadwal</button>
        </form>
        <section class="panel spaced">
            <h2>Kalender ketersediaan</h2>
            <div class="slot-admin">
                @forelse($items as $slot)
                    <article>
                        <strong>{{ $slot->start_at->tz('Asia/Jakarta')->format('H:i') }} WIB</strong><x-status :value="$slot->status" />
                        @if((in_array($slot->status, ['AVAILABLE','BLOCKED'], true) || $slot->hasExpiredHold()) && $slot->start_at->isFuture())
                            <form method="post" action="{{ route('owner.slots.update', $slot) }}" class="stack">
                                @csrf @method('PATCH')
                                <label>Tarif <input type="number" min="0" max="100000000" name="price" value="{{ $slot->price }}" required></label>
                                <label>Status <select name="status"><option value="AVAILABLE">Tersedia</option><option value="BLOCKED" @selected($slot->status === 'BLOCKED')>Diblokir</option></select></label>
                                <button class="button secondary">Simpan slot</button>
                            </form>
                        @else <p><x-idr :amount="$slot->price" /></p>@endif
                        @if($slot->isRemovable() && !$slot->booking_items_exists)
                            <form method="post" action="{{ route('owner.slots.delete', $slot) }}" onsubmit="return confirm('Hapus slot ini?')">
                                @csrf @method('DELETE')
                                <button class="button secondary wide">Hapus slot</button>
                            </form>
                        @endif
                    </article>
                @empty <p class="muted">Belum ada jadwal pada tanggal ini.</p>@endforelse
            </div>
            <div class="pager">{{ $items->links() }}</div>
        </section>
        <section class="panel spaced"><h2>Tambah rentang slot</h2>
            <form class="inline-form spaced" method="post" action="{{ route('owner.slots.store') }}">
                @csrf<input type="hidden" name="court_id" value="{{ $courtId }}"><input type="hidden" name="date" value="{{ $date }}">
                <label>Dari jam <input name="from" type="number" min="0" max="23" value="9" required></label>
                <label>Jam terakhir <input name="to" type="number" min="0" max="23" value="21" required></label>
                <label>Tarif (opsional) <input name="price" type="number" min="0" max="100000000"></label>
                <button class="button">Tambah slot</button>
            </form>
        </section>
    @endif
</x-layouts.dashboard>