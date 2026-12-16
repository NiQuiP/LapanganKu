@php
    $confirmed = in_array($booking->status, ['CONFIRMED', 'COMPLETED'], true);
    $showSuccess = $confirmed && request()->boolean('berhasil');
@endphp
<x-layouts.site :title="$confirmed ? 'E-ticket LapanganKu' : 'Status booking'">
    @if($showSuccess)
        <div class="mobile-success">
            <h1>Booking berhasil!</h1>
            <p class="muted lead">Jadwal kamu sudah dikonfirmasi.</p>
            <x-progress :step="5" />
            <div class="panel">
                <span class="success-icon"><i data-lucide="check" aria-hidden="true"></i></span>
                <h2>Pemesanan berhasil</h2>
                <p class="muted">{{ $booking->booking_code }}</p>
            </div>
            <a class="button wide" href="{{ route('booking.show', $booking) }}">Lihat E-ticket</a>
        </div>
    @endif
    <div @class(['ticket-screen', 'desktop-copy' => $showSuccess])>
    <h1>{{ $confirmed ? 'E-ticket LapanganKu' : 'Status booking' }}</h1>
    <p class="muted lead">{{ $confirmed ? 'Tunjukkan tiket digital ini saat tiba di venue.' : 'Pantau status pesanan dan lihat detail jadwal.' }}</p>
    <x-progress :step="$confirmed ? 5 : 3" />
    <div class="split ticket-layout">
        <section @class(['panel stack', 'confirmed-ticket' => $confirmed])>
            <div class="inline-form ticket-status"><h2>{{ $confirmed ? 'Tiket digital siap digunakan' : 'Detail pesanan' }}</h2><x-status :value="$booking->status" /></div>
            @if($confirmed)
                <div class="ticket"><i data-lucide="ticket" aria-hidden="true"></i><strong>{{ $booking->booking_code }}</strong></div>
                <p class="mobile-copy ticket-instructions">Tunjukkan kode booking saat tiba di venue.</p>
            @else
                <p>Kode booking <strong>{{ $booking->booking_code }}</strong></p>
            @endif
            <x-booking-details :booking="$booking" />
            @if($payment = $booking->payments->firstWhere('provider', 'midtrans'))
                <div class="inline-form"><span>Pembayaran Sandbox</span><x-status :value="$payment->status" /></div>
            @endif
            <div class="inline-form">
                @if($booking->status === 'PENDING')<a class="button" href="{{ route('checkout', $booking) }}">Lanjut ke pembayaran</a>@endif
                @if($confirmed)<button class="button secondary" type="button" data-print>Cetak tiket</button>@endif
                <a class="text-link" href="{{ route('booking.index') }}">Kembali ke riwayat</a>
            </div>
            @if($booking->status === 'COMPLETED')
                @if($booking->review)
                    <p>Ulasan: {{ $booking->review->rating }}/5 · {{ $booking->review->comment }}</p>
                @else
                    <form class="stack" method="post" action="{{ route('booking.review', $booking) }}">
                        @csrf<h3>Beri ulasan</h3>
                        <label>Rating <select name="rating" required>@foreach(range(5, 1) as $rating)<option>{{ $rating }}</option>@endforeach</select></label>
                        <label>Komentar <textarea name="comment" maxlength="1000" required>{{ old('comment') }}</textarea></label>
                        <button class="button">Kirim ulasan</button>
                    </form>
                @endif
            @endif
        </section>
        <x-summary :amount="$booking->total_price" />
    </div>
    </div>
    @if($canOpenMabar)
        <section class="panel spaced">
            <h2>Mabar</h2>
            @if($booking->mabarSession)
                <a class="text-link" href="{{ route('mabar') }}">Lihat sesi di Open Mabar</a>
            @else
                <form class="inline-form" method="post" action="{{ route('mabar.store', $booking) }}">
                    @csrf
                    <label>Kuota pemain tambahan
                        <input type="number" name="guest_limit" min="1" max="30" value="{{ old('guest_limit') }}" required>
                    </label>
                    <button class="button">Buka sesi mabar</button>
                </form>
            @endif
        </section>
    @endif
</x-layouts.site>
