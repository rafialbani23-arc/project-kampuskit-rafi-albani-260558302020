<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['status'])]
class EventMark extends Model
{
    public function event()
    {
        return $this->belongsTo(CampusEvent::class, 'campus_event_id');
    }
}
