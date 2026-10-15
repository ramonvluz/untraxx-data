<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OccurrenceLink extends Model
{
    protected $guarded = ['id'];

    public function occurrence()
    {
        return $this->belongsTo(Occurrence::class);
    }

    public function linkType()
    {
        return $this->belongsTo(LinkType::class);
    }
}
