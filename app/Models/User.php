<?php

namespace App\Models;

use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'sso_id',
        'identifier',
        'name',
        'email',
        'unit_id',
        'type',
        'photo',
        'password',
        'active_role_id',
        'faculty_id',
        'study_program_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /** Role yang hanya untuk portal alumni (tidak membuka panel pengelola) */
    public const PORTAL_ONLY_ROLES = ['alumni'];

    /** Boleh masuk panel pengelola bila punya minimal satu role selain role alumni */
    public function canAccessPanel(): bool
    {
        return $this->roles()->whereNotIn('name', self::PORTAL_ONLY_ROLES)->exists();
    }

    public function alumni()
    {
        return $this->hasOne(\App\Models\MasterData\Alumni::class, 'user_id');
    }

    public function activeRole()
    {
        return $this->belongsTo(Role::class, 'active_role_id');
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * Daftar id prodi yang boleh dilihat user ini.
     * null = semua prodi (superadmin / admin pusat).
     */
    public function scopedStudyProgramIds(): ?array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('administrator')) {
            return null;
        }

        if ($this->study_program_id) {
            return [(int) $this->study_program_id];
        }

        if ($this->faculty_id) {
            return StudyProgram::where('faculty_id', $this->faculty_id)->pluck('id')->all();
        }

        return null;
    }
}
