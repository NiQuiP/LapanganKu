<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AuthController as Session;
use App\Http\Controllers\BookingController as Bookings;
use App\Http\Controllers\CourtController as Courts;
use App\Http\Controllers\MabarController;
use App\Http\Controllers\ManualPaymentController as ManualPayment;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\OwnerController as Owner;
use App\Http\Controllers\PasswordResetController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::get('/', [Courts::class, 'home'])->name('home');
Route::get('/lapangan', [Courts::class, 'index'])->name('courts.index');
Route::get('/lapangan/{court}', [Courts::class, 'show'])->name('courts.show');
Route::get('/open-mabar', [Courts::class, 'mabar'])->name('mabar');
Route::view('/bantuan', 'account.help')->name('help');
Route::post('/payments/midtrans/webhook', MidtransWebhookController::class)->name('midtrans.webhook');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.form')->name('login');
    Route::view('/register', 'auth.form')->name('register');
    Route::post('/login', [Session::class, 'login'])->middleware('throttle:login');
    Route::post('/register', [Session::class, 'register'])->middleware('throttle:5,1');
    Route::view('/lupa-password', 'auth.password-reset')->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'send'])->middleware('throttle:password-email')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
});
Route::post('/logout', [Session::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', RequireRole::class.':CUSTOMER'])->group(function () {
    Route::get('/booking', [Bookings::class, 'index'])->name('booking.index');
    Route::post('/booking', [Bookings::class, 'store'])->middleware('throttle:20,1')->name('booking.store');
    Route::get('/booking/{booking}', [Bookings::class, 'show'])->name('booking.show');
    Route::post('/booking/{booking}/batal', [Bookings::class, 'cancel'])->name('booking.cancel');
    Route::post('/booking/{booking}/ulasan', [Account::class, 'review'])->name('booking.review');
    Route::post('/booking/{booking}/mabar', [MabarController::class, 'store'])->name('mabar.store');
    Route::post('/open-mabar/{session}/gabung', [MabarController::class, 'join'])->name('mabar.join');
    Route::delete('/open-mabar/{session}/gabung', [MabarController::class, 'leave'])->name('mabar.leave');
    Route::delete('/open-mabar/{session}', [MabarController::class, 'cancel'])->name('mabar.cancel');
    Route::get('/checkout/{booking}', [Bookings::class, 'checkout'])->name('checkout');
    Route::post('/checkout/{booking}', [Bookings::class, 'payment'])->name('checkout.pay');
    Route::post('/checkout/{booking}/sync', [Bookings::class, 'syncPayment'])->middleware('throttle:12,1')->name('checkout.sync');
    Route::post('/pembayaran/{payment}/lapor', [ManualPayment::class, 'report'])->middleware('throttle:10,1')->name('payment.report');
    Route::post('/simulasi/{payment}', [Bookings::class, 'simulate'])->middleware('throttle:20,1')->name('payment.simulate');
    Route::get('/favorit', [Account::class, 'favorites'])->name('favorites');
    Route::match(['put', 'delete'], '/favorit', [Account::class, 'favorite'])->name('favorites.save');
});
Route::middleware(['auth', RequireRole::class])->group(function () {
    Route::view('/profil/pengaturan', 'account.settings')->name('profile.settings');
    Route::get('/profil', [Account::class, 'profile'])->name('profile');
    Route::patch('/profil', [Account::class, 'update'])->name('profile.save');
    Route::view('/profil/keamanan', 'account.security')->name('profile.security');
    Route::patch('/profil/keamanan', [Account::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.security.save');
    Route::get('/profil/privasi', [Account::class, 'privacy'])->name('profile.privacy');
    Route::patch('/profil/privasi', [Account::class, 'updatePrivacy'])->name('profile.privacy.save');
    Route::view('/profil/bantuan', 'account.settings-help')->name('profile.help');
    Route::get('/notifikasi', [Account::class, 'notifications'])->name('notifications');
    Route::patch('/notifikasi/{notification}', [Account::class, 'read'])->name('notifications.read');
});

Route::prefix('owner')->name('owner.')->middleware(['auth', RequireRole::class.':OWNER'])->group(function () {
    Route::get('/', [Owner::class, 'dashboard'])->name('dashboard');
    Route::get('/lapangan', [Owner::class, 'venues'])->name('venues');
    Route::get('/lapangan/baru', [Owner::class, 'newVenue'])->name('venues.new');
    Route::get('/lapangan/{venue}/edit', [Owner::class, 'editVenue'])->name('venues.edit');
    Route::post('/lapangan', [Owner::class, 'saveVenue'])->name('venues.store');
    Route::patch('/lapangan/{venue}', [Owner::class, 'saveVenue'])->name('venues.update');
    Route::post('/courts', [Owner::class, 'saveCourt'])->name('courts.store');
    Route::patch('/courts/{court}', [Owner::class, 'saveCourt'])->name('courts.update');
    Route::get('/jadwal', [Owner::class, 'schedule'])->name('slots');
    Route::post('/jadwal', [Owner::class, 'addSlots'])->name('slots.store');
    Route::patch('/jadwal/{slot}', [Owner::class, 'updateSlot'])->name('slots.update');
    Route::delete('/jadwal/{slot}', [Owner::class, 'deleteSlot'])->name('slots.delete');
    Route::get('/reservasi', [Owner::class, 'reservations'])->name('reservations');
    Route::get('/pendapatan', [Owner::class, 'dashboard'])->name('revenue');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', RequireRole::class.':ADMIN'])->group(function () {
    Route::get('/', [Admin::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [Admin::class, 'users'])->name('users');
    Route::patch('/users/{user}', [Admin::class, 'updateUser'])->name('users.update');
    Route::get('/mitra', [Admin::class, 'venues'])->name('venues');
    Route::patch('/mitra/{venue}', [Admin::class, 'updateVenue'])->name('venues.update');
    Route::get('/transaksi', [Admin::class, 'transactions'])->name('transactions');
    Route::post('/transaksi/{payment}/instruksi', [ManualPayment::class, 'instructions'])->name('payment.instructions');
    Route::post('/transaksi/{payment}/verifikasi', [ManualPayment::class, 'verify'])->name('payment.verify');
    Route::get('/audit', [Admin::class, 'audit'])->name('audit');
});

Route::prefix('api')->group(function () {
    Route::get('/courts', [Courts::class, 'index']);
    Route::get('/courts/{court}', [Courts::class, 'show']);
    Route::get('/courts/{court}/slots', [Courts::class, 'slots']);

    Route::middleware(['auth', RequireRole::class])->group(function () {
        Route::get('/me', [Account::class, 'profile']);
        Route::patch('/me', [Account::class, 'update']);
        Route::get('/notifications', [Account::class, 'notifications']);
        Route::patch('/notifications/{notification}', [Account::class, 'read']);
    });

    Route::middleware(['auth', RequireRole::class.':CUSTOMER'])->group(function () {
        Route::post('/bookings', [Bookings::class, 'store'])->middleware('throttle:20,1');
        Route::get('/bookings', [Bookings::class, 'index']);
        Route::get('/bookings/{booking}', [Bookings::class, 'show']);
        Route::post('/bookings/{booking}/cancel', [Bookings::class, 'cancel']);
        Route::post('/bookings/{booking}/payments', [Bookings::class, 'payment']);
        Route::post('/dev/payments/{payment}/simulate', [Bookings::class, 'simulate'])->middleware('throttle:20,1');
        Route::get('/favorites', [Account::class, 'favorites']);
        Route::match(['put', 'delete'], '/favorites', [Account::class, 'favorite']);
        Route::post('/bookings/{booking}/review', [Account::class, 'review']);
    });

    Route::prefix('owner')->middleware(['auth', RequireRole::class.':OWNER'])->group(function () {
        Route::get('/venues', [Owner::class, 'venues']);
        Route::post('/venues', [Owner::class, 'saveVenue']);
        Route::patch('/venues/{venue}', [Owner::class, 'saveVenue']);
        Route::get('/courts', [Owner::class, 'courts']);
        Route::post('/courts', [Owner::class, 'saveCourt']);
        Route::patch('/courts/{court}', [Owner::class, 'saveCourt']);
        Route::get('/slots', [Owner::class, 'schedule']);
        Route::post('/slots', [Owner::class, 'addSlots']);
        Route::patch('/slots/{slot}', [Owner::class, 'updateSlot']);
        Route::delete('/slots/{slot}', [Owner::class, 'deleteSlot']);
        Route::get('/bookings', [Owner::class, 'reservations']);
        Route::get('/dashboard', [Owner::class, 'dashboard']);
        Route::get('/revenue', [Owner::class, 'dashboard']);
    });

    Route::prefix('admin')->middleware(['auth', RequireRole::class.':ADMIN'])->group(function () {
        Route::get('/users', [Admin::class, 'users']);
        Route::patch('/users/{user}', [Admin::class, 'updateUser']);
        Route::get('/venues', [Admin::class, 'venues']);
        Route::patch('/venues/{venue}', [Admin::class, 'updateVenue']);
        Route::get('/transactions', [Admin::class, 'transactions']);
        Route::get('/dashboard', [Admin::class, 'dashboard']);
        Route::get('/audit', [Admin::class, 'audit']);
        Route::post('/transactions/{payment}/instructions', [ManualPayment::class, 'instructions']);
        Route::post('/transactions/{payment}/verify', [ManualPayment::class, 'verify']);
    });
});
