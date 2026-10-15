<?php

namespace App\Models;

class Source extends AuditedModel
{
    protected const PREFIX = 'SRC';

    protected function casts(): array
    {
        return ['source_date' => 'date'];
    }

    public function references()
    {
        return $this->hasMany(SourceReference::class);
    }
}
