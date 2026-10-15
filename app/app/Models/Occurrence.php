<?php

namespace App\Models;

class Occurrence extends AuditedModel
{
    protected const PREFIX = 'OCC';

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function format()
    {
        return $this->belongsTo(OccurrenceFormat::class, 'occurrence_format_id');
    }

    public function places()
    {
        return $this->belongsToMany(Place::class, 'occurrence_places')->withPivot('notes');
    }

    public function participations()
    {
        return $this->hasMany(Participation::class);
    }

    public function links()
    {
        return $this->hasMany(OccurrenceLink::class);
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }
}
