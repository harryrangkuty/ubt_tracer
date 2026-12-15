<?php

namespace App\Models\MasterData;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faculty extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = ['unit_id', 'code', 'name', 'dean_name', 'color', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function unit()
    {
        return $this->belongsTo(\App\Models\Unit::class, 'unit_id')->withTrashed();
    }

    public function studyPrograms()
    {
        return $this->hasMany(StudyProgram::class);
    }
}
