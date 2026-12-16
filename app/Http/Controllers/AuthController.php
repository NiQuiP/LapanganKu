<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        $attemptKey = 'login:'.hash('sha256', $data['email'].'|'.$request->ip());
        $lockKey = $attemptKey.':lock';

        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $seconds = RateLimiter::availableIn($lockKey);

            return $this->loginLockResponse($request, "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.", $seconds);
        }

        if (! Auth::attempt($data + ['is_active' => true])) {
            if (RateLimiter::hit($attemptKey, 60) === 3) {
                RateLimiter::hit($lockKey, 60);
                RateLimiter::clear($attemptKey);

                return $this->loginLockResponse($request, 'Login gagal 3 kali. Tunggu 60 detik sebelum mencoba lagi.', 60);
            }

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }

        RateLimiter::clear($attemptKey);
        $request->session()->regenerate();

        return match ($request->user()->role) {
            'OWNER' => redirect()->route('owner.dashboard'),
            'ADMIN' => redirect()->route('admin.dashboard'),
            default => redirect()->intended($this->destination($request)),
        };
    }

    private function loginLockResponse(Request $request, string $message, int $seconds)
    {
        $headers = ['Retry-After' => $seconds];

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, $headers);
        }

        return response()->view('auth.form', [
            'loginAlert' => $message,
            'loginEmail' => $request->input('email'),
        ], 429, $headers);
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = Validator::make($request->all(), [
            'name' => ['bail', 'required', 'string', 'max:120'],
            'email' => ['bail', 'required', 'email', 'max:255', 'unique:users'],
            'password' => ['bail', 'required', 'confirmed', Password::min(8)],
        ], ['email.unique' => 'Alamat email sudah digunakan.'])
            ->stopOnFirstFailure()
            ->validate();
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->intended($this->destination($request));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function destination(Request $request): string
    {
        $court = $request->query('court');
        $date = $request->query('date');
        if (is_string($court) && Str::isUuid($court) && is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return route('courts.show', ['court' => $court, 'date' => $date]).'#jadwal';
        }

        return route('home');
    }
}
