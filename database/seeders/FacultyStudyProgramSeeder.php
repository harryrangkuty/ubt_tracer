<?php

namespace Database\Seeders;

use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * DATA CONTOH fakultas & prodi, HANYA dipakai bila unit SI-DARA belum tersinkron
 * (UnitSeeder gagal menghubungi SI-DARA). Setelah online jalankan: php artisan sidara:sync-units
 */
class FacultyStudyProgramSeeder extends Seeder
{
    public function run(): void
    {
        if (Faculty::whereNotNull('unit_id')->exists()) {
            $this->command?->info('Fakultas & prodi sudah dari unit SI-DARA, data contoh dilewati.');

            return;
        }

        $data = [
            ['FKES', 'Fakultas Kesehatan', '#f59e0b', [
                ['KEP', 'Keperawatan', 'S1', 8], ['NERS', 'Profesi Ners', 'Profesi', 2], ['KEB', 'Kebidanan', 'D3', 6],
                ['KESMAS', 'Kesehatan Masyarakat', 'S1', 8], ['FAR', 'Farmasi', 'S1', 8],
            ]],
            ['FEB', 'Fakultas Ekonomi dan Bisnis', '#f97316', [
                ['MNJ', 'Manajemen', 'S1', 8], ['AKT', 'Akuntansi', 'S1', 8],
            ]],
            ['FST', 'Fakultas Sains dan Teknologi', '#0ea5e9', [
                ['SI', 'Sistem Informasi', 'S1', 8], ['TI', 'Teknik Informatika', 'S1', 8],
            ]],
            ['PASCA', 'Program Pascasarjana', '#8b5cf6', [
                ['MKES', 'Magister Kesehatan Masyarakat', 'S2', 4],
            ]],
        ];

        foreach ($data as [$code, $name, $color, $prodis]) {
            $f = Faculty::updateOrCreate(['code' => $code], ['name' => $name, 'color' => $color, 'is_active' => true]);
            foreach ($prodis as [$pcode, $pname, $level, $sem]) {
                StudyProgram::updateOrCreate(['code' => $pcode], [
                    'faculty_id' => $f->id, 'name' => $pname, 'level' => $level, 'normal_semesters' => $sem, 'is_active' => true,
                ]);
            }
        }
    }
}
