<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\SportType;
use App\Models\User;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sports = collect(['Futsal', 'Badminton', 'Basket', 'Voli'])->mapWithKeys(
            fn ($name) => [$name => SportType::firstOrCreate(['name' => $name])]
        );
        $mitraEmail = 'mitra@lapanganku.test';
        if (app()->environment('local', 'testing')) {
            if (! User::where('email', $mitraEmail)->exists()) {
                User::where('email', 'owner@lapanganku.test')->where('role', 'OWNER')
                    ->update(['email' => $mitraEmail]);
            }

            foreach (['CUSTOMER' => 'Pelanggan Demo', 'OWNER' => 'Mitra Demo', 'ADMIN' => 'Admin Demo'] as $role => $name) {
                $email = $role === 'OWNER' ? $mitraEmail : strtolower($role).'@lapanganku.test';
                $user = User::firstOrNew(['email' => $email]);
                if (! $user->exists) {
                    $user->forceFill(['name' => $name, 'role' => $role, 'password' => 'LapanganKu-Demo!'])->save();
                }
            }
        } elseif (! config('booking.demo_payments') || config('booking.payment_mode') !== 'mock') {
            return;
        }

        $owner = User::where('email', $mitraEmail)->where('role', 'OWNER')->first();
        if (! $owner) {
            return;
        }

        $venue = Venue::firstOrCreate(['name' => 'Arena Olahraga Jakarta', 'owner_id' => $owner->id], [
            'address' => 'Senayan, Jakarta Selatan', 'status' => 'APPROVED', 'description' => 'Venue olahraga indoor untuk latihan dan pertandingan.',
        ]);
        Venue::firstOrCreate(['name' => 'Venue Cilandak', 'owner_id' => $owner->id], [
            'address' => 'Cilandak, Jakarta Selatan', 'status' => 'PENDING', 'description' => 'Venue baru menunggu verifikasi.',
        ]);

        $today = CarbonImmutable::today('Asia/Jakarta');
        foreach ([
            ['Arena Futsal Senayan', 'Futsal', 'futsal', 175000],
            ['Court Badminton City', 'Badminton', 'badminton', 125000],
            ['Basket Point Arena', 'Basket', 'basket', 150000],
        ] as [$name, $sport, $photo, $price]) {
            $court = Court::firstOrCreate(['venue_id' => $venue->id, 'name' => $name], [
                'sport_type_id' => $sports[$sport]->id, 'description' => 'Lapangan indoor dengan pencahayaan yang nyaman untuk bermain bersama.',
                'price_per_hour' => $price, 'is_active' => true, 'facilities' => ['Parkir luas', 'Ruang ganti', 'Toilet bersih', 'Wi-Fi'],
            ]);
            $court->images()->firstOrCreate(['image_url' => '/images/'.$photo.'.webp'], ['sort_order' => 0]);
            for ($day = 0; $day < 14; $day++) {
                for ($hour = 9; $hour < 21; $hour++) {
                    $start = $today->addDays($day)->addHours($hour)->utc();
                    $court->slots()->firstOrCreate(['start_at' => $start], [
                        'end_at' => $start->addHour(), 'price' => $court->price_per_hour, 'status' => 'AVAILABLE',
                    ]);
                }
            }
        }
    }
}
