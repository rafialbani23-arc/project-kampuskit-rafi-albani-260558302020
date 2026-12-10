<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;

class TaskStatistics
{
    public function forUser(User $user): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $counts = $user->tasks()->selectRaw(
            'COUNT(*) AS total,
             COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS completed,
             COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS in_progress,
             COALESCE(SUM(CASE WHEN status != ? AND DATE(deadline) < ? THEN 1 ELSE 0 END), 0) AS overdue,
             COALESCE(SUM(CASE WHEN status != ? AND DATE(deadline) >= ? AND DATE(deadline) < ? THEN 1 ELSE 0 END), 0) AS upcoming',
            ['done', 'in_progress', 'done', $today->toDateString(), 'done', $today->toDateString(), $today->addDays(7)->toDateString()],
        )->first();

        $statistics = [];
        foreach (['total', 'completed', 'in_progress', 'overdue', 'upcoming'] as $key) {
            $statistics[$key] = (int) $counts->{$key};
        }
        $statistics['completion_percentage'] = $statistics['total'] > 0
            ? (int) round($statistics['completed'] / $statistics['total'] * 100)
            : 0;

        return $statistics;
    }
}
