<x-layouts.site title="Riwayat booking">
    <h1>Riwayat booking</h1><p class="muted lead">Kelola transaksi dan aktivitas olahragamu.</p><x-progress :step="5" />
    <nav class="chips" aria-label="Status booking">
        @foreach(['' => 'Semua', 'PENDING' => 'Menunggu', 'CONFIRMED' => 'Aktif', 'COMPLETED' => 'Selesai', 'EXPIRED' => 'Kedaluwarsa', 'CANCELLED' => 'Dibatalkan'] as $status => $label)
            <a @class(['pill', 'positive' => request('status', '') === $status]) href="{{ route('booking.index', array_filter(['status' => $status])) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <section class="panel booking-history"><h2 class="desktop-copy">Riwayat transaksi</h2>
        @forelse($bookings as $booking)
            @php($court = $booking->items->first()->slot->court)
            <div class="data-row">
                @if($court->images->first())
                    <img class="mobile-history-photo" src="{{ $court->images->first()->image_url }}" alt="">
                @endif
                <span class="history-caption"><strong>{{ $court->name }}</strong><small>{{ $booking->items->min('slot.start_at')->tz('Asia/Jakarta')->locale('id')->isoFormat('D MMMM YYYY') }} · {{ $booking->booking_code }}</small></span>
                <div class="inline-form">
                    <x-status :value="$booking->status" />
                    <a class="button secondary" href="{{ route('booking.show', $booking) }}" aria-label="Detail booking {{ $booking->booking_code }}">Detail</a>
                </div>
            </div>
        @empty <p class="muted">Belum ada booking dengan status ini. <a class="text-link" href="{{ route('courts.index') }}">Cari lapangan</a></p>@endforelse
    </section><div class="pager">{{ $bookings->links() }}</div>
</x-layouts.site>