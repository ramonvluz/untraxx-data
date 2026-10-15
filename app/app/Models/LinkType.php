<?php

namespace App\Models;

class LinkType extends CanonicalModel
{
    protected $table = 'link_types';

    public $timestamps = false;

    protected const PREFIX = 'LTP';
}
