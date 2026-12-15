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

class BookingService
{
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
            $existing = $locked->payments()->where('status', 'PENDING')->first();
            if ($existing && $existing->provider === $provider && $existing->method === $method) {
                return $existing;
            }
            abort_if($existing?->provider === 'manual', 409, 'Metode sudah dipilih untuk pembayaran ini.');
            $existing?->update(['status' => 'EXPIRED']);

            return $locked->payments()->create([
                'amount' => $locked->total_price, 'method' => $method, 'provider' => $provider,
                'reference' => ($provider === 'manual' ? 'MAN-' : 'SIM-').Str::uuid(), 'status' => 'PENDING',
            ]);
        }, 3);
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
        abort_unless($this->payable($booking, $now), 409, 'Pembayaran sudah tidak berlaku.');
        abort_unless($slots->count() === $ids->count() && $slots->every(
            fn (TimeSlot $slot) => $slot->held_by_booking_id === $booking->id
                && $slot->status === 'HELD' && $slot->hold_expires_at?->greaterThan($now)
        ), 409, 'Jadwal sudah tidak ditahan.');
        TimeSlot::whereIn('id', $ids)->update(['status' => 'BOOKED', 'hold_expires_at' => null]);
        $attempt->update(['status' => 'PAID', 'paid_at' => $now]);
        $booking->update(['status' => 'CONFIRMED']);
        NotifyBookingConfirmed::dispatch($booking->id)->beforeCommit();

        return $booking;
    }

    public function expire(string $id): void
    {
        $this->release($id, 'EXPIRED');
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

            $booking->payments()->where('status', 'PENDING')->update(['status' => 'EXPIRED']);
            $held = TimeSlot::where('held_by_booking_id', $id)->where('status', 'HELD');
            $ids = (clone $held)->orderBy('id')->lockForUpdate()->pluck('id');
            $held->whereIn('id', $ids)->update(['status' => 'AVAILABLE', 'held_by_booking_id' => null, 'hold_expires_at' => null]);
            $booking->update(['status' => $status]);

            return $booking;
        }, 3);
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
