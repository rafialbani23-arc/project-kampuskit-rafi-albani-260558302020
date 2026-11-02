<?php

namespace App\Services;

use App\Models\CampusPreference;
use App\Models\EventMark;
use App\Models\User;
use App\Notifications\CampusReminder;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;

class SyncCampusReminders
{
    public function forUser(User $user): int
    {
        $pref = CampusPreference::forUser($user->id);
        $now = CarbonImmutable::now('Asia/Jakarta');
        $created = 0;
        if ($pref->schedule_notifications) {
            $user->schedules()->where('day_of_week', $now->dayOfWeekIso)->chunkById(100, function ($rows) use ($now, $pref, $user, &$created) {
                foreach ($rows as $row) {
                    $start = CarbonImmutable::parse($now->toDateString().' '.$row->start_time, 'Asia/Jakarta');
                    if ($now->lt($start->subMinutes($pref->minutes_before)) || $now->gte($start)) {
                        continue;
                    }
                    $created += $this->send($user, new CampusReminder(['title' => 'Kelas segera dimulai', 'message' => 'Kelas “'.$row->course_name.'” dimulai '.$start->format('H:i').' WIB.', 'campus_kind' => 'schedule', 'record_id' => $row->id], $user->id.':schedule:'.$row->id.':'.$start->format('Y-m-d H:i')));
                }
            });
        }

        if (($pref->event_notifications ?? true) && Schema::hasTable('event_marks')) {
            EventMark::where('user_id', $user->id)->whereIn('status', ['interested', 'going'])
                ->whereHas('event', fn ($q) => $q->where('starts_at', '>', $now->utc()->format('Y-m-d H:i:s'))->where('starts_at', '<=', $now->addDay()->utc()->format('Y-m-d H:i:s')))
                ->with('event')->chunkById(100, function ($marks) use ($user, &$created) {
                    foreach ($marks as $mark) {
                        $event = $mark->event;
                        $created += $this->send($user, new CampusReminder(['title' => 'Event segera dimulai', 'message' => 'Event “'.$event->title.'” dimulai '.$event->starts_at->copy()->timezone('Asia/Jakarta')->format('d/m H:i').' WIB.', 'campus_kind' => 'event', 'record_id' => $event->id], $user->id.':event:'.$event->id.':'.$event->starts_at->toIso8601String()));
                    }
                });
        }

        return $created;
    }

    public function send(User $user, CampusReminder $notification): int
    {
        if ($user->notifications()->whereKey($notification->id)->exists()) {
            return 0;
        }
        try {
            $user->notify($notification);

            return 1;
        } catch (UniqueConstraintViolationException $e) {
            if (! $user->notifications()->whereKey($notification->id)->exists()) {
                throw $e;
            }

            return 0;
        }
    }
}
