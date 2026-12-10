<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AcademicGpaCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentAcademicController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:120']);
        $search = trim($data['q'] ?? '');
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
        $students = User::where('role', User::ROLE_USER)->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '\\'", [$like])->orWhereRaw("email LIKE ? ESCAPE '\\'", [$like])))
            ->withCount('academicSemesters')->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();

        return view('admin.academic.students', compact('students', 'search'));
    }

    public function show(User $student, AcademicGpaCalculator $calculator)
    {
        abort_unless($student->role === User::ROLE_USER, 404);
        $summary = $calculator->forUser($student);
        // Rekap mengikuti perjalanan akademik: tahun awal ke akhir, lalu nomor semester.
        $semesters = $calculator->withSemesterStatistics($student->academicSemesters()->getQuery())->orderBy('academic_year')->orderBy('semester_number')->orderBy('academic_semesters.id')->paginate(20);
        $semesters->through(function ($semester) use ($calculator) {
            $semester->gpa_summary = $calculator->summarize($semester);

            return $semester;
        });
        $audit = Schema::hasTable('academic_audit_logs') ? DB::table('academic_audit_logs')->leftJoin('users as actors', 'actors.id', '=', 'academic_audit_logs.actor_id')
            ->where('student_id', $student->id)->select('academic_audit_logs.*', 'actors.name as actor_name')->orderByDesc('academic_audit_logs.id')->paginate(20, pageName: 'audit_page')->withQueryString() : null;

        return view('admin.academic.student', compact('student', 'summary', 'semesters', 'audit'));
    }
}
