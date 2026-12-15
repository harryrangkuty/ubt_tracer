<?php

namespace Database\Seeders;

use App\Services\UnitSyncService;
use Illuminate\Database\Seeder;

/**
 * Unit dari SI-DARA (sama seperti SIAKAD): {SIDARA_URL}/api/units -> tabel units,
 * lalu unit is_fakultas / is_prodi diturunkan menjadi Fakultas & Program Studi.
 * Bila SI-DARA tidak bisa dihubungi, seeder dilewati (FacultyStudyProgramSeeder memakai data contoh).
 * Bisa dijalankan ulang kapan saja: php artisan sidara:sync-units
 */
class UnitSeeder extends Seeder
{
    public function run(UnitSyncService $service): void
    {
        try {
            $stat = $service->sync();
            $this->command?->info("Unit SI-DARA: {$stat['units']} unit, {$stat['faculties']} fakultas, {$stat['study_programs']} prodi.");
        } catch (\Throwable $e) {
            $this->command?->warn('UnitSeeder dilewati, SI-DARA tidak dapat dihubungi: ' . $e->getMessage());
        }
    }
}
