<?php

namespace App\Models\Portal;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageTemplate extends Model
{
    use SoftDeletes, HasAuditColumns;

    protected $fillable = ['key', 'name', 'channel', 'subject', 'body', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** Ganti placeholder {nama}, {link}, dst. */
    public function render(array $vars): array
    {
        $replace = [];
        foreach ($vars as $k => $v) {
            $replace['{' . $k . '}'] = (string) $v;
        }

        return [
            'subject' => strtr((string) $this->subject, $replace),
            'body' => strtr((string) $this->body, $replace),
        ];
    }
}
