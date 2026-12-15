<?php

namespace App\Services;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Question;
use App\Models\Tracer\Response;
use App\Models\Tracer\ResponseAnswer;
use App\Models\Tracer\TracerPeriod;
use Illuminate\Support\Collection;

/**
 * Perhitungan indikator utama tracer study (Pedoman BAB V 5.2):
 * masa tunggu, kesesuaian bidang & level, pendapatan, kepuasan, gap kompetensi,
 * jenis pekerjaan, response rate.
 * Agregasi dilakukan di PHP agar portabel (MySQL/MariaDB/SQLite).
 */
class TracerAnalyticsService
{
    public const EMPLOYMENT_LABELS = [
        'bekerja' => 'Bekerja',
        'wiraswasta' => 'Wiraswasta',
        'freelance' => 'Freelance / Paruh Waktu',
        'studi' => 'Melanjutkan Studi',
        'mencari' => 'Mencari Kerja',
        'tidak' => 'Tidak Bekerja',
    ];

    public const EMPLOYED = ['bekerja', 'wiraswasta', 'freelance'];

    public const FIELD_MATCH_LABELS = [
        'sangat_sesuai' => 'Sangat Sesuai',
        'cukup_sesuai' => 'Cukup Sesuai',
        'kurang_sesuai' => 'Kurang Sesuai',
        'tidak_sesuai' => 'Tidak Sesuai',
    ];

    public const LEVEL_MATCH_LABELS = [
        'wajib' => 'Wajib Sarjana',
        'lebih_baik' => 'Lebih Baik Sarjana',
        'tidak_perlu' => 'Tidak Diperlukan',
    ];

    /** Normalisasi filter dari request + cakupan user */
    public static function filters(array $input, ?array $scopedProdi = null): array
    {
        $prodiIds = null;
        if (! empty($input['study_program_id'])) {
            $prodiIds = [(int) $input['study_program_id']];
        } elseif (! empty($input['faculty_id'])) {
            $prodiIds = StudyProgram::where('faculty_id', $input['faculty_id'])->pluck('id')->all();
        }
        if ($scopedProdi !== null) {
            $prodiIds = $prodiIds === null ? $scopedProdi : array_values(array_intersect($prodiIds, $scopedProdi));
        }

        return [
            'period_id' => ! empty($input['period_id']) ? (int) $input['period_id'] : null,
            'prodi_ids' => $prodiIds,
            'graduation_year' => ! empty($input['graduation_year']) ? (int) $input['graduation_year'] : null,
            'target' => $input['target'] ?? 'alumni',
        ];
    }

    public static function responseQuery(array $f, bool $validOnly = true)
    {
        return Response::query()
            ->where('status', 'submitted')
            ->where('target', $f['target'] ?? 'alumni')
            ->when($validOnly, fn ($q) => $q->where('is_valid', true))
            ->when($f['period_id'], fn ($q) => $q->where('tracer_period_id', $f['period_id']))
            ->when($f['prodi_ids'] !== null, fn ($q) => $q->whereIn('study_program_id', $f['prodi_ids'] ?: [0]))
            ->when($f['graduation_year'], fn ($q) => $q->where('graduation_year', $f['graduation_year']));
    }

    public static function populationQuery(array $f)
    {
        $period = $f['period_id'] ? TracerPeriod::find($f['period_id']) : null;

        return Alumni::query()
            ->when($f['prodi_ids'] !== null, fn ($q) => $q->whereIn('study_program_id', $f['prodi_ids'] ?: [0]))
            ->when($f['graduation_year'], fn ($q) => $q->where('graduation_year', $f['graduation_year']))
            ->when($period?->graduation_year_from, fn ($q) => $q->where('graduation_year', '>=', $period->graduation_year_from))
            ->when($period?->graduation_year_to, fn ($q) => $q->where('graduation_year', '<=', $period->graduation_year_to));
    }

    public static function pct($a, $b): float
    {
        return $b > 0 ? round($a / $b * 100, 1) : 0.0;
    }

