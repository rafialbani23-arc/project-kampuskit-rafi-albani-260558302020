<?php

use App\Models\User;
use App\Support\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function sidebarDestinations($response): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $links = (new DOMXPath($dom))->query('//nav[@aria-label="Menu KampusKit"]//a');
    $destinations = [];
    foreach ($links as $link) {
        $destinations[] = $link->getAttribute('href');
    }

    return $destinations;
}

it('shows a single complete admin menu on administration personal and campus pages', function () {
    $admin = catalogAdministrator(User::factory()->create());
    $this->actingAs($admin);
    $baseline = null;
    foreach (['/admin', '/dashboard', '/tasks', '/tasks/create', '/notes', '/schedules', '/academic/semesters', '/marketplace', '/budget', '/settings', '/notifications', '/admin/moderation'] as $path) {
        $response = $this->get($path)->assertOk()->assertSee('data-workspace="admin"', false)
            ->assertSee('Kelola mahasiswa')->assertSee('Kelola kampus')->assertSee('Ringkasan admin')
            ->assertSee('Pribadi')->assertDontSee('Ruang pribadi saya')->assertDontSee('workspace-switch', false);
        $links = sidebarDestinations($response);
        $baseline ??= $links;
        expect($links)->toBe($baseline)->and(count($links))->toBe(count(array_unique($links)));
    }
    expect($baseline)->toContain(route('admin.students.index'), route('admin.assignments.index'), route('admin.moderation.index'), route('tasks.index'), route('schedules.index'), route('notes.index'), route('campus.budget'), route('campus.settings'));
});

it('keeps exactly one active parent destination on admin and personal edit pages', function () {
    $admin = catalogAdministrator(User::factory()->create());
    $task = $admin->tasks()->create(['title' => 'Tugas admin', 'status' => 'todo', 'priority' => 'medium']);
    $this->actingAs($admin);
    foreach (['/admin' => 'admin.dashboard', route('tasks.edit', $task) => 'tasks.index', '/marketplace/create' => 'campus.marketplace'] as $path => $route) {
        $response = $this->get($path)->assertOk();
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $active = (new DOMXPath($dom))->query('//nav[@aria-label="Menu KampusKit"]//a[@aria-current="page"]');
        expect($active->length)->toBe(1)->and($active->item(0)->getAttribute('href'))->toBe(route($route));
    }
});

it('keeps student navigation and permissions separate from admin navigation', function () {
    $student = User::factory()->create();
    $response = $this->actingAs($student)->get('/dashboard')->assertOk()
        ->assertSee('data-workspace="personal"', false)->assertSee('Kehidupan kampus')
        ->assertDontSee('Kelola mahasiswa')->assertDontSee('Ringkasan admin')->assertDontSee('Ruang pribadi saya');
    foreach (sidebarDestinations($response) as $link) {
        expect(parse_url($link, PHP_URL_PATH))->not->toStartWith('/admin');
    }
    $this->get('/admin')->assertForbidden();
    $this->get('/admin/students')->assertForbidden();
    $this->get('/admin/moderation')->assertForbidden();
});

it('uses the visible admin group names for search and preserves every existing destination', function () {
    $admin = catalogAdministrator(User::factory()->create());
    $navigation = app(WorkspaceNavigation::class);
    $groups = $navigation->groups($admin);
    expect(array_keys($groups))->toBe(['Ringkasan', 'Kelola mahasiswa', 'Kelola kampus', 'Pribadi', 'Pengaturan']);
    $items = collect($navigation->searchItems($admin));
    expect($items->firstWhere('href', route('notes.index'))['group'])->toBe('Pribadi');
    expect($items->firstWhere('href', route('admin.students.index'))['group'])->toBe('Kelola mahasiswa');
    expect($items->pluck('href')->all())->toContain(route('dashboard'), route('academic.semesters.index'), route('campus.reminders'), route('campus.events'), route('campus.opportunities'), route('campus.marketplace'), route('campus.forum'), route('campus.hotline'), route('admin.audit.index'), route('admin.reviews.index'));
});
