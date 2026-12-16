<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\MabarSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MabarController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        Gate::authorize('view', $booking);
        $data = $request->validate(['guest_limit' => ['required', 'integer', 'between:1,30']]);

        DB::transaction(function () use ($booking, $data) {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);
            abort_unless(Booking::upcomingForMabar()->whereKey($locked->id)->exists(), 409, 'Mabar hanya dapat dibuka untuk booking terkonfirmasi yang belum dimulai.');
            abort_if($locked->mabarSession()->exists(), 409, 'Sesi mabar untuk booking ini sudah dibuka.');
            $locked->mabarSession()->create($data);
        }, 3);

        return redirect()->route('mabar')->with('message', 'Sesi mabar berhasil dibuka.');
    }

    public function cancel(MabarSession $session)
    {
        DB::transaction(function () use ($session) {
            $booking = Booking::lockForUpdate()->findOrFail($session->booking_id);
            Gate::authorize('view', $booking);
            $locked = MabarSession::lockForUpdate()->findOrFail($session->id);

            abort_unless(Booking::upcomingForMabar()->whereKey($booking->id)->exists(), 409, 'Sesi mabar hanya bisa dibatalkan sebelum jadwal dimulai.');
            $locked->delete();
        }, 3);

        return redirect()->route('mabar')->with('message', 'Sesi mabar dibatalkan. Booking lapangan tetap aktif.');
    }

    public function leave(Request $request, MabarSession $session)
    {
        DB::transaction(function () use ($request, $session) {
            $booking = Booking::lockForUpdate()->findOrFail($session->booking_id);
            $locked = MabarSession::lockForUpdate()->findOrFail($session->id);
            abort_unless(Booking::upcomingForMabar()->whereKey($booking->id)->exists(), 409, 'Keikutsertaan hanya bisa dibatalkan sebelum jadwal dimulai.');
            $locked->participants()->detach($request->user()->id);
        }, 3);

        return redirect()->route('mabar')->with('message', 'Keikutsertaan mabar dibatalkan.');
    }

    public function join(Request $request, MabarSession $session)
    {
        $user = $request->user();

        DB::transaction(function () use ($session, $user) {
            $booking = Booking::lockForUpdate()->findOrFail($session->booking_id);
            $locked = MabarSession::lockForUpdate()->findOrFail($session->id);
            abort_if($booking->user_id === $user->id, 409, 'Kamu adalah penyelenggara sesi ini.');
            abort_unless(Booking::upcomingForMabar()->whereKey($booking->id)->exists(), 409, 'Sesi mabar sudah tidak tersedia.');

            if ($locked->participants()->whereKey($user->id)->exists()) {
                return;
            }

            abort_if($locked->participants()->count() >= $locked->guest_limit, 409, 'Kuota sesi mabar sudah penuh.');
            $locked->participants()->attach($user->id);
        }, 3);

        return redirect()->route('mabar')->with('message', 'Kamu sudah bergabung ke sesi mabar.');
    }
}
