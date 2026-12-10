<?php

use App\Livewire\NoteRating;
use App\Livewire\WorkspaceIndex;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps schedule wildcard characters literal like the existing Alpine search', function () {
    $user = User::factory()->create();
    $base = ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00'];
    $literal = $user->schedules()->create([...$base, 'course_name' => 'Progress 100%_A']);
    $user->schedules()->create([...$base, 'course_name' => 'Unrelated', 'day_of_week' => 2]);
    Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'schedules'])->set('filters.q', '%_')
        ->assertViewHas('groupedSchedules', fn ($groups) => $groups->flatten()->pluck('id')->all() === [$literal->id]);
});

it('hydrates weekly Alpine presentation from the same Livewire URL filters', function () {
    $user = User::factory()->create();
    $user->schedules()->create(['course_name' => 'Basis Data', 'day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '10:00']);
    $this->actingAs($user)->get('/schedules?q=Basis&day=2')->assertOk()
        ->assertSee('getFilters: () => $wire.filters', false)->assertSee('!activeFilters.day || Number(activeFilters.day)', false)
        ->assertSee('wire:model.live.debounce.350ms="filters.q"', false)->assertDontSee('x-model.debounce.180ms="search"', false);
});

it('rejects Livewire update POST without csrf on the actual web endpoint', function () {
    $this->actingAs(User::factory()->create());
    $uri = app('livewire')->getUpdateUri();
    $this->app['env'] = 'local';
    try {
        $this->postJson($uri, ['components' => []])->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
});

it('clears stale rating success feedback when the next submission fails validation', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create(['visibility' => 'public']);
    $component = Livewire::actingAs($user)->test(NoteRating::class, ['noteId' => $note->id])
        ->set('rating', 4)->call('save')->assertSet('message', 'Rating berhasil ditambahkan.');
    $component->set('rating', 6)->call('save')->assertHasErrors('rating')->assertSet('message', '');
    expect($note->ratings()->sole()->rating)->toBe(4);
});

it('runs QA fixtures on an isolated in memory SQLite connection', function () {
    expect(app()->environment())->toBe('testing');
    expect(config('database.default'))->toBe('sqlite');
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
});
