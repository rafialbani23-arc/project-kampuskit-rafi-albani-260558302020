<?php

use App\Livewire\TaskFilters;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders the existing task route with one Livewire Alpine bundle and an isolated board', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('tasks.index'))->assertOk()->assertSeeLivewire(TaskFilters::class)
        ->assertSee(Vite::asset('resources/js/livewire-demo.js'), false)->assertDontSee(Vite::asset('resources/js/app.js'), false)
        ->assertSee('class="kanban-board" wire:ignore', false)->assertSee('wire:model.live.debounce.350ms="query"', false);
});

it('queries only the authenticated users matching tasks with null deadlines last', function () {
    $user = User::factory()->create();
    $none = Task::factory()->for($user)->create(['title' => 'Analisis', 'description' => 'Kosong', 'deadline' => null]);
    $last = Task::factory()->for($user)->create(['title' => 'Analisis', 'deadline' => '2026-12-03']);
    $first = Task::factory()->for($user)->create(['title' => 'Analisis', 'deadline' => '2026-11-01']);
    $tie = Task::factory()->for($user)->create(['title' => 'Analisis', 'deadline' => '2026-11-01']);
    $foreign = Task::factory()->create(['title' => 'Analisis asing']);
    Livewire::actingAs($user)->test(TaskFilters::class)->set('query', 'analisis')
        ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$first->id, $tie->id, $last->id, $none->id])
        ->assertDontSee($foreign->title)->assertDispatched('task-filter-results', fn ($event, $params) => ! in_array($foreign->id, $params['ids']));
});

it('combines title description status priority and deadline filters without mutating data', function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 11, 1)->startOfDay());
    $user = User::factory()->create();
    $target = Task::factory()->for($user)->create(['title' => 'Laporan', 'description' => 'Biologi', 'deadline' => '2026-11-01', 'status' => 'todo', 'priority' => 'high']);
    Task::factory()->for($user)->create(['title' => 'Biologi', 'deadline' => null, 'status' => 'done', 'priority' => 'low']);
    $before = DB::table('tasks')->orderBy('id')->get()->toJson();
    Livewire::actingAs($user)->test(TaskFilters::class)->set('query', 'BIOLOGI')->set('status', 'todo')->set('priority', 'high')->set('deadline', 'today')
        ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$target->id])
        ->call('resetFilters')->assertSet('query', '')->assertSet('status', '')->assertSet('priority', '')->assertSet('deadline', '');
    expect(DB::table('tasks')->orderBy('id')->get()->toJson())->toBe($before);
});

it('preserves every existing deadline category and excludes done tasks from overdue', function ($filter, $ids) {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 11, 1)->startOfDay());
    $user = User::factory()->create();
    $tasks = collect([
        ['deadline' => '2026-10-30', 'status' => 'todo'], ['deadline' => '2026-11-01', 'status' => 'in_progress'],
        ['deadline' => '2026-11-02', 'status' => 'todo'], ['deadline' => null, 'status' => 'done'], ['deadline' => '2026-10-30', 'status' => 'done'],
    ])->map(fn ($fields) => Task::factory()->for($user)->create($fields));
    Livewire::actingAs($user)->test(TaskFilters::class)->set('deadline', $filter)
        ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === collect($ids)->map(fn ($index) => $tasks[$index]->id)->all());
})->with([['overdue', [0]], ['today', [1]], ['upcoming', [2]], ['none', [3]], ['completed', [4]]]);

it('treats percent and underscore as literal search characters and escapes rendered titles', function () {
    $user = User::factory()->create();
    $match = Task::factory()->for($user)->create(['title' => '<script>100%_done</script>']);
    Task::factory()->for($user)->create(['title' => '1000done', 'description' => 'Lain']);
    Livewire::actingAs($user)->test(TaskFilters::class)->set('query', '%_')->assertSee($match->title)
        ->assertDontSeeHtml($match->title)->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$match->id]);
});

it('validates allowlisted filters and bounds search input', function ($field, $value) {
    Livewire::actingAs(User::factory()->create())->test(TaskFilters::class)->set($field, $value)->assertHasErrors($field);
})->with([['status', 'archived'], ['priority', 'critical'], ['deadline', 'invalid'], ['query', str_repeat('a', 256)]]);

it('shows honest empty states and rechecks authentication on hydration', function () {
    $user = User::factory()->create();
    $component = Livewire::actingAs($user)->test(TaskFilters::class)->assertSee('Belum ada tugas.');
    Task::factory()->for($user)->create(['title' => 'Nyata', 'description' => 'Isi']);
    $component->set('query', 'tidakada')->assertSee('Tidak ada tugas yang cocok dengan filter ini.');
    auth()->logout();
    $component->call('synchronize', 1)->assertStatus(401);
});

it('synchronizes filters after the existing PATCH endpoint confirms a status move', function () {
    $task = Task::factory()->create(['status' => 'todo']);
    $component = Livewire::actingAs($task->user)->test(TaskFilters::class)->set('status', 'todo');
    $this->patchJson(route('tasks.status', $task), ['status' => 'done'])->assertOk();
    $component->call('synchronize', 1)->assertSet('revision', 1)->assertViewHas('matches', fn ($matches) => $matches->isEmpty())
        ->assertDispatched('task-filter-results', fn ($event, $params) => $params['revision'] === 1 && $params['ids'] === []);
    expect($task->fresh()->status)->toBe('done');
});

it('rejects guest component rendering and locked revision tampering', function () {
    Livewire::test(TaskFilters::class)->assertStatus(401);
});

it('prevents clients from overwriting the synchronization revision', function () {
    Livewire::actingAs(User::factory()->create())->test(TaskFilters::class)->set('revision', 99);
})->throws(CannotUpdateLockedPropertyException::class);

it('re-scopes every hydration to the current authenticated user', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $a = Task::factory()->for($first)->create();
    $b = Task::factory()->for($second)->create();
    $component = Livewire::actingAs($first)->test(TaskFilters::class);
    $this->actingAs($second);
    $component->call('synchronize', 1)->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$b->id])
        ->assertDontSee($a->title);
});

it('uses a bounded pair of read queries for many tasks without loading other users records', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->count(30)->create(['status' => 'todo']);
    $component = Livewire::actingAs($user)->test(TaskFilters::class);
    DB::enableQueryLog();
    $component->set('priority', 'high');
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => str_contains($sql, 'from "tasks"')))->toHaveCount(2);
    expect($queries->filter(fn ($sql) => preg_match('/^\s*(insert|update|delete|replace)\b/i', $sql)))->toHaveCount(0);
});
