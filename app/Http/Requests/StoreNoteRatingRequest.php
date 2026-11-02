<?php

namespace App\Http\Requests;

use App\Models\NoteRating;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreNoteRatingRequest extends NoteRatingRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', [NoteRating::class, $this->route('note')]);

        return true;
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->route('note')->ratings()->where('user_id', $this->user()->id)->exists()) {
                $validator->errors()->add('rating', 'Kamu sudah memberi rating untuk catatan ini. Gunakan pembaruan rating.');
            }
        }];
    }
}
