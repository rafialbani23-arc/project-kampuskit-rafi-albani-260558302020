<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Note $note): Response
    {
        return $user->id === $note->user_id || $note->visibility === 'public'
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Note $note): Response
    {
        return $user->id === $note->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Note $note): Response
    {
        return $this->update($user, $note);
    }
}
