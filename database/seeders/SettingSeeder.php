<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed default institution profile settings.
     */
    public function run(): void
    {
        if (Setting::query()->exists()) {
            return;
        }

        Setting::query()->create([
            'institution_name' => 'Dinas Komunikasi dan Informatika',
            'logo' => null,
            'address' => 'Jl. Merdeka Barat No. 12, Jakarta Pusat 10110',
            'phone' => '(021) 345-6789',
            'email' => 'resepsionis@diskominfo.go.id',
            'website' => 'https://diskominfo.go.id',
            'description' => 'Selamat datang di layanan Buku Tamu Digital. Silakan isi data kunjungan Anda dengan lengkap untuk kelancaran pelayanan dan administrasi tamu.',
        ]);
    }
}
