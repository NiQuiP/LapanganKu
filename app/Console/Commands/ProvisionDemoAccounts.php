<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProvisionDemoAccounts extends Command
{
    protected $signature = 'demo:provision-accounts';

    protected $description = 'Provision distinct demo credentials for the three application roles';

    public function handle(): int
    {
        if (! config('booking.demo_payments') || config('booking.payment_mode') !== 'mock' || ! $this->input->isInteractive()) {
            $this->error('Jalankan perintah ini di terminal interaktif pada lingkungan demo dengan pembayaran simulasi.');

            return self::FAILURE;
        }

        $accounts = [
            'CUSTOMER' => ['customer@lapanganku.test', 'Pelanggan Demo'],
            'OWNER' => ['mitra@lapanganku.test', 'Mitra Demo'],
            'ADMIN' => ['admin@lapanganku.test', 'Admin Demo'],
        ];

        if (User::whereIn('email', array_column($accounts, 0))->exists()) {
            $this->error('Salah satu alamat email demo sudah terdaftar.');

            return self::FAILURE;
        }

        $passwords = [];
        foreach (array_keys($accounts) as $role) {
            $password = $this->secret("Kata sandi {$role}", false);
            if (! is_string($password) || strlen($password) < 16 || strlen($password) > 72 || in_array($password, $passwords, true)) {
                $this->error('Gunakan kata sandi berbeda untuk setiap akun, masing-masing sepanjang 16–72 byte.');

                return self::FAILURE;
            }
            $passwords[$role] = $password;
        }

        DB::transaction(function () use ($accounts, $passwords) {
            foreach ($accounts as $role => [$email, $name]) {
                (new User)->forceFill([
                    'email' => $email, 'name' => $name, 'role' => $role, 'password' => $passwords[$role],
                ])->save();
            }
        });

        $this->info('Tiga akun demo berhasil dibuat.');

        return self::SUCCESS;
    }
}
