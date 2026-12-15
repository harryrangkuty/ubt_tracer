<?php

namespace App\Models\Tracer;

use Illuminate\Database\Eloquent\Model;

class ResponseAnswer extends Model
{
    protected $fillable = ['response_id', 'question_id', 'question_code', 'value', 'other_text'];

    protected $appends = ['decoded_value'];

    public function response()
    {
        return $this->belongsTo(Response::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function getDecodedValueAttribute()
    {
        $v = $this->value;
        if ($v === null) {
            return null;
        }
        $first = substr(ltrim($v), 0, 1);
        if ($first === '[' || $first === '{') {
            $d = json_decode($v, true);

            return json_last_error() === JSON_ERROR_NONE ? $d : $v;
        }

        return $v;
    }
}
