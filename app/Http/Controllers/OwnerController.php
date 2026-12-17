<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\SportType;
use App\Models\TimeSlot;
use App\Models\Venue;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OwnerController extends Controller
{
    private function venuesFor(Request $request): Builder
    {
        return Venue::where('owner_id', $request->user()->id);
    }

    private function courtsFor(Request $request): Builder
    {
        return Court::whereRelation('venue', 'owner_id', $request->user()->id);
    }

    private function bookingsFor(Request $request): Builder
    {
        return Booking::whereRelation('items.slot.court.venue', 'owner_id', $request->user()->id);
    }

    private function paidFor(Request $request): Builder
    {
        return Payment::where('status', 'PAID')->whereRelation('booking.items.slot.court.venue', 'owner_id', $request->user()->id);
    }

    private function dailyRevenue(Request $request)
    {
        $paid = $this->paidFor($request)->where('paid_at', '>=', CarbonImmutable::today('Asia/Jakarta')->subDays(6)->utc())->get();
        $days = collect(range(6, 0))->mapWithKeys(fn ($offset) => [CarbonImmutable::today('Asia/Jakarta')->subDays($offset)->toDateString() => 0]);
        foreach ($paid as $payment) {
            $key = $payment->paid_at->tz('Asia/Jakarta')->toDateString();
            $days[$key] = ($days[$key] ?? 0) + $payment->amount;
        }

        return $days;
    }

    public function dashboard(Request $request)
    {
        $metrics = [
            'Booking hari ini' => $this->bookingsFor($request)->where('created_at', '>=', CarbonImmutable::today('Asia/Jakarta')->utc())->count(),
            'Pendapatan' => 'Rp '.number_format($this->paidFor($request)->sum('amount'), 0, ',', '.'),
            'Lapangan aktif' => $this->courtsFor($request)->where('is_active', true)->count(),
        ];

        return $request->is('api/*')
            ? response()->json(['metrics' => $metrics, 'daily' => $this->dailyRevenue($request)])
            : view('management.partner-dashboard', ['metrics' => $metrics]);
    }

    public function revenue(Request $request)
    {
        return view('management.partner-revenue', [
            'total' => $this->paidFor($request)->sum('amount'),
            'days' => $this->dailyRevenue($request),
        ]);
    }

    public function venues(Request $request)
    {
        $items = $this->venuesFor($request)->with('courts.sport', 'courts.images')->latest()->paginate(12);

        return $request->is('api/*') ? response()->json($items) : view('management.venues', ['items' => $items, 'sports' => SportType::orderBy('name')->get()]);
    }

    public function newVenue(Request $request)
    {
        return view('management.venue-form', ['venue' => null]);
    }

    public function editVenue(Request $request, Venue $venue)
    {
        return view('management.venue-form', ['venue' => $this->venuesFor($request)->findOrFail($venue->id)]);
    }

    public function saveVenue(Request $request, ?Venue $venue = null)
    {
        if ($venue?->exists) {
            $venue = $this->venuesFor($request)->findOrFail($venue->id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'address' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
        ]);
        if ($venue?->exists) {
            $venue->update($data);
        } else {
            $venue = Venue::create($data + ['owner_id' => $request->user()->id, 'status' => 'PENDING']);
        }

        return $request->is('api/*') ? response()->json($venue, $venue->wasRecentlyCreated ? 201 : 200) : redirect()->route('owner.venues')->with('message', 'Data venue tersimpan.');
    }

    public function courts(Request $request)
    {
        return response()->json($this->courtsFor($request)->with('venue', 'sport', 'images')->latest()->paginate(12));
    }

    public function saveCourt(Request $request, ?Court $court = null)
    {
        if ($court?->exists) {
            $court = $this->courtsFor($request)->findOrFail($court->id);
        }

        $arrayFacilities = $request->is('api/*') || is_array($request->input('facilities'));
        $data = $request->validate([
            'venue_id' => [$court?->exists ? 'nullable' : 'required', 'uuid'], 'sport_type_id' => ['required', 'uuid', 'exists:sport_types,id'],
            'name' => ['required', 'string', 'max:120'], 'description' => ['required', 'string', 'max:3000'],
            'price_per_hour' => ['required', 'integer', 'between:0,100000000'],
            'facilities' => $arrayFacilities ? ['nullable', 'array', 'max:20'] : ['nullable', 'string', 'max:500'],
            'facilities.*' => ['nullable', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $image = $data['image'] ?? null;
        unset($data['image']);
        $facilities = $arrayFacilities ? ($data['facilities'] ?? []) : explode(',', $data['facilities'] ?? '');
        $facilities = array_map(fn (?string $facility) => trim($facility ?? ''), $facilities);
        $data['facilities'] = array_values(array_filter($facilities, fn (string $facility) => $facility !== ''));
        if ($court?->exists) {
            unset($data['venue_id']);
        } else {
            $venue = $this->venuesFor($request)->findOrFail($data['venue_id']);
            $court = new Court(['venue_id' => $venue->id]);
        }

        $path = $image?->store('courts', 'public');
        abort_if($image && ! $path, 500, 'Foto gagal disimpan.');
        try {
            DB::transaction(function () use ($court, $data, $path) {
                $court->fill($data)->save();
                if ($path) {
                    $court->images()->create(['image_url' => Storage::disk('public')->url($path), 'sort_order' => 0]);
                }
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return $request->is('api/*') ? response()->json($court, $court->wasRecentlyCreated ? 201 : 200) : back()->with('message', 'Lapangan tersimpan.');
    }

    public function schedule(Request $request)
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'court' => ['nullable', 'uuid']]);
        $date = $data['date'] ?? now('Asia/Jakarta')->toDateString();
        $day = CarbonImmutable::parse($date, 'Asia/Jakarta');
        $courts = $this->courtsFor($request)->orderBy('name')->get();
        $courtId = $courts->firstWhere('id', $data['court'] ?? null)?->id ?? $courts->first()?->id;
        $items = TimeSlot::whereRelation('court.venue', 'owner_id', $request->user()->id)
            ->when(! $request->is('api/*'), fn ($query) => $query->withExists('bookingItems'))
            ->where('court_id', $courtId)->where('start_at', '>=', $day->utc())->where('start_at', '<', $day->addDay()->utc())
            ->orderBy('start_at')->paginate(24)->withQueryString();

        return $request->is('api/*') ? response()->json($items) : view('management.schedule', compact('items', 'courts', 'courtId', 'date'));
    }

    public function addSlots(Request $request)
    {
        $data = $request->validate([
            'court_id' => ['required', 'uuid'], 'date' => ['required', 'date_format:Y-m-d'],
            'from' => ['required', 'integer', 'between:0,23'], 'to' => ['required', 'integer', 'between:0,24', 'gte:from'],
            'price' => ['nullable', 'integer', 'between:0,100000000'],
        ]);
        $court = $this->courtsFor($request)->findOrFail($data['court_id']);
        $day = CarbonImmutable::parse($data['date'], 'Asia/Jakarta');
        abort_unless($day->betweenIncluded(CarbonImmutable::today('Asia/Jakarta'), CarbonImmutable::today('Asia/Jakarta')->addDays(90)), 422);
        $now = CarbonImmutable::now('UTC');
        $created = DB::transaction(function () use ($data, $day, $now, $court) {
            $created = 0;
            $lastHour = min((int) $data['to'], 23);
            for ($hour = (int) $data['from']; $hour <= $lastHour; $hour++) {
                $start = $day->addHours($hour)->utc();
                if ($start->greaterThan($now)) {
                    $slot = $court->slots()->firstOrCreate(['start_at' => $start], [
                        'end_at' => $start->addHour(), 'price' => $data['price'] ?? $court->price_per_hour, 'status' => 'AVAILABLE',
                    ]);
                    $created += (int) $slot->wasRecentlyCreated;
                }
            }

            return $created;
        }, 3);

        return $request->is('api/*') ? response()->json(['created' => $created], 201) : redirect()->route('owner.slots', ['court' => $court->id, 'date' => $data['date']])->with('message', "{$created} slot ditambahkan.");
    }

    public function updateSlot(Request $request, TimeSlot $slot, BookingService $bookings)
    {
        $ownedSlots = TimeSlot::whereRelation('court.venue', 'owner_id', $request->user()->id);
        $slot = (clone $ownedSlots)->findOrFail($slot->id);
        $data = $request->validate(['status' => ['required', 'in:AVAILABLE,BLOCKED'], 'price' => ['required', 'integer', 'between:0,100000000']]);

        // Expiry locks the booking before its slots, just as it does during reservation.
        if ($slot->start_at->isFuture() && $slot->hasExpiredHold() && $slot->held_by_booking_id !== null) {
            $bookings->expire($slot->held_by_booking_id);
        }

        $slot = DB::transaction(function () use ($ownedSlots, $slot, $data) {
            $locked = $ownedSlots->lockForUpdate()->findOrFail($slot->id);
            $orphanedHold = $locked->hasExpiredHold() && $locked->held_by_booking_id === null;
            abort_unless((in_array($locked->status, ['AVAILABLE', 'BLOCKED'], true) || $orphanedHold) && $locked->start_at->isFuture(), 409, 'Slot yang sudah ditahan, dipesan, atau berlalu tidak dapat diubah.');
            $locked->update($data + ['held_by_booking_id' => null, 'hold_expires_at' => null]);

            return $locked;
        }, 3);

        return $request->is('api/*') ? response()->json($slot) : back()->with('message', 'Jadwal berhasil diperbarui.');
    }

    public function deleteSlot(Request $request, TimeSlot $slot)
    {
        DB::transaction(function () use ($request, $slot) {
            $locked = TimeSlot::whereRelation('court.venue', 'owner_id', $request->user()->id)
                ->lockForUpdate()->findOrFail($slot->id);
            abort_unless($locked->isRemovable() && ! $locked->bookingItems()->exists(), 409, 'Slot yang sudah ditahan, memiliki riwayat booking, atau sudah berlalu tidak dapat dihapus.');
            $locked->delete();
        }, 3);

        return $request->is('api/*') ? response()->noContent() : back()->with('message', 'Slot berhasil dihapus.');
    }

    public function reservations(Request $request)
    {
        $items = $this->bookingsFor($request)->with('items.slot.court')->latest()->paginate(15);

        return $request->is('api/*') ? response()->json($items) : view('management.reservations', compact('items'));
    }
}
