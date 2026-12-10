<?php

namespace App\Models;

use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_name', 'lecturer', 'day_of_week', 'start_time', 'end_time', 'room', 'notes'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    public const DAYS = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    protected function startTime(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => $this->normalizeTime($value));
    }

    protected function endTime(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => $this->normalizeTime($value));
    }

    private function normalizeTime(string $value): string
    {
        return strlen($value) === 5 ? $value.':00' : $value;
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('day_of_week')->orderBy('start_time')->orderBy('id');
    }

    public function scopeOverlapping(Builder $query, int $day, string $start, string $end, ?int $exceptId = null): Builder
    {
        return $query->where('day_of_week', $day)
            ->whereTime('start_time', '<', $this->normalizeTime($end))
            ->whereTime('end_time', '>', $this->normalizeTime($start))
            ->when($exceptId !== null, fn (Builder $query): Builder => $query->whereKeyNot($exceptId));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
