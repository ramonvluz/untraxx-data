<?php

namespace App\Models;

class Category extends Vocabulary
{
    protected $table = 'categories';

    public $timestamps = false;

    protected const PREFIX = 'CAT';
}
