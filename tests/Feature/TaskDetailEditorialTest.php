<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders an owned task in the shared editorial shell with accurate metadata and protected actions', function () {
    $task = Task::factory()->create(['title' => 'Laporan penelitian', 'description' => "Paragraf pertama.\n\nParagraf kedua.", 'deadline' => '2026-11-15', 'status' => 'in_progress', 'priority' => 'high']);
    $response = $this->actingAs($task->user)->get(route('tasks.show', $task))->assertOk()
        ->assertSee('sidebar-navigation', false)->assertSee('workspace-editor', false)->assertSee('task-detail-grid', false)
        ->assertSee($task->title)->assertSee($task->description)->assertSee('Sedang dikerjakan')->assertSee('Tinggi')
        ->assertSee('Minggu, 15 November 2026')->assertSee('datetime="2026-11-15"', false)
        ->assertSee('Hapus tugas ini secara permanen?');
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//a[@href="'.route('tasks.edit', $task).'"]')->length)->toBe(1);
    expect($xpath->query('//a[@href="'.route('tasks.index').'"]')->length)->toBeGreaterThanOrEqual(2);
    $form = $xpath->query('//form[@action="'.route('tasks.destroy', $task).'"]')->item(0);
    expect(strtolower($form->getAttribute('method')))->toBe('post');
    expect($xpath->query('.//input[@name="_method" and @value="DELETE"]', $form)->length)->toBe(1);
    expect($xpath->query('.//input[@name="_token"]', $form)->length)->toBe(1);
    expect($xpath->query('//article[@aria-labelledby="task-detail-title"]')->length)->toBe(1);
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
});

it('displays every status and priority with explicit text rather than color alone', function ($status, $priority, $statusLabel, $priorityLabel) {
    $task = Task::factory()->create(['status' => $status, 'priority' => $priority]);
    $this->actingAs($task->user)->get(route('tasks.show', $task))->assertOk()
        ->assertSee('data-task-status="'.$status.'"', false)->assertSee('data-task-priority="'.$priority.'"', false)
        ->assertSee($statusLabel)->assertSee($priorityLabel);
})->with([['todo', 'low', 'Belum dikerjakan', 'Rendah'], ['in_progress', 'medium', 'Sedang dikerjakan', 'Sedang'], ['done', 'high', 'Selesai', 'Tinggi']]);

it('shows clear empty states for optional task fields', function ($description) {
    $task = Task::factory()->create(['description' => $description, 'deadline' => null]);
    $this->actingAs($task->user)->get(route('tasks.show', $task))->assertOk()->assertSee('Belum ada deskripsi.')->assertSee('Belum ditentukan');
})->with([null, '', '   ']);

it('keeps long unsafe task text escaped and ownership private', function () {
    $title = '<script>alert("xss")</script>'.str_repeat('panjang', 25);
    $description = '<img src=x onerror=alert(1)>';
    $task = Task::factory()->create(['title' => $title, 'description' => $description]);
    $this->get(route('tasks.show', $task))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('tasks.show', $task))->assertNotFound();
    $this->actingAs($task->user)->get(route('tasks.show', $task))->assertOk()->assertSee($title)->assertSee($description)
        ->assertDontSee($title, false)->assertDontSee($description, false);
});
