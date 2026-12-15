<?php

return [
    'hold_minutes' => max(1, (int) env('BOOKING_HOLD_MINUTES', 15)),
    'payment_mode' => env('PAYMENT_MODE', 'manual'),
    'demo_payments' => (bool) env('DEMO_PAYMENTS', false),
];
