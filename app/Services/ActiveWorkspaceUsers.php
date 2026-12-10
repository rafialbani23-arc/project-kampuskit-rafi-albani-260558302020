<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;

class ActiveWorkspaceUsers
{
    public function forViewer(User $viewer): array
    {
        $table = config('session.table', 'sessions');
        $connection = config('session.connection') ?: config('database.default');
        if (config('session.driver') !== 'database' || $connection !== config('database.default') || ! Schema::hasTable($table)) {
            return ['available' => false, 'count' => null, 'users' => collect(), 'remaining' => 0];
        }

        $now = now()->timestamp;
        $query = User::query()->where(function ($query) use ($viewer, $table, $now) {
            // This request is active, even before its session is persisted at response time.
            $query->whereKey($viewer->id)->orWhereExists(function ($session) use ($table, $now) {
                $session->selectRaw('1')->from($table)
                    ->whereColumn($table.'.user_id', 'users.id')
                    ->whereBetween($table.'.last_activity', [$now - 300, $now]);
            });
        });
        $count = (clone $query)->count();
        $users = $query->select(['id', 'name'])->orderByRaw('id = ? DESC', [$viewer->id])->orderBy('name')->orderBy('id')->limit(8)->get()->map(function ($user) use ($viewer) {
            $name = preg_split('/\s+/u', trim($user->name), -1, PREG_SPLIT_NO_EMPTY)[0] ?? 'Mahasiswa';

            return ['id' => $user->id, 'name' => $name, 'initial' => mb_strtoupper(mb_substr($name, 0, 1)), 'self' => $user->id === $viewer->id];
        });

        return ['available' => true, 'count' => $count, 'users' => $users, 'remaining' => max(0, $count - $users->count())];
    }
}
