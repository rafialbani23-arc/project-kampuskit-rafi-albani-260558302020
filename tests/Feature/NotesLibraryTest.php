<?php

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders a real library card with author course snippet date and visibility', function () {
    $note = Note::factory()->create(['title' => 'Pemahaman basis data', 'course_name' => 'Basis Data', 'content' => 'Ringkasan pemahaman yang nyata.']);
    $this->actingAs($note->user)->get(route('notes.index'))->assertOk()
        ->assertSee('Digital Notes Library')->assertSee($note->title)->assertSee($note->course_name)
        ->assertSee($note->content)->assertSee($note->user->name)->assertSee('Private')
        ->assertSee('1</strong> catatan ditemukan', false)->assertSee('data-note-id="'.$note->id.'"', false);
});

it('searches full note content even beyond the excerpt while enforcing visibility scopes', function () {
    $user = User::factory()->create();
    $own = Note::factory()->for($user)->create(['content' => str_repeat('Pendahuluan. ', 30).'needle-public-safe']);
    $public = Note::factory()->create(['visibility' => 'public', 'content' => 'needle-public-safe']);
    $private = Note::factory()->create(['content' => 'needle-public-safe', 'title' => 'Confidential title not in results']);
    $this->actingAs($user)->get(route('notes.index', ['q' => 'needle-public-safe']))->assertOk()
        ->assertViewHas('notes', fn ($notes) => $notes->pluck('id')->all() === [$own->id])->assertDontSee($private->title);
    $this->get(route('notes.index', ['tab' => 'public', 'q' => 'needle-public-safe']))->assertOk()
        ->assertViewHas('notes', fn ($notes) => $notes->pluck('id')->all() === [$public->id])->assertDontSee($private->title);
});

it('filters owned notes by course and visibility with accurate totals', function (string $visibility) {
    $user = User::factory()->create();
    $wanted = Note::factory()->for($user)->create(['course_name' => 'Algoritma', 'visibility' => $visibility]);
    Note::factory()->for($user)->create(['course_name' => 'Fisika', 'visibility' => $visibility]);
    Note::factory()->for($user)->create(['course_name' => 'Algoritma', 'visibility' => $visibility === 'private' ? 'public' : 'private']);
    Note::factory()->create(['course_name' => 'Algoritma', 'visibility' => $visibility]);
    $this->actingAs($user)->get(route('notes.index', ['course_name' => 'Algoritma', 'visibility' => $visibility]))
        ->assertOk()->assertViewHas('notes', fn ($notes) => $notes->total() === 1 && $notes->first()->is($wanted));
})->with(['private', 'public']);

it('never exposes private course options on the public tab or another users private fields in card previews', function () {
    $user = User::factory()->create();
    Note::factory()->create(['visibility' => 'public', 'course_name' => 'Public course']);
    $private = Note::factory()->create(['course_name' => 'Hidden private course', 'title' => 'Hidden private title', 'content' => 'Hidden private body']);
    Note::factory()->for($user)->create(['course_name' => 'My private course']);
    $this->actingAs($user)->get(route('notes.index', ['tab' => 'public', 'visibility' => 'private']))->assertOk()
        ->assertViewHas('courses', fn ($courses) => $courses->all() === ['Public course'])
        ->assertViewHas('filters', fn ($filters) => ! array_key_exists('visibility', $filters))
        ->assertDontSee($private->course_name)->assertDontSee($private->title)->assertDontSee($private->content)
        ->assertDontSee('My private course')->assertDontSee('id="notes-visibility"', false);
});

it('preserves the active filters in pagination links', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->count(23)->create(['course_name' => 'Algoritma', 'visibility' => 'private', 'content' => 'Pencarian library']);
    $response = $this->actingAs($user)->get(route('notes.index', ['q' => 'Pencarian', 'course_name' => 'Algoritma', 'visibility' => 'private']))->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $next = (new DOMXPath($dom))->query('//nav[@aria-label="Halaman catatan"]//a[@rel="next"]')->item(0);
    parse_str(parse_url($next->getAttribute('href'), PHP_URL_QUERY), $query);
    expect($query)->toMatchArray(['tab' => 'mine', 'q' => 'Pencarian', 'course_name' => 'Algoritma', 'visibility' => 'private', 'page' => '2']);
    $this->get($next->getAttribute('href'))->assertOk()->assertViewHas('notes', fn ($items) => $items->count() === 3 && $items->total() === 23);
});

it('renders meaningful empty and no result states without inventing counts', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('notes.index'))->assertOk()->assertSee('Koleksimu dimulai dari satu ide.')->assertSee('0</strong> catatan ditemukan', false);
    $this->get(route('notes.index', ['q' => 'Tidak ditemukan']))->assertOk()->assertSee('Tidak ada catatan yang cocok dengan filter ini.');
    $this->get(route('notes.index', ['tab' => 'public']))->assertOk()->assertSee('Perspektif baru akan hadir di sini.');
});

it('keeps tabs as keyboard accessible page links with a single active state', function () {
    $response = $this->actingAs(User::factory()->create())->get(route('notes.index', ['tab' => 'public']))->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $links = (new DOMXPath($dom))->query('//nav[@aria-label="Filter kepemilikan catatan"]//a[@aria-current="page"]');
    expect($links->length)->toBe(1);
    expect(trim($links->item(0)->textContent))->toBe('Catatan Publik');
});

it('renders labeled editor fields counters privacy choices csrf and correct endpoints', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('notes.create'))->assertOk()->assertSee('x-data="noteEditor"', false)
        ->assertSee('name="_token"', false)->assertSee('for="title"', false)->assertSee('for="content"', false)
        ->assertSee('0 / 255 karakter')->assertSee('0 karakter')->assertSee('value="private" selected', false)
        ->assertDontSee('name="user_id"', false);
    $note = Note::factory()->for($user)->create(['title' => 'Public note', 'content' => 'Isi publik', 'visibility' => 'public']);
    $this->get(route('notes.edit', $note))->assertOk()->assertSee($note->content)
        ->assertSee('value="public" selected', false)->assertSee('name="_method" value="PUT"', false)
        ->assertSee('action="'.route('notes.update', $note).'"', false);
});

it('keeps reading pages escaped and public notes read only for other users', function () {
    $note = Note::factory()->create(['visibility' => 'public', 'content' => '<img src=x onerror=alert(1)>', 'title' => '<script>alert("library")</script>']);
    $this->actingAs(User::factory()->create())->get(route('notes.show', $note))->assertOk()
        ->assertSee($note->content)->assertSee($note->title)->assertDontSee($note->content, false)->assertDontSee($note->title, false)
        ->assertDontSee('Edit catatan')->assertDontSee('Hapus catatan');
    $this->get(route('notes.index', ['tab' => 'public']))->assertOk()->assertSee($note->content)->assertDontSee($note->content, false);
});

it('only activates the notes sidebar entry on note pages and keeps the saved theme bootstrap', function () {
    $response = $this->actingAs(User::factory()->create())->get(route('notes.create'))->assertOk();
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $links = (new DOMXPath($dom))->query('//nav[@aria-label="Menu KampusKit"]//a[@aria-current="page"]');
    expect($links->length)->toBe(1);
    expect($links->item(0)->getAttribute('href'))->toBe(route('notes.index'));
});
