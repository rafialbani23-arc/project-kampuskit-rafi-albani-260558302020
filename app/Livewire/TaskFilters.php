<?php

namespace App\Livewire;

use App\Models\Task;
use App\Support\Livewire\ResourceActions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TaskFilters extends Component
{
    public string $query = '';

    public string $status = '';

    public string $priority = '';

    public string $deadline = '';

    #[Locked]
    public int $revision = 0;

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
        Gate::authorize('viewAny', Task::class);
    }

    public function resetFilters(): void
    {
        $this->reset('query', 'status', 'priority', 'deadline');
        $this->resetValidation();
    }

    public function synchronize(int $revision): void
    {
        abort_unless($revision >= 0 && $revision <= 1000000, 422);
        $this->revision = max($this->revision, $revision);
    }

    public function deleteTask(int $id): void
    {
        app(ResourceActions::class)->delete('tasks', $id);
        $this->revision++;
        $this->dispatch('task-deleted', id: $id, revision: $this->revision);
    }

    public function render(): View
    {
        $filters = $this->only(['query', 'status', 'priority', 'deadline']);
        $validator = Validator::make($filters, [
            'query' => ['string', 'max:255'],
            'status' => ['string', Rule::in(['', ...Task::STATUSES])],
            'priority' => ['string', Rule::in(['', ...Task::PRIORITIES])],
            'deadline' => ['string', Rule::in(['', 'overdue', 'today', 'upcoming', 'none', 'completed'])],
        ], [
            'query.max' => 'Pencarian maksimal 255 karakter.',
            'query.string' => 'Pencarian harus berupa teks.',
            'status.in' => 'Pilih status tugas yang tersedia.',
            'priority.in' => 'Pilih prioritas tugas yang tersedia.',
            'deadline.in' => 'Pilih filter deadline yang tersedia.',
        ]);
        $today = now('Asia/Jakarta')->toDateString();
        $base = auth()->user()->tasks();
        $total = (clone $base)->count();
        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());

            return $this->results(collect(), $total, $filters, $today);
        }
        $this->resetValidation();
        $tasks = $base->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->priority !== '', fn ($q) => $q->where('priority', $this->priority));
        if (trim($this->query) !== '') {
            // Preserve literal substring search (including description) instead of accepting LIKE wildcards.
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->query)).'%';
            $tasks->where(fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '\\'", [$term])->orWhereRaw("description LIKE ? ESCAPE '\\'", [$term]));
        }
        match ($this->deadline) {
            'none' => $tasks->whereNull('deadline'),
            'completed' => $tasks->where('status', 'done')->whereNotNull('deadline'),
            'overdue' => $tasks->where('status', '!=', 'done')->whereDate('deadline', '<', $today),
            'today' => $tasks->where('status', '!=', 'done')->whereDate('deadline', $today),
            'upcoming' => $tasks->where('status', '!=', 'done')->whereDate('deadline', '>', $today),
            default => null,
        };
        $matches = $tasks->orderedByDeadline()->get(['id', 'title', 'deadline', 'status']);

        return $this->results($matches, $total, $filters, $today);
    }

    private function results($matches, int $total, array $filters, string $today): View
    {
        $this->dispatch('task-filter-results', ids: $matches->pluck('id')->all(), filters: $filters, revision: $this->revision, today: $today);

        return view('livewire.task-filters', ['matches' => $matches, 'total' => $total]);
    }
}
