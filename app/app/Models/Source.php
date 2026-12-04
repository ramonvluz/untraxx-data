<?php

namespace App\Models;

class Source extends AuditedModel
{
    protected const PREFIX = 'SRC';

    // source_type is retained verbatim as migration evidence, never edited by forms.
    protected $guarded = ['id', 'created_by', 'updated_by', 'source_type'];

    protected function casts(): array
    {
        return ['source_date' => 'date'];
    }

    public function type()
    {
        return $this->belongsTo(SourceType::class, 'source_type_id');
    }

    public function references()
    {
        return $this->hasMany(SourceReference::class);
    }
}
