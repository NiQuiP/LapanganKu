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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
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
        $this->assertSame(['Toilet', 'Parkir'], $court->facilities);
        $date = now('Asia/Jakarta')->addDay()->toDateString();
        $this->post('/owner/jadwal', [
            'court_id' => $court->id, 'date' => $date, 'from' => '9', 'to' => '11',
        ])->assertRedirect();
        $this->get('/owner/jadwal?date='.$date)->assertOk()->assertSee('09:00')->assertSee('11:00');
        $this->assertDatabaseCount('time_slots', 3);
        $this->postJson('/api/owner/slots', [
            'court_id' => $court->id, 'date' => $date, 'from' => 21, 'to' => 21,
        ])->assertCreated()->assertJsonPath('created', 1);
        $this->get('/owner')->assertOk();
        $this->get('/owner/reservasi')->assertOk();
        $this->get('/owner/pendapatan')->assertOk();
        $this->get('/lapangan/'.$court->id)->assertNotFound();
        $this->get('/open-mabar')->assertOk()->assertDontSee($court->name);
        $this->actingAs($admin)->patch('/admin/mitra/'.$venue->id, ['status' => 'APPROVED'])->assertRedirect();
        $this->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/mitra')->assertOk();
        $this->get('/admin/transaksi')->assertOk();
        $this->get('/admin/audit')->assertOk()->assertSee('VENUE_MODERATED');
        $this->get('/lapangan/'.$court->id)->assertOk();
        $this->get('/open-mabar')->assertOk()->assertSee($court->name);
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
        $this->actingAs($customer)->patchJson('/api/notifications/'.$notification->id)->assertOk()->assertJsonPath('id', $notification->id);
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
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id, 'subject_id' => $payment->id, 'action' => 'PAYMENT_INSTRUCTIONS_SET',
        ]);
        $this->get('/admin/audit')->assertOk()->assertSee('PAYMENT_INSTRUCTIONS_SET');
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_admin_cannot_promote_users_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $customer = User::factory()->create();
        $payload = ['role' => 'ADMIN', 'is_active' => true];

        $this->actingAs($admin)->patch('/admin/users/'.$customer->id, $payload)->assertUnprocessable();
        $this->patchJson('/api/admin/users/'.$customer->id, $payload)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['role']]]);
        $this->assertSame('CUSTOMER', $customer->fresh()->role);
    }

    public function test_owner_and_admin_can_read_their_own_notifications(): void
    {
        foreach (['OWNER', 'ADMIN'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $notification = BookingNotification::create([
                'user_id' => $user->id, 'message' => 'Pemberitahuan', 'event_key' => 'test-'.$role,
            ]);
            $this->actingAs($user)->getJson('/api/notifications')
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $notification->id);
            $this->patchJson('/api/notifications/'.$notification->id)->assertOk();
            $this->assertNotNull($notification->fresh()->read_at);
        }
    }

    public function test_admin_payment_api_and_expiry_warning(): void
    {
        config(['booking.payment_mode' => 'manual']);
        [$owner, , $first, $second] = $this->inventory();
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $bookings = app(BookingService::class);
        $booking = $bookings->reserve($customer, [$first->id], (string) Str::uuid());
        $this->actingAs($customer)->postJson("/api/bookings/{$booking->id}/payments", ['method' => 'TRANSFER'])->assertCreated();
        $payment = $booking->payments()->sole();
        $endpoint = "/api/admin/transactions/{$payment->id}";
        $this->postJson($endpoint.'/instructions', ['payment_details' => 'Transfer bank'])->assertForbidden();

        $this->actingAs($admin)->getJson('/api/admin/dashboard')->assertOk()->assertJsonStructure(['metrics', 'daily']);
        $this->postJson($endpoint.'/instructions', ['payment_details' => 'Transfer bank'])
            ->assertOk()->assertJsonPath('payment_details', 'Transfer bank');
        $this->getJson('/api/admin/audit')->assertOk()->assertJsonPath('data.0.action', 'PAYMENT_INSTRUCTIONS_SET');
        $payment->update(['payer_reference' => 'PAY-1234']);
        $this->postJson($endpoint.'/verify', ['verified_reference' => 'BANK-1234'])->assertOk()->assertJsonPath('status', 'PAID');
        $this->getJson('/api/admin/transactions')->assertOk()
            ->assertJsonPath('data.0.verified_reference', 'BANK-1234')
            ->assertJsonStructure(['data' => [['qris_image', 'instruction_digest']]]);

        $expired = $bookings->reserve($customer, [$second->id], (string) Str::uuid());
        $expired->update(['expires_at' => now()->subMinute()]);
        $pending = $expired->payments()->create([
            'method' => 'TRANSFER', 'provider' => 'manual', 'status' => 'PENDING',
            'amount' => $expired->total_price, 'reference' => 'EXPIRED-TEST', 'payer_reference' => 'PAY-EXP',
        ]);
        $this->get('/admin/transaksi')->assertOk()->assertSee('Booking kedaluwarsa')->assertSee('PAY-EXP');
        $this->assertSame('PENDING', $pending->fresh()->status);
        $this->actingAs($owner)->getJson('/api/admin/transactions')->assertForbidden();
        $this->assertArrayNotHasKey('verified_reference', $payment->fresh()->toArray());
    }

    public function test_owner_court_api_accepts_facilities_and_web_form_restores_values(): void
    {
        [$owner, $court] = $this->inventory();
        $payload = [
            'venue_id' => $court->venue_id, 'sport_type_id' => $court->sport_type_id, 'name' => 'Lapangan baru',
            'description' => 'Indoor', 'price_per_hour' => 120000, 'is_active' => true,
        ];
        $this->actingAs($owner)->postJson('/api/owner/courts', $payload + ['facilities' => [' Parkir ', 'WiFi', ' ']])
            ->assertCreated()->assertJsonPath('facilities', ['Parkir', 'WiFi']);

        $url = '/owner/lapangan';
        $this->from($url)->post('/owner/courts', array_replace($payload, [
            'description' => '', 'facilities' => 'Parkir, WiFi lama', 'is_active' => '0',
        ]))->assertRedirect($url)->assertSessionHasErrors('description');
        $this->get($url)->assertOk()->assertSee('value="Lapangan baru"', false)
            ->assertSee('value="Parkir, WiFi lama"', false)->assertSee('value="0" selected', false);
    }

    public function test_owner_can_block_an_expired_hold_and_ignores_foreign_court_filter(): void
    {
        [$owner, $court, $first, $second] = $this->inventory();
        $customer = User::factory()->create();
        $booking = app(BookingService::class)->reserve($customer, [$first->id, $second->id], (string) Str::uuid());
        $expired = now()->subMinute();
        $booking->update(['expires_at' => $expired]);
        $first->update(['hold_expires_at' => $expired]);
        $second->update(['hold_expires_at' => $expired]);
        $date = $first->start_at->tz('Asia/Jakarta')->toDateString();
        $this->actingAs($owner)->get('/owner/jadwal?date='.$date.'&court='.Str::uuid())->assertOk()
            ->assertSee(route('owner.slots.update', $first), false)
            ->assertSee('name="court_id" value="'.$court->id.'"', false);

        $this->patchJson('/api/owner/slots/'.$first->id, ['status' => 'BLOCKED', 'price' => 120000])
            ->assertOk()->assertJsonPath('status', 'BLOCKED')->assertJsonPath('held_by_booking_id', null);
        $this->assertSame('EXPIRED', $booking->fresh()->status);
        $this->assertSame('AVAILABLE', $second->fresh()->status);
        $this->getJson('/api/owner/dashboard')->assertOk()->assertJsonStructure(['metrics', 'daily']);
    }

    public function test_owner_can_delete_only_future_slots_without_booking_history(): void
    {
        [$owner, , $first, $second] = $this->inventory();
        $otherOwner = User::factory()->create(['role' => 'OWNER']);
        $this->actingAs($otherOwner)->deleteJson('/api/owner/slots/'.$first->id)->assertNotFound();

        $bookings = app(BookingService::class);
        $booking = $bookings->reserve(User::factory()->create(), [$second->id], (string) Str::uuid());
        $this->actingAs($owner)->deleteJson('/api/owner/slots/'.$second->id)->assertConflict();
        $booking->update(['expires_at' => now()->subMinute()]);
        $bookings->expire($booking->id);
        $this->assertSame('AVAILABLE', $second->fresh()->status);
        $this->deleteJson('/api/owner/slots/'.$second->id)->assertConflict();

        $url = route('owner.slots', ['court' => $first->court_id, 'date' => $first->start_at->tz('Asia/Jakarta')->toDateString()]);
        $this->get($url)->assertOk()->assertSee('Hapus slot');
        $this->from($url)->delete(route('owner.slots.delete', $first))->assertRedirect($url);
        $this->assertModelMissing($first);
        $this->assertModelExists($second);
    }

    public function test_owner_updates_check_ownership_before_validation(): void
    {
        [, $court, $slot] = $this->inventory();
        $other = User::factory()->create(['role' => 'OWNER']);
        $this->actingAs($other)->patchJson('/api/owner/venues/'.$court->venue_id, [])->assertNotFound();
        $this->patchJson('/api/owner/courts/'.$court->id, [])->assertNotFound();
        $this->patchJson('/api/owner/slots/'.$slot->id, [])->assertNotFound();
    }

    public function test_reservations_view_handles_a_booking_without_items(): void
    {
        [$owner] = $this->inventory();
        $this->actingAs($owner);
        $booking = new Booking(['booking_code' => 'LK-EMPTY', 'status' => 'PENDING', 'total_price' => 0]);
        $booking->setRelation('items', collect());
        $items = new LengthAwarePaginator([$booking], 1, 15);

        view()->share('errors', new ViewErrorBag);

        $this->view('management.reservations', compact('items'))->assertSee('Lapangan tidak tersedia');
    }

    public function test_public_search_treats_like_characters_literally_and_detail_limits_date(): void
    {
        [, $court] = $this->inventory();
        $court->update(['name' => 'Futsal 100%_!\\']);
        $court->venue->update(['address' => 'Jakarta 100%_!\\']);
        $venue = $court->venue->replicate();
        $venue->address = 'Jakarta biasa';
        $venue->save();
        $other = $court->replicate();
        $other->venue_id = $venue->id;
        $other->name = 'Futsal 100ABC';
        $other->save();

        foreach (['%', '_', '!', '\\'] as $literal) {
            $this->getJson('/api/courts?q='.urlencode($literal))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $court->id);
            $this->getJson('/api/courts?city='.urlencode($literal))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $court->id);
        }
        $this->getJson('/api/courts?q='.urlencode('%_'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/courts?city='.urlencode('%nonexistent'))->assertOk()->assertJsonCount(0, 'data');
        $this->get('/lapangan/'.$court->id)->assertOk()
            ->assertSee('max="'.now('Asia/Jakarta')->addDays(90)->toDateString().'"', false);
    }

    public function test_empty_moderation_status_highlights_all_venues(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($admin)->get('/admin/mitra?status=')->assertOk()
            ->assertSee('class="pill positive" href="'.route('admin.venues').'">Semua</a>', false);
    }

    public function test_confirmed_booking_owner_can_open_mabar_and_joining_respects_capacity(): void
    {
        [, $court, $slot] = $this->inventory();
        $host = User::factory()->create();
        $player = User::factory()->create();
        $other = User::factory()->create();
        $booking = app(BookingService::class)->reserve($host, [$slot->id], (string) Str::uuid());
        $open = route('mabar.store', $booking);

        $this->actingAs($player)->postJson($open, ['guest_limit' => 1])->assertForbidden();
        $this->actingAs($host)->postJson($open, ['guest_limit' => 1])->assertConflict();
        $booking->update(['status' => 'CONFIRMED']);

        $this->get(route('booking.show', $booking))->assertOk()->assertSee('Buka sesi mabar');
        $this->post($open, ['guest_limit' => 1])->assertRedirect(route('mabar'));
        $this->postJson($open, ['guest_limit' => 1])->assertConflict();
        $session = $booking->mabarSession()->sole();
        $join = route('mabar.join', $session);
        $this->get(route('mabar'))->assertOk()->assertSee($court->name)->assertSee('Sesi yang kamu buka');
        $this->postJson($join)->assertConflict();

        $this->actingAs($player)->get(route('mabar'))->assertOk()->assertSee('Gabung mabar');
        $this->post($join)->assertRedirect(route('mabar'));
        $this->post($join)->assertRedirect(route('mabar'));
        $this->assertSame(1, $session->participants()->count());
        $this->get(route('mabar'))->assertOk()->assertSee('Kamu sudah bergabung')->assertSee('Batalkan ikut mabar');
        $this->actingAs($other)->get(route('mabar'))->assertOk()->assertSee('Kuota penuh');
        $this->postJson($join)->assertConflict();

        $leave = route('mabar.leave', $session);
        $this->delete($leave)->assertRedirect(route('mabar'));
        $this->assertSame(1, $session->participants()->count());
        $this->actingAs($player)->delete($leave)->assertRedirect(route('mabar'));
        $this->assertSame(0, $session->participants()->count());
        $this->actingAs($other)->post($join)->assertRedirect(route('mabar'));
        $this->assertSame(1, $session->participants()->count());

        $cancel = route('mabar.cancel', $session);
        $this->deleteJson($cancel)->assertForbidden();

        $start = $slot->start_at;
        $slot->update(['start_at' => now('UTC')->subMinute()]);
        $this->get(route('mabar'))->assertOk()->assertSee('Belum ada sesi mabar yang bisa diikuti.');
        $this->postJson($join)->assertConflict();
        $this->actingAs($host)->deleteJson($cancel)->assertConflict();

        $slot->update(['start_at' => $start]);
        $this->get(route('mabar'))->assertOk()->assertSee('Batalkan mabar');
        $this->delete($cancel)->assertRedirect(route('mabar'));
        $this->assertModelMissing($session);
        $this->assertDatabaseMissing('mabar_participants', ['mabar_session_id' => $session->id]);
        $this->assertSame('CONFIRMED', $booking->fresh()->status);
        $this->get(route('mabar'))->assertOk()->assertSee('Belum ada sesi mabar yang bisa diikuti.');
        $this->get(route('booking.show', $booking))->assertOk()->assertSee('Buka sesi mabar');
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
