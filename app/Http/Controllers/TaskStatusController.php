<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskStatistics;
use Illuminate\Http\JsonResponse;

class TaskStatusController extends Controller
{
    public function __invoke(UpdateTaskStatusRequest $request, Task $task, TaskStatistics $statistics): JsonResponse
    {
        $task->update($request->validated());

        return response()->json([
            'message' => 'Status tugas berhasil diperbarui.',
            'data' => [
                'task' => (new TaskResource($task))->resolve(),
                'statistics' => $statistics->forUser($request->user()),
            ],
            'meta' => ['today' => now('Asia/Jakarta')->toDateString()],
        ]);
    }
}
