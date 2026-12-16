<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Court;
use App\Models\Payment;
use App\Models\SportType;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_atomic_multi_slot_booking_and_idempotent_payment(): void
    {
        [$owner, $court, $first, $second] = $this->inventory();
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $payload = ['slotIds' => [$second->id, $first->id], 'idempotencyKey' => (string) Str::uuid(), 'total_price' => 1];

        $this->actingAs($customer)->postJson('/api/bookings', $payload)->assertCreated()->assertJsonPath('total_price', 325000);
        $booking = Booking::sole();
        $this->postJson('/api/bookings', $payload)->assertOk()->assertJsonPath('id', $booking->id);
        $this->postJson('/api/bookings', array_replace($payload, ['slotIds' => [$first->id]]))->assertConflict();
        $this->actingAs($other)->getJson('/api/bookings/'.$booking->id)->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->postJson('/api/bookings', ['slotIds' => [$first->id], 'idempotencyKey' => (string) Str::uuid()])->assertConflict();
        $this->actingAs($owner)->patchJson('/api/owner/slots/'.$first->id, ['status' => 'BLOCKED', 'price' => 1])->assertConflict();

        $this->actingAs($customer)->postJson('/api/bookings/'.$booking->id.'/payments', ['method' => 'QRIS'])->assertCreated();
        $payment = Payment::sole();
        $this->postJson('/api/dev/payments/'.$payment->id.'/simulate', ['success' => true])->assertOk()->assertJsonPath('status', 'CONFIRMED');
        $this->postJson('/api/dev/payments/'.$payment->id.'/simulate', ['success' => true])->assertOk()->assertJsonPath('status', 'CONFIRMED');
        $this->assertSame('BOOKED', $first->fresh()->status);
        $this->assertSame('BOOKED', $second->fresh()->status);
        $this->assertSame(1, BookingNotification::count());
        $this->get('/booking/'.$booking->id)->assertOk()->assertSee($booking->booking_code);
        $this->postJson('/api/bookings/'.$booking->id.'/review', ['rating' => 5, 'comment' => 'Baik'])->assertConflict();
    }

    public function test_unavailable_slot_rolls_back_and_expiry_releases_only_its_hold(): void
    {
        [, , $first, $second] = $this->inventory();
        $customer = User::factory()->create();
        $this->actingAs($customer);
        $second->update(['status' => 'BLOCKED']);
        $this->postJson('/api/bookings', ['slotIds' => [$first->id, $second->id], 'idempotencyKey' => (string) Str::uuid()])->assertConflict();
        $this->assertDatabaseCount('bookings', 0);
        $this->assertSame('AVAILABLE', $first->fresh()->status);

        $this->postJson('/api/bookings', ['slotIds' => [$first->id], 'idempotencyKey' => (string) Str::uuid()])->assertCreated();
        $booking = Booking::sole();
        $this->postJson('/api/bookings/'.$booking->id.'/payments', ['method' => 'VA'])->assertCreated();
        $booking->update(['expires_at' => app(BookingService::class)->clock()->subSecond()]);
        $this->postJson('/api/dev/payments/'.Payment::sole()->id.'/simulate', ['success' => true])->assertConflict();
        $this->assertSame('EXPIRED', $booking->fresh()->status);
        $this->assertSame('AVAILABLE', $first->fresh()->status);
        $this->assertNull($first->fresh()->held_by_booking_id);
        $this->assertSame('BLOCKED', $second->fresh()->status);
    }

    public function test_owner_is_scoped_and_suspended_venue_cannot_be_booked(): void
    {
        [, $court, $first] = $this->inventory();
        $otherOwner = User::factory()->create();
        $otherOwner->forceFill(['role' => 'OWNER'])->save();
        $this->actingAs($otherOwner)->patchJson('/api/owner/courts/'.$court->id, [
            'name' => 'Diubah', 'description' => 'Deskripsi', 'is_active' => true,
            'sport_type_id' => $court->sport_type_id, 'price_per_hour' => 1,
        ])->assertNotFound();

        $court->venue->update(['status' => 'SUSPENDED']);
        $this->actingAs(User::factory()->create())->postJson('/api/bookings', [
            'slotIds' => [$first->id], 'idempotencyKey' => (string) Str::uuid(),
        ])->assertConflict();
        $this->getJson('/api/courts/'.$court->id)->assertNotFound();
    }

    public function test_public_registration_ignores_privileged_role_and_guest_requests_are_denied(): void
    {
        $this->getJson('/api/bookings')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->post('/register', [
            'name' => 'Pelanggan', 'email' => 'CUSTOMER@EXAMPLE.TEST',
            'password' => 'Testing123!', 'password_confirmation' => 'Testing123!', 'role' => 'ADMIN',
        ])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'customer@example.test', 'role' => 'CUSTOMER']);
        $this->get('/admin')->assertForbidden();
    }

    public function test_owner_inventory_and_admin_moderation_work_through_web_routes(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'OWNER'])->save();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'ADMIN'])->save();
        $sport = SportType::create(['name' => 'Badminton']);
        $this->actingAs($owner)->post('/owner/lapangan', [
            'name' => 'Venue Baru', 'address' => 'Jakarta', 'description' => 'Venue indoor',
        ])->assertRedirect('/owner/lapangan');
        $venue = Venue::sole();
        $this->assertSame('PENDING', $venue->status);
        $this->get('/owner/lapangan')->assertOk()->assertSee('Venue Baru');
        $this->post('/owner/courts', [
            'venue_id' => $venue->id, 'sport_type_id' => $sport->id, 'name' => 'Lapangan A',
            'description' => 'Indoor', 'price_per_hour' => 100000, 'facilities' => 'Toilet, Parkir', 'is_active' => '1',
        ])->assertRedirect();
        $court = Court::sole();
        $date = now('Asia/Jakarta')->addDay()->toDateString();
        $this->post('/owner/jadwal', [
            'court_id' => $court->id, 'date' => $date, 'from' => 9, 'to' => 11,
        ])->assertRedirect();
        $this->get('/owner/jadwal?date='.$date)->assertOk()->assertSee('09:00');
        $this->assertDatabaseCount('time_slots', 2);
        $this->get('/owner')->assertOk();
        $this->get('/owner/reservasi')->assertOk();
        $this->get('/owner/pendapatan')->assertOk();
        $this->get('/lapangan/'.$court->id)->assertNotFound();
        $this->actingAs($admin)->patch('/admin/mitra/'.$venue->id, ['status' => 'APPROVED'])->assertRedirect();
        $this->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/mitra')->assertOk();
        $this->get('/admin/transaksi')->assertOk();
        $this->get('/admin/audit')->assertOk()->assertSee('VENUE_MODERATED');
        $this->get('/lapangan/'.$court->id)->assertOk();
    }

    public function test_favorites_profile_and_completed_review_use_customer_scope(): void
    {
        [, $court, $slot] = $this->inventory();
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($customer)->putJson('/api/favorites', ['courtId' => $court->id])->assertNoContent();
        $this->putJson('/api/favorites', ['courtId' => $court->id])->assertNoContent();
        $this->getJson('/api/favorites')->assertJsonCount(1, 'data');
        $this->actingAs($other)->getJson('/api/favorites')->assertJsonCount(0, 'data');
        $this->actingAs($customer)->deleteJson('/api/favorites', ['courtId' => $court->id])->assertNoContent();
        $this->patchJson('/api/me', [
            'name' => 'Nama baru', 'email' => $customer->email, 'phone' => '0812345678',
        ])->assertOk()->assertJsonPath('name', 'Nama baru')->assertJsonMissingPath('password');
        $this->postJson('/api/bookings', ['slotIds' => [$slot->id], 'idempotencyKey' => (string) Str::uuid()])->assertCreated();

        $booking = Booking::sole();
        $this->postJson('/api/bookings/'.$booking->id.'/payments', ['method' => 'QRIS'])->assertCreated();
        $attempt = Payment::sole();
        $this->postJson('/api/dev/payments/'.$attempt->id.'/simulate', ['success' => false])->assertOk()->assertJsonPath('status', 'PENDING');
        $this->assertSame('FAILED', $attempt->fresh()->status);
        $this->postJson('/api/bookings/'.$booking->id.'/payments', ['method' => 'TRANSFER'])->assertCreated();
        $retry = Payment::where('method', 'TRANSFER')->sole();
        $retry->update(['amount' => 1]);
        $this->postJson('/api/dev/payments/'.$retry->id.'/simulate', ['success' => true])->assertConflict();
        $retry->update(['amount' => $booking->total_price]);
        $this->postJson('/api/dev/payments/'.$retry->id.'/simulate', ['success' => true])->assertOk()->assertJsonPath('status', 'CONFIRMED');

        $past = app(BookingService::class)->clock()->startOfHour()->subHours(2);
        $slot->update(['start_at' => $past, 'end_at' => $past->addHour()]);
        $this->artisan('bookings:expire')->assertSuccessful();
        $this->assertSame('COMPLETED', $booking->fresh()->status);
        $this->postJson('/api/bookings/'.$booking->id.'/review', ['rating' => 5, 'comment' => 'Baik'])->assertCreated();
        $this->postJson('/api/bookings/'.$booking->id.'/review', ['rating' => 4, 'comment' => 'Kedua'])->assertConflict();
        $notification = BookingNotification::sole();
        $this->actingAs($other)->patchJson('/api/notifications/'.$notification->id)->assertNotFound();
        $this->actingAs($customer)->patchJson('/api/notifications/'.$notification->id)->assertNoContent();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_account_settings_keep_navigation_and_save_changes(): void
    {
        $user = User::factory()->create();
        $this->get('/profil/privasi')->assertRedirect('/login');

        $this->actingAs($user);
        foreach (['/profil', '/profil/keamanan', '/notifikasi', '/profil/privasi', '/profil/bantuan'] as $path) {
            $this->get($path)->assertOk()->assertSee('Menu pengaturan')->assertSee('Privasi & Bantuan')->assertSee('Keamanan');
        }

        $this->patch('/profil/privasi', [
            'profile_visibility' => '1', 'personalization' => '0',
            'account_activity_history' => '1', 'data_usage_consent' => '0',
        ])->assertRedirect('/profil/privasi');
        $this->assertSame(true, $user->fresh()->privacy_preferences['profile_visibility']);
        $this->assertSame(false, $user->fresh()->privacy_preferences['data_usage_consent']);

        $password = ['password' => 'Password-Baru!2026', 'password_confirmation' => 'Password-Baru!2026'];
        $this->patch('/profil/keamanan', $password + ['current_password' => 'salah'])->assertSessionHasErrors(['current_password']);
        $this->patch('/profil/keamanan', $password + ['current_password' => 'password'])->assertRedirect('/profil/keamanan');
        $this->assertTrue(Hash::check($password['password'], $user->fresh()->password));
    }

    public function test_manual_qris_requires_an_admin_image_upload_and_verification(): void
    {
        config(['booking.payment_mode' => 'manual']);
        [, , $slot] = $this->inventory();
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'ADMIN'])->save();

        $this->actingAs($customer)->postJson('/api/bookings', ['slotIds' => [$slot->id], 'idempotencyKey' => (string) Str::uuid()])->assertCreated();
        $booking = Booking::sole();
        $this->post(route('checkout.pay', $booking), ['method' => 'QRIS'])->assertRedirect(route('checkout', $booking));
        $payment = Payment::sole();
        $this->assertSame('manual', $payment->provider);
        $this->get(route('checkout', $booking))->assertOk()->assertSee('Menunggu admin')->assertDontSee('Simulasikan berhasil');
        $this->postJson(route('admin.payment.instructions', $payment), ['payment_details' => 'invalid'])->assertForbidden();
        $this->post(route('payment.report', $payment), ['payer_reference' => 'PAY-1234'])->assertConflict();

        $this->actingAs($admin)->post(route('admin.payment.instructions', $payment), ['payment_details' => 'invalid'])->assertSessionHasErrors('qris_image');
        $photo = UploadedFile::fake()->image('qris.png');
        $this->post(route('admin.payment.instructions', $payment), ['qris_image' => $photo])->assertRedirect();
        $image = 'data:image/png;base64,'.base64_encode($photo->get());
        $this->assertSame($image, $payment->fresh()->qris_image);
        $this->post(route('admin.payment.verify', $payment), ['verified_reference' => 'BANK-1234'])->assertConflict();

        $this->actingAs($customer)->get(route('checkout', $booking))->assertOk()->assertSee($image);
        $this->post(route('payment.report', $payment), ['payer_reference' => 'PAY-1234'])->assertRedirect(route('checkout', $booking));
        $this->assertSame('HELD', $slot->fresh()->status);
        $this->post(route('booking.cancel', $booking))->assertConflict();

        $this->actingAs($admin)->post(route('admin.payment.verify', $payment), ['verified_reference' => 'BANK-1234'])->assertRedirect();
        $this->assertSame('PAID', $payment->fresh()->status);
        $this->assertSame('BOOKED', $slot->fresh()->status);
        $this->assertSame('CONFIRMED', $booking->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    private function inventory(): array
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'OWNER'])->save();
        $venue = Venue::create(['owner_id' => $owner->id, 'name' => 'Venue Uji', 'description' => 'Indoor', 'address' => 'Jakarta', 'status' => 'APPROVED']);
        $sport = SportType::create(['name' => 'Futsal']);
        $court = Court::create([
            'venue_id' => $venue->id, 'sport_type_id' => $sport->id, 'name' => 'Lapangan Uji',
            'description' => 'Indoor', 'price_per_hour' => 150000, 'facilities' => [],
        ]);
        $start = app(BookingService::class)->clock()->addDay()->startOfHour();
        $first = $court->slots()->create(['start_at' => $start, 'end_at' => $start->addHour(), 'price' => 150000, 'status' => 'AVAILABLE']);
        $second = $court->slots()->create(['start_at' => $start->addHour(), 'end_at' => $start->addHours(2), 'price' => 175000, 'status' => 'AVAILABLE']);

        return [$owner, $court, $first, $second];
    }
}
