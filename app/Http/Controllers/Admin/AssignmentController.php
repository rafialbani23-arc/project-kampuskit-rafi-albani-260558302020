<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    private function ready(): void
    {
        abort_unless(Schema::hasColumn('tasks', 'is_official'), 503, 'Penugasan menunggu penerapan migration tugas resmi.');
    }

    public function index(Request $request)
    {
        $ready = Schema::hasColumn('tasks', 'is_official');
        $data = $request->validate(['q' => 'nullable|string|max:120', 'student' => 'nullable|integer']);
        $search = trim($data['q'] ?? '');
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
        $tasks = $ready ? Task::where('is_official', true)->with('user:id,name')->when($search !== '', fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '\\'", [$like]))->when($data['student'] ?? null, fn ($q, $id) => $q->where('user_id', $id))->orderedByDeadline()->paginate(20)->withQueryString() : null;

        return view('admin.assignments.index', compact('tasks', 'ready', 'search'));
    }

    public function create(Request $request)
    {
        $this->ready();
        $request->validate(['student' => 'nullable|integer']);
        $students = User::where('role', User::ROLE_USER)->orderBy('name')->orderBy('id')->paginate(30)->withQueryString();
        $selected = $request->filled('student') ? User::where('role', User::ROLE_USER)->findOrFail($request->query('student')) : null;

        return view('admin.assignments.form', ['task' => new Task, 'students' => $students, 'selected' => $selected]);
    }

    public function store(Request $request)
    {
        $this->ready();
        $rules = (new StoreTaskRequest)->rules();
        $data = $request->validate([...$rules, 'student_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_USER)]], (new StoreTaskRequest)->messages());
        $student = User::where('role', User::ROLE_USER)->findOrFail($data['student_id']);
        unset($data['student_id']);
        $task = $student->tasks()->make($data);
        $task->is_official = true;
        $task->assigned_by = $request->user()->id;
        $task->save();

        return to_route('admin.assignments.index')->with('status', 'Tugas resmi berhasil diberikan kepada '.$student->name.'.');
    }

    public function edit(Task $assignment)
    {
        $this->ready();
        abort_unless($assignment->is_official, 404);

        return view('admin.assignments.form', ['task' => $assignment, 'students' => null, 'selected' => $assignment->user]);
    }

    public function update(Request $request, Task $assignment)
    {
        $this->ready();
        abort_unless($assignment->is_official, 404);
        $data = $request->validate([...(new StoreTaskRequest)->rules(), 'student_id' => 'missing'], (new StoreTaskRequest)->messages());
        $assignment->update($data);

        return to_route('admin.assignments.index')->with('status', 'Tugas resmi berhasil diperbarui.');
    }

    public function destroy(Task $assignment)
    {
        $this->ready();
        abort_unless($assignment->is_official, 404);
        $assignment->delete();

        return to_route('admin.assignments.index')->with('status', 'Tugas resmi berhasil dihapus.');
    }
}
