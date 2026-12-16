<?php

namespace App\Services;

use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\Log;
use Midtrans\ApiRequestor;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransGateway
{
    public function token(Payment $payment): string
    {
        $deadline = $payment->booking->expires_at->timezone('Asia/Jakarta');
        $minutes = max(5, (int) ceil($payment->created_at->diffInSeconds($deadline) / 60));
        $start = $deadline->subMinutes($minutes);

        return $this->request(fn () => Snap::getSnapToken([
            'transaction_details' => ['order_id' => $payment->reference, 'gross_amount' => $payment->amount],
            'credit_card' => ['secure' => true],
            'expiry' => ['start_time' => $start->format('Y-m-d H:i:s O'), 'unit' => 'minute', 'duration' => $minutes],
            'callbacks' => ['finish' => route('checkout', $payment->booking_id)],
        ]));
    }

    public function status(string $reference): ?object
    {
        return $this->request(function () use ($reference) {
            try {
                return Transaction::status($reference);
            } catch (Exception $exception) {
                if ((int) $exception->getCode() === 404) {
                    return null;
                }

                throw $exception;
            }
        });
    }

    public function cancel(Payment $payment, bool $hasTransaction): void
    {
        $this->request(function () use ($payment, $hasTransaction) {
            if ($hasTransaction) {
                return Transaction::cancel($payment->reference);
            }

            $result = ApiRequestor::post(
                Config::SNAP_SANDBOX_BASE_URL.'/transactions/'.rawurlencode($payment->snap_token).'/cancel',
                Config::$serverKey,
                [],
            );
            if (! isset($result->canceled_at)) {
                throw new Exception('Midtrans did not confirm Snap session cancellation.');
            }

            return $result;
        });
    }

    private function request(callable $operation): mixed
    {
        $key = config('midtrans.server_key');
        abort_unless(is_string($key) && str_starts_with($key, 'SB-Mid-server-'), 503, 'Server Key Sandbox Midtrans belum dikonfigurasi.');
        Config::$isProduction = false;
        Config::$serverKey = $key;
        Config::$curlOptions = [
            CURLOPT_HTTPHEADER => [],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
        ];

        try {
            return $operation();
        } catch (Exception $exception) {
            Log::warning('Permintaan ke Midtrans Sandbox gagal.', ['code' => $exception->getCode()]);
            abort(503, 'Midtrans Sandbox sedang tidak dapat diakses. Coba lagi.');
        }
    }
}
