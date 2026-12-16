<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    public function send(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->withErrors(['email' => 'Pengiriman email reset belum tersedia.']);
        }

        try {
            Password::sendResetLink(['email' => Str::lower($data['email']), 'is_active' => true]);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Pengiriman email reset kata sandi gagal.', ['exception' => $exception::class]);
        }

        return back()->with('message', 'Jika email terdaftar dan aktif, tautan reset akan dikirim. Periksa kotak masuk dan folder spam.');
    }

    public function show(Request $request, string $token)
    {
        $email = $request->query('email');

        return response()->view('auth.password-reset', [
            'token' => $token,
            'email' => is_string($email) ? $email : '',
        ], headers: ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $data['email'] = Str::lower($data['email']);

        $status = Password::reset($data + ['is_active' => true], function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $user->id)->delete();
                }
            });

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.'])
                ->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('message', 'Kata sandi berhasil diubah. Silakan masuk kembali.');
    }
}
