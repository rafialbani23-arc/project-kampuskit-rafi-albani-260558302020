<?php

namespace App\Livewire;

use App\Http\Requests\StoreTaskRequest;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CreateTask extends Component
{
    public mixed $title = '';

    public mixed $description = null;

    public mixed $deadline = null;

    public mixed $priority = 'medium';

    public mixed $status = 'todo';

    #[Locked]
    public ?int $createdTaskId = null;

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
        Gate::authorize('create', Task::class);
    }

    public function mount(): void
    {
        $task = new Task;
        foreach (array_keys($this->rules()) as $field) {
            $this->$field = old($field, $task->$field);
        }
        if ($errors = session('errors')) {
            $this->setErrorBag($errors->getBag('default'));
        }
    }

    protected function rules(): array
    {
        return (new StoreTaskRequest)->rules();
    }

    protected function messages(): array
    {
        return (new StoreTaskRequest)->messages();
    }

    public function save(): void
    {
        Gate::authorize('create', Task::class);
        if ($this->createdTaskId !== null) {
            $this->finish(Task::query()->findOrFail($this->createdTaskId));

            return;
        }
        // Livewire skips the native request normalization middleware; preserve POST semantics.
        foreach (array_keys($this->rules()) as $field) {
            if (is_string($this->$field)) {
                $trimmed = Str::trim($this->$field);
                $this->$field = $trimmed === '' ? null : $trimmed;
            }
        }
        $data = $this->validate();
        $task = DB::transaction(function () use ($data): Task {
            Gate::authorize('create', Task::class);

            return auth()->user()->tasks()->create($data);
        });
        $this->createdTaskId = $task->id;
        $this->finish($task);
    }

    private function finish(Task $task): void
    {
        Gate::authorize('view', $task);
        session()->flash('status', 'Tugas berhasil dibuat.');
        $this->redirectRoute('tasks.show', ['task' => $task->id]);
    }

    public function render(): View
    {
        return view('livewire.create-task', ['task' => new Task]);
    }
}
