<?php

namespace App\Http\Requests;

use App\Models\Note;
use Illuminate\Support\Facades\Gate;

class StoreNoteRequest extends NoteRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', Note::class);

        return true;
    }
}
