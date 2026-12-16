<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
