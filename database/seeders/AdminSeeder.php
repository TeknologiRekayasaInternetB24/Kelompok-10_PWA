<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Buat akun admin tunggal dari kredensial .env.
     */
    public function run(): void
    {
        $email = trim((string) config('catat_bebek.admin.email'));
        $password = (string) config('catat_bebek.admin.password');

        if ($email === '') {
            throw new RuntimeException('ADMIN_EMAIL wajib diisi sebelum menjalankan AdminSeeder.');
        }

        if (trim($password) === '') {
            throw new RuntimeException(
                'ADMIN_PASSWORD wajib diisi sebelum menjalankan AdminSeeder. '
                .'Gunakan kata sandi yang kuat dan jangan memakai nilai bawaan.'
            );
        }

        if (app()->isProduction() && strtolower(trim($password)) === 'password') {
            throw new RuntimeException(
                'ADMIN_PASSWORD tidak boleh bernilai "password" di produksi. '
                .'Gunakan kata sandi yang kuat.'
            );
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => (string) config('catat_bebek.admin.name'),
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );
    }
}
