<?php

namespace App\Services;

use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sinkron unit dari SI-DARA lalu turunkan menjadi Fakultas (is_fakultas) dan Program Studi (is_prodi).
 * Data yang diisi manual di Tracer (kode PDDikti, akreditasi, kaprodi, warna) tidak ditimpa.
 */
class UnitSyncService
{
    /** Ambil {SIDARA_URL}/api/units dan simpan ke tabel units. Mengembalikan jumlah unit. */
    public function fetchFromSidara(): int
    {
        $response = Http::acceptJson()
            ->withoutVerifying()
            ->timeout(30)
            ->get(rtrim(config('services.sidara.url'), '/') . '/api/units');

        if (! $response->successful()) {
            throw new \RuntimeException('SI-DARA /api/units membalas HTTP ' . $response->status());
        }

        $rows = $response->json('data');
        if (! is_array($rows)) {
            throw new \RuntimeException('Format respons /api/units tidak dikenali (tidak ada "data").');
        }

        $date = fn ($v) => $v ? Carbon::parse($v)->format('Y-m-d H:i:s') : null;
        $count = 0;

        DB::transaction(function () use ($rows, $date, &$count) {
            foreach ($rows as $item) {
                if (! isset($item['id'], $item['name'])) {
                    continue;
                }

                DB::table('units')->updateOrInsert(['id' => $item['id']], [
                    'parent' => $item['parent'] ?? null,
                    'code' => $item['code'] ?? null,
                    'name' => $item['name'],
                    'type' => $item['type'] ?? null,
                    'nim_label' => $item['nim_label'] ?? null,
                    'level' => $item['level'] ?? null,
                    'is_active' => (bool) ($item['is_active'] ?? true),
                    'is_satker' => (bool) ($item['is_satker'] ?? false),
                    'is_fakultas' => (bool) ($item['is_fakultas'] ?? false),
                    'is_prodi' => (bool) ($item['is_prodi'] ?? false),
                    'created_at' => $date($item['created_at'] ?? null) ?? now(),
                    'updated_at' => $date($item['updated_at'] ?? null) ?? now(),
                    'deleted_at' => $date($item['deleted_at'] ?? null),
                ]);
                $count++;
            }
        });

        return $count;
    }

    /** Buat / perbarui Fakultas & Program Studi dari tabel units. */
    public function syncAcademic(): array
    {
        $units = Unit::withTrashed()->get()->keyBy('id');
        $stat = ['faculties' => 0, 'study_programs' => 0, 'skipped' => 0];

        DB::transaction(function () use ($units, &$stat) {
            foreach ($units->where('is_fakultas', true) as $unit) {
                $this->upsertFaculty($unit);
                $stat['faculties']++;
            }

            foreach ($units->where('is_prodi', true) as $unit) {
                $faculty = $this->facultyFor($unit, $units);
                if (! $faculty) {
                    $stat['skipped']++;
                    continue;
                }
                $this->upsertStudyProgram($unit, $faculty);
                $stat['study_programs']++;
            }
        });

        return $stat;
    }

    /** Ambil dari SI-DARA + turunkan ke fakultas/prodi. */
    public function sync(): array
    {
        $units = $this->fetchFromSidara();

        return ['units' => $units] + $this->syncAcademic();
    }

    /**
     * Dipakai saat login SSO: bila unit_id belum dikenal, coba sinkron ulang (paling sering 1x / 10 menit).
     */
    public function syncIfUnknown($unitId): void
    {
        if (! $unitId || StudyProgram::where('unit_id', $unitId)->exists()) {
            return;
        }
        if (! Cache::add('sidara-units-autosync', 1, now()->addMinutes(10))) {
            return;
        }

        try {
            $this->sync();
        } catch (\Throwable $e) {
            logger('Sinkron unit SI-DARA gagal: ' . $e->getMessage());
        }
    }

    protected function upsertFaculty(Unit $unit): Faculty
    {
        $faculty = Faculty::withTrashed()->where('unit_id', $unit->id)->first()
            ?? ($unit->code ? Faculty::withTrashed()->whereNull('unit_id')->where('code', $unit->code)->first() : null)
            ?? new Faculty(['color' => $this->color(Faculty::withTrashed()->count())]);

        if (! $faculty->exists) {
            $faculty->code = $this->uniqueCode(Faculty::class, $unit->code, $unit->id);
        }

        $faculty->unit_id = $unit->id;
        $faculty->name = $unit->name;
        $faculty->is_active = $unit->is_active && ! $unit->deleted_at;
        if ($faculty->trashed() && ! $unit->deleted_at) {
            $faculty->deleted_at = null;
        }
        $faculty->save();

        return $faculty;
    }

