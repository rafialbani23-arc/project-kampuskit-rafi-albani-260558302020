<?php

use App\Livewire\CreateTask;
use App\Livewire\EditTask;
use App\Livewire\TaskFilters;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders the existing create route with Livewire and a protected native POST fallback', function () {
    $this->get(route('tasks.create'))->assertRedirect(route('login'));
    $user = User::factory()->create();
    $this->actingAs(catalogAdministrator($user))->get(route('tasks.create'))->assertOk()->assertSeeLivewire(CreateTask::class)
        ->assertSee('wire:submit="save"', false)->assertSee('action="'.route('tasks.store').'"', false)
        ->assertSee('name="_token"', false)->assertSee(Vite::asset('resources/js/livewire-demo.js'), false)
        ->assertDontSee(Vite::asset('resources/js/app.js'), false)->assertSee('editor-card', false);
    Livewire::actingAs(catalogAdministrator($user))->test(CreateTask::class)->assertSet('priority', 'medium')->assertSet('status', 'todo')
        ->assertSet('deadline', null)->assertSet('description', null)->assertSet('createdTaskId', null);
});

it('creates only owned validated data with the original success redirect and message', function () {
    $user = User::factory()->create();
    $other = Task::factory()->create();
    $before = $other->getAttributes();
    Livewire::actingAs(catalogAdministrator($user))->test(CreateTask::class)->set('title', 'Tugas baru')->set('description', 'Rincian')
        ->set('deadline', '2026-12-20')->set('priority', 'high')->set('status', 'in_progress')->call('save')
        ->assertHasNoErrors()->assertRedirect(route('tasks.show', $user->tasks()->sole()));
    $task = $user->tasks()->sole();
    expect($task->title)->toBe('Tugas baru');
    expect($task->description)->toBe('Rincian');
    expect($task->deadline->toDateString())->toBe('2026-12-20');
    expect($task->priority)->toBe('high');
    expect($task->status)->toBe('in_progress');
    expect($task->user_id)->toBe($user->id);
    expect(session('status'))->toBe('Tugas berhasil dibuat.');
    expect($other->fresh()->getAttributes())->toEqual($before);
});

it('reuses existing rules and messages without creating invalid tasks', function ($field, $value, $message) {
    Livewire::actingAs(catalogAdministrator(User::factory()->create()))->test(CreateTask::class)->set('title', 'Valid')
        ->set($field, $value)->call('save')->assertHasErrors($field)->assertSee($message);
    $this->assertDatabaseCount('tasks', 0);
})->with([
    ['title', '', 'Judul tugas wajib diisi.'], ['title', str_repeat('a', 256), 'Judul tugas maksimal 255 karakter.'],
    ['title', ['bad'], 'Judul tugas harus berupa teks.'], ['description', ['bad'], 'Deskripsi tugas harus berupa teks.'],
    ['deadline', 'bad', 'Deadline harus berupa tanggal yang valid.'], ['deadline', ['bad'], 'Deadline harus berupa tanggal yang valid.'],
    ['priority', 'critical', 'Prioritas tugas harus low, medium, atau high.'], ['status', 'archived', 'Status tugas harus todo, in_progress, atau done.'],
]);

it('normalizes Unicode whitespace and empty optional fields like the existing native POST', function () {
    $user = User::factory()->create();
    Livewire::actingAs(catalogAdministrator($user))->test(CreateTask::class)->set('title', "\u{00A0} Tugas rapi \u{00A0}")
        ->set('description', "\u{00A0} ")->set('deadline', '')->call('save')->assertHasNoErrors();
    $task = $user->tasks()->sole();
    expect($task->title)->toBe('Tugas rapi');
    expect($task->description)->toBeNull();
    expect($task->deadline)->toBeNull();
});

it('retains safe edited input after validation and supports correction and retry', function () {
    $payload = '<script>alert("xss")</script>';
    $user = User::factory()->create();
    $component = Livewire::actingAs(catalogAdministrator($user))->test(CreateTask::class)->set('title', $payload)->set('status', 'invalid')
        ->call('save')->assertHasErrors('status')->assertSet('title', $payload)->assertSee($payload)->assertDontSeeHtml($payload);
    $this->assertDatabaseCount('tasks', 0);
    $component->set('status', 'todo')->call('save')->assertHasNoErrors();
    expect($user->tasks()->sole()->title)->toBe($payload);
});

it('rejects guest rendering expired sessions and denied create policies', function () {
    Livewire::test(CreateTask::class)->assertStatus(401);
    $component = Livewire::actingAs(catalogAdministrator(User::factory()->create()))->test(CreateTask::class);
    auth()->logout();
    $component->call('save')->assertStatus(401);
    $this->assertDatabaseCount('tasks', 0);
});

it('checks create authorization on every request', function () {
    $component = Livewire::actingAs(catalogAdministrator(User::factory()->create()))->test(CreateTask::class)->set('title', 'Valid');
    Gate::before(fn () => false);
    $component->call('save')->assertStatus(403);
    $this->assertDatabaseCount('tasks', 0);
});

it('prevents sequential saves of the same successful component from creating another task', function () {
    $user = User::factory()->create();
    $component = Livewire::actingAs(catalogAdministrator($user))->test(CreateTask::class)->set('title', 'Satu tugas')->call('save');
    $task = $user->tasks()->sole();
    $component->call('save')->assertRedirect(route('tasks.show', $task));
    $this->assertDatabaseCount('tasks', 1);
});

it('locks the created task identity against client tampering', function () {
    Livewire::actingAs(catalogAdministrator(User::factory()->create()))->test(CreateTask::class)->set('createdTaskId', 999);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not expose a client writable ownership property', function () {
    Livewire::actingAs(catalogAdministrator(User::factory()->create()))->test(CreateTask::class)->set('user_id', User::factory()->create()->id);
})->throws(PublicPropertyNotFoundException::class);

it('remains compatible with EditTask filters Kanban and workspace deadline notifications', function () {
    $user = User::factory()->create();
    Livewire::actingAs(catalogAdministrator($user))->test(CreateTask::class)->set('title', 'Baru hari ini')->set('deadline', now('Asia/Jakarta')->toDateString())->call('save');
    $task = $user->tasks()->sole();
    Livewire::test(EditTask::class, ['task' => $task])->assertSet('title', 'Baru hari ini');
    $this->get(route('tasks.show', $task))->assertOk()->assertSee('Baru hari ini');
    $this->get(route('tasks.index'))->assertOk()->assertViewHas('boardTasks', fn ($rows) => $rows[0]['id'] === $task->id);
    Livewire::test(TaskFilters::class)->set('query', 'Baru hari ini')->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$task->id]);
    expect($user->notifications()->sole()->data['task_id'])->toBe($task->id);
});
