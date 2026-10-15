<?php

namespace App\Models;

class ProjectContribution extends AuditedModel
{
    protected const PREFIX = 'PCT';

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }
}
