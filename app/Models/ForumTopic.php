<?php

namespace App\Models;

use App\Models\Concerns\ModeratedContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'category', 'body'])]
class ForumTopic extends Model
{
    use ModeratedContent;

    public const CATEGORIES = ['course' => 'Mata kuliah', 'research' => 'Riset', 'campus' => 'Kampus', 'general' => 'Umum'];

    public function replies()
    {
        return $this->hasMany(ForumReply::class);
    }
}
