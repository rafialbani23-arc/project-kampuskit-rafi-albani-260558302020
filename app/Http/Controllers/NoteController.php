<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Models\Note;
use App\Models\NoteRating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Note::class);
        $filters = $request->validate([
            'sort' => ['nullable', 'string', Rule::in(['newest', 'oldest', 'highest_rating', 'lowest_rating', 'most_rated'])],
            'min_rating' => ['nullable', Rule::in(['3', '4', '5'])],
            'tab' => ['nullable', 'string', Rule::in(['mine', 'public'])],
            'q' => ['nullable', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'visibility' => ['nullable', 'string', Rule::in(Note::VISIBILITIES)],
        ], [
            'sort.string' => 'Pilihan urutan harus berupa teks.',
            'sort.in' => 'Pilih urutan catatan yang tersedia.',
            'min_rating.in' => 'Pilih minimal rating 3, 4, atau 5.',
            'tab.string' => 'Tab catatan harus berupa teks.',
            'tab.in' => 'Pilih tab catatan saya atau catatan publik.',
            'q.string' => 'Pencarian harus berupa teks.',
            'q.max' => 'Pencarian maksimal 255 karakter.',
            'course_name.string' => 'Nama mata kuliah harus berupa teks.',
            'course_name.max' => 'Nama mata kuliah maksimal 255 karakter.',
            'visibility.string' => 'Filter privasi harus berupa teks.',
            'visibility.in' => 'Filter privasi harus private atau public.',
        ]);
        $tab = $filters['tab'] ?? 'mine';
        $query = Note::query();
        if ($tab === 'public') {
            $query->publicNotes()->where('user_id', '!=', $request->user()->id);
            unset($filters['visibility']);
        } else {
            $query->ownedBy($request->user()->id);
        }
        // Course options are derived from the same authorized scope as the list.
        $courses = (clone $query)->whereNotNull('course_name')->where('course_name', '!=', '')->distinct()->orderBy('course_name')->pluck('course_name');
        $filters['tab'] = $tab;
        if ($tab === 'mine' && filled($filters['visibility'] ?? null)) {
            $query->where('visibility', $filters['visibility']);
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($query) => $query->where('title', 'like', $term)->orWhere('course_name', 'like', $term)->orWhere('content', 'like', $term));
        }
        if (filled($filters['course_name'] ?? null)) {
            $query->where('course_name', $filters['course_name']);
        }

        $sortOptions = [
            'newest' => 'Terbaru', 'oldest' => 'Terlama',
            'highest_rating' => 'Rating Tertinggi', 'lowest_rating' => 'Rating Terendah',
            'most_rated' => 'Paling Banyak Dinilai',
        ];
        $sort = $filters['sort'] ?? 'newest';
        $query->withRatingStatisticsFor($request->user()->id)->with('user:id,name');
        if (filled($filters['min_rating'] ?? null)) {
            // Correlated aggregate works in both the paginated SELECT and its COUNT on SQLite.
            $query->where(NoteRating::query()->selectRaw('AVG(rating)')
                ->whereColumn('note_ratings.note_id', 'notes.id'), '>=', (int) $filters['min_rating']);
        }
        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'highest_rating' => $query->orderByRaw('average_rating IS NULL')->orderByDesc('average_rating')->orderByDesc('id'),
            'lowest_rating' => $query->orderByRaw('average_rating IS NULL')->orderBy('average_rating')->orderByDesc('id'),
            'most_rated' => $query->orderByDesc('total_ratings')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
        $hasActiveFilters = collect($filters)->except(['tab', 'sort'])->contains(fn ($value) => filled($value));

        return view('notes.index', [
            'notes' => $query->paginate(20)->appends($filters),
            'sortOptions' => $sortOptions,
            'sort' => $sort,
            'hasActiveFilters' => $hasActiveFilters,
            'courses' => $courses,
            'tab' => $tab,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Note::class);

        return view('notes.create', ['note' => new Note]);
    }

    public function store(StoreNoteRequest $request): RedirectResponse
    {
        $note = $request->user()->notes()->create($request->validated());

        return to_route('notes.show', $note)->with('status', 'Catatan berhasil dibuat.');
    }

    public function show(Request $request, Note $note): View
    {
        Gate::authorize('view', $note);
        $userRating = null;
        if ($note->visibility === 'public') {
            $note = Note::query()->publicNotes()->withRatingStatisticsFor($request->user()->id)
                ->with('user:id,name')->findOrFail($note->id);
            if ($note->user_id !== $request->user()->id) {
                $userRating = $note->ratings()->where('user_id', $request->user()->id)->first(['id', 'note_id', 'user_id', 'rating']);
            }
        } else {
            $note->loadMissing('user:id,name');
        }

        return view('notes.show', compact('note', 'userRating'));
    }

    public function edit(Note $note): View
    {
        Gate::authorize('update', $note);

        return view('notes.edit', compact('note'));
    }

    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $note->update($request->validated());

        return to_route('notes.show', $note)->with('status', 'Catatan berhasil diperbarui.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);
        $note->delete();

        return to_route('notes.index')->with('status', 'Catatan berhasil dihapus.');
    }
}
