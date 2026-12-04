<?php

namespace App\Models;

class SourceType extends Vocabulary
{
    protected const PREFIX = 'STP';

    public function sources()
    {
        return $this->hasMany(Source::class);
    }
}
