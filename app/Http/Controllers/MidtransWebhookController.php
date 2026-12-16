<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, BookingService $bookings)
    {
        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:50'],
            'status_code' => ['required', 'digits:3'],
            'gross_amount' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/D', 'max:32'],
            'signature_key' => ['required', 'string', 'size:128'],
        ]);
        $key = config('midtrans.server_key');
        abort_unless(is_string($key) && str_starts_with($key, 'SB-Mid-server-'), 503);
        $signature = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$key);
        abort_unless(hash_equals($signature, $data['signature_key']), 403);

        $payment = Payment::where('provider', 'midtrans')->where('reference', $data['order_id'])->firstOrFail();
        if (in_array($payment->status, ['PENDING', 'FAILED'], true)) {
            $bookings->syncSnap($payment->booking, requireTransaction: true);
        }

        return response()->noContent();
    }
}
