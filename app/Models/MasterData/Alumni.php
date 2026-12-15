<?php

namespace App\Models\MasterData;

use App\Models\Model;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Response;
use App\Models\User;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Alumni extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $table = 'alumni';

    protected $fillable = [
        'study_program_id', 'user_id', 'sso_id', 'nim', 'nik', 'npwp', 'name', 'gender', 'birth_place', 'birth_date',
        'email', 'phone', 'address', 'city', 'province', 'nationality', 'entry_year', 'graduation_date',
        'graduation_year', 'graduation_period', 'gpa', 'study_semesters', 'thesis_title', 'linkedin', 'photo',
        'access_code', 'employment_status', 'current_company', 'current_position', 'last_login_at',
        'last_responded_at', 'is_contactable', 'notes',
    ];

    protected $casts = [
        'is_contactable' => 'boolean',
        'gpa' => 'float',
        'birth_date' => 'date:Y-m-d',
        'graduation_date' => 'date:Y-m-d',
        'last_login_at' => 'datetime:Y-m-d H:i:s',
        'last_responded_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $hidden = ['access_code'];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (! $model->access_code) {
                $model->access_code = Str::random(40);
            }
        });
    }

    // ModelAppend membuat semua kolom fillable terlihat; kode akses tetap disembunyikan
    public function setAttributeVisibility()
    {
        parent::setAttributeVisibility();
        $this->makeHidden(['access_code']);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function responses()
    {
        return $this->hasMany(Response::class)->where('target', 'alumni');
    }

    public function invitations()
    {
        return $this->hasMany(Invitation::class)->where('target', 'alumni');
    }

    /** Nomor WA format internasional (62...) untuk tautan wa.me */
    public function getWhatsappNumberAttribute(): ?string
    {
        return self::normalizePhone($this->phone);
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (Str::startsWith($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (Str::startsWith($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits ?: null;
    }
}
