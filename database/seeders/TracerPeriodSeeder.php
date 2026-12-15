<?php

namespace Database\Seeders;

use App\Models\Tracer\Questionnaire;
use App\Models\Tracer\TracerPeriod;
use Illuminate\Database\Seeder;

class TracerPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->year;
        $alumniQ = Questionnaire::where('code', 'TS-ALUMNI-2025')->value('id');
        $employerQ = Questionnaire::where('code', 'TS-PENGGUNA-2025')->value('id');

        TracerPeriod::updateOrCreate(['name' => "Tracer Study {$year} - Lulusan " . ($year - 2)], [
            'stage' => 'tracer_2', 'year' => $year, 'questionnaire_id' => $alumniQ,
            'graduation_year_from' => $year - 2, 'graduation_year_to' => $year - 2,
            'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->addMonths(3)->endOfMonth()->toDateString(),
            'target_response_rate' => 30, 'status' => 'open', 'allow_public_access' => true,
            'description' => 'Tracer Study 2 (24 bulan setelah kelulusan) sesuai Pedoman BAB III.',
        ]);

        TracerPeriod::updateOrCreate(['name' => "Tracer Study {$year} - Lulusan " . ($year - 1)], [
            'stage' => 'tracer_1', 'year' => $year, 'questionnaire_id' => $alumniQ,
            'graduation_year_from' => $year - 1, 'graduation_year_to' => $year - 1,
            'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->addMonths(3)->endOfMonth()->toDateString(),
            'target_response_rate' => 30, 'status' => 'open', 'allow_public_access' => true,
            'description' => 'Tracer Study 1 (12 bulan setelah kelulusan).',
        ]);

        // lulusan tahun berjalan: exit survey / pre-tracer saat dan setelah wisuda
        TracerPeriod::updateOrCreate(['name' => "Exit Survey {$year} - Lulusan {$year}"], [
            'stage' => 'exit_survey', 'year' => $year, 'questionnaire_id' => $alumniQ,
            'graduation_year_from' => $year, 'graduation_year_to' => $year,
            'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->addMonths(3)->endOfMonth()->toDateString(),
            'target_response_rate' => 30, 'status' => 'open', 'allow_public_access' => true,
            'description' => 'Exit survey untuk lulusan tahun berjalan (saat yudisium / wisuda).',
        ]);

        TracerPeriod::updateOrCreate(['name' => "Survei Pengguna Lulusan {$year}"], [
            'stage' => 'user_survey', 'year' => $year, 'questionnaire_id' => $employerQ,
            'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->addMonths(4)->endOfMonth()->toDateString(),
            'target_response_rate' => 30, 'status' => 'open', 'allow_public_access' => true,
            'description' => 'Penilaian kinerja lulusan oleh atasan / instansi.',
        ]);
    }
}
