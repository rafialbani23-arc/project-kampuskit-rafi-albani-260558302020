<?php

use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function validNoteData(array $overrides = []): array
{
    return array_merge([
        'title' => 'Ringkasan kuliah', 'course_name' => 'Rekayasa Perangkat Lunak',
        'content' => "Materi pertama.\nMateri kedua.", 'visibility' => 'private',
    ], $overrides);
}

it('requires login for every note resource action including public note reads', function (string $method, string $path) {
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->call($method, str_replace('{note}', $note->id, $path), validNoteData())->assertRedirect(route('login'));
    $this->assertDatabaseCount('notes', 1);
    expect($note->fresh()->getAttributes())->toEqual($note->getAttributes());
})->with([
    ['GET', '/notes'], ['GET', '/notes/create'], ['POST', '/notes'],
    ['GET', '/notes/{note}'], ['GET', '/notes/{note}/edit'],
    ['PUT', '/notes/{note}'], ['PATCH', '/notes/{note}'], ['DELETE', '/notes/{note}'],
]);

it('separates owned notes and public notes from other users without leaking private metadata', function () {
    $user = User::factory()->create();
    $ownPrivate = Note::factory()->for($user)->create(['title' => 'My private title']);
    $ownPublic = Note::factory()->for($user)->create(['title' => 'My public title', 'visibility' => 'public']);
    $otherPublic = Note::factory()->create(['title' => 'Other public title', 'visibility' => 'public']);
    $otherPrivate = Note::factory()->create(['title' => 'Secret private title', 'course_name' => 'Secret course', 'content' => 'Secret private content']);

    $this->actingAs($user)->get(route('notes.index'))->assertOk()->assertSee($ownPrivate->title)->assertSee($ownPublic->title)
        ->assertDontSee($otherPublic->title)->assertDontSee($otherPrivate->title)->assertDontSee($otherPrivate->course_name)
        ->assertDontSee($otherPrivate->content)->assertViewHas('notes', fn ($items) => $items->total() === 2);
    $this->get(route('notes.index', ['tab' => 'public']))->assertOk()->assertSee($otherPublic->title)
        ->assertDontSee($ownPrivate->title)->assertDontSee($ownPublic->title)->assertDontSee($otherPrivate->title)
        ->assertDontSee($otherPrivate->course_name)->assertDontSee($otherPrivate->content)
        ->assertViewHas('notes', fn ($items) => $items->total() === 1);
});

it('scopes search OR conditions and course filters without exposing private notes', function (string $tab) {
    $user = User::factory()->create();
    $secret = Note::factory()->create(['title' => 'Unique private marker', 'course_name' => 'Unique Course Marker', 'content' => 'Protected content marker']);
    foreach ([['q' => 'Unique'], ['course_name' => 'Unique Course Marker'], ['q' => '%', 'course_name' => 'Unique Course Marker']] as $filters) {
        $this->actingAs($user)->get(route('notes.index', ['tab' => $tab, 'user_id' => $secret->user_id] + $filters))
            ->assertOk()->assertViewHas('notes', fn ($items) => $items->total() === 0)
            ->assertDontSee($secret->title)->assertDontSee($secret->content)
            ->assertDontSee('href="'.route('notes.show', $secret).'"', false);
    }
})->with(['mine', 'public']);

it('searches permitted notes by title or course and retains latest first ordering', function () {
    $user = User::factory()->create();
    $old = Note::factory()->for($user)->create(['title' => 'Biologi dasar', 'course_name' => 'Biologi', 'created_at' => '2026-01-01 08:00:00']);
    $new = Note::factory()->for($user)->create(['title' => 'Ringkasan baru', 'course_name' => 'Biologi', 'created_at' => '2026-10-01 08:00:00']);
    Note::factory()->for($user)->create(['title' => 'Fisika', 'course_name' => 'Fisika']);
    $this->actingAs($user)->get(route('notes.index', ['q' => 'Biologi', 'course_name' => 'Biologi']))->assertOk()
        ->assertViewHas('notes', fn ($items) => $items->pluck('id')->all() === [$new->id, $old->id]);
});

