<?php

namespace App\Models;

class AgentAlias extends CanonicalModel
{
    protected const PREFIX = 'ALS';

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
