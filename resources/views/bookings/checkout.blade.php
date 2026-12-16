@php($choosingMethod = request()->boolean('metode'))
@php($snap = $attempt?->provider === 'midtrans' || (! $attempt && config('booking.payment_mode') === 'midtrans'))
<x-layouts.site :title="$attempt ? 'Menunggu pembayaran' : 'Ringkasan pemesanan'">
    <h1><span class="desktop-copy">{{ $attempt ? 'Menunggu pembayaran' : 'Ringkasan pemesanan' }}</span><span class="mobile-copy">{{ $attempt ? 'Menunggu pembayaran' : ($choosingMethod ? 'Metode pembayaran' : 'Ringkasan booking') }}</span></h1>
    <p class="muted lead">{{ $attempt ? 'Selesaikan transaksi sebelum batas waktu habis.' : 'Pastikan detail booking sudah sesuai sebelum melanjutkan.' }}</p>
    <x-progress :step="$attempt || $choosingMethod ? 4 : 3" />
    <div class="split checkout-layout">
        <section class="panel stack checkout-main">
            <div class="checkout-detail">
                <h2><span class="desktop-copy">Detail pesanan</span><span class="mobile-copy">Detail transaksi</span></h2>
                <x-booking-details :booking="$booking" />
            </div>
            <div class="mobile-total"><span>Total bayar</span><strong><x-idr :amount="$booking->total_price" /></strong></div>
            <p class="notice" @if($attempt || $snap) data-booking-status="{{ url('/api/bookings/'.$booking->id) }}" data-ticket="{{ route('booking.show', $booking) }}" @endif>Batas pembayaran <strong data-expiry="{{ $booking->expires_at->timestamp }}">{{ $booking->expires_at->tz('Asia/Jakarta')->format('H:i:s') }} WIB</strong></p>
            @if($snap)
                <p class="notice">Sandbox – Simulasi Pembayaran</p>
                <form class="stack" data-snap-checkout method="post" action="{{ route('checkout.pay', $booking) }}" data-sync="{{ route('checkout.sync', $booking) }}" data-ticket="{{ route('booking.show', $booking) }}">
                    @csrf
                    <div class="inline-form">
                        @if(config('booking.payment_mode') === 'midtrans' && str_starts_with((string) config('midtrans.client_key'), 'SB-Mid-client-'))
                            <script defer src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
                            <button class="button" type="submit">Bayar dengan Midtrans</button>
                        @else
                            <p class="muted">Pembukaan Snap belum tersedia.</p>
                        @endif
                        <button class="button secondary" type="button" data-snap-sync>Periksa status pembayaran</button>
                    </div>
                    <p class="muted" data-snap-message role="status"></p>
                </form>
            @elseif(config('booking.payment_mode') === 'manual' || $attempt?->provider === 'manual')
                @if($attempt?->provider === 'manual')
                    <x-manual-payment :payment="$attempt" />
                @else
                    @unless($choosingMethod)
                        <a class="button mobile-next-payment" href="{{ route('checkout', ['booking' => $booking, 'metode' => 1]) }}">Lanjut pembayaran</a>
                    @endunless
                    <x-payment-methods :booking="$booking" :choosing-method="$choosingMethod" />
                @endif
            @elseif(config('booking.payment_mode') === 'mock' && app()->environment('local', 'testing'))
                <p class="muted">Mode simulasi. Tidak ada uang yang ditagihkan.</p>
                @if($attempt)
                    <p>Referensi <strong>{{ $attempt->reference }}</strong></p>
                    <form class="inline-form" method="post" action="{{ route('payment.simulate', $attempt) }}">
                        @csrf<button class="button" name="success" value="1">Simulasikan berhasil</button><button class="button secondary" name="success" value="0">Simulasikan gagal</button>
                    </form>
                @else
                    @unless($choosingMethod)
                        <a class="button mobile-next-payment" href="{{ route('checkout', ['booking' => $booking, 'metode' => 1]) }}">Lanjut pembayaran</a>
                    @endunless
                    <x-payment-methods :booking="$booking" :choosing-method="$choosingMethod" />
                @endif
            @else
                <p class="notice">Pembayaran belum tersedia pada lingkungan ini.</p>
            @endif
            @unless($attempt?->provider === 'manual' && $attempt->payer_reference)
            <form method="post" action="{{ route('booking.cancel', $booking) }}">@csrf<button class="button secondary">Batalkan booking</button></form>
            @endunless
        </section>
        <x-summary :amount="$booking->total_price" />
    </div>
</x-layouts.site>
