<?php

namespace Database\Factories;

use App\Models\Guest;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    protected $model = Visit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $purposes = [
            'Konsultasi Layanan Publik',
            'Koordinasi Program Kerja',
            'Pengantaran Dokumen Resmi',
            'Rapat Pembahasan Anggaran',
            'Kunjungan Kerja / Studi Banding',
            'Permohonan Informasi Publik',
            'Audit & Evaluasi Sistem',
            'Wawancara & Liputan Media',
        ];

        $persons = [
            'Kepala Bagian Umum',
            'Sekretaris Dinas',
            'Kepala Bidang Layanan TI',
            'Staf Tata Usaha',
            'Kasubbag Kepegawaian',
            'Kepala Subdirektorat Operasional',
        ];

        $date = fake()->dateTimeBetween('-90 days', 'now');

        return [
            'visit_number' => Visit::generateVisitNumber((int) $date->format('Y')),
            'guest_id' => Guest::factory(),
            'purpose' => fake()->randomElement($purposes),
            'person_to_meet' => fake()->randomElement($persons),
            'visit_date' => $date->format('Y-m-d'),
            'check_in_time' => fake()->time('H:i'),
            'signature' => null,
            'status' => fake()->randomElement(Visit::STATUSES),
        ];
    }
}
