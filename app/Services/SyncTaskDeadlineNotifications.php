<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TaskDeadlineNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

class SyncTaskDeadlineNotifications
{
    public function forUser(User $user): int
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $date = $today->toDateString();
        $created = 0;

        $user->tasks()->where('status', '!=', 'done')->whereNotNull('deadline')
            ->whereDate('deadline', '<=', $today->addDay()->toDateString())
            ->chunkById(100, function (Collection $tasks) use ($user, $date, &$created): void {
                $notifications = $tasks->map(function ($task) use ($date): TaskDeadlineNotification {
                    $deadline = $task->deadline->toDateString();
                    $category = $deadline < $date ? 'overdue' : ($deadline === $date ? 'today' : 'tomorrow');

                    return new TaskDeadlineNotification($task, $category, $date);
                });
                $existing = $user->notifications()->whereIn('id', $notifications->pluck('id'))->pluck('id')->flip();

                foreach ($notifications as $notification) {
                    if ($existing->has($notification->id)) {
                        continue;
                    }
                    try {
                        $user->notify($notification);
                        $created++;
                    } catch (UniqueConstraintViolationException $exception) {
                        // The deterministic primary key also protects simultaneous sync requests.
                        if (! $user->notifications()->whereKey($notification->id)->exists()) {
                            throw $exception;
                        }
                    }
                }
            });

        return $created;
    }
}
