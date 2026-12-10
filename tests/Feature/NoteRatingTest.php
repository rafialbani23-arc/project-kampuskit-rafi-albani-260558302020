<?php

use App\Http\Requests\StoreNoteRatingRequest;
use App\Models\Note;
use App\Models\NoteRating;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('creates a rating on another users public note for each valid score', function (int $score) {
    $note = Note::factory()->create(['visibility' => 'public']);
    $user = User::factory()->create();
    $before = $note->getAttributes();
    $this->actingAs($user)->postJson(route('notes.ratings.store', $note), ['rating' => $score])
        ->assertCreated()->assertJsonPath('data.rating.note_id', $note->id)->assertJsonPath('data.rating.rating', $score)
        ->assertJsonPath('data.statistics.total_ratings', 1)->assertJsonPath('data.statistics.current_user_rating', $score)
        ->assertJsonMissingPath('data.rating.user_id');
    $rating = $note->ratings()->sole();
    expect($rating->user->is($user))->toBeTrue();
    expect($rating->note->is($note))->toBeTrue();
    expect($user->noteRatings()->sole()->is($rating))->toBeTrue();
    expect($note->fresh()->getAttributes())->toEqual($before);
})->with([1, 2, 3, 4, 5]);

it('updates only the owned rating and recalculates statistics', function (string $method) {
    $note = Note::factory()->create(['visibility' => 'public']);
    $rating = NoteRating::factory()->for($note)->create(['rating' => 2]);
    NoteRating::factory()->for($note)->create(['rating' => 4]);
    $this->actingAs($rating->user)->json($method, route('notes.ratings.update', [$note, $rating]), ['rating' => 5])
        ->assertOk()->assertJsonPath('data.rating.id', $rating->id)->assertJsonPath('data.rating.rating', 5)
        ->assertJsonPath('data.statistics.total_ratings', 2)->assertJsonPath('data.statistics.average_rating', 4.5)
        ->assertJsonPath('data.statistics.current_user_rating', 5);
    expect($rating->fresh()->rating)->toBe(5);
    expect($note->ratings()->count())->toBe(2);
})->with(['PUT', 'PATCH']);

it('deletes the owned rating and returns genuine empty aggregates', function () {
    $rating = NoteRating::factory()->create();
    $this->actingAs($rating->user)->deleteJson(route('notes.ratings.destroy', [$rating->note, $rating]))
        ->assertOk()->assertJsonPath('data.statistics.average_rating', null)
        ->assertJsonPath('data.statistics.total_ratings', 0)->assertJsonPath('data.statistics.current_user_rating', null);
    $this->assertModelMissing($rating);
    $this->assertModelExists($rating->note);
});

