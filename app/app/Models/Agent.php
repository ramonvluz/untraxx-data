<?php

namespace App\Models;

class Agent extends AuditedModel
{
    protected const PREFIX = 'AGT';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function type()
    {
        return $this->belongsTo(AgentType::class, 'agent_type_id');
    }

    public function aliases()
    {
        return $this->hasMany(AgentAlias::class);
    }

    public function languages()
    {
        return $this->belongsToMany(Language::class, 'agent_languages');
    }

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    public function links()
    {
        return $this->hasMany(AgentLink::class);
    }

    public function contributions()
    {
        return $this->hasMany(ProjectContribution::class);
    }

    public function participations()
    {
        return $this->hasMany(Participation::class);
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }

    public function scopeWhoCrosses($query)
    {
        return $query->whereHas('participations.occurrence.project');
    }
}
