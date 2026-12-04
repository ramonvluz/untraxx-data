<?php

namespace App\Models;

class Role extends Vocabulary
{
    protected $table = 'roles';

    public $timestamps = false;

    protected const PREFIX = 'ROL';
}
