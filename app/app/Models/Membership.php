<?php

namespace App\Models;

class Membership extends AuditedModel
{
    protected const PREFIX = 'MEM';

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function role()
    {
        return $this->belongsTo(MembershipRole::class, 'membership_role_id');
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }
}
