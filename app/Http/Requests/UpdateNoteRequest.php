<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateNoteRequest extends NoteRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('note'));

        return true;
    }
}
