<?php

namespace App\Models;

class Place extends AuditedModel
{
    protected const PREFIX = 'PLC';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function type()
    {
        return $this->belongsTo(PlaceType::class, 'place_type_id');
    }

    public function occurrences()
    {
        return $this->belongsToMany(Occurrence::class, 'occurrence_places')->withPivot('notes');
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }
}
