<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class NoteRatingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'rating' => ['bail', 'required', 'integer:strict', 'between:1,5'],
            'user_id' => ['missing'],
            'note_id' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Rating wajib diisi.',
            'rating.integer' => 'Rating harus berupa bilangan bulat.',
            'rating.between' => 'Rating harus antara 1 dan 5.',
            'user_id.missing' => 'Pengguna pemberi rating ditentukan dari session.',
            'note_id.missing' => 'Catatan yang dinilai ditentukan dari URL.',
        ];
    }
}
