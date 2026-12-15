<x-layouts.dashboard title="Monitoring transaksi" subtitle="Lacak status pembayaran dari semua venue."><section class="panel spaced">
    <h2>Riwayat transaksi</h2>
    @forelse($items as $payment)<div class="data-row"><span><strong>{{ $payment->booking->booking_code }}</strong><small>{{ $payment->reference }} · {{ $payment->method }}</small></span><span><x-idr :amount="$payment->amount" /></span><x-status :value="$payment->status" /><x-manual-payment-admin :payment="$payment" /></div>
    @empty<p>Belum ada transaksi.</p>@endforelse
</section><div class="pager">{{ $items->links() }}</div></x-layouts.dashboard>