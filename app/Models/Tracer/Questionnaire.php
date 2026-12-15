<?php

namespace App\Models\Tracer;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class Questionnaire extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = [
        'code', 'title', 'target', 'version', 'description', 'intro_text', 'closing_text', 'is_active', 'is_locked',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_locked' => 'boolean',
    ];

    public function sections()
    {
        return $this->hasMany(QuestionnaireSection::class)->orderBy('order');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function periods()
    {
        return $this->hasMany(TracerPeriod::class);
    }

    public function responses()
    {
        return $this->hasMany(Response::class);
    }

    /** Struktur lengkap untuk renderer survei */
    public function toSurveySchema(): array
    {
        $this->loadMissing(['sections.questions']);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'target' => $this->target,
            'description' => $this->description,
            'intro_text' => $this->intro_text,
            'closing_text' => $this->closing_text,
            'sections' => $this->sections->map(fn ($s) => [
                'id' => $s->id,
                'code' => $s->code,
                'title' => $s->title,
                'description' => $s->description,
                'icon' => $s->icon,
                'questions' => $s->questions->map(fn ($q) => [
                    'id' => $q->id,
                    'code' => $q->code,
                    'label' => $q->label,
                    'help_text' => $q->help_text,
                    'type' => $q->type,
                    'is_required' => $q->is_required,
                    'options' => $q->options ?? [],
                    'settings' => $q->settings ?? (object) [],
                    'logic' => $q->logic,
                ])->values(),
            ])->values(),
        ];
    }
}
