<?php

namespace App\Models\MasterData;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudyProgram extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = [
        'unit_id', 'faculty_id', 'code', 'dikti_code', 'name', 'level', 'normal_semesters',
        'accreditation', 'head_name', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = ['full_name'];

    public function unit()
    {
        return $this->belongsTo(\App\Models\Unit::class, 'unit_id')->withTrashed();
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function alumni()
    {
        return $this->hasMany(Alumni::class);
    }

    public function getFullNameAttribute()
    {
        return "{$this->level} {$this->name}";
    }
}
