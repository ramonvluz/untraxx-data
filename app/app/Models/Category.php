<?php

namespace App\Models;

class Category extends CanonicalModel
{
    protected $table = 'categories';

    public $timestamps = false;

    protected const PREFIX = 'CAT';
}
