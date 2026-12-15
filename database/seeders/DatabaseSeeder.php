<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ApplicationMenuSeeder::class,
            ConfigurationSeeder::class,
            MasterUserSeeder::class,
            UnitSeeder::class,                 // unit SI-DARA -> fakultas & prodi
            FacultyStudyProgramSeeder::class,  // data contoh, hanya bila SI-DARA tidak terjangkau
            AlumniQuestionnaireSeeder::class,
            EmployerQuestionnaireSeeder::class,
            MessageTemplateSeeder::class,
            TracerPeriodSeeder::class,
        ]);

        // Data contoh (alumni, respons, lowongan) untuk mencoba dashboard:
        // php artisan db:seed --class=DemoDataSeeder
    }
}
