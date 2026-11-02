<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'type', 'organization', 'location', 'description', 'deadline', 'url'])]
class Opportunity extends Model
{
    protected function casts(): array
    {
        return ['deadline' => 'date'];
    }

    public function marks()
    {
        return $this->hasMany(OpportunityMark::class);
    }
}
