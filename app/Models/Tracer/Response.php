<?php

namespace App\Models\Tracer;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\Employer;
use App\Models\MasterData\StudyProgram;
use App\Models\Model;
use App\Models\User;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class Response extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = [
        'tracer_period_id', 'questionnaire_id', 'target', 'alumni_id', 'employer_id', 'invitation_id',
        'study_program_id', 'graduation_year', 'status', 'source', 'progress', 'is_valid', 'current_section',
        'employment_status', 'waiting_months', 'waiting_range', 'field_match', 'level_match', 'income_range',
        'income_value', 'company_type', 'sector', 'company_name', 'job_position', 'work_province', 'further_study',
        'satisfaction_score', 'employer_score', 'recommend', 'started_at', 'submitted_at', 'ip_address',
        'user_agent', 'entered_by', 'notes',
    ];

    protected $casts = [
        'is_valid' => 'boolean',
        'waiting_months' => 'float',
        'satisfaction_score' => 'float',
        'employer_score' => 'float',
        'started_at' => 'datetime:Y-m-d H:i:s',
        'submitted_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function period()
    {
        return $this->belongsTo(TracerPeriod::class, 'tracer_period_id');
    }

    public function questionnaire()
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function employer()
    {
        return $this->belongsTo(Employer::class);
    }

    public function invitation()
    {
        return $this->belongsTo(Invitation::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function answers()
    {
        return $this->hasMany(ResponseAnswer::class);
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'entered_by')->select('id', 'name');
    }

    /** jawaban sebagai map kode => nilai (array/string) */
    public function answerMap(): array
    {
        $this->loadMissing('answers');

        return $this->answers->mapWithKeys(fn ($a) => [$a->question_code => [
            'value' => $a->decoded_value,
            'other' => $a->other_text,
        ]])->all();
    }
}
