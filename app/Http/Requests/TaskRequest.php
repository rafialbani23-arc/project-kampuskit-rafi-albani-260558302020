<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class TaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'priority' => ['required', 'string', Rule::in(Task::PRIORITIES)],
            'status' => ['required', 'string', Rule::in(Task::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul tugas wajib diisi.',
            'title.string' => 'Judul tugas harus berupa teks.',
            'title.max' => 'Judul tugas maksimal 255 karakter.',
            'description.string' => 'Deskripsi tugas harus berupa teks.',
            'deadline.date' => 'Deadline harus berupa tanggal yang valid.',
            'priority.required' => 'Prioritas tugas wajib dipilih.',
            'priority.string' => 'Prioritas tugas harus berupa teks.',
            'priority.in' => 'Prioritas tugas harus low, medium, atau high.',
            'status.required' => 'Status tugas wajib dipilih.',
            'status.string' => 'Status tugas harus berupa teks.',
            'status.in' => 'Status tugas harus todo, in_progress, atau done.',
        ];
    }
}
