<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicSemesterRequest;
use App\Models\AcademicSemester;
use App\Services\AcademicGpaCalculator;
use App\Services\AcademicProgressService;
use App\Services\AcademicRecordWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AcademicSemesterController extends Controller
{
    public function index(Request $request, AcademicGpaCalculator $calculator, AcademicProgressService $progressService): View
    {
        Gate::authorize('viewAny', AcademicSemester::class);

        $semesters = $request->user()->academicSemesters();
        $progress = $progressService->forUser($request->user());
        $semesterCount = count($progress['points']);
        $gpa = $progress['summary'];
        $pages = $calculator->withSemesterStatistics($semesters->getQuery())->orderBy('academic_year')->orderBy('semester_number')->orderBy('academic_semesters.id')->paginate(20, total: $semesterCount);
        $pages->through(function ($semester) use ($calculator) {
            $semester->gpa_summary = $calculator->summarize($semester);

            return $semester;
        });

        return view('academic.semesters.index', [
            'overview' => ['semesters' => $pages->total(), 'courses' => $gpa['courses'], 'credits' => $gpa['total_credits']],
            'gpa' => $gpa,
            'progress' => $progress,
            'semesters' => $pages,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', AcademicSemester::class);

        return view('academic.semesters.form', ['semester' => new AcademicSemester]);
    }

    public function store(AcademicSemesterRequest $request): RedirectResponse
    {
        $semester = app(AcademicRecordWriter::class)->saveSemester($request->user()->academicSemesters()->make(), $request->validated());

        return to_route('academic.semesters.show', $semester)->with('status', 'Semester berhasil ditambahkan.');
    }

    public function show(AcademicSemester $semester, AcademicGpaCalculator $calculator): View
    {
        Gate::authorize('view', $semester);

        $semester = $calculator->withSemesterStatistics(AcademicSemester::query()->whereKey($semester->id))->firstOrFail();
        $summary = $calculator->summarize($semester);

        return view('academic.semesters.show', ['summary' => $summary, 'semester' => $semester, 'courses' => $semester->courses()->orderBy('course_name')->orderBy('id')->paginate(20)]);
    }

    public function edit(AcademicSemester $semester): View
    {
        Gate::authorize('update', $semester);

        return view('academic.semesters.form', compact('semester'));
    }

    public function update(AcademicSemesterRequest $request, AcademicSemester $semester): RedirectResponse
    {
        app(AcademicRecordWriter::class)->saveSemester($semester, $request->validated());

        return to_route('academic.semesters.show', $semester)->with('status', 'Semester berhasil diperbarui.');
    }

    public function destroy(AcademicSemester $semester): RedirectResponse
    {
        Gate::authorize('delete', $semester);
        app(AcademicRecordWriter::class)->deleteSemester($semester);

        return to_route('academic.semesters.index')->with('status', 'Semester beserta mata kuliahnya berhasil dihapus.');
    }
}
