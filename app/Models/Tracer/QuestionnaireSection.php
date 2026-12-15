<?php

namespace App\Models\Tracer;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionnaireSection extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = ['questionnaire_id', 'code', 'title', 'description', 'icon', 'order'];

    public function questionnaire()
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class, 'section_id')->orderBy('order');
    }
}
