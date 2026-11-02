<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('renders three Kanban columns with the owners real tasks and safe action URLs', function () {
    $user = User::factory()->create();
    $tasks = collect(['todo', 'in_progress', 'done'])->map(fn ($status) => Task::factory()->for($user)->create(['status' => $status]));
    $foreign = Task::factory()->create(['title' => 'Foreign private card']);
    $response = $this->actingAs($user)->get(route('tasks.index'))->assertOk()
        ->assertSee('To-Do')->assertSee('In Progress')->assertSee('Done')->assertDontSee($foreign->title);

    $response->assertViewHas('boardTasks', function ($data) use ($tasks) {
        expect(collect($data)->pluck('status')->sort()->values()->all())->toBe(['done', 'in_progress', 'todo']);
        foreach ($data as $item) {
            $task = $tasks->firstWhere('id', $item['id']);
            expect($item['show_url'])->toBe(route('tasks.show', $task));
            expect($item['edit_url'])->toBe(route('tasks.edit', $task));
            expect($item['destroy_url'])->toBe(route('tasks.destroy', $task));
            expect($item['status_url'])->toBe(route('tasks.status', $task));
            expect($item)->not->toHaveKey('user_id');
        }

        return count($data) === 3;
    });
});

it('orders deadlines nearest first with null deadlines last and deterministic ties', function () {
    $user = User::factory()->create();
    $none = Task::factory()->for($user)->create(['deadline' => null]);
    $later = Task::factory()->for($user)->create(['deadline' => '2026-11-12']);
    $earlier = Task::factory()->for($user)->create(['deadline' => '2026-10-29']);
    $tie = Task::factory()->for($user)->create(['deadline' => '2026-10-29']);
    $this->actingAs($user)->get(route('tasks.index'))->assertOk()
        ->assertViewHas('boardTasks', fn ($tasks) => array_column($tasks, 'id') === [$earlier->id, $tie->id, $later->id, $none->id]);
});

it('updates task status with a consistent JSON success response', function (string $status) {
    $task = Task::factory()->create(['status' => 'todo', 'deadline' => '2026-10-29']);
    $other = User::factory()->create();
    $this->actingAs($task->user)->patchJson(route('tasks.status', $task), [
        'status' => $status, 'user_id' => $other->id, 'title' => 'Forged replacement', 'priority' => 'high',
    ])->assertOk()->assertJsonPath('message', 'Status tugas berhasil diperbarui.')
        ->assertJsonPath('data.task.id', $task->id)->assertJsonPath('data.task.status', $status)
        ->assertJsonPath('data.statistics.total', 1)->assertJsonMissingPath('data.task.user_id')
        ->assertJsonStructure(['message', 'data' => ['task', 'statistics'], 'meta' => ['today']]);

    $updated = $task->fresh();
    expect($updated->status)->toBe($status);
    expect($updated->user_id)->toBe($task->user_id);
    expect($updated->title)->toBe($task->title);
    expect($updated->priority)->toBe($task->priority);
    expect($updated->description)->toBe($task->description);
    expect($updated->deadline->toDateString())->toBe('2026-10-29');
})->with(['todo', 'in_progress', 'done']);

it('validates status updates without changing a task', function (array $payload) {
    $task = Task::factory()->create();
    $this->actingAs($task->user)->patchJson(route('tasks.status', $task), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('status')->assertJsonStructure(['message', 'errors']);
    expect($task->fresh()->status)->toBe($task->status);
})->with([[[]], [['status' => null]], [['status' => 'archived']], [['status' => ['done']]], [['status' => 1]]]);

it('rejects cross user status updates before validation and does not leak task data', function (array $payload) {
    $task = Task::factory()->create();
    $this->actingAs(User::factory()->create())->patchJson(route('tasks.status', $task), $payload)
        ->assertNotFound()->assertJsonStructure(['message'])->assertJsonMissingPath('data.task');
    expect($task->fresh()->getAttributes())->toEqual($task->getAttributes());
})->with([[['status' => 'done']], [['status' => 'invalid']]]);

it('returns JSON for unauthenticated status requests even without an Accept header', function () {
    $task = Task::factory()->create();
    $this->patch(route('tasks.status', $task), ['status' => 'done'])->assertUnauthorized()->assertJsonStructure(['message']);
    expect($task->fresh()->status)->toBe('todo');
});

it('returns JSON for a missing task', function () {
    $this->actingAs(User::factory()->create())->patchJson('/tasks/999999/status', ['status' => 'done'])
        ->assertNotFound()->assertJsonStructure(['message']);
});

it('requires CSRF protection on the status endpoint', function () {
    $task = Task::factory()->create();
    $this->actingAs($task->user);
    $this->app['env'] = 'local';
    try {
        $this->patchJson(route('tasks.status', $task), ['status' => 'done'])->assertStatus(419)->assertJsonStructure(['message']);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($task->fresh()->status)->toBe('todo');
});

it('calculates dashboard statistics using Jakarta dates and only owned tasks', function () {
    // It is already October 31 in Jakarta, while the UTC date is still October 30.
    $this->travelTo(Carbon::parse('2026-10-30 18:00:00', 'UTC'));
    $user = User::factory()->create();
    foreach ([
        ['todo', '2026-10-30'], ['in_progress', '2026-10-31'], ['todo', '2026-11-06'],
        ['todo', '2026-11-07'], ['done', '2026-10-29'], ['done', '2026-11-01'], ['todo', null],
    ] as [$status, $deadline]) {
        Task::factory()->for($user)->create(compact('status', 'deadline'));
    }
    Task::factory()->create(['status' => 'done', 'deadline' => '2026-10-29']);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertViewHas('taskStatistics', [
            'total' => 7, 'completed' => 2, 'in_progress' => 1, 'overdue' => 1, 'upcoming' => 2, 'completion_percentage' => 29,
        ])->assertSee('2 dari 7 tugas selesai.')->assertSee('Buka Kanban');
    $this->get(route('tasks.index'))->assertOk()->assertViewHas('today', '2026-10-31');
    $this->travelBack();
});

it('returns an empty dashboard state rather than fabricated task statistics', function () {
    Task::factory()->create();
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
        ->assertViewHas('taskStatistics', [
            'total' => 0, 'completed' => 0, 'in_progress' => 0, 'overdue' => 0, 'upcoming' => 0, 'completion_percentage' => 0,
        ])->assertSee('Belum ada tugas. Banyak kemungkinan.')->assertSee('Belum ada progress');
});

it('refreshes aggregate counts after a completed overdue task moves back to todo', function () {
    $this->travelTo(Carbon::parse('2026-10-31 09:00:00', 'Asia/Jakarta'));
    $task = Task::factory()->create(['status' => 'done', 'deadline' => '2026-10-30']);
    $this->actingAs($task->user)->patchJson(route('tasks.status', $task), ['status' => 'todo'])
        ->assertOk()->assertJsonPath('data.statistics.overdue', 1)
        ->assertJsonPath('data.statistics.completed', 0)->assertJsonPath('data.statistics.completion_percentage', 0);
    $this->travelBack();
});
