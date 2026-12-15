<?php

namespace App\Models;

use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Unit organisasi hasil sinkron dari SI-DARA ({SIDARA_URL}/api/units), sama seperti SIAKAD.
 * id = id unit di SI-DARA, sehingga unit_id pada /api/me langsung cocok.
 */
class Unit extends Model
{
    use SoftDeletes;

    public $incrementing = false;

    protected $fillable = [
        'id', 'parent', 'code', 'name', 'type', 'nim_label', 'level',
        'is_active', 'is_satker', 'is_fakultas', 'is_prodi',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_satker' => 'boolean',
        'is_fakultas' => 'boolean',
        'is_prodi' => 'boolean',
    ];

    public static function getFakultas()
    {
        return self::select('id', 'code', 'name')->where('is_fakultas', true)->orderBy('name')->get();
    }

    public static function getProdi()
    {
        return self::select('id', 'code', 'name', 'level', 'parent')->where('is_prodi', true)->orderBy('name')->get();
    }

    public static function getTypes()
    {
        return self::whereNotNull('type')->distinct()->orderBy('type')->pluck('type');
    }

    public function parentUnit()
    {
        return $this->belongsTo(self::class, 'parent');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent');
    }

    public function faculty()
    {
        return $this->hasOne(Faculty::class, 'unit_id');
    }

    public function studyProgram()
    {
        return $this->hasOne(StudyProgram::class, 'unit_id');
    }
}
