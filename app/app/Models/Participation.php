<?php

namespace App\Models;

class Participation extends AuditedModel
{
    protected const PREFIX = 'PAR';

    protected function casts(): array
    {
        return ['participation_date' => 'date'];
    }

    public function occurrence()
    {
        return $this->belongsTo(Occurrence::class);
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function languages()
    {
        return $this->belongsToMany(Language::class, 'participation_languages');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'participation_roles');
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }
}