it('paginates owned and public lists without counting private notes from other users', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->count(23)->create();
    Note::factory()->count(4)->create(['visibility' => 'public']);
    Note::factory()->count(3)->create();
    $this->actingAs($user)->get(route('notes.index'))->assertOk()->assertViewHas('notes', fn ($items) => $items->total() === 23 && $items->count() === 20);
    $this->get(route('notes.index', ['page' => 2]))->assertOk()->assertViewHas('notes', fn ($items) => $items->count() === 3);
    $this->get(route('notes.index', ['tab' => 'public']))->assertOk()->assertViewHas('notes', fn ($items) => $items->total() === 4);
});

it('defaults to private in the model database schema and create form', function () {
    $user = User::factory()->create();
    expect((new Note)->visibility)->toBe('private');
    $id = DB::table('notes')->insertGetId(['user_id' => $user->id, 'title' => 'Default visibility', 'content' => 'Private by default']);
    expect(Note::findOrFail($id)->visibility)->toBe('private');
    $this->actingAs($user)->get(route('notes.create'))->assertOk()
        ->assertViewHas('note', fn ($note) => $note->visibility === 'private')
        ->assertSee('value="private" selected', false)->assertDontSee('name="user_id"', false);
});

it('creates owned notes with only validated attributes', function (string $visibility) {
    $user = User::factory()->create();
    $response = $this->actingAs($user)->post(route('notes.store'), validNoteData(['visibility' => $visibility, 'course_name' => '', 'id' => 999999, 'created_at' => '2000-01-01']))
        ->assertSessionHasNoErrors();
    $note = $user->notes()->sole();
    $response->assertRedirect(route('notes.show', $note))->assertSessionHas('status', 'Catatan berhasil dibuat.');
    expect($note->user->is($user))->toBeTrue();
    expect($note->visibility)->toBe($visibility);
    expect($note->course_name)->toBeNull();
    expect($note->content)->toBe(validNoteData()['content']);
    expect($note->id)->not->toBe(999999);
    expect($note->created_at->year)->not->toBe(2000);
    expect($note->isFillable('user_id'))->toBeFalse();
})->with(['private', 'public']);

it('rejects any submitted ownership value on creation', function (mixed $value) {
    $this->actingAs(User::factory()->create())->post(route('notes.store'), validNoteData(['user_id' => $value]))
        ->assertSessionHasErrors(['user_id' => 'Pemilik catatan ditentukan otomatis. Jangan mengirim user_id.']);
    $this->assertDatabaseCount('notes', 0);
})->with([[99999], [null], [['forged']], ['1']]);

it('rejects owner reassignment during updates', function () {
    $note = Note::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($note->user)->put(route('notes.update', $note), validNoteData(['user_id' => $other->id]))->assertSessionHasErrors('user_id');
    expect($note->fresh()->getAttributes())->toEqual($note->getAttributes());
});

it('lets the owner read and edit both private and public notes', function (string $visibility) {
    $note = Note::factory()->create(compact('visibility'));
    $this->actingAs($note->user)->get(route('notes.show', $note))->assertOk()->assertSee($note->content)->assertSee('Edit catatan')->assertSee('Hapus catatan');
    $this->get(route('notes.edit', $note))->assertOk()->assertSee($note->content)->assertSee('name="_method" value="PUT"', false);
})->with(['private', 'public']);

it('allows another authenticated user to read a public note without management controls', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->actingAs(User::factory()->create())->get(route('notes.show', $note))->assertOk()->assertSee($note->content)
        ->assertDontSee('Edit catatan')->assertDontSee('Hapus catatan')
        ->assertDontSee('href="'.route('notes.edit', $note).'"', false)
        ->assertDontSee('action="'.route('notes.destroy', $note).'"', false);
});

