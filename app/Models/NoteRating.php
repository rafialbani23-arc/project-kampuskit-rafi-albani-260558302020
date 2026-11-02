<?php

namespace App\Models;

use Database\Factories\NoteRatingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rating'])]
class NoteRating extends Model
{
    /** @use HasFactory<NoteRatingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
