<?php

namespace App\Services;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\Employer;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Question;
use App\Models\Tracer\Questionnaire;
use App\Models\Tracer\Response;
use App\Models\Tracer\ResponseAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResponseService
{
    /**
     * Simpan jawaban (draft atau submit).
     * $answers: ['B6' => ['value' => 'x', 'other' => '...'], ...]
     */
    public static function save(Response $response, array $answers, bool $submit = false, $currentSection = null): Response
    {
        $questionnaire = Questionnaire::with('sections.questions')->findOrFail($response->questionnaire_id);
        $questions = $questionnaire->sections->flatMap(fn ($s) => $s->questions)->values();

        // 1) buang jawaban untuk pertanyaan yang tersembunyi oleh logika (berurutan)
        $clean = [];
        $visibleCount = 0;
        $answeredCount = 0;
        $errors = [];

        foreach ($questions as $q) {
            if (! SurveyLogic::isVisible($q->logic, $clean)) {
                continue;
            }
            $visibleCount++;
            $a = $answers[$q->code] ?? null;
            $value = is_array($a) && array_key_exists('value', $a) ? $a['value'] : null;
            $other = is_array($a) ? ($a['other'] ?? null) : null;

            if (! SurveyLogic::isEmpty($value)) {
                $answeredCount++;
                $clean[$q->code] = ['value' => $value, 'other' => $other, 'question' => $q];
            } elseif ($submit && $q->is_required) {
                $errors["answers.{$q->code}"] = ["Pertanyaan {$q->code} wajib diisi."];
            }

            if ($submit && ! SurveyLogic::isEmpty($value)) {
                $msg = self::validateValue($q, $value);
                if ($msg) {
                    $errors["answers.{$q->code}"] = [$msg];
                }
            }
        }

        if ($submit && $errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($response, $clean, $questions, $submit, $visibleCount, $answeredCount, $currentSection) {
            $progress = $visibleCount ? (int) round($answeredCount / $visibleCount * 100) : 0;

            $response->progress = $progress;
            $response->is_valid = $progress > 50;
            $response->current_section = is_scalar($currentSection) ? mb_substr((string) $currentSection, 0, 30) : null;
            $response->started_at = $response->started_at ?? now();
            if ($submit) {
                $response->status = 'submitted';
                $response->submitted_at = now();
            }
            $response->save();

            // 2) simpan jawaban (replace)
            $keepIds = [];
            foreach ($clean as $code => $a) {
                $row = ResponseAnswer::updateOrCreate(
                    ['response_id' => $response->id, 'question_id' => $a['question']->id],
                    [
                        'question_code' => $code,
                        'value' => is_array($a['value']) ? json_encode($a['value']) : (string) $a['value'],
                        'other_text' => $a['other'] ? mb_substr((string) $a['other'], 0, 250) : null,
                    ]
                );
                $keepIds[] = $row->id;
            }
            ResponseAnswer::where('response_id', $response->id)->whereNotIn('id', $keepIds ?: [0])->delete();

            // 3) indikator
            self::computeIndicators($response, $clean);
            $response->save();

            if ($submit) {
                self::afterSubmit($response, $clean);
            }
        });

        return $response->fresh();
    }

    protected static function validateValue(Question $q, $value): ?string
    {
        $s = $q->settings ?? [];
        if ($q->type === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "Format email pada {$q->code} tidak valid.";
        }
        if ($q->type === 'number') {
            if (! is_numeric($value)) {
                return "Jawaban {$q->code} harus berupa angka.";
            }
            if (isset($s['min']) && $s['min'] !== '' && $value < $s['min']) {
                return "Jawaban {$q->code} minimal {$s['min']}.";
            }
            if (isset($s['max']) && $s['max'] !== '' && $value > $s['max']) {
                return "Jawaban {$q->code} maksimal {$s['max']}.";
            }
        }
        if ($q->type === 'multiple_choice' && ! empty($s['max_select']) && is_array($value) && count($value) > (int) $s['max_select']) {
            return "Pertanyaan {$q->code} maksimal {$s['max_select']} pilihan.";
        }
        if (in_array($q->type, ['matrix', 'matrix_dual']) && $q->is_required) {
            $rows = collect($s['rows'] ?? [])->pluck('key');
            $cols = collect($s['columns'] ?? [])->pluck('key');
            foreach ($rows as $r) {
                $rv = $value[$r] ?? null;
                if ($q->type === 'matrix' && SurveyLogic::isEmpty($rv)) {
                    return "Semua baris pada {$q->code} wajib diisi.";
                }
                if ($q->type === 'matrix_dual') {
                    foreach ($cols as $c) {
                        if (SurveyLogic::isEmpty($rv[$c] ?? null)) {
                            return "Semua baris & kolom pada {$q->code} wajib diisi.";
                        }
                    }
                }
            }
        }

        return null;
    }

    /** Hitung kolom indikator utama dari jawaban sesuai kunci indikator pertanyaan */
    public static function computeIndicators(Response $response, array $clean): void
    {
        foreach ([
            'employment_status', 'waiting_months', 'waiting_range', 'field_match', 'level_match', 'income_range',
            'income_value', 'company_type', 'sector', 'company_name', 'job_position', 'work_province',
            'further_study', 'satisfaction_score', 'employer_score', 'recommend',
        ] as $col) {
            $response->{$col} = null;
        }

        foreach ($clean as $a) {
            /** @var Question $q */
            $q = $a['question'];
            $v = $a['value'];
            $label = is_array($v) ? null : $q->optionLabel($v);

            switch ($q->indicator) {
                case 'employment_status':
                    $response->employment_status = (string) $v;
                    break;
                case 'waiting_time':
                    $response->waiting_months = $q->optionScore($v) ?? (is_numeric($v) ? (float) $v : null);
                    $response->waiting_range = $label;
                    break;
                case 'field_match':
                    $response->field_match = (string) $v;
                    break;
                case 'level_match':
                    $response->level_match = (string) $v;
                    break;
                case 'income':
                    $response->income_range = $label;
                    $response->income_value = $q->optionScore($v) ?? (is_numeric($v) ? (int) $v : null);
                    break;
                case 'company_type':
                    $response->company_type = self::isOther($q, $v) ? 'Lainnya' : $label;
                    break;
                case 'sector':
                    $response->sector = self::isOther($q, $v) ? 'Lainnya' : $label;
                    break;
                case 'company_name':
                    $response->company_name = mb_substr((string) $v, 0, 250);
                    break;
                case 'job_position':
                    $response->job_position = mb_substr((string) $v, 0, 250);
                    break;
                case 'work_location':
                    $response->work_province = mb_substr((string) ($label ?? $v), 0, 250);
                    break;
                case 'further_study':
                    $response->further_study = (string) $v;
                    break;
                case 'satisfaction':
                    $response->satisfaction_score = self::matrixMean($v);
                    break;
                case 'employer_rating':
                    $response->employer_score = self::matrixMean($v);
                    break;
                case 'recommend':
                    $response->recommend = $label;
                    break;
            }
        }
    }

    protected static function isOther(Question $q, $value): bool
    {
        foreach ($q->options ?? [] as $o) {
            if ((string) ($o['value'] ?? '') === (string) $value) {
                return ! empty($o['other']);
            }
        }

        return false;
    }

    public static function matrixMean($value): ?float
    {
        if (! is_array($value)) {
            return null;
        }
        $nums = collect($value)->map(fn ($v) => is_array($v) ? null : $v)->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);

        return $nums->count() ? round($nums->avg(), 2) : null;
    }

    /** Sinkronkan data alumni, undangan, dan nominasi pengguna lulusan setelah submit */
    protected static function afterSubmit(Response $response, array $clean): void
    {
        if ($response->invitation_id) {
            Invitation::whereKey($response->invitation_id)->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }

        if ($response->target === 'alumni' && $response->alumni_id) {
            $alumni = Alumni::find($response->alumni_id);
            if ($alumni) {
                // perbarui kontak alumni dari jawaban bagian A (pertanyaan dengan settings.prefill)
                foreach ($clean as $a) {
                    $field = $a['question']->settings['prefill'] ?? null;
                    if ($field && in_array($field, ['name', 'email', 'phone', 'city', 'province', 'birth_date', 'gender', 'nationality']) && ! is_array($a['value'])) {
                        $val = $a['value'];
                        if ($field === 'gender') {
                            $val = in_array($val, ['L', 'P']) ? $val : $alumni->gender;
                        }
                        $alumni->{$field} = $val;
                    }
                }
                $alumni->employment_status = $response->employment_status;
                $alumni->current_company = $response->company_name;
                $alumni->current_position = $response->job_position;
                $alumni->last_responded_at = now();
                $alumni->saveQuietly();

                // Tandai undangan alumni untuk periode ini sebagai selesai (jika mengisi tanpa tautan undangan)
                Invitation::where('tracer_period_id', $response->tracer_period_id)
                    ->where('target', 'alumni')->where('alumni_id', $alumni->id)
                    ->where('status', '!=', 'completed')
                    ->update(['status' => 'completed', 'completed_at' => now()]);

                self::createEmployerNomination($response, $clean, $alumni);
            }
        }

        if ($response->target === 'employer' && $response->employer_id) {
            // tidak ada sinkronisasi tambahan
        }
    }

    /**
     * Alumni yang bekerja dapat menominasikan atasannya (pertanyaan indikator employer_nomination,
     * tipe short_text dengan format "nama|email|telepon" atau kumpulan pertanyaan G1..).
     * Di sini kita membaca pertanyaan berindikator employer_nomination bertipe matrix-less:
     * value berupa objek {name,email,phone,position}.
     */
    protected static function createEmployerNomination(Response $response, array $clean, Alumni $alumni): void
    {
        $nom = collect($clean)->first(fn ($a) => $a['question']->indicator === 'employer_nomination');
        if (! $nom) {
            return;
        }

        // Kumpulkan dari pertanyaan bertanda settings.nomination_field
        $fields = [];
        foreach ($clean as $a) {
            $f = $a['question']->settings['nomination_field'] ?? null;
            if ($f) {
                $fields[$f] = is_array($a['value']) ? null : $a['value'];
            }
        }

        if ((string) $nom['value'] !== 'ya' || (empty($fields['email']) && empty($fields['phone']))) {
            return;
        }

        $userPeriod = \App\Models\Tracer\TracerPeriod::where('stage', 'user_survey')
            ->whereIn('status', ['open', 'draft'])
            ->orderByDesc('year')->first();

        $employer = Employer::firstOrCreate(
            ['company_name' => $response->company_name ?: ($fields['company'] ?? 'Tidak diketahui'), 'email' => $fields['email'] ?? null],
            [
                'company_type' => $response->company_type,
                'sector' => $response->sector,
                'province' => $response->work_province,
                'contact_name' => $fields['name'] ?? null,
                'contact_position' => $fields['position'] ?? null,
                'phone' => $fields['phone'] ?? null,
            ]
        );

        // atasan yang dinominasikan alumni menjadi contact person instansi (bila belum ada)
        $contact = null;
        if (! empty($fields['name']) || ! empty($fields['email']) || ! empty($fields['phone'])) {
            $contact = $employer->contacts()->get()->first(fn ($c) => ($fields['email'] ?? null) && $c->email === $fields['email'])
                ?: $employer->contacts()->create([
                    'name' => $fields['name'] ?? ('Pimpinan ' . $employer->company_name),
                    'position' => $fields['position'] ?? null,
                    'email' => $fields['email'] ?? null,
                    'phone' => $fields['phone'] ?? null,
                    'is_primary' => ! $employer->contacts()->exists(),
                ]);
        }

        if ($userPeriod) {
            Invitation::firstOrCreate(
                ['tracer_period_id' => $userPeriod->id, 'target' => 'employer', 'alumni_id' => $alumni->id, 'employer_id' => $employer->id],
                ['employer_contact_id' => $contact?->id, 'email' => $contact?->email ?: $employer->email, 'phone' => $contact?->phone ?: $employer->phone, 'status' => 'pending']
            );
        }
    }
}
