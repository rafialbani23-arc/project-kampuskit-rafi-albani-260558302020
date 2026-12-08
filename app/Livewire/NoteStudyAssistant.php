<?php

namespace App\Livewire;

use App\Models\Note;
use App\Services\NoteStudyAssistant as Assistant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class NoteStudyAssistant extends Component
{
    #[Locked]
    public int $noteId;

    public string $mode = 'summary';

    public bool $consent = false;

    #[Locked]
    public ?array $result = null;

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
        if (isset($this->noteId)) {
            $this->authorizedNote();
        }
    }

    public function mount(int $noteId): void
    {
        $this->noteId = $noteId;
        $this->authorizedNote();
    }

    public function updatedMode(): void
    {
        $this->result = null;
        $this->resetValidation();
    }

    public function generate(Assistant $assistant): void
    {
        $this->result = null;
        $this->resetValidation();
        $note = $this->authorizedNote();
        $this->validate([
            'mode' => ['required', Rule::in(Assistant::MODES)],
            'consent' => ['accepted'],
        ], ['consent.accepted' => 'Setujui pengiriman catatan ke penyedia AI untuk melanjutkan.']);

        if (! $assistant->configured()) {
            $this->addError('assistant', 'Asisten AI belum aktif. Pengelola perlu mengatur koneksi AI terlebih dahulu.');

            return;
        }

        $key = 'study-ai:'.auth()->id();
        $lock = Cache::lock($key.':busy', 90);
        if (! $lock->get()) {
            $this->addError('assistant', 'Permintaan sebelumnya masih diproses. Tunggu sebentar.');

            return;
        }
        try {
            if (RateLimiter::tooManyAttempts($key, config('study-ai.hourly_limit'))) {
                $this->addError('assistant', 'Batas 10 permintaan per jam tercapai. Coba lagi nanti.');

                return;
            }
            RateLimiter::hit($key, 3600);
            $result = $assistant->generate($note, $this->mode);
            $this->authorizedNote();
            $this->result = $result;
        } finally {
            $lock->release();
        }
    }

    private function authorizedNote(): Note
    {
        $note = Note::query()->findOrFail($this->noteId);
        Gate::authorize('view', $note);

        return $note;
    }

    public function render()
    {
        $this->authorizedNote();

        return view('livewire.note-study-assistant', ['configured' => app(Assistant::class)->configured(), 'provider' => app(Assistant::class)->providerName(), 'gemini' => app(Assistant::class)->gemini()]);
    }
}
