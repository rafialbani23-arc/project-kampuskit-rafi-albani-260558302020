<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AcademicTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($semester = $this->route('semester')) {
            Gate::authorize('view', $semester);
        }

        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'target_gpa' => ['bail', 'required', 'numeric', 'between:0,4', 'regex:/^[0-4](?:\.[0-9]{1,6})?$/D'],
            'planned_credits' => $this->route('semester') ? ['missing'] : ['required', 'integer', 'between:1,24'],
        ];
        foreach (['user_id', 'semester_id', 'academic_semester_id', 'current_gpa', 'current_credits', 'weighted_points_scaled', 'current_weighted_points_scaled', 'total_credits', 'total_weighted_points'] as $field) {
            $rules[$field] = ['missing'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'target_gpa.required' => 'Target IP atau IPK wajib diisi.',
            'target_gpa.numeric' => 'Target IP atau IPK harus berupa angka.',
            'target_gpa.between' => 'Target IP atau IPK harus antara 0.00 dan 4.00.',
            'target_gpa.regex' => 'Gunakan desimal biasa dengan titik dan maksimal enam angka desimal.',
            'planned_credits.required' => 'Rencana jumlah SKS wajib diisi.',
            'planned_credits.integer' => 'Rencana SKS harus bilangan bulat.',
            'planned_credits.between' => 'Rencana SKS harus antara 1 dan 24.',
            'planned_credits.missing' => 'SKS tersisa semester dihitung dari data mata kuliah.',
            '*.missing' => 'Data akademik dan pemilik ditentukan oleh server, bukan input simulasi.',
        ];
    }
}
