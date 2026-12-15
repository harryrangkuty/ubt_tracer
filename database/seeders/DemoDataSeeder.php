<?php

namespace Database\Seeders;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\Employer;
use App\Models\MasterData\StudyProgram;
use App\Models\Portal\JobVacancy;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\InvitationService;
use App\Services\ResponseService;
use Faker\Factory;
use Illuminate\Database\Seeder;

/**
 * DATA CONTOH untuk mencoba dashboard & analitik.
 * Jalankan: php artisan db:seed --class=DemoDataSeeder
 * Hapus: php artisan migrate:fresh --seed (tanpa DemoDataSeeder)
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('id_ID');
        mt_srand(2025);
        $year = (int) now()->year;
        $prodis = StudyProgram::all();

        // ===== Alumni =====
        foreach ([$year - 3, $year - 2, $year - 1] as $gy) {
            foreach ($prodis as $p) {
                $n = $p->level === 'S2' ? 8 : mt_rand(14, 26);
                for ($i = 0; $i < $n; $i++) {
                    $gender = mt_rand(0, 100) < 62 ? 'P' : 'L';
                    Alumni::create([
                        'study_program_id' => $p->id,
                        'nim' => substr((string) ($gy - 4), 2) . str_pad((string) $p->id, 2, '0', STR_PAD_LEFT) . str_pad((string) mt_rand(1, 99999), 5, '0', STR_PAD_LEFT) . $i,
                        'name' => $faker->name($gender === 'L' ? 'male' : 'female'),
                        'gender' => $gender,
                        'birth_place' => $faker->city,
                        'birth_date' => $faker->dateTimeBetween('-30 years', '-22 years')->format('Y-m-d'),
                        'email' => $faker->unique()->safeEmail,
                        'phone' => '08' . mt_rand(11, 99) . mt_rand(1000000, 9999999),
                        'city' => $faker->randomElement(['Kota Medan', 'Kab. Deli Serdang', 'Kota Binjai', 'Kota Pematangsiantar', 'Kab. Langkat']),
                        'province' => 'Sumatera Utara',
                        'entry_year' => $gy - (int) ceil($p->normal_semesters / 2),
                        'graduation_year' => $gy,
                        'graduation_date' => "{$gy}-" . $faker->randomElement(['03', '08', '11']) . '-15',
                        'graduation_period' => "Wisuda {$gy}",
                        'gpa' => round(mt_rand(280, 395) / 100, 2),
                    ]);
                }
            }
        }

        // ===== Invitations + responses =====
        $periods = TracerPeriod::where('stage', '!=', 'user_survey')->get();
        foreach ($periods as $period) {
            InvitationService::generateForPeriod($period);
            $invs = Invitation::where('tracer_period_id', $period->id)->with('alumni.studyProgram')->get();
            foreach ($invs as $inv) {
                $roll = mt_rand(1, 100);
                if ($roll <= 85) {
                    InvitationService::markSent($inv, mt_rand(0, 1) ? 'email' : 'whatsapp');
                }
                if ($roll <= 42) {
                    $this->respond($inv, $period, $faker);
                } elseif ($roll <= 50) {
                    $inv->update(['status' => 'opened', 'opened_at' => now()->subDays(mt_rand(1, 20))]);
                }
            }
        }

        // ===== Employers + employer survey =====
        $userPeriod = TracerPeriod::where('stage', 'user_survey')->first();
        if ($userPeriod) {
            $working = Response::where('target', 'alumni')->where('status', 'submitted')->whereIn('employment_status', ['bekerja', 'freelance'])
                ->whereNotNull('company_name')->with('alumni.studyProgram')->inRandomOrder()->limit(45)->get();
            foreach ($working as $r) {
                $emp = Employer::create([
                    'company_name' => $r->company_name, 'company_type' => $r->company_type, 'sector' => $r->sector,
                    'province' => $r->work_province, 'contact_name' => $faker->name, 'contact_position' => $faker->randomElement(['HRD Manager', 'Kepala Bagian', 'Direktur', 'Supervisor']),
                    'email' => $faker->unique()->companyEmail, 'phone' => '08' . mt_rand(11, 99) . mt_rand(1000000, 9999999),
                ]);
                $inv = Invitation::create(['tracer_period_id' => $userPeriod->id, 'target' => 'employer', 'alumni_id' => $r->alumni_id, 'employer_id' => $emp->id, 'email' => $emp->email, 'phone' => $emp->phone]);
                InvitationService::markSent($inv, 'email');
                if (mt_rand(1, 100) <= 70) {
                    $resp = Response::create([
                        'tracer_period_id' => $userPeriod->id, 'questionnaire_id' => $userPeriod->questionnaire_id, 'target' => 'employer',
                        'alumni_id' => $r->alumni_id, 'employer_id' => $emp->id, 'invitation_id' => $inv->id,
                        'study_program_id' => $r->study_program_id, 'graduation_year' => $r->graduation_year,
                    ]);
                    $base = mt_rand(2, 4);
                    $k = [];
                    for ($i = 1; $i <= 7; $i++) {
                        $k["K$i"] = (string) max(1, min(4, $base + mt_rand(-1, 1) + ($i === 3 ? -1 : 0)));
                    }
                    ResponseService::save($resp, [
                        'P1' => ['value' => $emp->company_name], 'P2' => ['value' => $this->typeKey($r->company_type)], 'P3' => ['value' => 'kesehatan'],
                        'P4' => ['value' => $emp->contact_name], 'P5' => ['value' => $emp->contact_position], 'P6' => ['value' => $emp->email],
                        'P7' => ['value' => $r->work_province ?: 'Sumatera Utara'], 'P8' => ['value' => $r->alumni?->name], 'P9' => ['value' => $r->alumni?->studyProgram?->full_name],
                        'P10' => ['value' => $faker->randomElement(['lt1', '1-2', '2-3'])], 'P11' => ['value' => $r->job_position],
                        'K' => ['value' => $k],
                        'P12' => ['value' => $faker->randomElement(['sangat_sesuai', 'sesuai', 'sesuai', 'kurang_sesuai'])],
                        'P13' => ['value' => $faker->randomElement(['ya', 'ya', 'ya', 'mungkin'])],
                        'P14' => ['value' => $faker->randomElements(['etika', 'keahlian', 'bahasa', 'ti', 'komunikasi', 'tim', 'pengembangan'], 2)],
                        'P15' => ['value' => $faker->randomElement(['Tingkatkan kemampuan bahasa Inggris lulusan.', 'Lulusan sudah baik, pertahankan.', 'Perbanyak praktik lapangan.'])],
                    ], true);
                    $resp->update(['submitted_at' => now()->subDays(mt_rand(0, 60))]);
                }
            }
        }

        // ===== Lowongan =====
        $jobs = [
            ['Perawat Pelaksana', 'RS Swasta Medan', 'Medan', 'Penuh Waktu', 'Rp 4 - 6 jt'],
            ['Staff Akuntansi', 'PT Perkebunan Nusantara', 'Medan', 'Penuh Waktu', 'Rp 5 - 7 jt'],
            ['Apoteker Penanggung Jawab', 'Apotek Sehat Group', 'Binjai', 'Penuh Waktu', 'Rp 6 - 8 jt'],
            ['Programmer Web (Laravel)', 'Startup Digital Sumut', 'Remote', 'contract', 'Rp 6 - 10 jt'],
            ['Bidan Klinik Pratama', 'Klinik Ibu & Anak', 'Deli Serdang', 'Penuh Waktu', 'Rp 3,5 - 5 jt'],
            ['Management Trainee', 'Bank BUMN', 'Medan', 'Penuh Waktu', 'Kompetitif'],
        ];
        foreach ($jobs as [$t, $c, $l, $type, $sal]) {
            JobVacancy::create([
                'title' => $t, 'company_name' => $c, 'location' => $l, 'employment_type' => $type, 'salary_range' => $sal,
                'description' => "Dibutuhkan {$t} untuk {$c}. Terbuka untuk alumni Universitas Bunda Thamrin.",
                'apply_url' => 'https://ubtsu.ac.id', 'deadline' => now()->addDays(mt_rand(10, 60))->toDateString(), 'is_active' => true,
            ]);
        }
    }

    protected function typeKey($label): string
    {
        return match (true) {
            str_contains((string) $label, 'pemerintah') => 'pemerintah',
            str_contains((string) $label, 'asing') => 'asing',
            str_contains((string) $label, 'nirlaba') => 'nirlaba',
            str_contains((string) $label, 'mandiri') => 'wiraswasta',
            default => 'swasta',
        };
    }

    protected function respond(Invitation $inv, TracerPeriod $period, $faker): void
    {
        $al = $inv->alumni;
        $p = $al->studyProgram;
        $isHealth = in_array($p->code, ['KEP', 'NERS', 'KEB', 'KESMAS', 'FAR', 'MKES']);

        $status = $this->pick(['bekerja' => 62, 'wiraswasta' => 10, 'freelance' => 6, 'mencari' => 13, 'studi' => 6, 'tidak' => 3]);
        $employed = in_array($status, ['bekerja', 'wiraswasta', 'freelance']);
        $further = $status === 'studi' || mt_rand(1, 100) <= 8 ? 'ya' : 'tidak';
        $waiting = $employed ? $this->pick(['sebelum' => 14, 'lt1' => 16, '1-3' => 30, '4-6' => 20, '7-12' => 13, 'gt12' => 7]) : 'belum';
        $match = $this->pick($isHealth ? ['sangat_sesuai' => 52, 'cukup_sesuai' => 30, 'kurang_sesuai' => 12, 'tidak_sesuai' => 6] : ['sangat_sesuai' => 35, 'cukup_sesuai' => 35, 'kurang_sesuai' => 20, 'tidak_sesuai' => 10]);
        $baseSat = mt_rand(3, 4);

        $d = [];
        for ($i = 1; $i <= 12; $i++) {
            $d["D$i"] = (string) max(1, min(5, $baseSat + mt_rand(-1, 1) + (in_array($i, [3, 6]) ? -1 : 0)));
        }
        $e = [];
        for ($i = 1; $i <= 18; $i++) {
            $m = max(1, min(5, mt_rand(3, 4) + (in_array($i, [4, 16, 17]) ? -1 : 0)));
            $e["E$i"] = ['a' => (string) $m, 'b' => (string) max(1, min(5, $m + mt_rand(0, 1) + (in_array($i, [4, 5, 7, 11]) ? 1 : 0)))];
        }

        $companies = $isHealth
            ? ['RSUP H. Adam Malik', 'RS Columbia Asia', 'Puskesmas Medan Johor', 'Klinik Pratama Sehat', 'Kimia Farma', 'RS Royal Prima']
            : ['PT Bank Sumut', 'PT Telkom Indonesia', 'PT PLN (Persero)', 'CV Maju Bersama', 'PT Indomarco', 'Kantor Akuntan Publik'];
        $type = $status === 'wiraswasta' ? 'wiraswasta' : $this->pick(['swasta' => 55, 'pemerintah' => 30, 'asing' => 8, 'nirlaba' => 7]);

        $answers = [
            'A1' => ['value' => $al->name], 'A2' => ['value' => $al->gender], 'A3' => ['value' => $al->birth_date?->format('Y-m-d')],
            'A4' => ['value' => $al->phone], 'A5' => ['value' => $al->email], 'A6a' => ['value' => 'Sumatera Utara'], 'A6b' => ['value' => $al->city],
            'A7' => ['value' => 'ya'],
            'B1' => ['value' => (string) $al->gpa], 'B2' => ['value' => $this->pick(['kurang' => 5, 'tepat' => 75, 'lebih' => 20])],
            'B3' => ['value' => $further], 'B4' => ['value' => 'S2'], 'B5' => ['value' => 'Universitas Sumatera Utara'],
            'B6' => ['value' => $waiting],
            'B7' => ['value' => $this->pick(['gaji' => 25, 'bidang' => 30, 'lokasi' => 15, 'reputasi' => 10, 'karir' => 20])],
            'B8' => ['value' => $this->pick(['iklan' => 30, 'relasi' => 25, 'jobfair' => 10, 'magang' => 15, 'langsung' => 15, 'wirausaha' => 5])],
            'C1' => ['value' => $status],
            'C2' => ['value' => $status === 'wiraswasta' ? 'Usaha ' . $faker->lastName : $faker->randomElement($companies)],
            'C3' => ['value' => $type],
            'C4' => ['value' => $isHealth ? 'kesehatan' : $faker->randomElement(['keuangan', 'ti', 'perdagangan', 'pendidikan'])],
            'C5' => ['value' => $isHealth ? $faker->randomElement(['Perawat', 'Bidan', 'Apoteker', 'Staf Promkes']) : $faker->randomElement(['Staf Keuangan', 'Programmer', 'Admin', 'Analis'])],
            'C6a' => ['value' => $this->pick(['Sumatera Utara' => 78, 'DKI Jakarta' => 8, 'Riau' => 6, 'Aceh' => 5, 'Kepulauan Riau' => 3])],
            'C6b' => ['value' => 'Kota Medan'],
            'C7' => ['value' => $this->pick(['lt2' => 10, '2-4' => 38, '4-7' => 32, '7-10' => 12, '10-15' => 6, 'gt15' => 2])],
            'C8' => ['value' => $match],
            'C9' => ['value' => $this->pick(['tidak_tersedia' => 50, 'gaji_rendah' => 20, 'tertarik_lain' => 15, 'mudah' => 15])],
            'C10' => ['value' => $this->pick(['wajib' => 65, 'lebih_baik' => 28, 'tidak_perlu' => 7])],
            'C11' => ['value' => mt_rand(0, 1) ? 'ya' : 'tidak'],
            'C12' => ['value' => $status === 'studi' ? 'studi' : 'mencari'],
            'D' => ['value' => $d],
            'E' => ['value' => $e],
            'F1' => ['value' => $faker->randomElements(['dosen', 'kurikulum', 'fasilitas', 'industri', 'karir', 'kemahasiswaan', 'administrasi'], mt_rand(1, 3))],
            'F2' => ['value' => (string) $this->pick(['5' => 30, '4' => 45, '3' => 18, '2' => 5, '1' => 2])],
            'F4' => ['value' => mt_rand(0, 1) ? 'ya' : 'tidak'],
            'F5' => ['value' => $faker->randomElement(['Perbanyak kerja sama dengan rumah sakit dan industri.', 'Fasilitas laboratorium perlu ditingkatkan.', 'Pelatihan soft skill dan bahasa Inggris sebelum lulus.', 'Layanan karir lebih aktif membagikan info lowongan.', ''])],
            'G1' => ['value' => 'tidak'],
        ];

        $resp = Response::create([
            'tracer_period_id' => $period->id, 'questionnaire_id' => $period->questionnaire_id, 'target' => 'alumni',
            'alumni_id' => $al->id, 'invitation_id' => $inv->id, 'study_program_id' => $al->study_program_id,
            'graduation_year' => $al->graduation_year, 'source' => mt_rand(1, 100) <= 92 ? 'online' : 'manual',
        ]);
        ResponseService::save($resp, $answers, true);
        $resp->update(['submitted_at' => now()->subDays(mt_rand(0, 300))]);
    }

    protected function pick(array $weights): string
    {
        $r = mt_rand(1, array_sum($weights));
        foreach ($weights as $k => $w) {
            $r -= $w;
            if ($r <= 0) {
                return (string) $k;
            }
        }

        return (string) array_key_first($weights);
    }
}
