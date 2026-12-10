<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Task $task): Response
    {
        return $user->id === $task->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Task $task): Response
    {
        $response = $this->view($user, $task);

        return $response->denied() ? $response : ($task->is_official ? Response::deny('Isi tugas resmi dikelola admin kampus.') : Response::allow());
    }

    public function delete(User $user, Task $task): Response
    {
        return $this->update($user, $task);
    }

    public function updateStatus(User $user, Task $task): Response
    {
        return $this->view($user, $task);
    }
}
