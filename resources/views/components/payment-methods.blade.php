@props(['booking', 'choosingMethod'])
<form method="post" action="{{ route('checkout.pay', $booking) }}" @class(['stack', 'desktop-payment-options' => !$choosingMethod])>
    @csrf
    <fieldset><legend>Pilih metode pembayaran</legend>
        @foreach(['QRIS' => 'QRIS', 'VA' => 'Virtual Account', 'EWALLET' => 'E-wallet', 'TRANSFER' => 'Transfer Bank'] as $method => $label)
            <label class="payment-option"><input name="method" type="radio" value="{{ $method }}" required> {{ $label }}</label>
        @endforeach
    </fieldset>
    <button class="button wide">Lanjutkan pembayaran</button>
</form>