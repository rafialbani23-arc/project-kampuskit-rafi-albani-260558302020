<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'type', 'organization', 'location', 'description', 'starts_at', 'deadline', 'url'])]
class CampusEvent extends Model
{
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'deadline' => 'date'];
    }

    protected function startsAt(): Attribute
    {
        return Attribute::make(set: fn ($value) => CarbonImmutable::parse($value, 'Asia/Jakarta')->utc()->format('Y-m-d H:i:s'));
    }

    public function marks()
    {
        return $this->hasMany(EventMark::class);
    }
}
