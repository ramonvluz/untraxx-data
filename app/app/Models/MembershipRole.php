<?php

namespace App\Models;

class MembershipRole extends Vocabulary
{
    protected $table = 'membership_roles';

    public $timestamps = false;

    protected const PREFIX = 'MRO';
}
