<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_reset_password_using_a_single_use_link(): void
    {
        Notification::fake();
        config(['app.url' => 'https://lapanganku.example', 'session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Lupa password?');
        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => strtoupper($user->email)])
            ->assertRedirect()->assertSessionHas('message');
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $mail = $notification->toMail($user);
        $this->assertStringStartsWith('https://lapanganku.example/reset-password/', $mail->actionUrl);
        $html = view($mail->view[0], $mail->data())->render();
        $text = view($mail->view[1], $mail->data())->render();
        $this->assertStringContainsString('href="'.e($mail->actionUrl).'"', $html);
        $this->assertStringContainsString('5 menit', $html);
        $this->assertStringNotContainsString('laravel.com/img/', $html);
        $this->assertStringContainsString($mail->actionUrl, $text);

        $path = route('password.reset', ['token' => $notification->token, 'email' => $user->email]);
        $this->get($path)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('Kata sandi baru');
        $payload = [
            'email' => $user->email, 'token' => $notification->token,
            'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123',
        ];
        $this->travel(4)->minutes();
        $this->from($path)->post(route('password.update'), $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);

        $this->from($path)->post(route('password.update'), $payload)->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $user->email, 'password' => $payload['password']])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_and_inactive_accounts_receive_the_same_response_without_email(): void
    {
        Notification::fake();
        $inactive = User::factory()->create(['is_active' => false]);

        $this->post(route('password.email'), ['email' => 'unknown@example.test'])->assertSessionHas('message');
        $message = session('message');
        $this->post(route('password.email'), ['email' => $inactive->email])->assertSessionHas('message', $message);
        Notification::assertNothingSent();
    }

    public function test_token_expires_after_five_minutes(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->travel(5)->minutes();
        $this->travel(1)->seconds();

        $this->post(route('password.update'), [
            'email' => $user->email, 'token' => $token,
            'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors('email');
        $this->assertSame($user->password, $user->fresh()->password);
    }
}
