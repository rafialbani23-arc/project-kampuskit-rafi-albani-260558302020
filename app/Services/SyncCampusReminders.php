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
                $notifications = [];
                foreach ($rows as $row) {
                    $start = CarbonImmutable::parse($now->toDateString().' '.$row->start_time, 'Asia/Jakarta');
                    if ($now->lt($start->subMinutes($pref->minutes_before)) || $now->gte($start)) {
                        continue;
                    }
                    $notifications[] = new CampusReminder(['title' => 'Kelas segera dimulai', 'message' => 'Kelas “'.$row->course_name.'” dimulai '.$start->format('H:i').' WIB.', 'campus_kind' => 'schedule', 'record_id' => $row->id], $user->id.':schedule:'.$row->id.':'.$start->format('Y-m-d H:i'));
                }
                $created += $this->sendBatch($user, $notifications);
            });
        }

        if (($pref->event_notifications ?? true) && Schema::hasTable('event_marks')) {
            EventMark::where('user_id', $user->id)->whereIn('status', ['interested', 'going'])
                ->whereHas('event', fn ($q) => $q->where('starts_at', '>', $now->utc()->format('Y-m-d H:i:s'))->where('starts_at', '<=', $now->addDay()->utc()->format('Y-m-d H:i:s')))
                ->with('event')->chunkById(100, function ($marks) use ($user, &$created) {
                    $notifications = [];
                    foreach ($marks as $mark) {
                        $event = $mark->event;
                        $notifications[] = new CampusReminder(['title' => 'Event segera dimulai', 'message' => 'Event “'.$event->title.'” dimulai '.$event->starts_at->copy()->timezone('Asia/Jakarta')->format('d/m H:i').' WIB.', 'campus_kind' => 'event', 'record_id' => $event->id], $user->id.':event:'.$event->id.':'.$event->starts_at->toIso8601String());
                    }
                    $created += $this->sendBatch($user, $notifications);
                });
        }

        return $created;
    }

    public function send(User $user, CampusReminder $notification): int
    {
        if ($user->notifications()->whereKey($notification->id)->exists()) {
            return 0;
        }

        return $this->persist($user, $notification);
    }

    private function sendBatch(User $user, array $notifications): int
    {
        if ($notifications === []) {
            return 0;
        }
        $existing = $user->notifications()->whereIn('id', array_map(fn (CampusReminder $notification) => $notification->id, $notifications))->pluck('id')->flip();
        $created = 0;
        foreach ($notifications as $notification) {
            if (! $existing->has($notification->id)) {
                $created += $this->persist($user, $notification);
                $existing->put($notification->id, true);
            }
        }

        return $created;
    }

    private function persist(User $user, CampusReminder $notification): int
    {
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
