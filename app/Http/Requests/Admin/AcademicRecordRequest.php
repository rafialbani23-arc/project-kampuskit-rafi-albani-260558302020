<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AcademicCourseRequest;
use App\Http\Requests\AcademicSemesterRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AcademicRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage-academics');
        abort_unless($this->route('student')->role === User::ROLE_USER, 404);
        $semester = $this->route('semester');
        $course = $this->route('course');
        abort_if($semester && $semester->user_id !== $this->route('student')->id, 404);
        abort_if($course && (! $semester || $course->academic_semester_id !== $semester->id), 404);

        return true;
    }

    private function source(): AcademicCourseRequest|AcademicSemesterRequest
    {
        return str_contains($this->route()->getName(), '.courses.') ? new AcademicCourseRequest : new AcademicSemesterRequest;
    }

    public function rules(): array
    {
        return [...$this->source()->rules(), 'reason' => 'required|string|min:3|max:2000'];
    }

    public function messages(): array
    {
        return [...$this->source()->messages(), 'reason.required' => 'Alasan perubahan wajib diisi.', 'reason.min' => 'Alasan minimal 3 karakter.', 'reason.max' => 'Alasan maksimal 2000 karakter.'];
    }
}
