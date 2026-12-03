<?php

namespace Database\Factories;

use App\Models\Guest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    protected $model = Guest::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $institutions = [
            'Dinas Komunikasi dan Informatika',
            'PT Nusantara Teknologi Mandiri',
            'Universitas Negeri Jakarta',
            'Kementerian Dalam Negeri',
            'CV Mitra Karya Sejahtera',
            'Bank Rakyat Indonesia',
            'Politeknik Negeri Bandung',
            'PT Telkom Indonesia Tbk',
            'Badan Pusat Statistik',
            'Media Cakrawala Nusantara',
        ];

        return [
            'name' => fake('id_ID')->name(),
            'nik' => fake()->numerify('3273############'),
            'institution' => fake()->randomElement($institutions),
            'phone' => '08' . fake()->numerify('##########'),
            'address' => fake('id_ID')->address(),
        ];
    }
}
