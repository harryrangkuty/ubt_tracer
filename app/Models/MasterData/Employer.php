<?php

namespace App\Models\MasterData;

use App\Models\Model;
use App\Models\Tracer\Response;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employer extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = [
        'company_name', 'company_type', 'sector', 'scale', 'address', 'city', 'province', 'website',
        'contact_name', 'contact_position', 'email', 'phone', 'is_partner', 'notes',
    ];

    protected $casts = [
        'is_partner' => 'boolean',
    ];

    public function contacts()
    {
        return $this->hasMany(EmployerContact::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function responses()
    {
        return $this->hasMany(Response::class)->where('target', 'employer');
    }
}
