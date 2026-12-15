<?php

namespace App\Models\Tracer;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class TracerPeriod extends Model
{
    use SoftDeletes, HasAuditColumns;

    // Tahapan survei bertahap - Pedoman BAB III 3.2
    public const STAGES = [
        'exit_survey' => 'Exit Survey',
        'pre_tracer' => 'Pre-Tracer Study (6 bulan)',
        'tracer_1' => 'Tracer Study 1 (12 bulan)',
        'tracer_2' => 'Tracer Study 2 (24 bulan)',
        'user_survey' => 'Survei Pengguna Lulusan',
    ];

    protected $fillable = [
        'name', 'stage', 'year', 'questionnaire_id', 'graduation_year_from', 'graduation_year_to',
        'start_date', 'end_date', 'target_response_rate', 'reminder_interval_days', 'description',
        'status', 'allow_public_access',
    ];

    protected $casts = [
        'allow_public_access' => 'boolean',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];

    protected $appends = ['stage_label', 'is_running'];

    public function questionnaire()
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function invitations()
    {
        return $this->hasMany(Invitation::class);
    }

    public function responses()
    {
        return $this->hasMany(Response::class);
    }

    public function getStageLabelAttribute()
    {
        return self::STAGES[$this->stage] ?? $this->stage;
    }

    public function getIsRunningAttribute(): bool
    {
        if ($this->status !== 'open') {
            return false;
        }
        $today = now()->toDateString();

        return $this->start_date?->toDateString() <= $today && $this->end_date?->toDateString() >= $today;
    }

    public function scopeRunning($q)
    {
        $today = now()->toDateString();

        return $q->where('status', 'open')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);
    }

    /** Apakah alumni (tahun lulus) termasuk kohort periode ini */
    public function coversGraduationYear(?int $year): bool
    {
        if (! $year) {
            return false;
        }
        if ($this->graduation_year_from && $year < $this->graduation_year_from) {
            return false;
        }
        if ($this->graduation_year_to && $year > $this->graduation_year_to) {
            return false;
        }

        return true;
    }
}
