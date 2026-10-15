<?php

namespace App\Models;

class OccurrenceFormat extends CanonicalModel
{
    protected $table = 'occurrence_formats';

    public $timestamps = false;

    protected const PREFIX = 'OFM';
}
