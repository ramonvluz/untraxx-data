<?php

namespace App\Models;

class Role extends CanonicalModel
{
    protected $table = 'roles';

    public $timestamps = false;

    protected const PREFIX = 'ROL';
}
