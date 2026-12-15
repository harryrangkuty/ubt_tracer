<?php

namespace App\Models\Portal;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobVacancy extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = [
        'title', 'company_name', 'location', 'employment_type', 'salary_range', 'description',
        'apply_url', 'deadline', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'deadline' => 'date:Y-m-d',
    ];

    public function scopeOpen($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString()));
    }
}
