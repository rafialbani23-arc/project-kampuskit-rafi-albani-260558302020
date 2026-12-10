<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRatingRequest;
use App\Http\Requests\UpdateNoteRatingRequest;
use App\Models\Note;
use App\Models\NoteRating;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class NoteRatingController extends Controller
{
    public function store(StoreNoteRatingRequest $request, Note $note): JsonResponse
    {
        try {
            $data = DB::transaction(function () use ($request, $note): array {
                $note->refresh();
                Gate::authorize('create', [NoteRating::class, $note]);
                $rating = $note->ratings()->make(['rating' => $request->validated('rating')]);
                $rating->user()->associate($request->user());
                $rating->save();

                return [
                    'rating' => $this->ratingData($rating),
                    'statistics' => $this->statistics($note, $request->user()->id),
                ];
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'rating' => 'Kamu sudah memberi rating untuk catatan ini. Gunakan pembaruan rating.',
            ]);
        }

        return response()->json(['message' => 'Rating berhasil ditambahkan.', 'data' => $data], 201);
    }

    public function update(UpdateNoteRatingRequest $request, Note $note, NoteRating $rating): JsonResponse
    {
        $data = DB::transaction(function () use ($request, $note, $rating): array {
            $this->refreshRating($note, $rating);
            Gate::authorize('update', $rating);
            $rating->update(['rating' => $request->validated('rating')]);

            return [
                'rating' => $this->ratingData($rating),
                'statistics' => $this->statistics($note, $request->user()->id),
            ];
        });

        return response()->json(['message' => 'Rating berhasil diperbarui.', 'data' => $data]);
    }

    public function destroy(Request $request, Note $note, NoteRating $rating): JsonResponse
    {
        $statistics = DB::transaction(function () use ($request, $note, $rating): ?array {
            $this->refreshRating($note, $rating);
            Gate::authorize('delete', $rating);
            $rating->delete();

            // A reviewer may withdraw their rating after a note becomes private, without reading its statistics.
            return $note->visibility === 'public' ? $this->statistics($note, $request->user()->id) : null;
        });

        return response()->json(['message' => 'Rating berhasil dihapus.', 'data' => ['statistics' => $statistics]]);
    }

    private function refreshRating(Note $note, NoteRating $rating): void
    {
        $note->refresh();
        $rating->refresh();
        abort_unless($rating->note_id === $note->id, 404);
        $rating->setRelation('note', $note);
    }

    private function ratingData(NoteRating $rating): array
    {
        return ['id' => $rating->id, 'note_id' => $rating->note_id, 'rating' => $rating->rating];
    }

    private function statistics(Note $note, int $userId): array
    {
        $summary = Note::query()->select('notes.id')->withRatingStatisticsFor($userId)->findOrFail($note->id);

        return [
            'average_rating' => $summary->average_rating,
            'total_ratings' => $summary->total_ratings,
            'current_user_rating' => $summary->current_user_rating,
        ];
    }
}
