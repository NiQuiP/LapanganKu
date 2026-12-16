<x-layouts.dashboard title="Booking masuk" subtitle="Pantau pesanan lapangan dari seluruh venue milikmu."><section class="panel spaced">
    <h2>Daftar booking pelanggan</h2>
    @forelse($items as $booking)<div class="data-row"><span><strong>{{ $booking->items->first()?->slot?->court?->name ?? 'Lapangan tidak tersedia' }}</strong><small>{{ $booking->booking_code }} · <x-idr :amount="$booking->total_price" /></small></span><x-status :value="$booking->status" /></div>
    @empty<p>Belum ada reservasi.</p>@endforelse
</section><div class="pager">{{ $items->links() }}</div></x-layouts.dashboard>