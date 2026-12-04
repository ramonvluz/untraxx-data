<?php

namespace App\Models;

class Language extends Vocabulary
{
    protected $table = 'languages';

    public $timestamps = false;

    protected const PREFIX = 'LNG';
}
