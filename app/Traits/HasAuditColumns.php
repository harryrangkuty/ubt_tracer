<?php

namespace App\Traits;

use App\Models\User;

/**
 * Mengisi kolom audit created_by / updated_by / deleted_by secara otomatis
 * (sama seperti pola booted() di model SIA) + relasi creator / updater.
 */
trait HasAuditColumns
{
    protected static function bootHasAuditColumns()
    {
        static::creating(function ($model) {
            $model->created_by = $model->created_by ?? auth()->id();
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? $model->updated_by;
        });

        static::deleting(function ($model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                $model->deleted_by = auth()->id();
                $model->saveQuietly();
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->select('id', 'name');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by')->select('id', 'name');
    }
}
