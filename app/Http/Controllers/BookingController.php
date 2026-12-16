<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReserveSlots;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request)
    {
        $filter = $request->validate(['status' => ['nullable', 'in:PENDING,CONFIRMED,COMPLETED,EXPIRED,CANCELLED']]);
        $query = Booking::whereBelongsTo($request->user());
        (clone $query)->where('status', 'PENDING')->where('expires_at', '<=', $this->bookings->clock())
            ->eachById(fn (Booking $booking) => $this->bookings->expire($booking->id));
        $history = $query->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with('items.slot.court.images')->latest()->paginate(12)->withQueryString();

        return $request->is('api/*') ? response()->json($history) : view('bookings.index', ['bookings' => $history]);
    }

    public function store(ReserveSlots $request)
    {
        $booking = $this->bookings->reserve($request->user(), $request->validated('slotIds'), $request->validated('idempotencyKey'));

        return $request->is('api/*') ? response()->json($booking, $booking->wasRecentlyCreated ? 201 : 200) : redirect()->route('checkout', $booking);
    }

    public function show(Request $request, Booking $booking)
    {
        Gate::authorize('view', $booking);
        $this->bookings->expire($booking->id);
        $booking->refresh()->load(['items.slot.court', 'payments', 'review']);

        if ($request->is('api/*')) {
            return response()->json($booking);
        }

        $booking->loadMissing('mabarSession');
        $canOpenMabar = Booking::upcomingForMabar()->whereKey($booking->id)->exists();

        return view('bookings.show', compact('booking', 'canOpenMabar'));
    }

    public function checkout(Booking $booking)
    {
        Gate::authorize('view', $booking);
        $this->bookings->expire($booking->id);
        $booking->refresh();
        if ($booking->status !== 'PENDING') {
            return redirect()->route('booking.show', $booking);
        }
        $booking->load('items.slot.court');
        $attempt = $booking->payments()->where(fn ($query) => $query->where('status', 'PENDING')
            ->orWhere(fn ($snap) => $snap->where('provider', 'midtrans')->where('status', 'FAILED')))->first();

        $legacyPaymentPending = $attempt?->requiresLegacyReconciliation() ?? false;
        if ($attempt?->provider === 'manual') {
            $attempt = null;
        }

        return view('bookings.checkout', compact('booking', 'attempt', 'legacyPaymentPending'));
    }

    public function payment(Request $request, Booking $booking)
    {
        Gate::authorize('view', $booking);
        $mode = config('booking.payment_mode');
        if ($mode === 'midtrans') {
            return response()->json(['token' => $this->bookings->snapToken($booking)])->header('Cache-Control', 'no-store');
        }
        $this->allowMock();
        $data = $request->validate(['method' => ['required', 'in:QRIS,VA,EWALLET,TRANSFER']]);
        $payment = $this->bookings->attempt($booking, $data['method']);

        return $request->is('api/*') ? response()->json($payment, $payment->wasRecentlyCreated ? 201 : 200) : redirect()->route('checkout', $booking);
    }

    public function syncPayment(Booking $booking)
    {
        Gate::authorize('view', $booking);
        abort_unless(config('booking.payment_mode') === 'midtrans'
            || $booking->payments()->where('provider', 'midtrans')->exists(), 404);

        $booking = $this->bookings->syncSnap($booking);

        return response()->json([
            'status' => $booking->status,
            'payment_status' => $booking->payments()->where('provider', 'midtrans')->value('status'),
        ]);
    }

    public function simulate(Request $request, Payment $payment)
    {
        $this->allowMock();
        Gate::authorize('view', $payment->booking);
        $data = $request->validate(['success' => ['required', 'boolean']]);
        $booking = $this->bookings->simulate($payment, (bool) $data['success']);
        if ($request->is('api/*')) {
            return response()->json($booking);
        }

        return $booking->status === 'PENDING'
            ? redirect()->route('checkout', $booking)->withErrors(['payment' => 'Pembayaran simulasi gagal. Silakan coba lagi.'])
            : redirect()->route('booking.show', ['booking' => $booking, 'berhasil' => 1]);
    }

    public function cancel(Request $request, Booking $booking)
    {
        Gate::authorize('view', $booking);
        $booking = $this->bookings->cancel($booking);

        return $request->is('api/*') ? response()->json($booking) : redirect()->route('booking.show', ['booking' => $booking, 'berhasil' => 1]);
    }

    private function allowMock(): void
    {
        abort_unless(config('booking.payment_mode') === 'mock' && app()->environment('local', 'testing'), 404);
    }
}
