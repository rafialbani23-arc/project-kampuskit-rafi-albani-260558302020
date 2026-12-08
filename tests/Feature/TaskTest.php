<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function validTaskData(array $overrides = []): array
{
    return array_merge([
        'title' => 'Mengerjakan laporan praktikum',
        'description' => 'Tulis bagian analisis hasil.',
        'deadline' => '2026-11-15',
        'priority' => 'medium',
        'status' => 'todo',
    ], $overrides);
}

it('redirects guests from every resource action without changing tasks', function (string $method, string $path) {
    $task = Task::factory()->create();
    $this->call($method, str_replace('{task}', $task->id, $path), validTaskData())
        ->assertRedirect(route('login'));
    $this->assertDatabaseCount('tasks', 1);
    expect($task->fresh()->title)->toBe($task->title);
})->with([
    ['GET', '/tasks'], ['GET', '/tasks/create'], ['POST', '/tasks'],
    ['GET', '/tasks/{task}'], ['GET', '/tasks/{task}/edit'],
    ['PUT', '/tasks/{task}'], ['PATCH', '/tasks/{task}'], ['DELETE', '/tasks/{task}'],
]);

it('loads all owned tasks for the Kanban without page truncation', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->count(17)->create();
    $other = Task::factory()->create(['title' => 'Private task from another student']);

    $response = $this->actingAs($user)->get(route('tasks.index'))->assertOk()
        ->assertDontSee($other->title)->assertDontSee(route('tasks.show', $other), false);
    $response->assertViewHas('tasks', function ($tasks) use ($user) {
        return $tasks->count() === 17
            && $tasks->every(fn ($task) => $task->user_id === $user->id);
    });
});

it('renders an informative empty task list', function () {
    $this->actingAs(User::factory()->create())->get(route('tasks.index'))->assertOk()
        ->assertSee('Belum ada tugas.');
});

it('shows a create form with medium and todo as defaults', function () {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->get(route('tasks.create'))->assertOk()
        ->assertViewHas('task', fn ($task) => $task->priority === 'medium' && $task->status === 'todo')
        ->assertSee('name="_token"', false);
});

it('creates an owned task and ignores forged ownership and other unvalidated attributes', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $response = $this->actingAs(catalogAdministrator($user))->post(route('tasks.store'), validTaskData([
        'user_id' => $other->id, 'id' => 99999, 'created_at' => '2000-01-01',
    ]))->assertSessionHasNoErrors();

    $task = $user->tasks()->sole();
    $response->assertRedirect(route('tasks.show', $task))->assertSessionHas('status', 'Tugas berhasil dibuat.');
    expect($task->id)->not->toBe(99999);
    expect($task->user->is($user))->toBeTrue();
    expect($task->created_at->year)->not->toBe(2000);
    expect($task->deadline)->toBeInstanceOf(Carbon::class);
    expect($task->deadline->toDateString())->toBe('2026-11-15');
    $this->assertDatabaseCount('tasks', 1);
    $this->assertDatabaseHas('tasks', ['title' => 'Mengerjakan laporan praktikum', 'user_id' => $user->id]);
});

it('allows nullable description and deadline', function () {
    $user = User::factory()->create();
    $this->actingAs(catalogAdministrator($user))->post(route('tasks.store'), validTaskData(['description' => '', 'deadline' => '']))
        ->assertSessionHasNoErrors();
    $task = $user->tasks()->sole();
    expect($task->description)->toBeNull();
    expect($task->deadline)->toBeNull();
});

it('accepts each supported priority and status', function (string $priority, string $status) {
    $user = User::factory()->create();
    $this->actingAs(catalogAdministrator($user))->post(route('tasks.store'), validTaskData(compact('priority', 'status')))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('tasks', ['user_id' => $user->id, 'priority' => $priority, 'status' => $status]);
})->with([['low', 'todo'], ['medium', 'in_progress'], ['high', 'done']]);

it('lets the owner read and edit a task', function () {
    $task = Task::factory()->create();
    $this->actingAs($task->user)->get(route('tasks.show', $task))->assertOk()->assertSee($task->title);
    $this->get(route('tasks.edit', $task))->assertOk()->assertSee($task->title)
        ->assertSee('name="_method" value="PUT"', false);
});

it('updates owned tasks while preserving ownership', function (string $method) {
    $task = Task::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($task->user)->call($method, route('tasks.update', $task), validTaskData([
        'title' => 'Judul diperbarui', 'priority' => 'high', 'status' => 'done',
        'description' => null, 'deadline' => null, 'user_id' => $other->id,
    ]))->assertRedirect(route('tasks.show', $task))->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Tugas berhasil diperbarui.');

    $updated = $task->fresh();
    expect($updated->title)->toBe('Judul diperbarui');
    expect($updated->priority)->toBe('high');
    expect($updated->status)->toBe('done');
    expect($updated->description)->toBeNull();
    expect($updated->deadline)->toBeNull();
    expect($updated->user_id)->toBe($task->user_id);
})->with(['PUT', 'PATCH']);

it('deletes only the requested owned task', function () {
    $task = Task::factory()->create();
    $other = Task::factory()->create();
    $this->actingAs($task->user)->delete(route('tasks.destroy', $task))
        ->assertRedirect(route('tasks.index'))->assertSessionHas('status', 'Tugas berhasil dihapus.');
    $this->assertModelMissing($task);
    $this->assertModelExists($other);
    $this->assertDatabaseCount('users', 2);
});

