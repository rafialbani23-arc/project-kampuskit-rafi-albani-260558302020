<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'category', 'body'])]
class ForumTopic extends Model
{
    public const CATEGORIES = ['course' => 'Mata kuliah', 'research' => 'Riset', 'campus' => 'Kampus', 'general' => 'Umum'];

    public function replies()
    {
        return $this->hasMany(ForumReply::class);
    }
}
