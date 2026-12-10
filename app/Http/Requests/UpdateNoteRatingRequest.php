<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateNoteRatingRequest extends NoteRatingRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('rating'));

        return true;
    }
}
