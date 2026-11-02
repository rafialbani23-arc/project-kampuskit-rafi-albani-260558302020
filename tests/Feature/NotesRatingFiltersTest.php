<?php

use App\Models\Note;
use App\Models\NoteRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('sorts public notes with deterministic ties and unrated notes last', function ($sort, $order) {
    $user = User::factory()->create();
    $notes = collect();
    foreach ([[3, 3], [5], [], [3, 3]] as $scores) {
        $note = Note::factory()->create(['visibility' => 'public', 'created_at' => '2026-01-01 10:00:00']);
        foreach ($scores as $score) {
            NoteRating::factory()->for($note)->create(['rating' => $score]);
        }
        $notes->push($note);
    }
    $this->actingAs($user)->get(route('notes.index', ['tab' => 'public', 'sort' => $sort]))
        ->assertOk()->assertViewHas('notes', fn ($result) => $result->pluck('id')->all() === collect($order)->map(fn ($index) => $notes[$index]->id)->all());
})->with([
    ['newest', [3, 2, 1, 0]], ['oldest', [0, 1, 2, 3]],
    ['highest_rating', [1, 3, 0, 2]], ['lowest_rating', [3, 0, 1, 2]], ['most_rated', [3, 0, 1, 2]],
]);

it('applies minimum average rating without rounding or including unrated notes', function ($minimum, $wanted) {
    $user = User::factory()->create();
    foreach ([3, 4, 5] as $score) {
        $note = Note::factory()->create(['visibility' => 'public', 'title' => 'Score '.$score]);
        NoteRating::factory()->for($note)->create(['rating' => $score]);
    }
    $below = Note::factory()->create(['visibility' => 'public']);
    NoteRating::factory()->for($below)->create(['rating' => $minimum]);
    NoteRating::factory()->for($below)->create(['rating' => $minimum - 1]);
    Note::factory()->create(['visibility' => 'public']);
    $this->actingAs($user)->get(route('notes.index', ['tab' => 'public', 'min_rating' => $minimum]))
        ->assertOk()->assertViewHas('notes', fn ($notes) => $notes->total() === $wanted && $notes->every(fn ($note) => $note->average_rating >= $minimum));
})->with([[3, 3], [4, 2], [5, 1]]);

it('combines search course rating and pagination while retaining all parameters', function () {
    $user = User::factory()->create();
    foreach (range(1, 23) as $index) {
        $note = Note::factory()->create(['title' => 'Laravel '.$index, 'course_name' => 'Web', 'visibility' => 'public']);
        NoteRating::factory()->for($note)->create(['rating' => 4]);
    }
    foreach ([['title' => 'Other', 'course_name' => 'Web'], ['title' => 'Laravel', 'course_name' => 'Math']] as $attributes) {
        $note = Note::factory()->create($attributes + ['visibility' => 'public']);
        NoteRating::factory()->for($note)->create(['rating' => 5]);
    }
    $filters = ['tab' => 'public', 'q' => 'Laravel', 'course_name' => 'Web', 'min_rating' => '4', 'sort' => 'highest_rating'];
    $response = $this->actingAs($user)->get(route('notes.index', $filters))->assertOk();
    $page = $response->viewData('notes');
    expect($page->total())->toBe(23);
    parse_str(parse_url($page->nextPageUrl(), PHP_URL_QUERY), $query);
    foreach ($filters as $key => $value) {
        expect($query[$key])->toBe($value);
    }
    $second = $this->get($page->nextPageUrl())->assertOk()->viewData('notes');
    expect($second->count())->toBe(3);
    expect(array_intersect($page->pluck('id')->all(), $second->pluck('id')->all()))->toBe([]);
});

it('keeps ownership and visibility scopes before rating filters', function () {
    $user = User::factory()->create();
    $own = Note::factory()->for($user)->create(['visibility' => 'public']);
    $other = Note::factory()->create(['visibility' => 'public']);
    $private = Note::factory()->create(['visibility' => 'private']);
    foreach ([$own, $other, $private] as $note) {
        NoteRating::factory()->for($note)->create(['rating' => 5]);
    }
    $filters = ['min_rating' => 5, 'sort' => 'most_rated'];
    $this->actingAs($user)->get(route('notes.index', $filters + ['visibility' => 'public']))->assertOk()
        ->assertViewHas('notes', fn ($notes) => $notes->pluck('id')->all() === [$own->id]);
    $this->get(route('notes.index', $filters + ['tab' => 'public']))->assertOk()
        ->assertDontSee($private->title)->assertViewHas('notes', fn ($notes) => $notes->pluck('id')->all() === [$other->id]);
    $this->get(route('notes.show', $private))->assertNotFound();
});

it('rejects sorting and minimum rating outside the allowlist', function ($filters, $field) {
    $this->actingAs(User::factory()->create())->getJson(route('notes.index', $filters))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['sort' => 'title'], 'sort'], [['sort' => 'id desc; DROP TABLE notes'], 'sort'],
    [['sort' => ['newest']], 'sort'], [['min_rating' => 2], 'min_rating'],
    [['min_rating' => 4.5], 'min_rating'], [['min_rating' => ['4']], 'min_rating'],
]);

it('shows filter controls active state and a resettable empty state', function () {
    $this->actingAs(User::factory()->create())->get(route('notes.index', ['min_rating' => 5, 'sort' => 'highest_rating']))
        ->assertOk()->assertSee('Urutkan Berdasarkan')->assertSee('Minimal Rating')->assertSee('Filter aktif')
        ->assertSee('Tidak ada catatan yang cocok dengan filter ini.')->assertSee('Reset filter')
        ->assertSee('0</strong> catatan ditemukan', false);
});

it('uses bounded database queries for filtered sorted pagination', function () {
    $user = User::factory()->create();
    foreach (range(1, 22) as $index) {
        $note = Note::factory()->create(['visibility' => 'public']);
        NoteRating::factory()->for($note)->create(['rating' => 5]);
    }
    DB::enableQueryLog();
    $this->actingAs($user)->get(route('notes.index', ['tab' => 'public', 'min_rating' => 4, 'sort' => 'highest_rating']))->assertOk();
    $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => str_contains($sql, 'note_ratings'));
    DB::disableQueryLog();
    expect($queries)->toHaveCount(2); // One pagination count and one limited aggregate SELECT.
    expect($queries->last())->toContain('limit 20')->toContain('order by');
});

it('defaults to newest by creation date rather than ID or update date', function () {
    $user = User::factory()->create();
    $new = Note::factory()->for($user)->create(['created_at' => '2026-10-20', 'updated_at' => '2026-10-20']);
    $old = Note::factory()->for($user)->create(['created_at' => '2026-01-01', 'updated_at' => '2026-10-30']);
    $this->actingAs($user)->get(route('notes.index'))->assertOk()
        ->assertViewHas('notes', fn ($notes) => $notes->pluck('id')->all() === [$new->id, $old->id]);
    $this->get(route('notes.index', ['sort' => 'oldest']))->assertOk()
        ->assertViewHas('notes', fn ($notes) => $notes->pluck('id')->all() === [$old->id, $new->id]);
});
