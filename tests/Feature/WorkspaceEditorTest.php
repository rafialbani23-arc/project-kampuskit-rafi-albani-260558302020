<?php

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders themed create and edit forms with the existing fields and accessible controls', function ($module, $edit) {
    $user = User::factory()->create();
    $record = $module === 'tasks' ? Task::factory()->for($user)->create(['title' => 'Tugas nyata', 'priority' => 'high', 'status' => 'in_progress', 'deadline' => '2026-12-01'])
        : Schedule::factory()->for($user)->create(['course_name' => 'Kelas nyata', 'start_time' => '09:30', 'end_time' => '11:00']);
    if (! $edit) {
        catalogAdministrator($user);
    }
    $url = $edit ? route($module.'.edit', $record) : route($module.'.create');
    $response = $this->actingAs($user)->get($url)->assertOk()->assertSee('editor-card', false)->assertSee('sidebar-navigation', false);
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $form = $xpath->query('//form[@class="editor-card"]')->item(0);
    expect($form->getAttribute('action'))->toBe($edit ? route($module.'.update', $record) : route($module.'.store'));
    expect($xpath->query('.//input[@name="_token"]', $form)->length)->toBe(1);
    expect($xpath->query('.//input[@name="_method" and @value="PUT"]', $form)->length)->toBe($edit ? 1 : 0);
    $fields = $module === 'tasks' ? ['title', 'description', 'deadline', 'priority', 'status'] : ['course_name', 'lecturer', 'room', 'notes', 'day_of_week', 'start_time', 'end_time'];
    foreach ($fields as $field) {
        expect($xpath->query('.//*[@name="'.$field.'"]', $form)->length)->toBe(1);
        expect($xpath->query('.//label[@for="'.$field.'"]', $form)->length)->toBe(1);
    }
    if ($edit) {
        if ($module === 'tasks') {
            expect($xpath->query('//input[@name="title"]')->item(0)->getAttribute('value'))->toBe('Tugas nyata');
            expect($xpath->query('//select[@name="priority"]/option[@selected]')->item(0)->getAttribute('value'))->toBe('high');
            expect($xpath->query('//input[@name="deadline"]')->item(0)->getAttribute('value'))->toBe('2026-12-01');
        } else {
            expect($xpath->query('//input[@name="start_time"]')->item(0)->getAttribute('value'))->toBe('09:30');
        }
    }
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
})->with([['tasks', false], ['tasks', true], ['schedules', false], ['schedules', true]]);

it('preserves task old input and displays original backend validation messages safely', function () {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->followingRedirects()->from(route('tasks.create'))->post(route('tasks.store'), [
        'title' => '<script>alert("xss")</script>', 'description' => 'Deskripsi tersimpan', 'priority' => 'high', 'status' => 'invalid',
    ])->assertOk()->assertSee('<script>alert("xss")</script>')->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('Deskripsi tersimpan')->assertSee('Status tugas harus todo, in_progress, atau done.')
        ->assertSee('aria-describedby="status-error"', false)->assertSee('role="alert"', false);
});

it('keeps schedule conflicts visible and retains all entered time values after rejection', function () {
    $user = User::factory()->create();
    Schedule::factory()->for($user)->create(['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '11:00']);
    $this->actingAs(catalogAdministrator($user))->followingRedirects()->from(route('schedules.create'))->post(route('schedules.store'), [
        'course_name' => 'Kelas bentrok', 'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '12:00', 'notes' => 'Bawa buku',
    ])->assertOk()->assertSee('Jadwal bentrok dengan jadwal kuliah lain pada hari dan waktu yang sama.')
        ->assertSee('value="10:00"', false)->assertSee('value="12:00"', false)->assertSee('Bawa buku')
        ->assertSee('aria-describedby="start_time-error"', false)->assertSee('WIB (Asia/Jakarta)');
    $this->assertDatabaseCount('schedules', 1);
});

it('keeps guest and cross user editor access blocked', function () {
    $task = Task::factory()->create();
    $schedule = Schedule::factory()->create();
    foreach (['tasks', 'schedules'] as $module) {
        $this->get(route($module.'.create'))->assertRedirect(route('login'));
    }
    $this->actingAs(User::factory()->create())->get(route('tasks.edit', $task))->assertNotFound();
    $this->get(route('schedules.edit', $schedule))->assertNotFound();
});
