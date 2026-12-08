<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:120']);
        $term = trim($data['q'] ?? '');
        $query = User::query()->select(['id', 'name', 'email', 'role', 'created_at']);
        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '\\'", [$like])->orWhereRaw("email LIKE ? ESCAPE '\\'", [$like]));
        }

        return view('admin.dashboard', [
            'accounts' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'totalAccounts' => User::count(),
            'totalAdmins' => User::where('role', User::ROLE_ADMIN)->count(),
            'totalStudents' => User::where('role', User::ROLE_USER)->count(),
            'totalSemesters' => AcademicSemester::count(),
            'totalCourses' => AcademicCourse::count(),
            'search' => $term,
        ]);
    }
}
