<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'description', 'deadline', 'priority', 'status'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const PRIORITIES = ['low', 'medium', 'high'];

    public const STATUSES = ['todo', 'in_progress', 'done'];

    protected $attributes = [
        'priority' => 'medium',
        'status' => 'todo',
    ];

    protected function casts(): array
    {
        return ['deadline' => 'date', 'is_official' => 'boolean'];
    }

    public function scopeOrderedByDeadline(Builder $query): Builder
    {
        return $query->orderByRaw('deadline IS NULL')->orderBy('deadline')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