    protected static function distribution(Collection $values, array $labels = []): array
    {
        $total = $values->count();

        return $values->filter(fn ($v) => $v !== null && $v !== '')
            ->countBy()
            ->map(fn ($n, $k) => ['key' => $k, 'name' => $labels[$k] ?? $k, 'value' => $n, 'pct' => self::pct($n, $total)])
            ->sortByDesc('value')->values()->all();
    }

    /** Ringkasan KPI + seluruh distribusi untuk dashboard & analitik */
    public static function overview(array $f): array
    {
        $period = $f['period_id'] ? TracerPeriod::find($f['period_id']) : null;
        $population = self::populationQuery($f)->count();
        $submitted = self::responseQuery($f, false)->count();
        $responses = self::responseQuery($f)->get([
            'id', 'study_program_id', 'graduation_year', 'employment_status', 'waiting_months', 'waiting_range',
            'field_match', 'level_match', 'income_range', 'income_value', 'company_type', 'sector', 'work_province',
            'further_study', 'satisfaction_score', 'recommend', 'submitted_at',
        ]);
        $valid = $responses->count();
        $employed = $responses->whereIn('employment_status', self::EMPLOYED);
        $waiting = $responses->pluck('waiting_months')->filter(fn ($v) => $v !== null);
        $incomes = $employed->pluck('income_value')->filter();
        $fieldAnswered = $employed->pluck('field_match')->filter();

        $invited = Invitation::query()
            ->where('target', $f['target'] ?? 'alumni')
            ->when($f['period_id'], fn ($q) => $q->where('tracer_period_id', $f['period_id']))
            ->when($f['prodi_ids'] !== null, fn ($q) => $q->whereHas('alumni', fn ($a) => $a->whereIn('study_program_id', $f['prodi_ids'] ?: [0])))
            ->count();

        return [
            'kpi' => [
                'population' => $population,
                'invited' => $invited,
                'submitted' => $submitted,
                'valid' => $valid,
                'response_rate' => self::pct($submitted, $population),
                'target_rate' => $period?->target_response_rate ?? (int) (setting('target_response_rate') ?: 30),
                'employed_rate' => self::pct($employed->count(), $valid),
                'entrepreneur_rate' => self::pct($responses->where('employment_status', 'wiraswasta')->count(), $valid),
                'study_rate' => self::pct($responses->where('employment_status', 'studi')->count(), $valid),
                'seeking_rate' => self::pct($responses->where('employment_status', 'mencari')->count(), $valid),
                'avg_waiting' => $waiting->count() ? round($waiting->avg(), 1) : null,
                'waiting_le6' => self::pct($waiting->filter(fn ($v) => $v <= 6)->count(), $waiting->count()),
                'field_match_rate' => self::pct($fieldAnswered->filter(fn ($v) => in_array($v, ['sangat_sesuai', 'cukup_sesuai']))->count(), $fieldAnswered->count()),
                'avg_income' => $incomes->count() ? (int) round($incomes->avg()) : null,
                'avg_satisfaction' => $responses->pluck('satisfaction_score')->filter()->count() ? round($responses->pluck('satisfaction_score')->filter()->avg(), 2) : null,
            ],
            'employment' => self::distribution($responses->pluck('employment_status'), self::EMPLOYMENT_LABELS),
            'waiting' => self::orderedDistribution($responses->pluck('waiting_range'), self::optionLabels('waiting_time')),
            'field_match' => self::orderedDistribution($employed->pluck('field_match'), self::FIELD_MATCH_LABELS, true),
            'level_match' => self::orderedDistribution($employed->pluck('level_match'), self::LEVEL_MATCH_LABELS, true),
            'income' => self::orderedDistribution($employed->pluck('income_range'), self::optionLabels('income')),
            'company_type' => self::distribution($employed->pluck('company_type')),
            'sector' => self::distribution($employed->pluck('sector')),
            'province' => array_slice(self::distribution($employed->pluck('work_province')), 0, 10),
            'further_study' => self::distribution($responses->pluck('further_study'), ['ya' => 'Ya', 'tidak' => 'Tidak']),
            'recommend' => self::distribution($responses->pluck('recommend')),
            'by_year' => self::byGraduationYear($responses),
            'monthly' => self::monthlySubmissions($f),
        ];
    }

