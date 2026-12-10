<?php

namespace App\Livewire;

use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EditTask extends Component
{
    #[Locked]
    public int $taskId;

    // Mixed properties let the existing string/date rules reject malformed client values cleanly.
    public mixed $title = '';

    public mixed $description = null;

    public mixed $deadline = null;

    public mixed $priority = 'medium';

    public mixed $status = 'todo';

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function mount(Task $task): void
    {
        Gate::authorize('update', $task);
        $this->taskId = $task->id;
        foreach (['title', 'description', 'priority', 'status'] as $field) {
            $this->$field = old($field, $task->$field);
        }
        $this->deadline = old('deadline', $task->deadline?->format('Y-m-d'));
        if ($errors = session('errors')) {
            $this->setErrorBag($errors->getBag('default'));
        }
    }

    public function hydrate(): void
    {
        $this->authorizedTask();
    }

    protected function rules(): array
    {
        // Instantiate directly: container resolution of FormRequest would run its HTTP lifecycle.
        return (new UpdateTaskRequest)->rules();
    }

    protected function messages(): array
    {
        return (new UpdateTaskRequest)->messages();
    }

    private function authorizedTask(): Task
    {
        $task = Task::query()->findOrFail($this->taskId);
        Gate::authorize('update', $task);

        return $task;
    }

    public function save(): void
    {
        $this->authorizedTask();
        // Livewire excludes itself from TrimStrings/ConvertEmptyStringsToNull. Match native PUT behavior.
        foreach (array_keys($this->rules()) as $field) {
            if (is_string($this->$field)) {
                $trimmed = Str::trim($this->$field);
                $this->$field = $trimmed === '' ? null : $trimmed;
            }
        }
        $data = $this->validate();
        DB::transaction(function () use ($data): void {
            $task = Task::query()->lockForUpdate()->findOrFail($this->taskId);
            Gate::authorize('update', $task);
            $task->update($data);
        });
        session()->flash('status', 'Tugas berhasil diperbarui.');
        // Normal navigation refreshes details and the next Kanban visit, without remounting an active board.
        $this->redirectRoute('tasks.show', ['task' => $this->taskId]);
    }

    public function render(): View
    {
        return view('livewire.edit-task', ['task' => $this->authorizedTask()]);
    }
}
