<?php

use App\Models\Note;
use App\Models\NoteRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('renders real public statistics and the current users checked radio', function () {
    $rating = NoteRating::factory()->create(['rating' => 4]);
    NoteRating::factory()->for($rating->note)->create(['rating' => 5]);
    $response = $this->actingAs($rating->user)->get(route('notes.show', $rating->note));
    $response->assertOk()->assertSee('4.5 / 5')->assertSee('2 penilaian')
        ->assertSee('Ratingmu tersimpan: 4 / 5.')
        ->assertViewHas('userRating', fn ($own) => $own->id === $rating->id)
        ->assertSee('data-rating-form', false)->assertSee('aria-live="polite"', false);
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//input[@name="rating"]')->length)->toBe(5);
    expect($xpath->query('//input[@name="rating" and @checked]')->item(0)->getAttribute('value'))->toBe('4');
    foreach (range(1, 5) as $score) {
        expect($xpath->query('//label[@for="rating-'.$rating->note_id.'-'.$score.'"]')->length)->toBe(1);
    }
    expect($xpath->query('//fieldset/legend')->length)->toBe(1);
});

it('shows genuine empty rating statistics for an unrated public note', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->actingAs(User::factory()->create())->get(route('notes.show', $note))
        ->assertOk()->assertSee('Belum ada penilaian')->assertSee('0 penilaian')
        ->assertSee('Kamu belum memberi rating.')->assertViewHas('userRating', null);
});

it('shows statistics without a rating form to the public note owner', function () {
    $rating = NoteRating::factory()->create(['rating' => 5]);
    $this->actingAs($rating->note->user)->get(route('notes.show', $rating->note))
        ->assertOk()->assertSee('5.0 / 5')->assertSee('1 penilaian')
        ->assertDontSee('data-rating-form', false)->assertDontSee('name="rating"', false);
});

it('never renders historical rating statistics for private notes', function () {
    $rating = NoteRating::factory()->create();
    $rating->note->update(['visibility' => 'private']);
    $this->actingAs($rating->note->user)->get(route('notes.show', $rating->note))
        ->assertOk()->assertDontSee('data-rating-panel', false)->assertDontSee('penilaian');
    $this->get(route('notes.index'))->assertOk()->assertDontSee('notes-card-rating', false);
    $this->actingAs($rating->user)->get(route('notes.show', $rating->note))->assertNotFound();
    $this->get(route('notes.index', ['tab' => 'public']))->assertDontSee($rating->note->title);
});

it('renders library aggregates in one query regardless of the number of public cards', function () {
    $user = User::factory()->create();
    foreach (range(1, 8) as $index) {
        $note = Note::factory()->create(['visibility' => 'public']);
        NoteRating::factory()->for($note)->create(['rating' => 3]);
        NoteRating::factory()->for($note)->create(['rating' => 4]);
    }
    Note::factory()->create(['visibility' => 'public']);
    DB::enableQueryLog();
    $response = $this->actingAs($user)->get(route('notes.index', ['tab' => 'public']));
    $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'note_ratings'));
    DB::disableQueryLog();
    $response->assertOk()->assertSee('3.5 / 5')->assertSee('2 penilaian')->assertSee('Belum ada penilaian');
    expect($queries)->toHaveCount(1);
    expect(substr_count($response->getContent(), 'class="notes-card-rating"'))->toBe(9);
});