    /** Label opsi berurutan dari pertanyaan berindikator tertentu (kuesioner aktif) */
    protected static function optionLabels(string $indicator): array
    {
        $q = Question::where('indicator', $indicator)->whereHas('questionnaire', fn ($w) => $w->where('target', 'alumni'))->orderByDesc('id')->first();

        return collect($q?->options ?? [])->mapWithKeys(fn ($o) => [$o['label'] => $o['label']])->all();
    }

    protected static function orderedDistribution(Collection $values, array $orderLabels, bool $byKey = false): array
    {
        $values = $values->filter(fn ($v) => $v !== null && $v !== '');
        $total = $values->count();
        $counts = $values->countBy();
        $rows = [];
        foreach ($orderLabels as $key => $label) {
            $n = $counts[$key] ?? 0;
            $rows[] = ['key' => $key, 'name' => $label, 'value' => $n, 'pct' => self::pct($n, $total)];
            unset($counts[$key]);
        }
        foreach ($counts as $k => $n) {
            $rows[] = ['key' => $k, 'name' => $k, 'value' => $n, 'pct' => self::pct($n, $total)];
        }

        return $rows;
    }

    protected static function byGraduationYear(Collection $responses): array
    {
        return $responses->groupBy('graduation_year')->sortKeys()->map(function ($rows, $year) {
            $emp = $rows->whereIn('employment_status', self::EMPLOYED);
            $w = $rows->pluck('waiting_months')->filter(fn ($v) => $v !== null);
            $fm = $emp->pluck('field_match')->filter();

            return [
                'year' => (string) $year,
                'responses' => $rows->count(),
                'employed_rate' => self::pct($emp->count(), $rows->count()),
                'avg_waiting' => $w->count() ? round($w->avg(), 1) : 0,
                'field_match_rate' => self::pct($fm->filter(fn ($v) => in_array($v, ['sangat_sesuai', 'cukup_sesuai']))->count(), $fm->count()),
                'avg_income' => (int) round($emp->pluck('income_value')->filter()->avg() ?? 0),
            ];
        })->values()->all();
    }

    protected static function monthlySubmissions(array $f): array
    {
        $rows = self::responseQuery($f, false)
            ->where('submitted_at', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['submitted_at'])
            ->groupBy(fn ($r) => $r->submitted_at?->format('Y-m'));

        $out = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->subMonths($i)->format('Y-m');
            $out[] = ['month' => $m, 'value' => isset($rows[$m]) ? $rows[$m]->count() : 0];
        }

