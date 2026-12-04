<?php

namespace App\Models;

class PlaceType extends Vocabulary
{
    protected $table = 'place_types';

    public $timestamps = false;

    protected const PREFIX = 'PLT';
}