it('rejects duplicate submissions without overwriting an existing score', function () {
    $rating = NoteRating::factory()->create(['rating' => 2]);
    $this->actingAs($rating->user)->postJson(route('notes.ratings.store', $rating->note), ['rating' => 5])
        ->assertUnprocessable()->assertJsonValidationErrors('rating');
    expect($rating->fresh()->rating)->toBe(2);
    $this->assertDatabaseCount('note_ratings', 1);
    expect(fn () => DB::table('note_ratings')->insert(['note_id' => $rating->note_id, 'user_id' => $rating->user_id, 'rating' => 3]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('validates scores on create and update without changing data', function (mixed $score, bool $present) {
    $rating = NoteRating::factory()->create(['rating' => 3]);
    $user = User::factory()->create();
    $payload = $present ? ['rating' => $score] : [];
    $this->actingAs($user)->postJson(route('notes.ratings.store', $rating->note), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('rating');
    $this->actingAs($rating->user)->putJson(route('notes.ratings.update', [$rating->note, $rating]), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('rating');
    expect($rating->fresh()->rating)->toBe(3);
    $this->assertDatabaseCount('note_ratings', 1);
})->with([
    'missing' => [null, false], 'null' => [null, true], 'zero' => [0, true],
    'six' => [6, true], 'negative' => [-1, true], 'fraction' => [3.5, true],
    'string' => ['excellent', true], 'numeric string' => ['4', true],
    'array' => [[4], true], 'boolean' => [true, true],
]);

it('rejects forged note and user identifiers in the request body', function (string $field, mixed $value) {
    $rating = NoteRating::factory()->create();
    $user = User::factory()->create();
    $data = ['rating' => 4, $field => $value];
    $this->actingAs($user)->postJson(route('notes.ratings.store', $rating->note), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->actingAs($rating->user)->patchJson(route('notes.ratings.update', [$rating->note, $rating]), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('note_ratings', 1);
    expect($rating->isFillable('user_id'))->toBeFalse();
    expect($rating->isFillable('note_id'))->toBeFalse();
})->with([['user_id', 999999], ['note_id', 999999], ['user_id', null], ['note_id', null]]);

it('prevents owners from rating their own public notes', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->actingAs($note->user)->postJson(route('notes.ratings.store', $note), ['rating' => 5])->assertForbidden();
    $this->assertDatabaseCount('note_ratings', 0);
});

it('conceals private notes and blocks creating or updating their ratings', function () {
    $note = Note::factory()->create(['content' => 'Confidential note content']);
    $rating = NoteRating::factory()->for($note)->create();
    $this->actingAs(User::factory()->create())->postJson(route('notes.ratings.store', $note), ['rating' => 5])
        ->assertNotFound()->assertDontSee($note->content);
    $this->actingAs($rating->user)->patchJson(route('notes.ratings.update', [$note, $rating]), ['rating' => 5])
        ->assertNotFound()->assertDontSee($note->content);
    expect($rating->fresh()->rating)->toBe($rating->rating);
});

it('allows withdrawing an owned historical rating without exposing private note statistics', function () {
    $rating = NoteRating::factory()->create();
    $rating->note->update(['visibility' => 'private', 'content' => 'Now private content']);
    $this->actingAs($rating->user)->deleteJson(route('notes.ratings.destroy', [$rating->note, $rating]))
        ->assertOk()->assertJsonPath('data.statistics', null)->assertDontSee('Now private content');
    $this->assertModelMissing($rating);
});

it('blocks all changes to another users rating even for the note owner', function (string $method, bool $asOwner) {
    $rating = NoteRating::factory()->create(['rating' => 2]);
    $actor = $asOwner ? $rating->note->user : User::factory()->create();
    $route = $method === 'DELETE' ? 'notes.ratings.destroy' : 'notes.ratings.update';
    $this->actingAs($actor)->json($method, route($route, [$rating->note, $rating]), ['rating' => 5])
        ->assertNotFound();
    expect($rating->fresh()->rating)->toBe(2);
})->with([['PUT', false], ['PATCH', false], ['DELETE', false], ['PUT', true], ['DELETE', true]]);

it('scopes nested rating bindings to the note in the URL', function (string $method) {
    $rating = NoteRating::factory()->create(['rating' => 3]);
    $wrongNote = Note::factory()->create(['visibility' => 'public']);
    $route = $method === 'DELETE' ? 'notes.ratings.destroy' : 'notes.ratings.update';
    $this->actingAs($rating->user)->json($method, route($route, [$wrongNote, $rating]), ['rating' => 4])->assertNotFound();
    expect($rating->fresh()->rating)->toBe(3);
})->with(['PUT', 'PATCH', 'DELETE']);

it('requires authentication on every rating endpoint', function (string $method) {
    $rating = NoteRating::factory()->create();
    $url = $method === 'POST' ? route('notes.ratings.store', $rating->note) : route($method === 'DELETE' ? 'notes.ratings.destroy' : 'notes.ratings.update', [$rating->note, $rating]);
    $this->json($method, $url, ['rating' => 4])->assertUnauthorized();
    $this->assertDatabaseCount('note_ratings', 1);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('requires csrf protection for every rating mutation', function (string $method) {
    $rating = NoteRating::factory()->create();
    $this->actingAs($rating->user);
    $url = $method === 'POST' ? route('notes.ratings.store', $rating->note) : route($method === 'DELETE' ? 'notes.ratings.destroy' : 'notes.ratings.update', [$rating->note, $rating]);
    $this->app['env'] = 'local';
    try {
        $this->json($method, $url, ['rating' => 5])->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($rating->fresh()->rating)->toBe($rating->rating);
    $this->assertDatabaseCount('note_ratings', 1);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('loads accurate aggregate and current user scores in one query without N plus one', function () {
    $viewer = User::factory()->create();
    $rated = Note::factory()->create(['visibility' => 'public']);
    $empty = Note::factory()->create(['visibility' => 'public']);
    NoteRating::factory()->for($rated)->for($viewer)->create(['rating' => 5]);
    NoteRating::factory()->for($rated)->create(['rating' => 2]);
    DB::enableQueryLog();
    try {
        $notes = Note::publicNotes()->withRatingStatisticsFor($viewer->id)->get()->keyBy('id');
        expect($notes[$rated->id]->average_rating)->toBe(3.5);
        expect($notes[$rated->id]->total_ratings)->toBe(2);
        expect($notes[$rated->id]->current_user_rating)->toBe(5);
        expect($notes[$empty->id]->average_rating)->toBeNull();
        expect($notes[$empty->id]->total_ratings)->toBe(0);
        expect($notes[$empty->id]->current_user_rating)->toBeNull();
        expect(DB::getQueryLog())->toHaveCount(1);
    } finally {
        DB::disableQueryLog();
    }
});

it('keeps current user statistics isolated and does not alter the existing note access scopes', function () {
    $one = User::factory()->create();
    $two = User::factory()->create();
    $note = Note::factory()->create(['visibility' => 'public']);
    $private = Note::factory()->create();
    NoteRating::factory()->for($note)->for($one)->create(['rating' => 1]);
    NoteRating::factory()->for($note)->for($two)->create(['rating' => 5]);
    foreach ([[$one, 1], [$two, 5]] as [$user, $score]) {
        $rows = Note::publicNotes()->withRatingStatisticsFor($user->id)->get();
        expect($rows)->toHaveCount(1);
        expect($rows->sole()->id)->toBe($note->id);
        expect($rows->sole()->current_user_rating)->toBe($score);
        expect($rows->sole()->average_rating)->toBe(3.0);
    }
    expect(Note::ownedBy($private->user_id)->withRatingStatisticsFor($one->id)->get()->modelKeys())->toContain($private->id);
});

it('cascades ratings on note deletion without deleting unrelated records', function () {
    $rating = NoteRating::factory()->create();
    $unrelated = NoteRating::factory()->create();
    $user = $rating->user;
    $rating->note->delete();
    $this->assertModelMissing($rating);
    $this->assertModelExists($user);
    $this->assertModelExists($unrelated);
});

it('cascades reviewer ratings when a user is deleted but keeps notes and other reviewers', function () {
    $rating = NoteRating::factory()->create();
    $note = $rating->note;
    $other = NoteRating::factory()->for($note)->create();
    $rating->user->delete();
    $this->assertModelMissing($rating);
    $this->assertModelExists($note);
    $this->assertModelExists($other);
});

it('creates the required unique index and foreign keys in the isolated test database', function () {
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    expect(Schema::hasColumns('note_ratings', ['id', 'note_id', 'user_id', 'rating', 'created_at', 'updated_at']))->toBeTrue();
    $indexes = collect(Schema::getIndexes('note_ratings'));
    expect($indexes->contains(fn ($index) => $index['unique'] && $index['columns'] === ['note_id', 'user_id']))->toBeTrue();
    $keys = collect(DB::select('PRAGMA foreign_key_list(note_ratings)'));
    expect($keys->pluck('on_delete')->all())->toBe(['CASCADE', 'CASCADE']);
});

it('converts a duplicate inserted after request validation into a validation response', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $user = User::factory()->create();
    $this->app->bind(StoreNoteRatingRequest::class, fn () => new class extends StoreNoteRatingRequest
    {
        protected function passedValidation(): void
        {
            DB::table('note_ratings')->insert(['note_id' => $this->route('note')->id, 'user_id' => $this->user()->id, 'rating' => 2]);
        }
    });
    $this->actingAs($user)->postJson(route('notes.ratings.store', $note), ['rating' => 5])
        ->assertUnprocessable()->assertJsonValidationErrors('rating');
    expect($note->ratings()->sole()->rating)->toBe(2);
});

it('rechecks public visibility at write time after request validation', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->app->bind(StoreNoteRatingRequest::class, fn () => new class extends StoreNoteRatingRequest
    {
        protected function passedValidation(): void
        {
            DB::table('notes')->where('id', $this->route('note')->id)->update(['visibility' => 'private']);
        }
    });
    $this->actingAs(User::factory()->create())->postJson(route('notes.ratings.store', $note), ['rating' => 4])->assertNotFound();
    $this->assertDatabaseCount('note_ratings', 0);
});
