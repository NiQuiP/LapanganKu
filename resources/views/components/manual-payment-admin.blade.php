@props(['payment'])
@if($payment->provider === 'manual')
    <p class="muted manual-admin">
        Pembayaran manual lama.
        @if($payment->status === 'EXPIRED' || ($payment->status === 'PENDING' && !$payment->booking->expires_at->isFuture()))
            Booking kedaluwarsa.
        @endif
        @if($payment->payer_reference)
            Referensi pelanggan <strong>{{ $payment->payer_reference }}</strong>.
        @endif
    </p>
@endif
