<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function (User $user, string $token) {
            $url = rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], absolute: false);

            return (new MailMessage)
                ->subject('Atur ulang kata sandi LapanganKu')
                ->action('Atur ulang kata sandi', $url)
                ->view(['emails.password-reset', 'emails.password-reset-text'], [
                    'name' => $user->name,
                    'expiresIn' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
                ]);
        });

        RateLimiter::for('password-email', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(8)
            ->by($request->ip())
            ->response(function (Request $request, array $headers) {
                $seconds = $headers['Retry-After'];
                $message = "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 429, $headers);
                }

                return response()->view('auth.form', [
                    'loginAlert' => $message,
                    'loginEmail' => $request->string('email')->toString(),
                ], 429, $headers);
            }));
    }
}
