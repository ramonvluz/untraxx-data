<?php

namespace App\Models;

class AgentType extends Vocabulary
{
    protected $table = 'agent_types';

    public $timestamps = false;

    protected const PREFIX = 'ATP';
}
