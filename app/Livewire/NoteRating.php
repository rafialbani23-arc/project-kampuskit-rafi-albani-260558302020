<?php

namespace App\Livewire;

use App\Http\Controllers\NoteRatingController;
use App\Http\Requests\StoreNoteRatingRequest;
use App\Http\Requests\UpdateNoteRatingRequest;
use App\Models\Note;
use App\Models\NoteRating as Rating;
use App\Support\Livewire\PageSeed;
use App\Support\Livewire\ResourceActions;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class NoteRating extends Component
{
    #[Locked]
    public int $noteId;

    public mixed $rating = null;

    public string $message = '';

    protected ?Note $initialNote = null;

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function mount(int $noteId): void
    {
        $this->noteId = $noteId;
        $seed = PageSeed::take('rating'.$noteId);
        $note = $seed['note'] ?? Note::withRatingStatisticsFor(auth()->id())->findOrFail($noteId);
        Gate::authorize('view', $note);
        $this->initialNote = $note;
        $this->rating = $note->current_user_rating;
    }

    public function save(): void
    {
        $this->message = '';
        $this->resetValidation('rating');
        $note = Note::findOrFail($this->noteId);
        $own = $note->ratings()->where('user_id', auth()->id())->first();
        $parameters = ['note' => $note];
        if ($own) {
            $parameters['rating'] = $own;
        }
        $request = app(ResourceActions::class)->validatedRequest($own ? UpdateNoteRatingRequest::class : StoreNoteRatingRequest::class, ['rating' => $this->rating], $parameters);
        $response = app()->call([app(NoteRatingController::class), $own ? 'update' : 'store'], ['request' => $request, ...$parameters]);
        $this->rating = $response->getData(true)['data']['rating']['rating'];
        $this->message = $response->getData(true)['message'];
    }

    public function remove(): void
    {
        $this->message = '';
        $this->resetValidation('rating');
        $note = Note::findOrFail($this->noteId);
        $own = $note->ratings()->where('user_id', auth()->id())->firstOrFail();
        $response = app(NoteRatingController::class)->destroy(request(), $note, $own);
        $this->rating = null;
        $this->message = $response->getData(true)['message'];
    }

    public function render()
    {
        $note = $this->initialNote ?? Note::withRatingStatisticsFor(auth()->id())->findOrFail($this->noteId);
        $this->initialNote = null;
        // A note becoming private while the page is open must reveal no new statistics.
        $visible = Gate::allows('view', $note) && $note->visibility === 'public';

        return view('livewire.note-rating', ['note' => $note, 'visible' => $visible, 'canRate' => $visible && Gate::allows('create', [Rating::class, $note])]);
    }
}
