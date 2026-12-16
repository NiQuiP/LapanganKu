<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Court;
use App\Models\Favorite;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    private const PRIVACY_OPTIONS = [
        'profile_visibility' => 'Visibilitas profil',
        'personalization' => 'Personalisasi pengalaman',
        'account_activity_history' => 'Riwayat aktivitas akun',
        'data_usage_consent' => 'Persetujuan penggunaan data',
    ];

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ]);
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate(true);

        return redirect()->route('profile.security')->with('message', 'Password berhasil diubah.');
    }

    public function privacy(Request $request)
    {
        return view('account.privacy', [
            'options' => self::PRIVACY_OPTIONS,
            'preferences' => $request->user()->privacy_preferences ?? [],
        ]);
    }

    public function updatePrivacy(Request $request)
    {
        $data = $request->validate(array_fill_keys(array_keys(self::PRIVACY_OPTIONS), ['required', 'boolean']));
        $request->user()->forceFill(['privacy_preferences' => array_map(fn ($value) => (bool) $value, $data)])->save();

        return redirect()->route('profile.privacy')->with('message', 'Preferensi berhasil disimpan.');
    }

    public function profile(Request $request)
    {
        return $request->is('api/*') ? response()->json($request->user()) : view('account.profile');
    }

    public function update(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        if ($data['email'] !== $request->user()->email) {
            $request->validate(['current_password' => ['required', 'current_password']]);
        }
        $request->user()->update($data);

        return $request->is('api/*') ? response()->json($request->user()) : back()->with('message', 'Profil berhasil diperbarui.');
    }

    public function favorites(Request $request)
    {
        $items = Favorite::where('user_id', $request->user()->id)
            ->whereHas('court', fn ($q) => $q->where('is_active', true)->whereRelation('venue', 'status', 'APPROVED'))
            ->with('court.venue', 'court.sport', 'court.images')->latest()->paginate(12);

        return $request->is('api/*') ? response()->json($items) : view('account.favorites', compact('items'));
    }

    public function favorite(Request $request)
    {
        $courtId = $request->validate(['courtId' => ['required', 'uuid']])['courtId'];
        $key = ['court_id' => $courtId, 'user_id' => $request->user()->id];
        if ($request->isMethod('DELETE')) {
            Favorite::where($key)->delete();
        } else {
            Court::where('is_active', true)->whereRelation('venue', 'status', 'APPROVED')->findOrFail($courtId);
            Favorite::firstOrCreate($key);
        }

        return $request->is('api/*') ? response()->noContent() : back()->with('message', 'Favorit berhasil diperbarui.');
    }

    public function review(Request $request, Booking $booking)
    {
        Gate::authorize('view', $booking);
        abort_unless($booking->status === 'COMPLETED', 409, 'Ulasan tersedia setelah jadwal selesai.');
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['required', 'string', 'max:1000']]);
        try {
            $review = Review::create(['booking_id' => $booking->id] + $data);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Booking ini sudah diulas.');
        }

        return $request->is('api/*') ? response()->json($review, 201) : back()->with('message', 'Ulasan berhasil dikirim.');
    }

    public function notifications(Request $request)
    {
        $items = BookingNotification::where('user_id', $request->user()->id)->latest()->paginate(12);

        return $request->is('api/*') ? response()->json($items) : view('account.notifications', compact('items'));
    }

    public function read(Request $request, BookingNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        BookingNotification::whereKey($notification->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $request->is('api/*') ? response()->json($notification->refresh()) : back();
    }
}
