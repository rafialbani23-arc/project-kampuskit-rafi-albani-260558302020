<?php

namespace App\Livewire\Campus;

use App\Livewire\Concerns\AppliesSearch;
use App\Models\CampusPreference;
use App\Models\MarketListing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Marketplace extends CampusComponent
{
    use AppliesSearch, WithFileUploads, WithPagination;

    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public ?int $contactListing = null;

    public string $q = '';

    public string $category = '';

    public string $status = '';

    public mixed $maxPrice = '';

    public $photo;

    public array $form = ['title' => '', 'description' => '', 'category' => 'books', 'price' => '', 'status' => 'available', 'contact_type' => 'email', 'contact_value' => '', 'allow_contact' => false];

    public function resetFilters(): void
    {
        $this->reset('q', 'category', 'status', 'maxPrice');
        $this->resetValidation(['q', 'category', 'status', 'maxPrice']);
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

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedMaxPrice(): void
    {
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->editing = null;
        $this->photo = null;
        $this->reset('form');
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->formData(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'category' => ['required', Rule::in(array_keys(MarketListing::CATEGORIES))], 'price' => 'required|integer|min:0', 'status' => 'required|in:available,sold', 'contact_type' => 'required|in:email,phone', 'contact_value' => $this->form['contact_type'] === 'phone' ? 'required|regex:/^\+?[0-9]{6,15}$/' : 'required|email|max:255', 'allow_contact' => 'required|boolean']);
        $this->validate(['photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=3000,max_height=3000']);
        $old = $this->editing ? $this->owned(MarketListing::class, $this->editing) : null;
        $oldPath = $old?->image_path;
        $path = $this->photo ? $this->photo->store('marketplace', 'local') : null;
        try {
            DB::transaction(function () use ($old, $path, $data) {
                $row = $old ?? $this->createOwned(MarketListing::class, $data);
                if ($old) {
                    $row->fill($data);
                }if ($path) {
                    $row->image_path = $path;
                }$row->save();
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }throw $e;
        }
        if ($path && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }$this->resetForm();
        $this->message = 'Listing berhasil disimpan.';
    }

    public function edit(int $id): void
    {
        $r = $this->owned(MarketListing::class, $id);
        $this->editing = $id;
        $this->form = $r->only(array_keys($this->form));
        $this->photo = null;
    }

    public function delete(int $id): void
    {
        $r = $this->owned(MarketListing::class, $id);
        $path = $r->image_path;
        $r->delete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }$this->resetForm();
        $this->message = 'Listing dihapus.';
    }

    public function sold(int $id): void
    {
        $this->owned(MarketListing::class, $id)->update(['status' => 'sold']);
        $this->message = 'Barang ditandai terjual.';
    }

    public function revealContact(int $id): void
    {
        $r = MarketListing::findOrFail($id);
        abort_unless($r->user_id === auth()->id() || ($r->allow_contact && CampusPreference::forUser($r->user_id)->share_contact), 403);
        $this->contactListing = $id;
    }

    public function render()
    {
        $this->resetValidation(['q', 'category', 'status', 'maxPrice']);
        $v = validator($this->only('q', 'category', 'status', 'maxPrice'), ['q' => 'string|max:120', 'category' => ['nullable', Rule::in(array_keys(MarketListing::CATEGORIES))], 'status' => 'nullable|in:available,sold', 'maxPrice' => 'nullable|integer|min:0']);
        if ($v->fails()) {
            $this->setErrorBag($v->errors());
        }
        $q = MarketListing::query();
        if ($v->fails()) {
            $q->whereRaw('1=0');
        } else {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->q)).'%';
            $q->when($this->q !== '', fn ($r) => $r->whereRaw("title LIKE ? ESCAPE '\\'", [$term]))->when($this->category !== '', fn ($r) => $r->where('category', $this->category))->when($this->status !== '', fn ($r) => $r->where('status', $this->status))->when($this->maxPrice !== '', fn ($r) => $r->where('price', '<=', $this->maxPrice));
        }
        $contact = $this->contactListing ? MarketListing::find($this->contactListing) : null;
        if ($contact && $contact->user_id !== auth()->id() && (! $contact->allow_contact || ! CampusPreference::forUser($contact->user_id)->share_contact)) {
            $contact = null;
        }

        return view('campus.marketplace', ['rows' => $q->latest('id')->paginate(12), 'contact' => $contact]);
    }
}