    /** Fakultas induk: naik lewat parent sampai unit is_fakultas. */
    protected function facultyFor(Unit $unit, $units): ?Faculty
    {
        $seen = [];
        $p = $units->get($unit->parent);
        while ($p && ! isset($seen[$p->id])) {
            $seen[$p->id] = true;
            if ($p->is_fakultas) {
                return Faculty::where('unit_id', $p->id)->first();
            }
            $p = $units->get($p->parent);
        }

        // Prodi tanpa fakultas (mis. langsung di bawah Pascasarjana / Rektorat): pakai unit induk langsung
        $direct = $units->get($unit->parent);
        if ($direct) {
            return $this->upsertFaculty($direct);
        }

        return Faculty::firstOrCreate(['code' => 'LAINNYA'], ['name' => 'Unit Lainnya', 'color' => '#94a3b8', 'is_active' => true]);
    }

    protected function upsertStudyProgram(Unit $unit, Faculty $faculty): StudyProgram
    {
        $prodi = StudyProgram::withTrashed()->where('unit_id', $unit->id)->first()
            ?? ($unit->code ? StudyProgram::withTrashed()->whereNull('unit_id')
                ->where(fn ($q) => $q->where('code', $unit->code)->orWhere('dikti_code', $unit->code))->first() : null)
            ?? new StudyProgram;

        $level = $this->level($unit->level, $unit->name);

        if (! $prodi->exists) {
            $prodi->code = $this->uniqueCode(StudyProgram::class, $unit->code, $unit->id);
            $prodi->level = $level ?? 'S1';
            $prodi->normal_semesters = $this->semesters($prodi->level);
            // kode unit 5 digit = kode prodi PDDikti
            if (preg_match('/^\d{5}$/', (string) $unit->code)) {
                $prodi->dikti_code = $unit->code;
            }
        } elseif ($level) {
            $prodi->level = $level;
        }

        $prodi->unit_id = $unit->id;
        $prodi->faculty_id = $faculty->id;
        $prodi->name = $this->cleanName($unit->name, $prodi->level);
        $prodi->is_active = $unit->is_active && ! $unit->deleted_at;
        if ($prodi->trashed() && ! $unit->deleted_at) {
            $prodi->deleted_at = null;
        }
        $prodi->save();

        return $prodi;
    }

    protected function uniqueCode(string $model, ?string $code, $unitId): string
    {
        $code = trim((string) $code) !== '' ? Str::limit(trim($code), 20, '') : 'U' . $unitId;
        if (! $model::withTrashed()->where('code', $code)->exists()) {
            return $code;
        }

        return Str::limit($code, 20 - strlen('-' . $unitId), '') . '-' . $unitId;
    }

    /** Normalisasi jenjang: S1, S2, S3, D3, D4, Profesi */
    public function level(?string $level, ?string $name = null): ?string
    {
        foreach ([(string) $level, (string) $name] as $text) {
            $t = Str::upper($text);
            if ($t === '') {
                continue;
            }
            $map = [
                'S3' => ['S3', 'DOKTOR'], 'S2' => ['S2', 'MAGISTER'], 'Profesi' => ['PROFESI', 'NERS', 'SPESIALIS'],
                'D4' => ['D4', 'D-IV', 'DIV', 'SARJANA TERAPAN'], 'D3' => ['D3', 'D-III', 'DIII', 'DIPLOMA'],
                'S1' => ['S1', 'SARJANA'],
            ];
            foreach ($map as $result => $needles) {
                foreach ($needles as $n) {
                    if (preg_match('/(^|[^A-Z0-9])' . preg_quote($n, '/') . '([^A-Z0-9]|$)/', $t)) {
                        return $result;
                    }
                }
            }
        }

        return null;
    }

    protected function semesters(string $level): int
    {
        return ['S1' => 8, 'D4' => 8, 'D3' => 6, 'S2' => 4, 'S3' => 6, 'Profesi' => 2][$level] ?? 8;
    }

    /** "Program Studi S1 Keperawatan" -> "Keperawatan" (jenjang ditampilkan terpisah) */
    protected function cleanName(string $name, ?string $level = null): string
    {
        $clean = preg_replace('/^\s*(program\s+studi|prodi)\s+/i', '', $name);
        $clean = preg_replace('/^\s*(S1|S2|S3|D3|D4|D-III|D-IV)\s+/i', '', $clean);
        if ($level === 'Profesi') {
            $clean = preg_replace('/^\s*profesi\s+/i', '', $clean);
        }

        return trim($clean) !== '' ? trim($clean) : $name;
    }

    protected function color(int $index): string
    {
        $palette = ['#f59e0b', '#f97316', '#0ea5e9', '#8b5cf6', '#10b981', '#ec4899', '#14b8a6', '#ef4444', '#6366f1', '#84cc16'];

        return $palette[$index % count($palette)];
    }
}