        return $out;
    }

    /** Rekap per program studi (monitoring & perbandingan antar prodi) */
    public static function byStudyProgram(array $f): array
    {
        $prodis = StudyProgram::with('faculty:id,code,name')
            ->when($f['prodi_ids'] !== null, fn ($q) => $q->whereIn('id', $f['prodi_ids'] ?: [0]))
            ->orderBy('faculty_id')->orderBy('name')->get();

        $population = self::populationQuery($f)->selectRaw('study_program_id, COUNT(*) AS total')
            ->groupBy('study_program_id')->pluck('total', 'study_program_id');

        $submitted = self::responseQuery($f, false)->get(['study_program_id', 'is_valid', 'employment_status', 'waiting_months', 'field_match', 'income_value'])
            ->groupBy('study_program_id');

        $invited = Invitation::query()->where('target', 'alumni')
            ->when($f['period_id'], fn ($q) => $q->where('tracer_period_id', $f['period_id']))
            ->join('alumni', 'alumni.id', '=', 'invitations.alumni_id')
            ->selectRaw('alumni.study_program_id, COUNT(*) AS total')
            ->groupBy('alumni.study_program_id')->pluck('total', 'alumni.study_program_id');

        $period = $f['period_id'] ? TracerPeriod::find($f['period_id']) : null;
        $target = $period?->target_response_rate ?? (int) (setting('target_response_rate') ?: 30);

        return $prodis->map(function ($p) use ($population, $submitted, $invited, $target) {
            $rows = $submitted->get($p->id, collect());
            $valid = $rows->where('is_valid', true);
            $emp = $valid->whereIn('employment_status', self::EMPLOYED);
            $w = $valid->pluck('waiting_months')->filter(fn ($v) => $v !== null);
            $fm = $emp->pluck('field_match')->filter();
            $pop = (int) ($population[$p->id] ?? 0);
            $rate = self::pct($rows->count(), $pop);

            return [
                'id' => $p->id,
                'faculty' => $p->faculty?->code,
                'faculty_name' => $p->faculty?->name,
                'faculty_id' => $p->faculty_id,
                'name' => $p->full_name,
                'population' => $pop,
                'invited' => (int) ($invited[$p->id] ?? 0),
                'submitted' => $rows->count(),
                'valid' => $valid->count(),
                'response_rate' => $rate,
                'target_rate' => $target,
                'on_target' => $rate >= $target,
                'employed_rate' => self::pct($emp->count(), $valid->count()),
                'avg_waiting' => $w->count() ? round($w->avg(), 1) : null,
                'field_match_rate' => self::pct($fm->filter(fn ($v) => in_array($v, ['sangat_sesuai', 'cukup_sesuai']))->count(), $fm->count()),
                'avg_income' => $emp->pluck('income_value')->filter()->count() ? (int) round($emp->pluck('income_value')->filter()->avg()) : null,
            ];
        })->values()->all();
    }

    /** Rekap per fakultas (dari rekap prodi) */
    public static function byFaculty(array $f): array
    {
        $rows = collect(self::byStudyProgram($f));
        $faculties = Faculty::pluck('name', 'id');

        return $rows->groupBy('faculty_id')->map(function ($g, $fid) use ($faculties) {
            $pop = $g->sum('population');
            $sub = $g->sum('submitted');

            return [
                'id' => $fid,
                'code' => $g->first()['faculty'],
                'name' => $faculties[$fid] ?? '-',
                'population' => $pop,
                'invited' => $g->sum('invited'),
                'submitted' => $sub,
                'valid' => $g->sum('valid'),
                'response_rate' => self::pct($sub, $pop),
            ];
        })->values()->all();
    }

    /** Rata-rata matriks (kepuasan D1-D12 / penilaian pengguna) per baris */
    public static function matrixStats(array $f, string $indicator): array
    {
        $q = self::indicatorQuestion($f, $indicator);
        if (! $q) {
            return ['question' => null, 'rows' => [], 'overall' => null];
        }
        $rows = collect($q->settings['rows'] ?? []);
        $answers = self::answersFor($f, $q);
        $scale = $q->settings['scale'] ?? ['min' => 1, 'max' => 5];

        $stats = $rows->map(function ($r) use ($answers, $scale) {
            $vals = $answers->map(fn ($a) => $a[$r['key']] ?? null)->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v);
            $dist = [];
            for ($i = (int) ($scale['min'] ?? 1); $i <= (int) ($scale['max'] ?? 5); $i++) {
                $dist[$i] = $vals->filter(fn ($v) => $v === $i)->count();
            }
            $top = $vals->filter(fn ($v) => $v >= (int) ($scale['max'] ?? 5) - 1)->count();

            return [
                'key' => $r['key'],
                'label' => $r['label'],
                'n' => $vals->count(),
                'mean' => $vals->count() ? round($vals->avg(), 2) : null,
                'top_box' => self::pct($top, $vals->count()),
                'distribution' => $dist,
            ];
        })->values();

        $means = $stats->pluck('mean')->filter();

        return [
            'question' => ['code' => $q->code, 'label' => $q->label, 'scale' => $scale],
            'rows' => $stats->all(),
            'overall' => $means->count() ? round($means->avg(), 2) : null,
        ];
    }

    /** Gap kompetensi (matriks ganda): penguasaan saat lulus vs kebutuhan pekerjaan */
    public static function competencyGap(array $f): array
    {
        $q = self::indicatorQuestion($f, 'competency');
        if (! $q) {
            return ['question' => null, 'rows' => []];
        }
        $cols = collect($q->settings['columns'] ?? [])->pluck('key')->values();
        $a = $cols[0] ?? 'a';
        $b = $cols[1] ?? 'b';
        $answers = self::answersFor($f, $q);

        $rows = collect($q->settings['rows'] ?? [])->map(function ($r) use ($answers, $a, $b) {
            $m = $answers->map(fn ($x) => $x[$r['key']][$a] ?? null)->filter(fn ($v) => is_numeric($v));
            $n = $answers->map(fn ($x) => $x[$r['key']][$b] ?? null)->filter(fn ($v) => is_numeric($v));
            $mm = $m->count() ? round($m->avg(), 2) : null;
            $nn = $n->count() ? round($n->avg(), 2) : null;

            return [
                'key' => $r['key'],
                'label' => $r['label'],
                'mastery' => $mm,
                'required' => $nn,
                'gap' => $mm !== null && $nn !== null ? round($mm - $nn, 2) : null,
                'n' => $m->count(),
            ];
        })->values();

        return [
            'question' => ['code' => $q->code, 'label' => $q->label, 'columns' => $q->settings['columns'] ?? []],
            'rows' => $rows->all(),
        ];
    }

    /** Hitung pilihan (pilihan ganda) mis. F1 aspek perlu ditingkatkan, B8 cara mendapat kerja */
    public static function choiceStats(array $f, string $indicator): array
    {
        $q = self::indicatorQuestion($f, $indicator);
        if (! $q) {
            return ['question' => null, 'rows' => []];
        }
        $answers = self::answersFor($f, $q, false);
        $counts = [];
        foreach ($answers as $v) {
            foreach ((array) $v as $x) {
                if (! is_array($x)) {
                    $counts[(string) $x] = ($counts[(string) $x] ?? 0) + 1;
                }
            }
        }
        $total = $answers->count();
        $rows = collect($q->options ?? [])->map(fn ($o) => [
            'key' => $o['value'],
            'name' => $o['label'],
            'value' => $counts[(string) $o['value']] ?? 0,
            'pct' => self::pct($counts[(string) $o['value']] ?? 0, $total),
        ])->sortByDesc('value')->values()->all();

        return ['question' => ['code' => $q->code, 'label' => $q->label], 'rows' => $rows, 'n' => $total];
    }

    /** Jawaban terbuka (saran) terbaru */
    public static function openAnswers(array $f, string $code, int $limit = 50): array
    {
        $ids = self::responseQuery($f)->pluck('id');

        return ResponseAnswer::whereIn('response_id', $ids)->where('question_code', $code)
            ->whereNotNull('value')->where('value', '!=', '')
            ->latest('id')->limit($limit)
            ->with('response:id,study_program_id,graduation_year', 'response.studyProgram:id,name,level')
            ->get()
            ->map(fn ($a) => [
                'text' => $a->value,
                'prodi' => $a->response?->studyProgram?->full_name,
                'year' => $a->response?->graduation_year,
            ])->all();
    }

    protected static function indicatorQuestion(array $f, string $indicator): ?Question
    {
        $questionnaireId = null;
        if ($f['period_id']) {
            $questionnaireId = TracerPeriod::whereKey($f['period_id'])->value('questionnaire_id');
        }

        return Question::where('indicator', $indicator)
            ->when($questionnaireId, fn ($q) => $q->where('questionnaire_id', $questionnaireId))
            ->when(! $questionnaireId, fn ($q) => $q->whereHas('questionnaire', fn ($w) => $w->where('target', $f['target'] ?? 'alumni')))
            ->orderByDesc('id')->first();
    }

    protected static function answersFor(array $f, Question $q, bool $assoc = true): Collection
    {
        $ids = self::responseQuery($f)->pluck('id');

        return ResponseAnswer::whereIn('response_id', $ids)->where('question_id', $q->id)->pluck('value')
            ->map(fn ($v) => json_decode($v, true) ?? $v)
            ->filter(fn ($v) => $assoc ? is_array($v) : true)
            ->values();
    }
}
