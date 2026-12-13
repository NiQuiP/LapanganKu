<x-layouts.site title="Riwayat booking">
    <h1>Riwayat booking</h1><p class="muted lead">Kelola transaksi dan aktivitas olahragamu.</p><x-progress :step="5" />
    <nav class="chips" aria-label="Status booking">
        @foreach(['' => 'Semua', 'PENDING' => 'Menunggu', 'CONFIRMED' => 'Aktif', 'COMPLETED' => 'Selesai', 'EXPIRED' => 'Kedaluwarsa', 'CANCELLED' => 'Dibatalkan'] as $status => $label)
            <a @class(['pill', 'positive' => request('status', '') === $status]) href="{{ route('booking.index', array_filter(['status' => $status])) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <section class="panel"><h2>Riwayat transaksi</h2>
        @forelse($bookings as $booking)
            <a class="data-row" href="{{ route($booking->status === 'PENDING' ? 'checkout' : 'booking.show', $booking) }}">
                <span><strong>{{ $booking->items->first()->slot->court->name }}</strong><small>{{ $booking->items->min('slot.start_at')->tz('Asia/Jakarta')->locale('id')->isoFormat('D MMMM YYYY') }} · {{ $booking->booking_code }}</small></span>
                <x-status :value="$booking->status" />
            </a>
        @empty <p class="muted">Belum ada booking dengan status ini. <a class="text-link" href="{{ route('courts.index') }}">Cari lapangan</a></p>@endforelse
    </section><div class="pager">{{ $bookings->links() }}</div>
</x-layouts.site>