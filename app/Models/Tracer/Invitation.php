<?php

namespace App\Models\Tracer;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\Employer;
use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Invitation extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = [
        'tracer_period_id', 'target', 'alumni_id', 'employer_id', 'employer_contact_id', 'token', 'email', 'phone', 'status',
        'sent_at', 'opened_at', 'completed_at', 'reminder_count', 'last_reminded_at', 'last_channel', 'error_message',
    ];

    protected $casts = [
        'sent_at' => 'datetime:Y-m-d H:i:s',
        'opened_at' => 'datetime:Y-m-d H:i:s',
        'completed_at' => 'datetime:Y-m-d H:i:s',
        'last_reminded_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $appends = ['survey_url'];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (! $model->token) {
                $model->token = Str::random(48);
            }
        });
    }

    public function period()
    {
        return $this->belongsTo(TracerPeriod::class, 'tracer_period_id');
    }

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function employer()
    {
        return $this->belongsTo(Employer::class);
    }

    public function contact()
    {
        return $this->belongsTo(\App\Models\MasterData\EmployerContact::class, 'employer_contact_id')->withTrashed();
    }

    public function response()
    {
        return $this->hasOne(Response::class);
    }

    public function getSurveyUrlAttribute(): string
    {
        return $this->target === 'employer'
            ? url('/pengguna-lulusan/' . $this->token)
            : url('/survei/' . $this->token);
    }
}
