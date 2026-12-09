<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicRecordRequest;
use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use App\Models\User;
use App\Services\AcademicGpaCalculator;
use App\Services\AcademicRecordWriter;
use Illuminate\Http\Request;

class AcademicRecordController extends Controller
{
    private function context(User $student, ?AcademicSemester $semester = null, ?AcademicCourse $course = null): void
    {
        abort_unless($student->role === User::ROLE_USER, 404);
        abort_if($semester && $semester->user_id !== $student->id, 404);
        abort_if($course && (! $semester || $course->academic_semester_id !== $semester->id), 404);
    }

    public function createSemester(User $student)
    {
        $this->context($student);

        return view('admin.academic.semester-form', ['student' => $student, 'semester' => new AcademicSemester]);
    }

    public function storeSemester(AcademicRecordRequest $request, User $student, AcademicRecordWriter $writer)
    {
        $this->context($student);

        $semester = $writer->saveSemester($student->academicSemesters()->make(), $request->safe()->except('reason'), $request->validated('reason'));

        return to_route('admin.students.semesters.show', [$student, $semester])->with('status', 'Semester mahasiswa berhasil ditambahkan.');
    }

    public function showSemester(User $student, AcademicSemester $semester, AcademicGpaCalculator $calculator)
    {
        $this->context($student, $semester);

        return view('admin.academic.semester', ['student' => $student, 'semester' => $semester, 'summary' => $calculator->forSemester($semester), 'courses' => $semester->courses()->orderBy('course_name')->orderBy('id')->paginate(20)]);
    }

    public function editSemester(User $student, AcademicSemester $semester)
    {
        $this->context($student, $semester);

        return view('admin.academic.semester-form', compact('student', 'semester'));
    }

    public function updateSemester(AcademicRecordRequest $request, User $student, AcademicSemester $semester, AcademicRecordWriter $writer)
    {
        $this->context($student, $semester);

        $writer->saveSemester($semester, $request->safe()->except('reason'), $request->validated('reason'));

        return to_route('admin.students.semesters.show', [$student, $semester])->with('status', 'Semester mahasiswa berhasil diperbarui.');
    }

    public function deleteSemester(Request $request, User $student, AcademicSemester $semester, AcademicRecordWriter $writer)
    {
        $this->context($student, $semester);
        $data = $request->validate(['reason' => 'required|string|min:3|max:2000']);
        $writer->deleteSemester($semester, $data['reason']);

        return to_route('admin.students.show', $student)->with('status', 'Semester beserta mata kuliahnya berhasil dihapus dan dicatat dalam riwayat.');
    }

    public function createCourse(User $student, AcademicSemester $semester)
    {
        $this->context($student, $semester);

        return view('admin.academic.course-form', ['student' => $student, 'semester' => $semester, 'course' => new AcademicCourse]);
    }

    public function storeCourse(AcademicRecordRequest $request, User $student, AcademicSemester $semester, AcademicRecordWriter $writer)
    {
        $this->context($student, $semester);

        $writer->saveCourse($semester, new AcademicCourse, $request->safe()->except('reason'), $request->validated('reason'));

        return to_route('admin.students.semesters.show', [$student, $semester])->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function editCourse(User $student, AcademicSemester $semester, AcademicCourse $course)
    {
        $this->context($student, $semester, $course);

        return view('admin.academic.course-form', compact('student', 'semester', 'course'));
    }

    public function updateCourse(AcademicRecordRequest $request, User $student, AcademicSemester $semester, AcademicCourse $course, AcademicRecordWriter $writer)
    {
        $this->context($student, $semester, $course);

        $writer->saveCourse($semester, $course, $request->safe()->except('reason'), $request->validated('reason'));

        return to_route('admin.students.semesters.show', [$student, $semester])->with('status', 'Mata kuliah dan nilai berhasil diperbarui.');
    }

    public function deleteCourse(Request $request, User $student, AcademicSemester $semester, AcademicCourse $course, AcademicRecordWriter $writer)
    {
        $this->context($student, $semester, $course);
        $data = $request->validate(['reason' => 'required|string|min:3|max:2000']);
        $writer->deleteCourse($course, $data['reason']);

        return to_route('admin.students.semesters.show', [$student, $semester])->with('status', 'Mata kuliah berhasil dihapus dan dicatat dalam riwayat.');
    }
}
