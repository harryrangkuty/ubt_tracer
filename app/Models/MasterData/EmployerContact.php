<?php

namespace App\Models\MasterData;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Contact person sebuah instansi (pengguna lulusan). Satu instansi bisa punya beberapa. */
class EmployerContact extends Model
{
    use SoftDeletes;

    protected $fillable = ['employer_id', 'name', 'position', 'field', 'email', 'phone', 'is_primary'];

    protected $casts = ['is_primary' => 'boolean'];

    public function employer()
    {
        return $this->belongsTo(Employer::class);
    }
}
