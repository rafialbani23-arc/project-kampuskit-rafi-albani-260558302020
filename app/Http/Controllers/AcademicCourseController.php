<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicCourseRequest;
use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AcademicCourseController extends Controller
{
    public function index(AcademicSemester $semester): RedirectResponse
    {
        Gate::authorize('view', $semester);

        return to_route('academic.semesters.show', $semester);
    }

    public function create(AcademicSemester $semester): View
    {
        Gate::authorize('create', [AcademicCourse::class, $semester]);

        return view('academic.courses.form', ['semester' => $semester, 'course' => new AcademicCourse]);
    }

    public function store(AcademicCourseRequest $request, AcademicSemester $semester): RedirectResponse
    {
        $course = $semester->courses()->create($request->validated());

        return to_route('academic.semesters.courses.show', [$semester, $course])->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function show(AcademicSemester $semester, AcademicCourse $course): View
    {
        Gate::authorize('view', $course);

        return view('academic.courses.show', compact('semester', 'course'));
    }

    public function edit(AcademicSemester $semester, AcademicCourse $course): View
    {
        Gate::authorize('update', $course);

        return view('academic.courses.form', compact('semester', 'course'));
    }

    public function update(AcademicCourseRequest $request, AcademicSemester $semester, AcademicCourse $course): RedirectResponse
    {
        $course->update($request->validated());

        return to_route('academic.semesters.courses.show', [$semester, $course])->with('status', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(AcademicSemester $semester, AcademicCourse $course): RedirectResponse
    {
        Gate::authorize('delete', $course);
        $course->delete();

        return to_route('academic.semesters.show', $semester)->with('status', 'Mata kuliah berhasil dihapus.');
    }
}
