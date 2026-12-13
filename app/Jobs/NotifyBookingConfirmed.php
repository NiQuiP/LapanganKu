<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Models\BookingNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyBookingConfirmed implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $bookingId) {}

    public function handle(): void
    {
        $booking = Booking::findOrFail($this->bookingId);
        BookingNotification::firstOrCreate(
            ['event_key' => 'booking-confirmed:'.$booking->id],
            ['user_id' => $booking->user_id, 'message' => "Pembayaran {$booking->booking_code} berhasil. E-ticket sudah tersedia."],
        );
    }
}
