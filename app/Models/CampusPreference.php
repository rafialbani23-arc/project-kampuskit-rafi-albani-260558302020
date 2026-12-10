<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['theme', 'schedule_notifications', 'event_notifications', 'minutes_before', 'share_contact'])]
class CampusPreference extends Model
{
    protected function casts(): array
    {
        return ['schedule_notifications' => 'boolean', 'event_notifications' => 'boolean', 'share_contact' => 'boolean', 'minutes_before' => 'integer'];
    }

    public static function forUser(int $id): self
    {
        return self::where('user_id', $id)->first() ?? new self;
    }
}
