<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SourceReference extends Model
{
    public $timestamps = false;

    protected $guarded = ['id', 'created_by'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public function sourceable()
    {
        return $this->morphTo();
    }
}
