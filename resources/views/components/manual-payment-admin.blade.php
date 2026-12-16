@props(['payment'])
@if($payment->provider === 'manual' && $payment->status === 'PENDING' && $payment->booking->expires_at->isFuture())
    <section class="stack manual-admin">
        @if($payment->payment_details === null)
            <form class="stack" method="post" enctype="multipart/form-data" action="{{ route('admin.payment.instructions', $payment) }}">
                @csrf
                @if($payment->method === 'QRIS')
                    <label>Foto QRIS <input type="file" name="qris_image" accept="image/png,image/jpeg,image/webp" required></label>
                    <small class="muted">Buat QRIS dengan nominal <x-idr :amount="$payment->amount" /> di aplikasi merchant, lalu unggah fotonya (PNG, JPG, atau WebP, maksimal 1 MB).</small>
                @else
                    <label>Instruksi pembayaran <textarea name="payment_details" required maxlength="600"></textarea></label>
                    <small class="muted">Cantumkan penyedia, nomor tujuan, nama penerima, dan nominal. Gunakan nomor VA yang sudah diterbitkan bank untuk metode VA.</small>
                @endif
                <button class="button secondary" type="submit">Kirim instruksi</button>
            </form>
        @elseif($payment->payer_reference)
            <form class="stack" method="post" action="{{ route('admin.payment.verify', $payment) }}">
                @csrf
                <p>Referensi dari pelanggan <strong>{{ $payment->payer_reference }}</strong></p>
                <label>Referensi dari mutasi merchant <input name="verified_reference" required minlength="4" maxlength="120"></label>
                <small class="muted">Cocokkan penerima, nominal <x-idr :amount="$payment->amount" />, dan referensi sebelum menyetujui.</small>
                <button class="button" type="submit">Konfirmasi lunas</button>
            </form>
        @else
            <p class="muted">Instruksi sudah dikirim. Menunggu laporan pelanggan.</p>
        @endif
    </section>
@elseif($payment->provider === 'manual' && $payment->payer_reference && ($payment->status === 'EXPIRED' || ($payment->status === 'PENDING' && ! $payment->booking->expires_at->isFuture())))
    <p class="muted manual-admin">Booking kedaluwarsa. Cocokkan laporan <strong>{{ $payment->payer_reference }}</strong> dengan mutasi dan selesaikan di luar booking ini.</p>
@endif