it('conceals private note content from other users in HTML and JSON errors', function () {
    $note = Note::factory()->create(['title' => 'Secret detail title', 'content' => 'Secret detail body', 'course_name' => 'Secret detail course']);
    $this->actingAs(User::factory()->create())->get(route('notes.show', $note))->assertNotFound()
        ->assertDontSee($note->title)->assertDontSee($note->content)->assertDontSee($note->course_name);
    $this->getJson(route('notes.show', $note))->assertNotFound()->assertDontSee($note->title)->assertDontSee($note->content)->assertDontSee($note->course_name);
});

it('blocks all non owner management actions even for a public note', function (string $visibility, string $method, string $suffix) {
    $note = Note::factory()->create(compact('visibility'));
    $this->actingAs(User::factory()->create())->call($method, '/notes/'.$note->id.$suffix, validNoteData(['visibility' => 'public']))->assertNotFound();
    expect($note->fresh()->getAttributes())->toEqual($note->getAttributes());
})->with([
    ['private', 'GET', '/edit'], ['public', 'GET', '/edit'], ['private', 'PUT', ''], ['public', 'PUT', ''],
    ['private', 'PATCH', ''], ['public', 'PATCH', ''], ['private', 'DELETE', ''], ['public', 'DELETE', ''],
]);

it('authorizes non owner updates before validating forged or invalid payloads', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->actingAs(User::factory()->create())->put(route('notes.update', $note), ['visibility' => 'private', 'user_id' => 99999])
        ->assertNotFound()->assertSessionHasNoErrors();
    expect($note->fresh()->visibility)->toBe('public');
});

it('updates owned note fields using either supported update method', function (string $method) {
    $note = Note::factory()->create();
    $this->actingAs($note->user)->call($method, route('notes.update', $note), validNoteData(['title' => 'Updated note', 'visibility' => 'public', 'course_name' => null]))
        ->assertRedirect(route('notes.show', $note))->assertSessionHasNoErrors();
    expect($note->fresh()->title)->toBe('Updated note');
    expect($note->fresh()->visibility)->toBe('public');
    expect($note->fresh()->user_id)->toBe($note->user_id);
    expect($note->fresh()->course_name)->toBeNull();
})->with(['PUT', 'PATCH']);

it('removes public read access immediately when the owner makes a note private', function () {
    $note = Note::factory()->create(['visibility' => 'public']);
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('notes.show', $note))->assertOk();
    $this->actingAs($note->user)->put(route('notes.update', $note), validNoteData(['title' => $note->title, 'content' => $note->content, 'visibility' => 'private']))->assertRedirect();
    $this->actingAs($other)->get(route('notes.show', $note))->assertNotFound();
    $this->get(route('notes.index', ['tab' => 'public']))->assertOk()->assertDontSee($note->title);
});

it('deletes only the owners requested note and preserves other application data', function () {
    $note = Note::factory()->create();
    $other = Note::factory()->create();
    Task::factory()->for($note->user)->create();
    $usersBefore = DB::table('users')->orderBy('id')->get()->toJson();
    $tasksBefore = DB::table('tasks')->orderBy('id')->get()->toJson();
    $this->actingAs($note->user)->delete(route('notes.destroy', $note))->assertRedirect(route('notes.index'));
    $this->assertModelMissing($note);
    $this->assertModelExists($other);
    expect(DB::table('users')->orderBy('id')->get()->toJson())->toBe($usersBefore);
    expect(DB::table('tasks')->orderBy('id')->get()->toJson())->toBe($tasksBefore);
});

it('returns not found for absent notes', function () {
    $this->actingAs(User::factory()->create())->get('/notes/999999')->assertNotFound();
});

dataset('invalid note input', [
    'missing title' => [['title' => ''], 'title', 'Judul catatan wajib diisi.'],
    'array title' => [['title' => ['x']], 'title', 'Judul catatan harus berupa teks.'],
    'long title' => [['title' => str_repeat('a', 256)], 'title', 'Judul catatan maksimal 255 karakter.'],
    'array course' => [['course_name' => ['x']], 'course_name', 'Nama mata kuliah harus berupa teks.'],
    'long course' => [['course_name' => str_repeat('a', 256)], 'course_name', 'Nama mata kuliah maksimal 255 karakter.'],
    'empty content' => [['content' => ''], 'content', 'Isi catatan wajib diisi.'],
    'array content' => [['content' => ['x']], 'content', 'Isi catatan harus berupa teks.'],
    'missing visibility' => [['visibility' => ''], 'visibility', 'Privasi catatan wajib dipilih.'],
    'invalid visibility' => [['visibility' => 'unlisted'], 'visibility', 'Privasi catatan harus private atau public.'],
    'array visibility' => [['visibility' => ['public']], 'visibility', 'Privasi catatan harus berupa teks.'],
]);

