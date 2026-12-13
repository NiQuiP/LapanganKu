<x-layouts.site :title="$attempt ? 'Menunggu pembayaran' : 'Ringkasan pemesanan'">
    <h1>{{ $attempt ? 'Menunggu pembayaran' : 'Ringkasan pemesanan' }}</h1>
    <p class="muted lead">{{ $attempt ? 'Selesaikan transaksi sebelum batas waktu habis.' : 'Pastikan detail booking sudah sesuai sebelum melanjutkan.' }}</p>
    <x-progress :step="$attempt ? 4 : 3" />
    <div class="split">
        <section class="panel stack">
            <h2>Detail pesanan</h2>
            <x-booking-details :booking="$booking" />
            <p class="notice" @if($attempt) data-booking-status="{{ url('/api/bookings/'.$booking->id) }}" data-ticket="{{ route('booking.show', $booking) }}" @endif>Batas pembayaran <strong data-expiry="{{ $booking->expires_at->timestamp }}">{{ $booking->expires_at->tz('Asia/Jakarta')->format('H:i:s') }} WIB</strong></p>
            @if(config('booking.payment_mode') === 'mock' && (app()->environment('local', 'testing') || config('booking.demo_payments')))
                <p class="muted">Mode simulasi. Tidak ada uang yang ditagihkan.</p>
                @if($attempt)
                    <p>Referensi <strong>{{ $attempt->reference }}</strong></p>
                    <form class="inline-form" method="post" action="{{ route('payment.simulate', $attempt) }}">
                        @csrf<button class="button" name="success" value="1">Simulasikan berhasil</button><button class="button secondary" name="success" value="0">Simulasikan gagal</button>
                    </form>
                @else
                    <form method="post" action="{{ route('checkout.pay', $booking) }}" class="stack">
                        @csrf
                        <fieldset><legend>Pilih metode pembayaran</legend>
                            @foreach(['QRIS' => 'QRIS', 'VA' => 'Virtual Account', 'EWALLET' => 'E-wallet', 'TRANSFER' => 'Transfer Bank'] as $method => $label)
                                <label class="payment-option"><input name="method" type="radio" value="{{ $method }}" required> {{ $label }}</label>
                            @endforeach
                        </fieldset>
                        <button class="button wide">Lanjutkan pembayaran</button>
                    </form>
                @endif
            @else
                <p class="notice">Pembayaran belum tersedia pada lingkungan ini.</p>
            @endif
            <form method="post" action="{{ route('booking.cancel', $booking) }}">@csrf<button class="button secondary">Batalkan booking</button></form>
        </section>
        <x-summary :amount="$booking->total_price" />
    </div>
</x-layouts.site>