<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

abstract class CanonicalModel extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id', 'created_by', 'updated_by'];

    protected const PREFIX = '';

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (! $model->getKey()) {
                $model->setAttribute($model->getKeyName(), static::PREFIX.'-'.Str::ulid());
            }
        });
    }
}
