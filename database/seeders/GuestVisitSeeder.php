<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\Visit;
use Illuminate\Database\Seeder;

class GuestVisitSeeder extends Seeder
{
    /**
     * Seed realistic sample guests and visits for dashboard analytics.
     */
    public function run(): void
    {
        if (Visit::query()->exists()) {
            return;
        }

        $sampleGuests = [
            [
                'name' => 'Ahmad Fauzi',
                'nik' => '3171041205920001',
                'institution' => 'PT Nusantara Teknologi Mandiri',
                'phone' => '081234567890',
                'address' => 'Jl. Sudirman Kav. 45, Jakarta Selatan',
            ],
            [
                'name' => 'Siti Nurhaliza',
                'nik' => '3273015508950002',
                'institution' => 'Universitas Padjadjaran',
                'phone' => '081345678901',
                'address' => 'Jl. Dipatiukur No. 35, Bandung',
            ],
            [
                'name' => 'Budi Santoso',
                'nik' => '3578022003880003',
                'institution' => 'Dinas Pendidikan Provinsi',
                'phone' => '081567890123',
                'address' => 'Jl. Ahmad Yani No. 88, Surabaya',
            ],
            [
                'name' => 'Dewi Lestari',
                'nik' => '3174056411910004',
                'institution' => 'CV Mitra Karya Sejahtera',
                'phone' => '082112233445',
                'address' => 'Jl. TB Simatupang No. 19, Jakarta Selatan',
            ],
            [
                'name' => 'Rizky Pratama',
                'nik' => '3275031807970005',
                'institution' => 'PT Telkom Indonesia Tbk',
                'phone' => '085298765432',
                'address' => 'Jl. Gatot Subroto No. 52, Jakarta Pusat',
            ],
            [
                'name' => 'Nadia Kusuma',
                'nik' => '3471084902940006',
                'institution' => 'Badan Pusat Statistik',
                'phone' => '081908765432',
                'address' => 'Jl. Dr. Sutomo No. 6-8, Jakarta Pusat',
            ],
            [
                'name' => 'Hendra Wijaya',
                'nik' => null,
                'institution' => 'Media Cakrawala Nusantara',
                'phone' => '081776655443',
                'address' => 'Jl. Kebon Sirih No. 14, Jakarta Pusat',
            ],
            [
                'name' => 'Putri Rahayu',
                'nik' => '3276027109960008',
                'institution' => 'Bank Mandiri Tbk',
                'phone' => '087811223344',
                'address' => 'Jl. Jenderal Gatot Subroto Kav. 36-38, Jakarta',
            ],
        ];

        $guests = collect($sampleGuests)->map(fn (array $data) => Guest::query()->create($data));

        $purposes = [
            'Konsultasi Layanan Publik',
            'Koordinasi Program Kerja',
            'Pengantaran Dokumen Resmi',
            'Rapat Pembahasan Anggaran',
            'Kunjungan Kerja / Studi Banding',
            'Permohonan Informasi Publik',
        ];

        $persons = [
            'Kepala Bagian Umum',
            'Sekretaris Dinas',
            'Kepala Bidang Layanan TI',
            'Staf Tata Usaha',
            'Kasubbag Kepegawaian',
        ];

        // Distribute visits across past months, this month, this week, and today
        $dayOffsets = [
            0, 0, 0, // 3 visits today
            1, 1, 2, 3, 4, // this week
            6, 9, 12, 15, 18, // this month / recent
            32, 38, 45, 55, 68, 80, 95, 110, // previous months
        ];

        foreach ($dayOffsets as $index => $daysAgo) {
            $visitDate = now()->subDays($daysAgo);
            $guest = $guests[$index % $guests->count()];
            $status = match (true) {
                $daysAgo === 0 && $index === 0 => Visit::STATUS_WAITING,
                $daysAgo === 0 && $index === 1 => Visit::STATUS_VISITING,
                default => Visit::STATUS_COMPLETED,
            };

            Visit::query()->create([
                'visit_number' => Visit::generateVisitNumber((int) $visitDate->format('Y')),
                'guest_id' => $guest->id,
                'purpose' => $purposes[$index % count($purposes)],
                'person_to_meet' => $persons[$index % count($persons)],
                'visit_date' => $visitDate->format('Y-m-d'),
                'check_in_time' => sprintf('%02d:%02d:00', 8 + ($index % 8), ($index * 15) % 60),
                'signature' => null,
                'status' => $status,
            ]);
        }
    }
}
