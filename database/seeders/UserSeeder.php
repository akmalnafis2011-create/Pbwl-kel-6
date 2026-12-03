<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed default admin accounts.
     */
    public function run(): void
    {
        // PERINGATAN KEAMANAN: Akun default ini hanya untuk pengembangan (development).
        // Segera ubah email dan password sebelum aplikasi dijalankan di lingkungan production!
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator Utama',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        // Akun petugas resepsionis contoh untuk pengujian manajemen admin.
        // Harap hapus atau ganti password sebelum production.
        User::query()->updateOrCreate(
            ['email' => 'petugas@example.com'],
            [
                'name' => 'Petugas Resepsionis',
                'username' => 'petugas',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]
        );
    }
}
