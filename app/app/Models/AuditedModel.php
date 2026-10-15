<?php

namespace App\Models;

use Illuminate\Validation\ValidationException;

abstract class AuditedModel extends CanonicalModel
{
    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (self $model): void {
            $status = $model->getAttribute('data_status');

            if ($status !== null && ! in_array($status, ['draft', 'verified'], true)) {
                throw ValidationException::withMessages([
                    'data_status' => 'O estado deve ser Em preenchimento ou Verificado.',
                ]);
            }
        });

        static::creating(function (self $model): void {
            $model->created_by = auth()->id();
            $model->updated_by = auth()->id();
        });

        static::updating(function (self $model): void {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });
    }
}
