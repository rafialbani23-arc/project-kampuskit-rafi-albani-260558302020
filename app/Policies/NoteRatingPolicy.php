<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\NoteRating;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NoteRatingPolicy
{
    public function create(User $user, Note $note): Response
    {
        if ($note->visibility !== 'public') {
            return Response::denyAsNotFound();
        }

        return $note->user_id !== $user->id
            ? Response::allow()
            : Response::deny('Pemilik tidak dapat memberi rating pada catatannya sendiri.');
    }

    public function update(User $user, NoteRating $rating): Response
    {
        if ($rating->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        $note = $rating->note;

        return $note ? $this->create($user, $note) : Response::denyAsNotFound();
    }

    public function delete(User $user, NoteRating $rating): Response
    {
        return $rating->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
