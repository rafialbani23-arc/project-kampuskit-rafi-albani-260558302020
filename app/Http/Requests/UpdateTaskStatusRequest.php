<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('updateStatus', $this->route('task'));

        return true;
    }

    public function rules(): array
    {
        return ['status' => ['required', 'string', Rule::in(Task::STATUSES)]];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status tugas wajib dipilih.',
            'status.string' => 'Status tugas harus berupa teks.',
            'status.in' => 'Status tugas harus todo, in_progress, atau done.',
        ];
    }
}
