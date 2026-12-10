<?php

namespace App\Http\Requests;

use App\Models\Note;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class NoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'visibility' => ['required', 'string', Rule::in(Note::VISIBILITIES)],
            'user_id' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul catatan wajib diisi.',
            'title.string' => 'Judul catatan harus berupa teks.',
            'title.max' => 'Judul catatan maksimal 255 karakter.',
            'course_name.string' => 'Nama mata kuliah harus berupa teks.',
            'course_name.max' => 'Nama mata kuliah maksimal 255 karakter.',
            'content.required' => 'Isi catatan wajib diisi.',
            'content.string' => 'Isi catatan harus berupa teks.',
            'visibility.required' => 'Privasi catatan wajib dipilih.',
            'visibility.string' => 'Privasi catatan harus berupa teks.',
            'visibility.in' => 'Privasi catatan harus private atau public.',
            'user_id.missing' => 'Pemilik catatan ditentukan otomatis. Jangan mengirim user_id.',
        ];
    }
}
