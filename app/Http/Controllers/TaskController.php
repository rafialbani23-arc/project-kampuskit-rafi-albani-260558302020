<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        $tasks = $request->user()->tasks()->orderedByDeadline()->get();

        return view('tasks.index', [
            'tasks' => $tasks,
            'boardTasks' => TaskResource::collection($tasks)->resolve(),
            'today' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Task::class);

        return view('tasks.create', ['task' => new Task]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $task = $request->user()->tasks()->create($request->validated());

        return to_route('tasks.show', $task)->with('status', 'Tugas berhasil dibuat.');
    }

    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        return view('tasks.edit', compact('task'));
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return to_route('tasks.show', $task)->with('status', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);
        $task->delete();

        return to_route('tasks.index')->with('status', 'Tugas berhasil dihapus.');
    }
}
