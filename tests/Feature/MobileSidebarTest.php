<?php

use App\Livewire\WorkspaceIndex;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps the shared navigation shell intact on every workspace route', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create();
    Vite::useHotFile('/tmp/kampuskit-unused-hot-file');
    foreach (['dashboard' => route('dashboard'), 'tasks' => route('tasks.index'), 'create' => route('tasks.create'), 'edit' => route('tasks.edit', $task), 'schedules' => route('schedules.index'), 'notes' => route('notes.index'), 'academic' => route('academic.semesters.index'), 'notifications' => route('notifications.index')] as $name => $url) {
        $user->forceFill(['role' => $name === 'create' ? User::ROLE_ADMIN : User::ROLE_USER])->save();
        $response = $this->actingAs($user)->get($url)->assertOk();
        if (getenv('KAMPUSKIT_SIDEBAR_FIXTURES')) {
            $html = str_replace('http://localhost:8000/', 'file://'.public_path().'/', $response->getContent());
            file_put_contents('/tmp/kampuskit-sidebar-'.$name.'.html', $html);
        }
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new DOMXPath($dom);
        expect($xpath->query('//*[@id="dashboard-sidebar"]')->length)->toBe(1);
        expect($xpath->query('//*[@x-ref="sidebarTrigger"]')->length)->toBe(1);
        expect($xpath->query('//script[@type="module"]')->length)->toBe(1);
        expect($xpath->query('//*[@x-ref="sidebarTrigger"]/ancestor::*[@*[name()="wire:id"]]')->length)->toBe(0);
        $entry = 'resources/js/livewire-demo.js';
        $response->assertSee(Vite::asset($entry), false)->assertDontSee(Vite::asset('resources/js/app.js'), false);
    }
});

it('keeps every URL bound filter defined on mount reset and tab switches', function (string $resource) {
    $user = User::factory()->create();
    $component = Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => $resource]);
    $keys = ['q', 'course_name', 'visibility', 'sort', 'min_rating', 'tab', 'day'];
    $check = function () use ($component, $keys) {
        foreach ($keys as $key) {
            expect($component->get('filters'))->toHaveKey($key);
        }
    };
    $check();
    $component->call('resetFilters');
    $check();
    if ($resource === 'notes') {
        $component->call('chooseTab', 'public');
        $check();
    }
})->with(['schedules', 'notes', 'semesters']);
