<?php

namespace App\Models\Tracer;

use App\Models\MasterData\StudyProgram;
use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActionPlan extends Model
{
    use SoftDeletes, HasAuditColumns;

    public const CATEGORIES = [
        'kurikulum' => 'Perbaikan Kurikulum & Silabus',
        'dosen' => 'Pengembangan Kompetensi Dosen',
        'industri' => 'Kerja Sama Industri',
        'layanan' => 'Layanan Kemahasiswaan & Karir',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'tracer_period_id', 'study_program_id', 'category', 'issue', 'plan', 'target', 'indicator',
        'pic', 'due_date', 'status', 'progress', 'evidence',
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    public function period()
    {
        return $this->belongsTo(TracerPeriod::class, 'tracer_period_id');
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }
}
