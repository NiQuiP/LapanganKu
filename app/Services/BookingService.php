<?php

namespace App\Services;

use App\Jobs\NotifyBookingConfirmed;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class BookingService
{
    public function __construct(private MidtransGateway $midtrans) {}

    public function clock(): CarbonImmutable
    {
        return CarbonImmutable::parse(DB::selectOne('SELECT CURRENT_TIMESTAMP AS clock')->clock, 'UTC');
    }

    public function reserve(User $user, array $ids, string $key): Booking
    {
        $expiredHolds = TimeSlot::whereIn('id', $ids)->where('status', 'HELD')
            ->where('hold_expires_at', '<=', $this->clock())->distinct()->pluck('held_by_booking_id');
        foreach ($expiredHolds as $bookingId) {
            $this->expire($bookingId);
        }

        return DB::transaction(function () use ($user, $ids, $key) {
            $customer = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($customer->is_active && $customer->role === 'CUSTOMER', 403);
            $existing = Booking::whereBelongsTo($customer)->where('idempotency_key', $key)->first();
            if ($existing) {
                abort_unless($existing->items()->pluck('slot_id')->sort()->values()->all() === collect($ids)->sort()->values()->all(), 409, 'Kunci pemesanan sudah dipakai untuk jadwal lain.');

                return $existing;
            }

            $slots = TimeSlot::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->sortBy('start_at')->values();
            abort_unless($slots->count() === count($ids), 422, 'Jadwal tidak valid.');
            $court = Court::query()->lockForUpdate()->findOrFail($slots->first()->court_id);
            $venue = Venue::query()->lockForUpdate()->findOrFail($court->venue_id);
            abort_unless($court->is_active && $venue->status === 'APPROVED', 409, 'Lapangan tidak tersedia.');
            $now = $this->clock();
            foreach ($slots as $index => $slot) {
                abort_unless($slot->court_id === $court->id && ($index === 0 || $slot->start_at->equalTo($slots[$index - 1]->end_at)), 422, 'Pilih jam berurutan pada satu lapangan.');
                abort_unless($slot->status === 'AVAILABLE' && $slot->start_at->greaterThan($now), 409, 'Slot tidak tersedia. Muat ulang jadwal untuk memilih jam lain.');
            }

            $expires = $now->addMinutes(config('booking.hold_minutes'))->min($slots->first()->start_at);
            $booking = Booking::create([
                'user_id' => $customer->id, 'booking_code' => 'LK-'.Str::upper(Str::random(12)),
                'status' => 'PENDING', 'total_price' => $slots->sum('price'), 'expires_at' => $expires, 'idempotency_key' => $key,
            ]);
            foreach ($slots as $slot) {
                $booking->items()->create(['slot_id' => $slot->id, 'price' => $slot->price]);
                $slot->update(['status' => 'HELD', 'held_by_booking_id' => $booking->id, 'hold_expires_at' => $expires]);
            }

            return $booking;
        }, 3);
    }

    public function attempt(Booking $booking, string $method, string $provider = 'mock'): Payment
    {
        $this->expire($booking->id);

        return DB::transaction(function () use ($booking, $method, $provider) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless($this->payable($locked), 409, 'Pesanan tidak dapat dibayar.');
            $existing = $this->activeSnap($locked) ?? $locked->payments()->where('status', 'PENDING')->first();
            if ($existing && $existing->provider === $provider && $existing->method === $method) {
                return $existing;
            }
            abort_if(in_array($existing?->provider, ['manual', 'midtrans'], true), 409, 'Metode sudah dipilih untuk pembayaran ini.');
            $existing?->update(['status' => 'EXPIRED']);

            return $locked->payments()->create([
                'amount' => $locked->total_price, 'method' => $method, 'provider' => $provider,
                'reference' => match ($provider) {
                    'manual' => 'MAN-', 'midtrans' => 'LK-SB-', default => 'SIM-',
                }.Str::uuid(), 'status' => 'PENDING',
            ]);
        }, 3);
    }

    public function snapToken(Booking $booking): string
    {
        abort_unless($booking->expires_at->greaterThan($this->clock()->addSeconds(30)), 409, 'Waktu untuk membuka Snap sudah habis.');
        $payment = $this->attempt($booking, 'SNAP', 'midtrans');

        return DB::transaction(function () use ($payment) {
            $booking = Booking::lockForUpdate()->findOrFail($payment->booking_id);
            $attempt = Payment::lockForUpdate()->findOrFail($payment->id);
            abort_unless($this->payable($booking) && in_array($attempt->status, ['PENDING', 'FAILED'], true), 409, 'Pembayaran sudah tidak berlaku.');
            if (! $attempt->snap_token) {
                abort_unless($booking->expires_at->greaterThan($this->clock()->addSeconds(30)), 409, 'Waktu untuk membuka Snap sudah habis.');
                $attempt->update(['snap_token' => $this->midtrans->token($attempt)]);
            }

            return $attempt->snap_token;
        });
    }

    public function syncSnap(Booking $booking, bool $requireTransaction = false): Booking
    {
        return DB::transaction(function () use ($booking, $requireTransaction) {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);
            $payment = $this->activeSnap($locked);
            if ($locked->status === 'PENDING' && $payment) {
                $this->reconcileSnap($locked, $payment, $requireTransaction);
            }

            return $locked;
        });
    }

    private function activeSnap(Booking $booking): ?Payment
    {
        return $booking->payments()->where('provider', 'midtrans')->whereIn('status', ['PENDING', 'FAILED'])->first();
    }

    private function reconcileSnap(Booking $booking, Payment $payment, bool $requireTransaction = false): bool
    {
        $remote = $this->midtrans->status($payment->reference);
        if ($remote === null) {
            abort_if($requireTransaction, 503, 'Transaksi belum tersedia di Midtrans.');
            // Allow for a delay between the last payment attempt and its availability in the status API.
            if ($this->snapWindowEnded($booking)) {
                $this->closeSnap($booking, $payment, $payment->status === 'FAILED' ? 'FAILED' : 'EXPIRED');
            }

            return false;
        }

        $amount = (string) ($remote->gross_amount ?? '');
        abort_unless(($remote->order_id ?? null) === $payment->reference
            && ($remote->currency ?? 'IDR') === 'IDR'
            && preg_match('/^'.preg_quote((string) $payment->amount, '/').'(?:\.0{1,2})?$/D', $amount)
            && $payment->amount === $booking->total_price, 503, 'Data transaksi Midtrans tidak sesuai.');

        $status = match ($remote->transaction_status ?? null) {
            'settlement' => 'PAID',
            'capture' => match ($remote->fraud_status ?? null) {
                'accept' => 'PAID', 'deny' => 'FAILED', default => 'PENDING',
            },
            'deny', 'failure' => 'FAILED',
            'expire' => 'EXPIRED',
            'cancel' => 'CANCELLED',
            default => 'PENDING',
        };

        if ($status === 'PAID') {
            $this->confirm($booking, $payment);
        } elseif (in_array($status, ['CANCELLED', 'EXPIRED'], true) || ($status === 'FAILED' && $this->snapWindowEnded($booking))) {
            $this->closeSnap($booking, $payment, $status);
        } else {
            // Snap can retry a denied attempt under the same order ID.
            $payment->update(['status' => $status]);
        }

        return true;
    }

    private function snapWindowEnded(Booking $booking): bool
    {
        return $booking->expires_at->addSeconds(90)->lessThanOrEqualTo($this->clock());
    }

    private function closeSnap(Booking $booking, Payment $payment, string $status): void
    {
        $payment->update(['status' => $status]);
        $this->releaseHold($booking, $status === 'EXPIRED' ? 'EXPIRED' : 'CANCELLED');
    }

    public function simulate(Payment $payment, bool $success): Booking
    {
        $this->expire($payment->booking_id);

        return DB::transaction(function () use ($payment, $success) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            $attempt = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($attempt->status === 'PAID') {
                return $booking;
            }

            $now = $this->clock();
            abort_unless($this->payable($booking, $now) && $attempt->status === 'PENDING', 409, 'Pembayaran sudah tidak berlaku.');
            abort_unless($attempt->provider === 'mock' && $attempt->amount === $booking->total_price, 409, 'Data pembayaran tidak sesuai.');
            if (! $success) {
                $attempt->update(['status' => 'FAILED']);

                return $booking;
            }

            return $this->confirm($booking, $attempt);
        }, 3);
    }

    public function verifyManual(Payment $payment, User $admin, string $reference): void
    {
        abort_unless($admin->role === 'ADMIN' && $admin->is_active, 403);

        DB::transaction(function () use ($payment, $admin, $reference) {
            $booking = Booking::lockForUpdate()->findOrFail($payment->booking_id);
            $attempt = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($attempt->status === 'PAID') {
                abort_unless($attempt->verified_reference === $reference, 409, 'Pembayaran sudah diverifikasi.');

                return;
            }

            abort_unless($attempt->provider === 'manual' && $attempt->status === 'PENDING' && $attempt->payment_details
                && $attempt->payer_reference && $attempt->amount === $booking->total_price && $this->payable($booking), 409, 'Pembayaran belum siap diverifikasi atau telah kedaluwarsa.');
            $attempt->update(['verified_reference' => $reference]);
            $this->confirm($booking, $attempt);
            AuditLog::create(['user_id' => $admin->id, 'action' => 'PAYMENT_VERIFIED', 'subject_id' => $attempt->id, 'context' => ['booking_id' => $booking->id]]);
        }, 3);
    }

    private function confirm(Booking $booking, Payment $attempt): Booking
    {
        $ids = $booking->items()->pluck('slot_id');
        $slots = TimeSlot::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        $now = $this->clock();
        $snap = $attempt->provider === 'midtrans';
        abort_unless($snap ? $booking->status === 'PENDING' : $this->payable($booking, $now), 409, 'Pembayaran sudah tidak berlaku.');
        abort_unless($slots->count() === $ids->count() && $slots->every(
            fn (TimeSlot $slot) => $slot->held_by_booking_id === $booking->id
                && $slot->status === 'HELD' && ($snap || $slot->hold_expires_at?->greaterThan($now))
        ), 409, 'Jadwal sudah tidak ditahan.');
        TimeSlot::whereIn('id', $ids)->update(['status' => 'BOOKED', 'hold_expires_at' => null]);
        $attempt->update(['status' => 'PAID', 'paid_at' => $now]);
        $booking->update(['status' => 'CONFIRMED']);
        NotifyBookingConfirmed::dispatch($booking->id)->beforeCommit();

        return $booking;
    }

    public function expire(string $id): void
    {
        try {
            $this->release($id, 'EXPIRED');
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 503) {
                throw $exception;
            }
            // Keep the hold when Midtrans cannot confirm that it is safe to release.
            report($exception);
        }
    }

    public function cancel(Booking $booking): Booking
    {
        $this->expire($booking->id);

        return $this->release($booking->id, 'CANCELLED');
    }

    private function payable(Booking $booking, ?CarbonImmutable $now = null): bool
    {
        return $booking->status === 'PENDING' && $booking->expires_at->greaterThan($now ?? $this->clock());
    }

    private function release(string $id, string $status): Booking
    {
        return DB::transaction(function () use ($id, $status) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($id);
            if ($status === 'EXPIRED' && ($booking->status !== 'PENDING' || $this->payable($booking))) {
                return $booking;
            }
            if ($status === 'CANCELLED') {
                abort_if($booking->payments()->where('provider', 'manual')->where('status', 'PENDING')->whereNotNull('payer_reference')->exists(), 409, 'Pembayaran sedang diperiksa admin.');
                abort_unless($this->payable($booking), 409, 'Pesanan hanya dapat dibatalkan sebelum masa pembayaran berakhir.');
            }

            if ($payment = $this->activeSnap($booking)) {
                $hasTransaction = $this->reconcileSnap($booking, $payment);
                if ($status === 'CANCELLED' && $booking->status === 'PENDING') {
                    $hasTransaction = $hasTransaction && $payment->status !== 'FAILED';
                    if ($hasTransaction || $payment->snap_token) {
                        $this->midtrans->cancel($payment, $hasTransaction);
                        $stillHasTransaction = $this->reconcileSnap($booking, $payment);
                        if (! $hasTransaction && (! $stillHasTransaction || $payment->status === 'FAILED') && $booking->status === 'PENDING') {
                            $this->closeSnap($booking, $payment, 'CANCELLED');
                        }
                    }
                    abort_if($booking->status === 'PENDING', 409, 'Pembatalan belum dikonfirmasi Midtrans. Periksa status pembayaran.');
                }

                return $booking;
            }

            $booking->payments()->where('status', 'PENDING')->update(['status' => 'EXPIRED']);
            $this->releaseHold($booking, $status);

            return $booking;
        }, 3);
    }

    private function releaseHold(Booking $booking, string $status): void
    {
        $held = TimeSlot::where('held_by_booking_id', $booking->id)->where('status', 'HELD');
        $ids = (clone $held)->orderBy('id')->lockForUpdate()->pluck('id');
        $held->whereIn('id', $ids)->update(['status' => 'AVAILABLE', 'held_by_booking_id' => null, 'hold_expires_at' => null]);
        $booking->update(['status' => $status]);
    }

    public function sweep(): void
    {
        $now = $this->clock();
        Booking::where('status', 'PENDING')->where('expires_at', '<=', $now)->eachById(fn (Booking $booking) => $this->expire($booking->id));
        Booking::where('status', 'CONFIRMED')
            ->whereDoesntHave('items.slot', fn ($query) => $query->where('end_at', '>', $now))
            ->update(['status' => 'COMPLETED']);
    }
}
