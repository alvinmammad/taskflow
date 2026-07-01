<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

#[Fillable(['name', 'color'])]
class Label extends Model
{
    public function projects(): MorphToMany
    {
        return $this->morphedByMany(Project::class, 'labelable');
    }

    public function tasks(): MorphToMany
    {
        return $this->morphedByMany(Task::class, 'labelable');
    }
}
