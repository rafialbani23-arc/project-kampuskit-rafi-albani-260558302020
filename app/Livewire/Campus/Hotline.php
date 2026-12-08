<?php

namespace App\Livewire\Campus;

use App\Livewire\Concerns\AppliesSearch;
use App\Models\EmergencyContact;
use App\Rules\SafeWebUrl;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class Hotline extends CampusComponent
{
    use AppliesSearch, WithPagination;

    #[Locked]
    public ?int $editing = null;

    public string $q = '';

    public string $category = '';

    public string $tab = 'mine';

    public array $form = ['name' => '', 'category' => 'personal', 'phone' => '', 'visibility' => 'private', 'notes' => '', 'source_url' => ''];

    public function resetFilters(): void
    {
        $this->reset('q', 'category');
        $this->resetValidation(['q', 'category']);
        $this->resetPage();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->editing = null;
        $this->reset('form');
        $this->resetValidation();
    }

    public function save(): void
    {
        if ($this->editing === null || ($this->form['visibility'] ?? null) === 'public') {
            Gate::authorize('access-admin');
        }
        if ($this->editing) {
            $this->owned(EmergencyContact::class, $this->editing);
        }
        if (is_string($this->form['phone'] ?? null)) {
            $this->form['phone'] = preg_replace('/[ -]/', '', $this->form['phone']);
        }
        $data = $this->formData(['name' => 'required|string|max:255', 'category' => ['required', Rule::in(array_keys(EmergencyContact::CATEGORIES))], 'phone' => 'required|string|regex:/^\+?[0-9]{3,20}$/', 'visibility' => 'required|in:private,public', 'notes' => 'nullable|string|max:5000', 'source_url' => [Rule::requiredIf(($this->form['visibility'] ?? null) === 'public'), 'nullable', 'string', 'max:2000', new SafeWebUrl]]);
        if ($this->editing) {
            $this->owned(EmergencyContact::class, $this->editing)->update($data);
        } else {
            $this->createOwned(EmergencyContact::class, $data);
        }$this->resetForm();
        $this->message = 'Kontak berhasil disimpan.';
    }

    public function edit(int $id): void
    {
        $r = $this->owned(EmergencyContact::class, $id);
        $this->editing = $id;
        $this->form = $r->only(array_keys($this->form));
    }

    public function delete(int $id): void
    {
        $this->owned(EmergencyContact::class, $id)->delete();
        $this->resetForm();
        $this->message = 'Kontak dihapus.';
    }

    public function render()
    {
        $this->resetValidation(['q', 'category', 'tab']);
        $v = validator($this->only('q', 'category', 'tab'), ['q' => 'string|max:120', 'category' => ['nullable', Rule::in(array_keys(EmergencyContact::CATEGORIES))], 'tab' => 'required|in:mine,public']);
        $q = EmergencyContact::query()->where(fn ($r) => $r->where('user_id', auth()->id())->orWhere('visibility', 'public'));
        if ($v->fails()) {
            $this->setErrorBag($v->errors());
            $q->whereRaw('1=0');
        } else {
            $q->when($this->tab === 'mine', fn ($r) => $r->where('user_id', auth()->id()), fn ($r) => $r->where('visibility', 'public'));
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->q)).'%';
            $q->when($this->q !== '', fn ($r) => $r->whereRaw("name LIKE ? ESCAPE '\\'", [$term]))->when($this->category !== '', fn ($r) => $r->where('category', $this->category));
        }

        return view('campus.hotline', ['rows' => $q->orderBy('name')->orderBy('id')->paginate(15)]);
    }
}
