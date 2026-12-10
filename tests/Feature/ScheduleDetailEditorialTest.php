<?php

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('renders all schedule fields in the shared editorial detail shell with safe record actions', function () {
    $schedule = Schedule::factory()->create(['course_name' => 'Basis Data', 'day_of_week' => 2, 'start_time' => '09:30', 'end_time' => '11:00', 'lecturer' => 'Dr. Rani', 'room' => 'A204', 'notes' => "Bawa laptop.\n\nBaca materi."]);
    $response = $this->actingAs($schedule->user)->get(route('schedules.show', $schedule))->assertOk()
        ->assertSee('sidebar-navigation', false)->assertSee('task-detail-grid', false)->assertSee('schedule-detail-card', false)
        ->assertSee('Basis Data')->assertSee('Selasa')->assertSee('09:30')->assertSee('11:00')->assertSee('WIB (Asia/Jakarta)')
        ->assertSee('Dr. Rani')->assertSee('A204')->assertSee($schedule->notes)->assertSee('Hapus jadwal ini secara permanen?');
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//a[@href="'.route('schedules.edit', $schedule).'"]')->length)->toBe(1);
    expect($xpath->query('//a[@href="'.route('schedules.index').'"]')->length)->toBeGreaterThanOrEqual(2);
    $form = $xpath->query('//form[@action="'.route('schedules.destroy', $schedule).'"]')->item(0);
    expect(strtolower($form->getAttribute('method')))->toBe('post');
    expect($xpath->query('.//input[@name="_token"]', $form)->length)->toBe(1);
    expect($xpath->query('.//input[@name="_method" and @value="DELETE"]', $form)->length)->toBe(1);
    expect($xpath->query('//time[@datetime="09:30"]')->length)->toBe(1);
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
});

it('provides honest optional field empty states and rejects other users', function () {
    $schedule = Schedule::factory()->create(['notes' => null, 'room' => null, 'lecturer' => null]);
    $this->get(route('schedules.show', $schedule))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('schedules.show', $schedule))->assertNotFound();
    $this->actingAs($schedule->user)->get(route('schedules.show', $schedule))->assertOk()
        ->assertSee('Belum ada catatan.')->assertSee('Belum ditentukan');
});

it('keeps long schedule values escaped without changing the record', function () {
    $payload = '<script>alert("xss")</script>'.str_repeat('panjang', 20);
    $schedule = Schedule::factory()->create(['course_name' => $payload, 'room' => $payload, 'lecturer' => $payload, 'notes' => $payload]);
    $before = $schedule->getAttributes();
    $this->actingAs($schedule->user)->get(route('schedules.show', $schedule))->assertOk()->assertSee($payload)->assertDontSee($payload, false);
    expect($schedule->fresh()->getAttributes())->toEqual($before);
});

it('shows deadline state by Jakarta date and never marks completed tasks overdue', function ($status, $deadline, $expected) {
    $this->travelTo(Carbon::parse('2026-11-01 01:00:00', 'Asia/Jakarta'));
    $task = Task::factory()->create(['status' => $status, 'deadline' => $deadline]);
    $response = $this->actingAs($task->user)->get(route('tasks.show', $task))->assertOk()->assertSee($expected);
    if ($status === 'done' || $deadline === null) {
        $response->assertDontSee('Terlambat — deadline sudah terlewat.');
    }
})->with([
    ['todo', '2026-10-31', 'Terlambat — deadline sudah terlewat.'],
    ['in_progress', '2026-11-01', 'Deadline hari ini.'],
    ['todo', '2026-11-02', 'Deadline mendatang.'],
    ['done', '2026-10-31', 'Tugas selesai.'],
    ['todo', null, 'Belum ditentukan'],
]);
