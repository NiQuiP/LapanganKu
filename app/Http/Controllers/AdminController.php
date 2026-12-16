<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $metrics = [
            'Mitra aktif' => User::where('role', 'OWNER')->where('is_active', true)->count(),
            'Pendapatan' => 'Rp '.number_format(Payment::where('status', 'PAID')->sum('amount'), 0, ',', '.'),
            'Transaksi' => Payment::count(),
        ];
        $days = collect(range(6, 0))->mapWithKeys(function ($offset) {
            $day = CarbonImmutable::today('Asia/Jakarta')->subDays($offset);

            return [$day->toDateString() => Payment::where('status', 'PAID')->where('paid_at', '>=', $day->utc())
                ->where('paid_at', '<', $day->addDay()->utc())->sum('amount')];
        });

        if ($request->is('api/*')) {
            return response()->json(['metrics' => $metrics, 'daily' => $days]);
        }

        return view('management.dashboard', ['title' => 'Ringkasan platform', 'metrics' => $metrics, 'days' => $days]);
    }

    public function users(Request $request)
    {
        $items = User::orderBy('name')->paginate(15);

        return $request->is('api/*') ? response()->json($items) : view('management.users', compact('items'));
    }

    public function updateUser(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 403, 'Akun admin sendiri tidak dapat diubah.');
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            abort_if($request->input('role') === 'ADMIN', 422, 'Akun admin dikelola melalui provisioning.');
        }

        $data = $request->validate(['role' => ['required', 'in:CUSTOMER,OWNER'], 'is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $user, $data) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($locked->role === 'ADMIN', 403, 'Akun admin dikelola melalui provisioning.');
            abort_if($data['role'] !== 'OWNER' && Venue::where('owner_id', $locked->id)->exists(), 409, 'Pindahkan venue sebelum mengubah peran mitra.');
            $locked->forceFill($data)->save();
            $this->record($request, 'USER_UPDATED', $locked->id, $data);
        }, 3);

        return $request->is('api/*') ? response()->json($user->refresh()) : back()->with('message', 'Perubahan pengguna tersimpan.');
    }

    public function venues(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', 'in:PENDING,APPROVED,SUSPENDED']]);
        $items = Venue::with('owner')->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()->paginate(15)->withQueryString();

        return $request->is('api/*') ? response()->json($items) : view('management.moderation', compact('items'));
    }

    public function updateVenue(Request $request, Venue $venue)
    {
        $data = $request->validate(['status' => ['required', 'in:APPROVED,SUSPENDED']]);
        DB::transaction(function () use ($request, $venue, $data) {
            $locked = Venue::query()->lockForUpdate()->findOrFail($venue->id);
            $locked->update($data);
            $this->record($request, 'VENUE_MODERATED', $locked->id, $data);
        }, 3);

        return $request->is('api/*') ? response()->json($venue->refresh()) : back()->with('message', 'Keputusan moderasi tersimpan.');
    }

    public function transactions(Request $request)
    {
        $items = Payment::with('booking')->latest()->paginate(15);

        if ($request->is('api/*')) {
            $items->through(fn (Payment $payment) => $payment->makeVisible(['verified_reference', 'instruction_digest', 'qris_image']));

            return response()->json($items);
        }

        return view('management.transactions', compact('items'));
    }

    public function audit(Request $request)
    {
        $items = AuditLog::latest()->paginate(20);

        return $request->is('api/*') ? response()->json($items) : view('management.audit', compact('items'));
    }

    private function record(Request $request, string $action, string $id, array $data): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_id' => $id, 'context' => $data]);
    }
}
