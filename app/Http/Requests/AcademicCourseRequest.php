<?php

namespace App\Http\Requests;

use App\Enums\AcademicGrade;
use App\Models\AcademicCourse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AcademicCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        Gate::authorize($course ? 'update' : 'create', $course ?? [AcademicCourse::class, $this->route('semester')]);

        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['missing'], 'academic_semester_id' => ['missing'],
            'course_name' => ['required', 'string', 'max:255'],
            'course_code' => ['nullable', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'between:1,6'],
            'grade' => ['nullable', Rule::enum(AcademicGrade::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.missing' => 'Pemilik mata kuliah ditentukan dari akun yang login.',
            'academic_semester_id.missing' => 'Semester ditentukan dari alamat halaman.',
            'course_name.required' => 'Nama mata kuliah wajib diisi.', 'course_name.string' => 'Nama mata kuliah harus berupa teks.', 'course_name.max' => 'Nama mata kuliah maksimal 255 karakter.',
            'course_code.string' => 'Kode mata kuliah harus berupa teks.', 'course_code.max' => 'Kode mata kuliah maksimal 255 karakter.',
            'credits.required' => 'Jumlah SKS wajib diisi.', 'credits.integer' => 'Jumlah SKS harus bilangan bulat.', 'credits.between' => 'Jumlah SKS harus antara 1 dan 6.',
            'grade.enum' => 'Nilai harus A, AB, B, BC, C, D, atau E.',
        ];
    }
}
