<?php

use App\Models\Booking;
use App\Models\Court;
use App\Models\SportType;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::getDriverName() !== 'mysql' || ! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
    throw new RuntimeException('Use a dedicated MySQL database whose name ends with _test.');
}
$service = $app->make(BookingService::class);
if (($argv[1] ?? null) === 'worker') {
    [, , $userId, $slotId, $ready, $go] = $argv;
    $customer = User::findOrFail($userId);
    DB::connection()->getPdo();
    touch($ready);
    $deadline = microtime(true) + 15;
    while (! is_file($go) && microtime(true) < $deadline) {
        usleep(10_000);
        clearstatcache(true, $go);
    }
    if (! is_file($go)) {
        throw new RuntimeException('Worker start barrier timed out.');
    }
    try {
        $service->reserve($customer, [$slotId], (string) Str::uuid());
        echo '201';
    } catch (HttpExceptionInterface $exception) {
        echo $exception->getStatusCode();
    }
    exit;
}

$token = (string) Str::uuid();
$gate = storage_path('framework/cache/race-'.$token);
mkdir($gate);
$workers = [];
$customerIds = [];
$venue = $court = $sport = $owner = $slot = null;
try {
    $owner = User::factory()->create();
    $owner->forceFill(['role' => 'OWNER'])->save();
    $customers = User::factory()->count(2)->create();
    $customerIds = $customers->modelKeys();
    $venue = Venue::create(['owner_id' => $owner->id, 'name' => 'Race fixture', 'address' => 'Jakarta', 'description' => 'Race fixture', 'status' => 'APPROVED']);
    $sport = SportType::create(['name' => $token]);
    $court = Court::create(['venue_id' => $venue->id, 'sport_type_id' => $sport->id, 'name' => 'Race fixture', 'description' => 'Race fixture', 'price_per_hour' => 150000, 'facilities' => []]);
    $start = $service->clock()->addDay()->startOfHour();
    $slot = $court->slots()->create(['start_at' => $start, 'end_at' => $start->addHour(), 'price' => 150000, 'status' => 'AVAILABLE']);

    foreach ($customers as $index => $customer) {
        $process = new Process([PHP_BINARY, __FILE__, 'worker', $customer->id, $slot->id, $gate.'/'.$index, $gate.'/go']);
        $process->setTimeout(25);
        $process->start();
        $workers[] = $process;
    }

    $deadline = microtime(true) + 15;
    while ((! is_file($gate.'/0') || ! is_file($gate.'/1')) && microtime(true) < $deadline) {
        usleep(10_000);
        clearstatcache();
    }
    if (! is_file($gate.'/0') || ! is_file($gate.'/1')) {
        throw new RuntimeException('One or both workers did not reach the barrier.');
    }
    touch($gate.'/go');
    $statuses = [];
    foreach ($workers as $worker) {
        $worker->wait();
        if (! $worker->isSuccessful()) {
            throw new RuntimeException($worker->getErrorOutput().$worker->getOutput());
        }
        $statuses[] = trim($worker->getOutput());
    }
    sort($statuses);
    $winning = Booking::whereIn('user_id', $customerIds)->sole();
    if ($statuses !== ['201', '409'] || $slot->fresh()->held_by_booking_id !== $winning->id || $winning->items()->count() !== 1) {
        throw new RuntimeException('Unexpected reservation race result: '.implode(', ', $statuses));
    }
    echo 'MySQL concurrency verified: exactly one 201 and one 409; the winning booking owns the slot.'.PHP_EOL;
} finally {
    foreach ($workers as $worker) {
        if ($worker->isRunning()) {
            $worker->stop();
        }
    }
    foreach (Booking::whereIn('user_id', $customerIds)->get() as $booking) {
        TimeSlot::where('held_by_booking_id', $booking->id)->update(['status' => 'AVAILABLE', 'held_by_booking_id' => null, 'hold_expires_at' => null]);
        $booking->items()->delete();
        $booking->delete();
    }
    $slot?->delete();
    $court?->delete();
    $sport?->delete();
    $venue?->delete();
    User::whereIn('id', $customerIds)->delete();
    $owner?->delete();
    foreach (glob($gate.'/*') as $marker) {
        unlink($marker);
    }
    rmdir($gate);
}
