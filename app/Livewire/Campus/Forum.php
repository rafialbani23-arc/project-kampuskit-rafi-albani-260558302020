<?php

namespace App\Livewire\Campus;

use App\Livewire\Concerns\AppliesSearch;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class Forum extends CampusComponent
{
    use AppliesSearch, WithPagination;

    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public ?int $topicId = null;

    #[Locked]
    public ?int $editingReply = null;

    public string $q = '';

    public string $category = '';

    public mixed $reply = '';

    public array $form = ['title' => '', 'category' => 'course', 'body' => ''];

    protected function throttle(): void
    {
        $key = 'campus:forum:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['reply' => 'Terlalu banyak kiriman. Tunggu satu menit sebelum mengirim lagi.']);
        }RateLimiter::hit($key, 60);
    }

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

    public function save(): void
    {
        $data = $this->formData(['title' => 'required|string|max:255', 'category' => ['required', Rule::in(array_keys(ForumTopic::CATEGORIES))], 'body' => 'required|string|max:10000']);
        $this->throttle();
        if ($this->editing) {
            $this->owned(ForumTopic::class, $this->editing)->update($data);
        } else {
            $this->createOwned(ForumTopic::class, $data);
        }$this->resetForm();
        $this->message = 'Topik disimpan.';
    }

    public function resetForm(): void
    {
        $this->editing = null;
        $this->reset('form');
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $r = $this->owned(ForumTopic::class, $id);
        $this->editing = $id;
        $this->form = $r->only(['title', 'category', 'body']);
    }

    public function delete(int $id): void
    {
        $this->owned(ForumTopic::class, $id)->delete();
        if ($this->topicId === $id) {
            $this->topicId = null;
        }$this->resetForm();
        $this->message = 'Topik dan balasannya dihapus.';
    }

    public function open(int $id): void
    {
        ForumTopic::findOrFail($id);
        $this->topicId = $id;
        $this->reply = '';
        $this->editingReply = null;
        $this->resetPage('repliesPage');
    }

    public function closeTopic(): void
    {
        $this->topicId = null;
        $this->reply = '';
        $this->editingReply = null;
    }

    public function saveReply(): void
    {
        $this->validate(['reply' => 'required|string|max:10000'], ['reply.required' => 'Balasan wajib diisi.']);
        ForumTopic::findOrFail($this->topicId);
        $this->throttle();
        if ($this->editingReply) {
            $r = $this->owned(ForumReply::class, $this->editingReply);
            abort_unless($r->forum_topic_id === $this->topicId, 404);
            $r->update(['body' => $this->reply]);
        } else {
            $r = new ForumReply(['body' => $this->reply]);
            $r->user_id = auth()->id();
            $r->forum_topic_id = $this->topicId;
            $r->save();
        }
        $this->reply = '';
        $this->editingReply = null;
        $this->message = 'Balasan disimpan.';
    }

    public function editReply(int $id): void
    {
        ForumTopic::findOrFail($this->topicId);
        $r = $this->owned(ForumReply::class, $id);
        abort_unless($r->forum_topic_id === $this->topicId, 404);
        $this->editingReply = $id;
        $this->reply = $r->body;
    }

    public function deleteReply(int $id): void
    {
        ForumTopic::findOrFail($this->topicId);
        $r = $this->owned(ForumReply::class, $id);
        abort_unless($r->forum_topic_id === $this->topicId, 404);
        $r->delete();
        $this->reply = '';
        $this->editingReply = null;
        $this->message = 'Balasan dihapus.';
    }

    public function render()
    {
        $this->resetValidation(['q', 'category']);
        $v = validator($this->only('q', 'category'), ['q' => 'string|max:120', 'category' => ['nullable', Rule::in(array_keys(ForumTopic::CATEGORIES))]]);
        $q = ForumTopic::withCount('replies');
        if ($v->fails()) {
            $this->setErrorBag($v->errors());
            $q->whereRaw('1=0');
        } else {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->q)).'%';
            $q->when($this->q !== '', fn ($r) => $r->where(fn ($r) => $r->whereRaw("title LIKE ? ESCAPE '\\'", [$term])->orWhereRaw("body LIKE ? ESCAPE '\\'", [$term])))->when($this->category !== '', fn ($r) => $r->where('category', $this->category));
        }
        $topic = $this->topicId ? ForumTopic::find($this->topicId) : null;

        return view('campus.forum', ['rows' => $q->latest('id')->paginate(12), 'topic' => $topic, 'replies' => $topic ? $topic->replies()->orderBy('id')->paginate(15, ['*'], 'repliesPage') : null]);
    }
}
