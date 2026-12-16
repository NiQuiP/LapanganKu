<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Court;
use App\Models\Payment;
use App\Models\SportType;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\MidtransGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\MT_Tests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'SB-Mid-server-fake';

    protected function setUp(): void
    {
        parent::setUp();

        config(['booking.payment_mode' => 'midtrans', 'midtrans.server_key' => self::KEY]);
    }

    public function test_checkout_uses_sandbox_sdk_and_reuses_order_and_token(): void
    {
        require_once base_path('vendor/midtrans/midtrans-php/tests/MT_Tests.php');
        [$booking, $slot, $customer] = $this->reservation();
        $legacy = $booking->payments()->create([
            'method' => 'TRANSFER', 'provider' => 'manual', 'status' => 'PENDING',
            'amount' => $booking->total_price, 'reference' => 'UNUSED-MANUAL',
        ]);
        Config::$isProduction = true;
        MT_Tests::$stubHttp = true;
        MT_Tests::$stubHttpResponse = '{"token":"snap-token"}';

        try {
            $this->actingAs($customer)->get(route('checkout', $booking))->assertOk()
                ->assertSee('Sandbox – Simulasi Pembayaran');
            $this->postJson(route('checkout.pay', $booking), ['amount' => 1])->assertOk()->assertJsonPath('token', 'snap-token');
            $this->assertSame('EXPIRED', $legacy->fresh()->status);
            $payment = Payment::where('provider', 'midtrans')->sole();
            $this->assertFalse(Config::$isProduction);
            $this->assertSame('https://app.sandbox.midtrans.com/snap/v1/transactions', MT_Tests::$lastHttpRequest['url']);
            $this->assertSame(['order_id' => $payment->reference, 'gross_amount' => 150000], MT_Tests::$lastHttpRequest['data_hash']['transaction_details']);
            MT_Tests::$stubHttpResponse = '{"token":"second-token"}';
            $this->postJson(route('checkout.pay', $booking))->assertOk()->assertJsonPath('token', 'snap-token');
            $this->assertDatabaseCount('payments', 2);
            $this->getJson('/api/bookings/'.$booking->id)->assertOk()->assertJsonMissingPath('payments.0.snap_token');
            $this->actingAs(User::factory()->create())->postJson('/api/bookings', [
                'slotIds' => [$slot->id], 'idempotencyKey' => (string) Str::uuid(),
            ])->assertConflict();
            $this->postJson(route('checkout.sync', $booking))->assertForbidden();
        } finally {
            MT_Tests::reset();
        }
    }

    public function test_webhook_checks_signature_and_authoritative_amount_and_settles_once(): void
    {
        [$booking, $slot, $customer] = $this->reservation();
        $payment = $this->attempt($booking);
        $gateway = $this->mock(MidtransGateway::class);
        $gateway->shouldReceive('status')->with($payment->reference)->once()->andReturn($this->remote($payment, 'settlement', '1.00'));
        $gateway->shouldReceive('status')->with($payment->reference)->once()->andReturn($this->remote($payment, 'settlement'));

        $this->postJson(route('midtrans.webhook'), array_replace($this->notification($payment), ['signature_key' => str_repeat('0', 128)]))->assertForbidden();
        $this->postJson(route('midtrans.webhook'), $this->notification($payment))->assertServiceUnavailable();
        $this->assertSame('PENDING', $payment->fresh()->status);

        // Payment was made while held, but the webhook arrived after the local deadline.
        $booking->update(['expires_at' => app(BookingService::class)->clock()->subSecond()]);
        $this->postJson(route('midtrans.webhook'), $this->notification($payment))->assertNoContent();
        $this->postJson(route('midtrans.webhook'), $this->notification($payment))->assertNoContent();
        $this->assertSame('PAID', $payment->fresh()->status);
        $this->assertSame('BOOKED', $slot->fresh()->status);
        $this->assertDatabaseCount(BookingNotification::class, 1);

        $this->actingAs($customer)->postJson(route('checkout.pay', $booking))->assertConflict();
        $this->getJson('/api/bookings')->assertJsonPath('data.0.status', 'CONFIRMED');
        $this->actingAs(User::factory()->create(['role' => 'ADMIN']))->get(route('admin.dashboard'))->assertOk()->assertSee('Rp 150.000');
    }

    public function test_local_sync_allows_retry_of_a_denied_attempt(): void
    {
        [$booking, $slot, $customer] = $this->reservation();
        $payment = $this->attempt($booking);
        $this->mock(MidtransGateway::class)->shouldReceive('status')->with($payment->reference)->times(3)->andReturn(
            $this->remote($payment, 'pending'),
            $this->remote($payment, 'deny'),
            $this->remote($payment, 'settlement'),
        );

        $this->actingAs($customer)->postJson(route('checkout.sync', $booking))->assertOk()->assertJsonPath('payment_status', 'PENDING');
        $this->postJson(route('checkout.sync', $booking))->assertOk()->assertJsonPath('payment_status', 'FAILED');
        $this->assertSame('HELD', $slot->fresh()->status);
        $this->postJson(route('checkout.pay', $booking))->assertOk()->assertJsonPath('token', 'snap-token');
        $this->postJson(route('checkout.sync', $booking))->assertOk()->assertJsonPath('status', 'CONFIRMED');
        $this->assertDatabaseCount('payments', 1);
    }

    #[DataProvider('terminalStatuses')]
    public function test_terminal_status_releases_the_slot(string $remoteStatus, string $paymentStatus, string $bookingStatus): void
    {
        [$booking, $slot, $customer] = $this->reservation();
        $payment = $this->attempt($booking);
        $this->mock(MidtransGateway::class)->shouldReceive('status')->with($payment->reference)->once()
            ->andReturn($this->remote($payment, $remoteStatus));

        $this->actingAs($customer)->postJson(route('checkout.sync', $booking))
            ->assertOk()->assertJsonPath('status', $bookingStatus)->assertJsonPath('payment_status', $paymentStatus);
        $this->assertSame('AVAILABLE', $slot->fresh()->status);
        $this->assertNull($slot->fresh()->held_by_booking_id);
    }

    public static function terminalStatuses(): array
    {
        return [
            'expire' => ['expire', 'EXPIRED', 'EXPIRED'],
            'cancel' => ['cancel', 'CANCELLED', 'CANCELLED'],
        ];
    }

    public function test_scheduled_expiry_keeps_hold_on_gateway_error_then_releases_unused_snap_session(): void
    {
        [$booking, $slot] = $this->reservation();
        $payment = $this->attempt($booking);
        $booking->update(['expires_at' => app(BookingService::class)->clock()->subMinutes(2)]);
        $gateway = $this->mock(MidtransGateway::class);
        $gateway->shouldReceive('status')->with($payment->reference)->once()->andReturnUsing(fn () => abort(503));
        $gateway->shouldReceive('status')->with($payment->reference)->once()->andReturnNull();

        $this->artisan('bookings:expire')->assertSuccessful();
        $this->assertSame('HELD', $slot->fresh()->status);
        $this->artisan('bookings:expire')->assertSuccessful();
        $this->assertSame('AVAILABLE', $slot->fresh()->status);
        $this->assertSame('EXPIRED', $payment->fresh()->status);
    }

    public function test_customer_can_cancel_an_unused_snap_session(): void
    {
        [$booking, $slot, $customer] = $this->reservation();
        $payment = $this->attempt($booking);
        $gateway = $this->mock(MidtransGateway::class);
        $gateway->shouldReceive('status')->with($payment->reference)->twice()->andReturnNull();
        $gateway->shouldReceive('cancel')->withArgs(fn (Payment $attempt, bool $hasTransaction) => $attempt->is($payment) && ! $hasTransaction)->once();

        $this->actingAs($customer)->post(route('booking.cancel', $booking))->assertRedirect();
        $this->assertSame('CANCELLED', $payment->fresh()->status);
        $this->assertSame('AVAILABLE', $slot->fresh()->status);
    }

    private function reservation(): array
    {
        $owner = User::factory()->create(['role' => 'OWNER']);
        $customer = User::factory()->create();
        $venue = Venue::create(['owner_id' => $owner->id, 'name' => 'Venue Uji', 'description' => 'Indoor', 'address' => 'Jakarta', 'status' => 'APPROVED']);
        $sport = SportType::create(['name' => 'Futsal']);
        $court = Court::create([
            'venue_id' => $venue->id, 'sport_type_id' => $sport->id, 'name' => 'Lapangan Uji',
            'description' => 'Indoor', 'price_per_hour' => 150000, 'facilities' => [],
        ]);
        $bookings = app(BookingService::class);
        $start = $bookings->clock()->addDay()->startOfHour();
        $slot = TimeSlot::create(['court_id' => $court->id, 'start_at' => $start, 'end_at' => $start->addHour(), 'price' => 150000, 'status' => 'AVAILABLE']);
        $booking = $bookings->reserve($customer, [$slot->id], (string) Str::uuid());

        return [$booking, $slot, $customer];
    }

    private function attempt(Booking $booking): Payment
    {
        $payment = app(BookingService::class)->attempt($booking, 'SNAP', 'midtrans');
        $payment->update(['snap_token' => 'snap-token']);

        return $payment;
    }

    private function remote(Payment $payment, string $status, string $amount = '150000.00'): object
    {
        return (object) ['order_id' => $payment->reference, 'gross_amount' => $amount, 'transaction_status' => $status, 'currency' => 'IDR'];
    }

    private function notification(Payment $payment): array
    {
        return [
            'order_id' => $payment->reference, 'status_code' => '200', 'gross_amount' => '150000.00',
            'signature_key' => hash('sha512', $payment->reference.'200150000.00'.self::KEY),
            'transaction_status' => 'pending',
        ];
    }
}
