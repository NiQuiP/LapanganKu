@props(['payment'])
<p>Referensi booking <strong>{{ $payment->reference }}</strong></p>
@if($payment->payment_details === null)
    <p class="notice" data-await-instructions>Menunggu admin menyiapkan instruksi pembayaran {{ $payment->method }}.</p>
@else
    @if($payment->method === 'QRIS')
        <figure class="payment-qr">
            @if($payment->qris_image)
                <img src="{{ $payment->qris_image }}" width="224" alt="QRIS pembayaran booking">
            @else
                <canvas data-payment-qr="{{ $payment->payment_details }}" width="224" height="224" role="img" aria-label="QRIS pembayaran booking"></canvas>
                <noscript>Aktifkan JavaScript untuk menampilkan QRIS.</noscript>
            @endif
            <figcaption>Pindai dengan aplikasi pembayaran. Pastikan nominalnya <strong><x-idr :amount="$payment->amount" /></strong>.</figcaption>
        </figure>
    @else
        <p class="payment-instructions">{{ $payment->payment_details }}</p>
    @endif
    @if($payment->payer_reference)
        <p class="notice">Referensi sudah dikirim. Admin akan mencocokkan transfer dengan mutasi rekening.</p>
    @endif
    <form class="stack" method="post" action="{{ route('payment.report', $payment) }}">
        @csrf
        <label>Referensi pembayaran <input name="payer_reference" value="{{ old('payer_reference', $payment->payer_reference) }}" maxlength="120" minlength="4" required></label>
        <button class="button wide" type="submit">{{ $payment->payer_reference ? 'Perbarui referensi' : 'Laporkan pembayaran' }}</button>
    </form>
@endif
