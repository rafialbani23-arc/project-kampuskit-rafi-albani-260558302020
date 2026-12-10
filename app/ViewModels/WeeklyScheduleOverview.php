<?php

namespace App\ViewModels;

use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class WeeklyScheduleOverview
{
    public function data(Collection $schedules): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta')->locale('id');
        $time = $now->format('H:i:s');
        $todaySchedules = $schedules->where('day_of_week', $now->isoWeekday())->values();

        return [
            'days' => Schedule::DAYS,
            'groupedSchedules' => $schedules->groupBy('day_of_week'),
            'scheduleItems' => $schedules->map(fn (Schedule $schedule): array => [
                'id' => $schedule->id,
                'course_name' => $schedule->course_name,
                'day_of_week' => $schedule->day_of_week,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'show_url' => route('schedules.show', $schedule),
            ])->values()->all(),
            'clock' => [
                'isoDate' => $now->toDateString(),
                'dayOfWeek' => $now->isoWeekday(),
                'time' => $time,
                'timeLabel' => $now->format('H:i').' WIB',
                'dateLabel' => $now->translatedFormat('l, d F Y'),
            ],
            'weeklySummary' => [
                'total' => $schedules->count(),
                'active_days' => $schedules->pluck('day_of_week')->unique()->count(),
                'duration_minutes' => $schedules->sum(fn (Schedule $schedule): int => $this->minutes($schedule->end_time) - $this->minutes($schedule->start_time)),
                'today_count' => $todaySchedules->count(),
            ],
            'todaySchedules' => $todaySchedules,
            'currentClass' => $todaySchedules->first(fn (Schedule $schedule): bool => $schedule->start_time <= $time && $schedule->end_time > $time),
            'nextClass' => $todaySchedules->first(fn (Schedule $schedule): bool => $schedule->start_time > $time),
        ];
    }

    private function minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }
}
