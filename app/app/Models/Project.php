<?php

namespace App\Models;

class Project extends AuditedModel
{
    protected const PREFIX = 'PRJ';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'project_category_map');
    }

    public function contributions()
    {
        return $this->hasMany(ProjectContribution::class);
    }

    public function occurrences()
    {
        return $this->hasMany(Occurrence::class);
    }

    public function links()
    {
        return $this->hasMany(ProjectLink::class);
    }

    public function sourceReferences()
    {
        return $this->morphMany(SourceReference::class, 'sourceable');
    }
}
