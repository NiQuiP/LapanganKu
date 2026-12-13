<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($data + ['is_active' => true])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }
        $request->session()->regenerate();

        return match ($request->user()->role) {
            'OWNER' => redirect()->route('owner.dashboard'),
            'ADMIN' => redirect()->route('admin.dashboard'),
            default => redirect()->intended($this->destination($request)),
        };
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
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
