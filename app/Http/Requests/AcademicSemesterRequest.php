<?php

namespace App\Http\Requests;

use App\Models\AcademicSemester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AcademicSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $semester = $this->route('semester');
        Gate::authorize($semester ? 'update' : 'create', $semester ?? AcademicSemester::class);

        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['missing'],
            'name' => ['required', 'string', 'max:255'],
            'academic_year' => ['bail', 'required', 'string', 'regex:/^[0-9]{4}\/[0-9]{4}$/', function ($attribute, $value, $fail) {
                [$start, $end] = explode('/', $value);
                if ((int) $end !== (int) $start + 1) {
                    $fail('Tahun akademik harus berurutan, misalnya 2026/2027.');
                }
            }],
            'semester_number' => ['required', 'integer', 'between:1,14'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.missing' => 'Pemilik semester ditentukan dari akun yang login.',
            'name.required' => 'Nama semester wajib diisi.', 'name.string' => 'Nama semester harus berupa teks.', 'name.max' => 'Nama semester maksimal 255 karakter.',
            'academic_year.required' => 'Tahun akademik wajib diisi.', 'academic_year.string' => 'Tahun akademik harus berupa teks.', 'academic_year.regex' => 'Gunakan format tahun akademik YYYY/YYYY.',
            'semester_number.required' => 'Nomor semester wajib diisi.', 'semester_number.integer' => 'Nomor semester harus bilangan bulat.', 'semester_number.between' => 'Nomor semester harus antara 1 dan 14.',
        ];
    }
}
