<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Favorite;
use App\Models\MabarSession;
use App\Models\Payment;
use App\Models\SportType;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    private function publicCourts(): Builder
    {
        return Court::with(['venue', 'sport', 'images'])->where('is_active', true)
            ->whereHas('venue', fn ($query) => $query->where('status', 'APPROVED'));
    }

    public function home()
    {
        return view('courts.home', ['courts' => $this->publicCourts()->orderBy('created_at')->orderBy('name')->limit(3)->get()]);
    }

    public function mabar(Request $request)
    {
        $sessions = MabarSession::whereHas('booking', fn (Builder $query) => $query->upcomingForMabar())
            ->with('booking.items.slot.court.venue')
            ->withCount('participants')
            ->withExists(['participants as joined' => fn (Builder $query) => $query->whereKey($request->user()?->id)])
            ->latest()->paginate(12, pageName: 'sesi')->withQueryString();

        return view('mabar.index', [
            'sessions' => $sessions,
            'courts' => $this->publicCourts()->orderBy('name')->paginate(12)->withQueryString(),
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'city' => ['nullable', 'string', 'max:100'],
            'sport' => ['nullable', 'uuid'], 'price' => ['nullable', 'integer', 'min:0'],
        ]);
        $query = $this->publicCourts();
        if (isset($filters['q'])) {
            $pattern = $this->searchPattern($filters['q']);
            $query->where(fn ($query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('venue', fn ($venue) => $venue->whereRaw("address LIKE ? ESCAPE '!'", [$pattern])));
        }
        if (isset($filters['city'])) {
            $pattern = $this->searchPattern($filters['city']);
            $query->whereHas('venue', fn ($venue) => $venue->whereRaw("address LIKE ? ESCAPE '!'", [$pattern]));
        }
        if ($sport = $filters['sport'] ?? null) {
            $query->where('sport_type_id', $sport);
        }
        if (isset($filters['price'])) {
            $query->where('price_per_hour', '<=', $filters['price']);
        }
        $courts = $query->orderBy('name')->paginate(12)->withQueryString();

        return $request->is('api/*') ? response()->json($courts) : view('courts.index', [
            'courts' => $courts, 'sports' => SportType::orderBy('name')->get(),
        ]);
    }

    private function searchPattern(string $term): string
    {
        return '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    public function show(Request $request, Court $court)
    {
        $court = $this->publicCourts()->findOrFail($court->id);
        if ($request->is('api/*')) {
            return response()->json($court);
        }

        $saved = $request->user()?->role === 'CUSTOMER' && Favorite::where('user_id', $request->user()->id)->where('court_id', $court->id)->exists();

        return view('courts.show', ['court' => $court, 'saved' => $saved, 'maxDate' => CarbonImmutable::today('Asia/Jakarta')->addDays(90)->toDateString(), ...$this->availability($request, $court)]);
    }

    public function slots(Request $request, Court $court)
    {
        $court = $this->publicCourts()->findOrFail($court->id);

        return response()->json($this->availability($request, $court));
    }

    private function availability(Request $request, Court $court): array
    {
        $input = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $today = CarbonImmutable::today('Asia/Jakarta');
        $day = isset($input['date']) ? CarbonImmutable::parse($input['date'], 'Asia/Jakarta') : $today;
        abort_unless($day->betweenIncluded($today, $today->addDays(90)), 422, 'Pilih tanggal dalam 90 hari ke depan.');
        $now = $this->bookings->clock();
        $slots = $court->slots()->where('start_at', '>=', $day->utc())->where('start_at', '<', $day->addDay()->utc())
            ->where('start_at', '>', $now)->orderBy('start_at')->get();
        $snapHolds = Payment::where('provider', 'midtrans')->whereIn('status', ['PENDING', 'FAILED'])
            ->whereIn('booking_id', $slots->pluck('held_by_booking_id')->filter()->unique())
            ->pluck('booking_id')->flip();
        $slots->each(function ($slot) use ($now, $snapHolds) {
            $slot->setAttribute('selectable', $slot->status === 'AVAILABLE' || ($slot->status === 'HELD'
                && $slot->hold_expires_at?->lessThanOrEqualTo($now) && ! $snapHolds->has($slot->held_by_booking_id)));
        });

        return ['date' => $day->toDateString(), 'today' => $today->toDateString(), 'slots' => $slots->makeHidden(['held_by_booking_id', 'hold_expires_at'])];
    }
}
