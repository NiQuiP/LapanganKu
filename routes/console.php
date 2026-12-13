<?php

use App\Services\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire', function (BookingService $bookings) {
    $bookings->sweep();
})->purpose('Release expired reservations and complete finished rentals');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
