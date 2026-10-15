<?php

namespace App\Models;

class Language extends CanonicalModel
{
    protected $table = 'languages';

    public $timestamps = false;

    protected const PREFIX = 'LNG';
}
