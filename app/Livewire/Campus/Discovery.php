<?php

namespace App\Livewire\Campus;

use App\Livewire\Concerns\AppliesSearch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

abstract class Discovery extends CampusComponent
{
    use AppliesSearch, WithPagination;

    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public ?int $selected = null;

    public string $q = '';

    public string $category = '';

    public bool $savedOnly = false;

    public array $form = [];

    abstract protected function modelClass(): string;

    abstract protected function defaults(): array;

    abstract protected function fields(): array;

    abstract protected function rulesForForm(): array;

    abstract protected function types(): array;

    abstract protected function statuses(): array;

    protected function categoryColumn(): string
    {
        return 'type';
    }

    public function mount(): void
    {
        $this->form = $this->defaults();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedSavedOnly(): void
    {
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->editing = null;
        $this->form = $this->defaults();
        $this->resetValidation();
    }

    public function resetFilters(): void
    {
        $this->q = '';
        $this->category = '';
        $this->savedOnly = false;
        $this->resetPage();
    }

    public function save(): void
    {
        Gate::authorize('access-admin');
        $data = $this->formData($this->rulesForForm());
        foreach ($data as $k => $v) {
            if ($v === '') {
                $data[$k] = null;
            }
        }
        if ($this->editing) {
            $this->owned($this->modelClass(), $this->editing)->update($data);
        } else {
            $this->createOwned($this->modelClass(), $data);
        }
        $this->resetForm();
        $this->message = 'Informasi berhasil disimpan.';
    }

    public function edit(int $id): void
    {
        $r = $this->owned($this->modelClass(), $id);
        $this->editing = $id;
        foreach ($this->defaults() as $k => $v) {
            $value = $r->getAttribute($k);
            $this->form[$k] = $value instanceof \DateTimeInterface ? CarbonImmutable::instance($value)->setTimezone('Asia/Jakarta')->format($k === 'starts_at' ? 'Y-m-d\TH:i' : 'Y-m-d') : ($value ?? '');
        }
    }

    public function delete(int $id): void
    {
        $this->owned($this->modelClass(), $id)->delete();
        $this->selected = null;
        $this->resetForm();
        $this->message = 'Informasi dihapus.';
    }

    public function closeDetail(): void
    {
        $this->selected = null;
    }

    public function detail(int $id): void
    {
        $this->modelClass()::findOrFail($id);
        $this->selected = $id;
    }

    public function mark(int $id, string $status): void
    {
        abort_unless($status === '' || array_key_exists($status, $this->statuses()), 422);
        $r = $this->modelClass()::findOrFail($id);
        $m = $r->marks()->where('user_id', auth()->id())->first();
        if ($status === '') {
            $m?->delete();
        } elseif ($m) {
            $m->update(['status' => $status]);
        } else {
            $m = $r->marks()->make(['status' => $status]);
            $m->user_id = auth()->id();
            $m->save();
        }
        $this->message = 'Status tersimpan diperbarui.';
    }

    public function render()
    {
        $this->resetValidation(['q', 'category']);
        $v = validator($this->only('q', 'category'), ['q' => 'string|max:120', 'category' => ['nullable', Rule::in(array_keys($this->types()))]]);
        if ($v->fails()) {
            $this->setErrorBag($v->errors());
        }
        $q = $this->modelClass()::query()->with(['marks' => fn ($r) => $r->where('user_id', auth()->id())]);
        if (! $v->fails()) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->q)).'%';
            $q->when(trim($this->q) !== '', fn ($r) => $r->where(fn ($r) => $r->whereRaw("title LIKE ? ESCAPE '\\'", [$term])->orWhereRaw("description LIKE ? ESCAPE '\\'", [$term])))->when($this->category !== '', fn ($r) => $r->where($this->categoryColumn(), $this->category));
        } else {
            $q->whereRaw('1=0');
        }
        $q->when($this->savedOnly, fn ($r) => $r->whereHas('marks', fn ($m) => $m->where('user_id', auth()->id())));

        return view('campus.discovery', ['rows' => $q->orderByRaw('deadline IS NULL')->orderBy('deadline')->orderByDesc('id')->paginate(12), 'detail' => $this->selected ? $this->modelClass()::with(['marks' => fn ($m) => $m->where('user_id', auth()->id())])->find($this->selected) : null, 'fields' => $this->fields(), 'types' => $this->types(), 'statuses' => $this->statuses()]);
    }
}
