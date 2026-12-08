<?php

namespace App\Services;

use App\Models\User;
use App\ViewModels\WeeklyScheduleOverview;
use Carbon\CarbonImmutable;

class DashboardAgenda
{
    public function forUser(User $user): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $schedules = $user->schedules()->where('day_of_week', $now->isoWeekday())->ordered()->get();
        $overview = app(WeeklyScheduleOverview::class)->data($schedules);

        return [
            'pendingTasks' => $user->tasks()->where('status', '!=', 'done')->orderedByDeadline()->limit(4)->get(),
            'todayScheduleCount' => $schedules->count(),
            'todaySchedules' => $schedules->take(4),
            'remainingSchedules' => max(0, $schedules->count() - 4),
            'currentClass' => $overview['currentClass'],
            'nextClass' => $overview['nextClass'],
            'agendaClock' => $overview['clock'],
        ];
    }
}
