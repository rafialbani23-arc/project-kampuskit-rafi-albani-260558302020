<?php

use App\Livewire\EditTask;
use App\Livewire\TaskFilters;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps the edit route and native update fallback while loading one Livewire bundle', function () {
    $task = Task::factory()->create(['deadline' => '2026-12-01', 'priority' => 'high']);
    $this->actingAs($task->user)->get(route('tasks.edit', $task))->assertOk()->assertSeeLivewire(EditTask::class)
        ->assertSee('wire:submit="save"', false)->assertSee('name="_method" value="PUT"', false)
        ->assertSee('action="'.route('tasks.update', $task).'"', false)->assertSee('value="2026-12-01"', false)
        ->assertSee(Vite::asset('resources/js/livewire-demo.js'), false)->assertDontSee(Vite::asset('resources/js/app.js'), false);
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])->assertSet('title', $task->title)
        ->assertSet('description', $task->description)->assertSet('deadline', '2026-12-01')->assertSet('priority', 'high')->assertSet('status', $task->status);
});

it('updates only allowed fields and redirects to the same existing detail with the existing flash message', function () {
    $task = Task::factory()->create();
    $other = Task::factory()->create();
    $otherBefore = $other->getAttributes();
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])
        ->set('title', 'Judul baru')->set('description', 'Deskripsi baru')->set('deadline', '2026-12-20')
        ->set('priority', 'high')->set('status', 'in_progress')->call('save')->assertHasNoErrors()
        ->assertRedirect(route('tasks.show', $task));
    expect(session('status'))->toBe('Tugas berhasil diperbarui.');
    $fresh = $task->fresh();
    expect($fresh->title)->toBe('Judul baru');
    expect($fresh->description)->toBe('Deskripsi baru');
    expect($fresh->deadline->toDateString())->toBe('2026-12-20');
    expect($fresh->priority)->toBe('high');
    expect($fresh->status)->toBe('in_progress');
    expect($fresh->user_id)->toBe($task->user_id);
    expect($other->fresh()->getAttributes())->toEqual($otherBefore);
});

it('uses existing validation rules and Indonesian messages without persisting invalid data', function ($field, $value, $message) {
    $task = Task::factory()->create();
    $before = $task->getAttributes();
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])->set($field, $value)->call('save')
        ->assertHasErrors($field)->assertSee($message);
    expect($task->fresh()->getAttributes())->toEqual($before);
})->with([
    ['title', '', 'Judul tugas wajib diisi.'], ['title', str_repeat('a', 256), 'Judul tugas maksimal 255 karakter.'],
    ['title', ['invalid'], 'Judul tugas harus berupa teks.'], ['description', ['invalid'], 'Deskripsi tugas harus berupa teks.'],
    ['deadline', 'not-a-date', 'Deadline harus berupa tanggal yang valid.'],
    ['priority', 'critical', 'Prioritas tugas harus low, medium, atau high.'],
    ['status', 'archived', 'Status tugas harus todo, in_progress, atau done.'],
]);

it('matches native trimming and nullable conversion for optional fields', function () {
    $task = Task::factory()->create();
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])->set('title', "\u{00A0}  Rapikan tugas  \u{00A0}")
        ->set('description', "\u{00A0}   ")->set('deadline', '')->call('save')->assertHasNoErrors();
    expect($task->fresh()->title)->toBe('Rapikan tugas');
    expect($task->fresh()->description)->toBeNull();
    expect($task->fresh()->deadline)->toBeNull();
});

it('authorizes guests and foreign tasks before exposing their contents', function () {
    $task = Task::factory()->create();
    Livewire::test(EditTask::class, ['task' => $task])->assertStatus(401);
    Livewire::actingAs(User::factory()->create())->test(EditTask::class, ['task' => $task])->assertStatus(404);
});

it('rechecks ownership and session on subsequent hydration and save', function ($scenario) {
    $task = Task::factory()->create();
    $component = Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task]);
    $before = $task->getAttributes();
    if ($scenario === 'logout') {
        auth()->logout();
    } else {
        $this->actingAs(User::factory()->create());
    }
    $component->call('save')->assertStatus($scenario === 'logout' ? 401 : 404);
    expect($task->fresh()->getAttributes())->toEqual($before);
})->with(['logout', 'different-user']);

it('rejects task identity tampering', function () {
    $task = Task::factory()->create();
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])->set('taskId', Task::factory()->create()->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not recreate a task deleted while the editor was open', function () {
    $task = Task::factory()->create();
    $component = Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task]);
    $task->delete();
    $component->call('save')->assertStatus(404);
    $this->assertDatabaseCount('tasks', 0);
});

it('keeps escaped edit state after a validation error rather than replacing it with original values', function () {
    $task = Task::factory()->create(['title' => 'Awal']);
    $payload = '<script>alert("xss")</script>';
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])->set('title', $payload)->set('status', 'invalid')
        ->call('save')->assertHasErrors('status')->assertSet('title', $payload)->assertSee($payload)->assertDontSeeHtml($payload);
    expect($task->fresh()->title)->toBe('Awal');
});

it('refreshes task filters and the notification fallback through the normal return to the workspace', function () {
    $task = Task::factory()->create(['deadline' => null, 'status' => 'done', 'priority' => 'low']);
    Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task])->set('title', 'Deadline baru')
        ->set('deadline', now('Asia/Jakarta')->toDateString())->set('status', 'todo')->set('priority', 'high')->call('save')
        ->assertRedirect(route('tasks.show', $task));
    $this->get(route('tasks.show', $task))->assertOk()->assertSee('Deadline baru');
    $this->get(route('tasks.index'))->assertOk()->assertViewHas('boardTasks', fn ($tasks) => $tasks[0]['title'] === 'Deadline baru' && $tasks[0]['priority'] === 'high');
    Livewire::test(TaskFilters::class)->set('query', 'Deadline baru')->set('status', 'todo')->set('priority', 'high')
        ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$task->id]);
    $notifications = $task->user->notifications()->get();
    expect($notifications)->toHaveCount(1);
    expect($notifications[0]->data['task_id'])->toBe($task->id);
});

it('denies saving if task ownership changes while the form is open', function () {
    $task = Task::factory()->create();
    $component = Livewire::actingAs($task->user)->test(EditTask::class, ['task' => $task]);
    $task->forceFill(['user_id' => User::factory()->create()->id])->save();
    $component->call('save')->assertStatus(404);
    expect($task->fresh()->title)->toBe($task->title);
});
