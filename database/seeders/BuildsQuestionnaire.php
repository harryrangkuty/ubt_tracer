<?php

namespace Database\Seeders;

use App\Models\Tracer\Question;
use App\Models\Tracer\Questionnaire;
use App\Models\Tracer\QuestionnaireSection;

trait BuildsQuestionnaire
{
    protected Questionnaire $qn;
    protected ?QuestionnaireSection $section = null;
    protected int $sectionOrder = 0;
    protected int $questionOrder = 0;

    public static function provinces(): array
    {
        return [
        'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan',
        'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 'DKI Jakarta', 'Banten', 'Jawa Barat', 'Jawa Tengah',
        'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Kalimantan Barat',
        'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 'Sulawesi Utara',
        'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku',
        'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan',
        ];
    }

    protected function startQuestionnaire(array $attr): Questionnaire
    {
        $existing = Questionnaire::where('code', $attr['code'])->first();
        if ($existing) {
            $existing->questions()->forceDelete();
            $existing->sections()->forceDelete();
            $existing->update($attr);
            $this->qn = $existing;
        } else {
            $this->qn = Questionnaire::create($attr);
        }
        $this->sectionOrder = 0;

        return $this->qn;
    }

    protected function section(string $code, string $title, ?string $description = null, ?string $icon = null): void
    {
        $this->section = QuestionnaireSection::create([
            'questionnaire_id' => $this->qn->id,
            'code' => $code,
            'title' => $title,
            'description' => $description,
            'icon' => $icon,
            'order' => ++$this->sectionOrder,
        ]);
        $this->questionOrder = 0;
    }

    protected function q(string $code, string $type, string $label, array $extra = []): Question
    {
        return Question::create(array_merge([
            'questionnaire_id' => $this->qn->id,
            'section_id' => $this->section->id,
            'code' => $code,
            'type' => $type,
            'label' => $label,
            'is_required' => false,
            'order' => ++$this->questionOrder,
        ], $extra));
    }

    /** opsi: [['value','label', score?, other?], ...] */
    protected function opts(array $rows): array
    {
        return array_map(fn ($r) => [
            'value' => (string) $r[0],
            'label' => $r[1],
            'score' => $r[2] ?? null,
            'other' => (bool) ($r[3] ?? false),
        ], $rows);
    }

    protected function when(string $code, array $values, string $op = 'in'): array
    {
        return ['match' => 'all', 'conditions' => [['question' => $code, 'operator' => $op, 'values' => $values]]];
    }

    protected function provinceOptions(bool $abroad = false): array
    {
        $rows = array_map(fn ($p) => [$p, $p], self::provinces());
        if ($abroad) {
            $rows[] = ['Luar Negeri', 'Luar Negeri'];
        }

        return $this->opts($rows);
    }
}
