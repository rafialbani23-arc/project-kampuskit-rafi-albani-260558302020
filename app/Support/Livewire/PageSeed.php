<?php

namespace App\Support\Livewire;

/** Request-local, server-only initial view data avoids duplicate aggregate queries. */
class PageSeed
{
    public static function put(string $key, array $data): void
    {
        $keys = ['notes', 'courses', 'tab', 'filters', 'sortOptions', 'sort', 'hasActiveFilters',
            'schedules', 'days', 'groupedSchedules', 'scheduleItems', 'clock', 'weeklySummary',
            'todaySchedules', 'currentClass', 'nextClass', 'overview', 'gpa', 'progress', 'semesters',
            'summary', 'semester', 'notifications', 'linkedTasks', 'filter', 'note'];
        request()->attributes->set('workspace.seed.'.auth()->id().'.'.$key, array_intersect_key($data, array_flip($keys)));
    }

    public static function take(string $key): ?array
    {
        $data = request()->attributes->get('workspace.seed.'.auth()->id().'.'.$key);
        request()->attributes->remove('workspace.seed.'.auth()->id().'.'.$key);

        return $data;
    }
}
