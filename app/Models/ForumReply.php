<?php

namespace App\Models;

use App\Models\Concerns\ModeratedContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['body'])]
class ForumReply extends Model
{
    use ModeratedContent;

    protected static function booted(): void
    {
        static::addGlobalScope('visible_topic', fn ($query) => $query->whereHas('topic'));
    }

    public function topic()
    {
        return $this->belongsTo(ForumTopic::class, 'forum_topic_id');
    }
}
