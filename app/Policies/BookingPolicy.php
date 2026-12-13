<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $user->role === 'CUSTOMER' && $user->is_active && $booking->user_id === $user->id;
    }
}