it('conceals other users tasks and prevents cross user changes', function (string $method, string $suffix) {
    $task = Task::factory()->create();
    $user = User::factory()->create();
    $this->actingAs($user)->call($method, '/tasks/'.$task->id.$suffix, validTaskData(['title' => 'Stolen']))
        ->assertNotFound();
    $this->assertModelExists($task);
    expect($task->fresh()->getAttributes())->toEqual($task->getAttributes());
})->with([['GET', ''], ['GET', '/edit'], ['PUT', ''], ['PATCH', ''], ['DELETE', '']]);

it('authorizes before validating an update to someone elses task', function () {
    $task = Task::factory()->create();
    $this->actingAs(User::factory()->create())->put(route('tasks.update', $task), ['title' => ''])
        ->assertNotFound()->assertSessionHasNoErrors();
    $this->assertModelExists($task);
});

it('returns not found for nonexistent tasks', function () {
    $this->actingAs(User::factory()->create())->get('/tasks/99999')->assertNotFound();
});

dataset('invalid task input', [
    'missing title' => [['title' => ''], 'title', 'Judul tugas wajib diisi.'],
    'non string title' => [['title' => ['invalid']], 'title', 'Judul tugas harus berupa teks.'],
    'long title' => [['title' => str_repeat('a', 256)], 'title', 'Judul tugas maksimal 255 karakter.'],
    'non string description' => [['description' => ['invalid']], 'description', 'Deskripsi tugas harus berupa teks.'],
    'invalid deadline' => [['deadline' => 'not-a-date'], 'deadline', 'Deadline harus berupa tanggal yang valid.'],
    'array deadline' => [['deadline' => ['invalid']], 'deadline', 'Deadline harus berupa tanggal yang valid.'],
    'missing priority' => [['priority' => ''], 'priority', 'Prioritas tugas wajib dipilih.'],
    'invalid priority' => [['priority' => 'urgent'], 'priority', 'Prioritas tugas harus low, medium, atau high.'],
    'array priority' => [['priority' => ['high']], 'priority', 'Prioritas tugas harus berupa teks.'],
    'missing status' => [['status' => ''], 'status', 'Status tugas wajib dipilih.'],
    'invalid status' => [['status' => 'archived'], 'status', 'Status tugas harus todo, in_progress, atau done.'],
    'array status' => [['status' => ['done']], 'status', 'Status tugas harus berupa teks.'],
]);

it('validates task creation with Indonesian messages without saving invalid data', function (array $overrides, string $field, string $message) {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->from(route('tasks.create'))
        ->post(route('tasks.store'), validTaskData($overrides))
        ->assertRedirect(route('tasks.create'))->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseCount('tasks', 0);
    $this->withCookie(config('session.cookie'), session()->getId())
        ->get(route('tasks.create'))->assertOk()->assertSee($message);
})->with('invalid task input');

it('validates task updates without changing persisted data', function (array $overrides, string $field, string $message) {
    $task = Task::factory()->create();
    $this->actingAs($task->user)->from(route('tasks.edit', $task))
        ->put(route('tasks.update', $task), validTaskData($overrides))
        ->assertRedirect(route('tasks.edit', $task))->assertSessionHasErrors([$field => $message]);
    expect($task->fresh()->getAttributes())->toEqual($task->getAttributes());
    $this->withCookie(config('session.cookie'), session()->getId())
        ->get(route('tasks.edit', $task))->assertOk()->assertSee($message);
})->with('invalid task input');

it('escapes task content in task views', function () {
    $title = '<script>alert("title")</script>';
    $description = '</textarea><script>alert("description")</script>';
    $task = Task::factory()->create(compact('title', 'description'));
    $this->actingAs($task->user)->get(route('tasks.index'))->assertOk()->assertSee($title)->assertDontSee($title, false);
    foreach (['tasks.show', 'tasks.edit'] as $route) {
        $this->get(route($route, $task))->assertOk()->assertSee($title)->assertSee($description)
            ->assertDontSee($title, false)->assertDontSee($description, false);
    }
});

it('rejects mutation requests without csrf tokens', function (string $method) {
    $task = Task::factory()->create();
    $this->actingAs($task->user);
    $this->app['env'] = 'local';
    try {
        $path = $method === 'POST' ? '/tasks' : '/tasks/'.$task->id;
        $this->call($method, $path, validTaskData(['title' => 'Not saved']))->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    $this->assertDatabaseCount('tasks', 1);
    expect($task->fresh()->title)->toBe($task->title);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('enforces sqlite foreign keys and database defaults', function () {
    $user = User::factory()->create();
    $id = DB::table('tasks')->insertGetId(['user_id' => $user->id, 'title' => 'Database default']);
    $task = Task::findOrFail($id);
    expect($task->priority)->toBe('medium');
    expect($task->status)->toBe('todo');
    expect($task->deadline)->toBeNull();
    expect($user->tasks->sole()->is($task))->toBeTrue();
    expect($task->isFillable('user_id'))->toBeFalse();
    expect(fn () => DB::table('tasks')->insert(['user_id' => 99999, 'title' => 'Orphan']))->toThrow(QueryException::class);
});
