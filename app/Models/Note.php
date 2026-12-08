<?php

namespace App\Models;

use App\Models\Concerns\ModeratedContent;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'course_name', 'content', 'visibility'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    use ModeratedContent;

    public const VISIBILITIES = ['private', 'public'];

    protected $attributes = ['visibility' => 'private'];

    public function scopePublicNotes(Builder $query): Builder
    {
        return $query->where('visibility', 'public');
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    protected function casts(): array
    {
        return [
            'average_rating' => 'float',
            'total_ratings' => 'integer',
            'current_user_rating' => 'integer',
        ];
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(NoteRating::class);
    }

    public function scopeWithRatingStatisticsFor(Builder $query, int $userId): Builder
    {
        return $query->withAvg('ratings as average_rating', 'rating')
            ->withCount('ratings as total_ratings')
            ->addSelect([
                'current_user_rating' => NoteRating::query()->select('rating')
                    ->whereColumn('note_ratings.note_id', 'notes.id')
                    ->where('user_id', $userId)->limit(1),
            ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
