<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Schedule $schedule): Response
    {
        return $user->id === $schedule->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Schedule $schedule): Response
    {
        return $this->view($user, $schedule);
    }

    public function delete(User $user, Schedule $schedule): Response
    {
        return $this->view($user, $schedule);
    }
}
