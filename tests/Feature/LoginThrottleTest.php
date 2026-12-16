<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_login_submissions_show_an_alert_on_the_login_form(): void
    {
        $this->freezeTime();
        $this->withoutVite();
        $url = '/login?date=2026-12-17';
        $login = ['email' => 'customer@example.com', 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->from($url)->post($url, $login)->assertRedirect($url);
        }

        for ($attempt = 2; $attempt < 8; $attempt++) {
            $this->post($url, $login)->assertTooManyRequests();
        }

        $this->post($url, $login)->assertTooManyRequests()
            ->assertHeaderMissing('Location')
            ->assertSee('role="alert"', false)
            ->assertSee($login['email'])
            ->assertDontSee($login['password'])
            ->assertSee('Terlalu banyak percobaan login. Coba lagi dalam 60 detik.');
    }

    public function test_three_failed_logins_block_even_the_correct_password_for_a_minute(): void
    {
        $this->withoutVite();
        $this->freezeTime();
        $user = User::factory()->create(['password' => 'correct-password', 'is_active' => true]);
        $login = ['email' => $user->email, 'password' => 'correct-password'];
        $wrongLogin = array_replace($login, ['password' => 'wrong-password']);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post('/login', $wrongLogin)->assertSessionHasErrors('email');
        }

        $this->travel(30)->seconds();
        $this->post('/login', $wrongLogin)->assertTooManyRequests()
            ->assertHeaderMissing('Location')
            ->assertSee('role="alert"', false)
            ->assertSee('Login gagal 3 kali. Tunggu 60 detik sebelum mencoba lagi.');

        $this->travel(59)->seconds();
        $this->post('/login', $login)->assertTooManyRequests()
            ->assertSee('Terlalu banyak percobaan login. Coba lagi dalam 1 detik.');
        $this->assertGuest();

        $this->travel(1)->seconds();
        $this->post('/login', $login)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }
}
