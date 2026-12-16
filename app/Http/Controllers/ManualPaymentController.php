<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManualPaymentController extends Controller
{
    public function instructions(Request $request, Payment $payment): JsonResponse|RedirectResponse
    {
        if ($payment->method === 'QRIS') {
            $request->validate([
                'qris_image' => ['bail', 'required', 'image', 'mimetypes:image/png,image/jpeg,image/webp', 'max:1024'],
            ]);
            $image = $request->file('qris_image');
            $contents = $image->get();
            $data = [
                'payment_details' => 'Foto QRIS tersedia.',
                'qris_image' => 'data:'.$image->getMimeType().';base64,'.base64_encode($contents),
                'instruction_digest' => hash('sha256', $contents),
            ];
        } else {
            $data = $request->validate(['payment_details' => ['required', 'string', 'max:600']]);
        }

        try {
            $this->updatePending($payment, function (Payment $pending) use ($request, $data) {
                abort_if($pending->payment_details !== null, 409, 'Instruksi yang sudah dikirim tidak dapat diganti.');
                $pending->update($data);
                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'PAYMENT_INSTRUCTIONS_SET',
                    'subject_id' => $pending->id,
                    'context' => [
                        'method' => $pending->method,
                        'instruction_digest' => $pending->instruction_digest,
                    ],
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['qris_image' => 'Foto QRIS ini sudah digunakan pada transaksi lain.']);
        }

        return $request->is('api/*')
            ? response()->json($payment->refresh()->makeVisible(['instruction_digest', 'qris_image']))
            : back()->with('message', 'Instruksi pembayaran tersimpan.');
    }

    public function report(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('view', $payment->booking);

        $data = $request->validate([
            'payer_reference' => ['required', 'string', 'min:4', 'max:120'],
        ]);

        $this->updatePending($payment, function (Payment $pending) use ($data) {
            abort_unless($pending->payment_details !== null, 409, 'Instruksi pembayaran belum tersedia.');
            $pending->update($data);
        });

        return redirect()->route('checkout', $payment->booking_id)->with('message', 'Referensi dikirim untuk diperiksa admin.');
    }

    public function verify(Request $request, Payment $payment, BookingService $bookings): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'verified_reference' => ['required', 'string', 'min:4', 'max:120', Rule::unique('payments')->ignore($payment)],
        ]);

        try {
            $bookings->verifyManual($payment, $request->user(), $data['verified_reference']);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['verified_reference' => 'Referensi mutasi ini sudah dipakai.']);
        }

        return $request->is('api/*')
            ? response()->json($payment->refresh()->makeVisible('verified_reference'))
            : back()->with('message', 'Pembayaran dan booking berhasil dikonfirmasi.');
    }

    private function updatePending(Payment $payment, callable $update): void
    {
        DB::transaction(function () use ($payment, $update) {
            $booking = Booking::lockForUpdate()->findOrFail($payment->booking_id);
            $pending = Payment::lockForUpdate()->findOrFail($payment->id);
            abort_unless($pending->provider === 'manual' && $pending->status === 'PENDING' && $booking->status === 'PENDING'
                && $booking->expires_at->isFuture(), 409, 'Pembayaran sudah tidak aktif.');
            $update($pending);
        }, 3);
    }
}
