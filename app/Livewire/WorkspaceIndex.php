<?php

namespace App\Livewire;

use App\Http\Controllers\AcademicSemesterController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ScheduleController;
use App\Livewire\Concerns\AppliesSearch;
use App\Models\AcademicSemester;
use App\Models\Note;
use App\Models\Schedule;
use App\Support\Livewire\PageSeed;
use App\Support\Livewire\ResourceActions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class WorkspaceIndex extends Component
{
    use AppliesSearch, WithPagination;

    #[Locked]
    public string $resource;

    #[Locked]
    public ?int $parentId = null;

    private const DEFAULT_FILTERS = [
        'q' => '', 'course_name' => '', 'visibility' => '', 'sort' => 'newest',
        'min_rating' => '', 'tab' => 'mine', 'day' => '',
    ];

    // Every URL-bound path must exist: Livewire's URL interceptor clones its initial value.
    // Missing paths become undefined in JS and abort Alpine/Livewire initialization.
    public array $filters = self::DEFAULT_FILTERS;

    public string $feedback = '';

    protected ?array $initialData = null;

    protected function queryString(): array
    {
        // Preserve the existing flat HTTP query contract when sharing/reloading a filtered page.
        $aliases = [];
        foreach (['q', 'course_name', 'visibility', 'sort', 'min_rating', 'tab', 'day'] as $name) {
            $aliases['filters.'.$name] = ['as' => $name, 'except' => '', 'history' => false];
        }

        return $aliases;
    }

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function mount(string $resource, ?int $parentId = null): void
    {
        abort_unless(in_array($resource, ['schedules', 'notes', 'semesters', 'courses']), 404);
        $this->resource = $resource;
        $this->parentId = $parentId;
        $this->filters = array_replace(self::DEFAULT_FILTERS, array_intersect_key(request()->query(), self::DEFAULT_FILTERS));
        $this->initialData = PageSeed::take($resource.($parentId ?? ''));
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function chooseTab(string $tab): void
    {
        abort_unless(in_array($tab, ['mine', 'public']), 422);
        $this->filters['tab'] = $tab;
        $this->filters['visibility'] = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->filters = array_replace(self::DEFAULT_FILTERS, ['tab' => ($this->filters['tab'] ?? '') === 'public' ? 'public' : 'mine']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function deleteRecord(int $id): void
    {
        app(ResourceActions::class)->delete($this->resource, $id, $this->parentId);
        $this->feedback = 'Data berhasil dihapus.';
        $this->resetPage();
    }

    private function pageData(): array
    {
        $request = Request::create('/', 'GET', $this->filters);
        $request->setUserResolver(fn () => auth()->user());
        if ($this->resource === 'courses') {
            [$semester] = app(ResourceActions::class)->authorize('semesters', $this->parentId, null, 'view');

            return app()->call([app(AcademicSemesterController::class), 'show'], ['semester' => $semester])->getData();
        }
        [$model, $controller] = match ($this->resource) {
            'schedules' => [Schedule::class, ScheduleController::class],
            'notes' => [Note::class, NoteController::class],
            'semesters' => [AcademicSemester::class, AcademicSemesterController::class],
        };
        Gate::authorize('viewAny', $model);

        return app()->call([app($controller), 'index'], ['request' => $request])->getData();
    }

    public function render()
    {
        // Reauthorize even on initial seeded renders; context is never accepted from a snapshot.
        if ($this->resource === 'courses') {
            app(ResourceActions::class)->authorize('semesters', $this->parentId, null, 'view');
        } else {
            Gate::authorize('viewAny', app(ResourceActions::class)->definition($this->resource)[0]);
        }
        $this->resetValidation();
        try {
            $data = $this->initialData ?? $this->pageData();
        } catch (ValidationException $e) {
            $this->setErrorBag($e->errors());
            $invalid = $this->filters;
            $this->filters = self::DEFAULT_FILTERS;
            $data = $this->pageData();
            $this->filters = $invalid;
        }
        $this->initialData = null;
        if ($this->resource === 'schedules') {
            $validator = validator($this->filters, ['q' => 'nullable|string|max:255', 'day' => 'nullable|integer|between:1,7']);
            if ($validator->fails()) {
                $this->setErrorBag($validator->errors());
                $ids = [];
            } else {
                $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->filters['q'] ?? '')).'%';
                $ids = auth()->user()->schedules()->when(filled($this->filters['q'] ?? ''), fn ($q) => $q->whereRaw("course_name LIKE ? ESCAPE '\\'", [$term]))
                    ->when(filled($this->filters['day'] ?? ''), fn ($q) => $q->where('day_of_week', $this->filters['day']))->pluck('id')->all();
            }
            $data['groupedSchedules'] = $data['schedules']->whereIn('id', $ids)->groupBy('day_of_week');
            $this->dispatch('schedule-workspace-refreshed', items: $data['scheduleItems']);
        }

        return view('livewire.workspace-index', $data);
    }
}