it('validates new notes with Indonesian messages and safely renders old input', function (array $data, string $field, string $message) {
    $this->actingAs(User::factory()->create())->from(route('notes.create'))->post(route('notes.store'), validNoteData($data))
        ->assertRedirect(route('notes.create'))->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseCount('notes', 0);
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('notes.create'))->assertOk()->assertSee($message);
})->with('invalid note input');

it('validates updates without changing persisted note contents', function (array $data, string $field, string $message) {
    $note = Note::factory()->create();
    $this->actingAs($note->user)->from(route('notes.edit', $note))->put(route('notes.update', $note), validNoteData($data))
        ->assertRedirect(route('notes.edit', $note))->assertSessionHasErrors([$field => $message]);
    expect($note->fresh()->getAttributes())->toEqual($note->getAttributes());
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('notes.edit', $note))->assertOk()->assertSee($message);
})->with('invalid note input');

it('requires an explicit visibility choice in requests despite the private database default', function () {
    $data = validNoteData();
    unset($data['visibility']);
    $this->actingAs(User::factory()->create())->post(route('notes.store'), $data)->assertSessionHasErrors('visibility');
    $this->assertDatabaseCount('notes', 0);
});

it('escapes note title course and content including closing textarea tags', function () {
    $note = Note::factory()->create([
        'title' => '<script>alert("title")</script>',
        'course_name' => '<script>alert("course")</script>',
        'content' => '</textarea><script>alert("content")</script>',
        'visibility' => 'public',
    ]);
    $this->actingAs($note->user)->get(route('notes.index'))->assertOk()->assertSee($note->title)->assertSee($note->course_name)
        ->assertDontSee($note->title, false)->assertDontSee($note->course_name, false);
    $this->get(route('notes.edit', $note))->assertOk()->assertSee($note->content)->assertDontSee($note->content, false);
    $this->actingAs(User::factory()->create())->get(route('notes.show', $note))->assertOk()
        ->assertSee($note->title)->assertSee($note->course_name)->assertSee($note->content)
        ->assertDontSee($note->title, false)->assertDontSee($note->course_name, false)->assertDontSee($note->content, false);
});

it('requires CSRF protection for all note mutations', function (string $method) {
    $note = Note::factory()->create();
    $this->actingAs($note->user);
    $this->app['env'] = 'local';
    try {
        $this->call($method, $method === 'POST' ? '/notes' : '/notes/'.$note->id, validNoteData())->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($note->fresh()->getAttributes())->toEqual($note->getAttributes());
    $this->assertDatabaseCount('notes', 1);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('provides scoped queries and the schema indexes with foreign keys in the isolated test database', function () {
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    expect(Schema::hasColumns('notes', ['id', 'user_id', 'title', 'course_name', 'content', 'visibility', 'created_at', 'updated_at']))->toBeTrue();
    $user = User::factory()->create();
    $own = Note::factory()->for($user)->create();
    $public = Note::factory()->create(['visibility' => 'public']);
    expect(Note::ownedBy($user->id)->sole()->is($own))->toBeTrue();
    expect(Note::publicNotes()->sole()->is($public))->toBeTrue();
    $columns = collect(Schema::getIndexes('notes'))->pluck('columns')->all();
    expect($columns)->toContain(['title'], ['course_name'], ['user_id', 'created_at'], ['visibility', 'created_at']);
    expect(fn () => DB::table('notes')->insert(['user_id' => 999999, 'title' => 'Orphan', 'content' => 'No owner']))->toThrow(QueryException::class);
});
