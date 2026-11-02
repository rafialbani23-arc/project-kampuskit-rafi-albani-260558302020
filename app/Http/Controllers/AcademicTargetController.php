<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicTargetRequest;
use App\Models\AcademicSemester;
use App\Services\AcademicGpaCalculator;
use App\Services\AcademicTargetSimulator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicTargetController extends Controller
{
    public function index(Request $request, AcademicGpaCalculator $calculator): View
    {
        $input = $request->validate(['semester' => ['nullable', 'integer']]);
        $semesters = $calculator->withSemesterStatistics($request->user()->academicSemesters()->getQuery())
            ->orderBy('semester_number')->orderBy('academic_semesters.id')->get()
            ->map(fn ($semester) => [
                'id' => $semester->id,
                'label' => $semester->name.' · '.$semester->academic_year,
                'endpoint' => route('academic.semesters.simulate-target', $semester),
                'summary' => $calculator->summarize($semester),
            ]);
        $selected = isset($input['semester']) ? (int) $input['semester'] : null;
        abort_if($selected !== null && ! $semesters->contains('id', $selected), 404);

        return view('academic.simulator', [
            'summary' => $calculator->forUser($request->user()),
            'semesters' => $semesters,
            'selectedSemester' => $selected,
        ]);
    }

    public function cumulative(AcademicTargetRequest $request, AcademicTargetSimulator $simulator): JsonResponse
    {
        return response()->json(['data' => $simulator->cumulative($request->user(), (string) $request->validated('target_gpa'), (int) $request->validated('planned_credits'))]);
    }

    public function semester(AcademicTargetRequest $request, AcademicSemester $semester, AcademicTargetSimulator $simulator): JsonResponse
    {
        return response()->json(['data' => $simulator->semester($semester, (string) $request->validated('target_gpa'))]);
    }
}
