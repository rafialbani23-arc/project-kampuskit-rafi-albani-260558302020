<?php

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Services\DashboardAgenda;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('shows only the owners unfinished tasks in deterministic deadline order', function () {
    $user = User::factory()->create();
    $first = Task::factory()->for($user)->create(['title' => 'Tugas terlambat', 'status' => 'todo', 'deadline' => '2026-11-01']);
    $second = Task::factory()->for($user)->create(['title' => 'Tugas hari ini', 'status' => 'in_progress', 'deadline' => '2026-11-04']);
    $tie = Task::factory()->for($user)->create(['title' => 'Tugas tanggal sama', 'status' => 'todo', 'deadline' => '2026-11-04']);
    $last = Task::factory()->for($user)->create(['title' => 'Tugas tanpa deadline', 'status' => 'todo', 'deadline' => null]);
    Task::factory()->for($user)->create(['title' => 'Tugas selesai', 'status' => 'done', 'deadline' => '2026-10-01']);
    Task::factory()->create(['title' => 'Tugas rahasia pengguna lain', 'status' => 'todo', 'deadline' => '2026-09-01']);
    $data = app(DashboardAgenda::class)->forUser($user);
    expect($data['pendingTasks']->pluck('id')->all())->toBe([$first->id, $second->id, $tie->id, $last->id]);
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSeeInOrder(['Tugas terlambat', 'Tugas hari ini', 'Tugas tanggal sama', 'Tugas tanpa deadline'])->assertDontSee('Tugas selesai')->assertDontSee('Tugas rahasia pengguna lain');
});

it('uses Jakarta day and excludes foreign or other day schedules', function () {
    $this->travelTo(Carbon::parse('2026-11-03 17:30:00', 'UTC'));
    $user = User::factory()->create();
    $today = Schedule::factory()->for($user)->create(['course_name' => 'Kelas Rabu', 'day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '10:00']);
    Schedule::factory()->for($user)->create(['course_name' => 'Kelas Selasa', 'day_of_week' => 2]);
    Schedule::factory()->create(['course_name' => 'Kelas Rahasia', 'day_of_week' => 3]);
    $data = app(DashboardAgenda::class)->forUser($user);
    expect($data['todayScheduleCount'])->toBe(1)->and($data['todaySchedules']->sole()->id)->toBe($today->id)->and($data['nextClass']->id)->toBe($today->id);
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Kelas Rabu')->assertDontSee('Kelas Selasa')->assertDontSee('Kelas Rahasia');
});

it('keeps ongoing and next classes accurate at end time boundaries', function () {
    $this->travelTo(Carbon::parse('2026-11-04 09:30', 'Asia/Jakarta'));
    $user = User::factory()->create();
    Schedule::factory()->for($user)->create(['day_of_week' => 3, 'start_time' => '08:00', 'end_time' => '09:00']);
    $current = Schedule::factory()->for($user)->create(['day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '10:00']);
    $next = Schedule::factory()->for($user)->create(['day_of_week' => 3, 'start_time' => '11:00', 'end_time' => '12:00']);
    $data = app(DashboardAgenda::class)->forUser($user);
    expect($data['currentClass']->id)->toBe($current->id)->and($data['nextClass']->id)->toBe($next->id);
    $this->travelTo(Carbon::parse('2026-11-04 10:00', 'Asia/Jakarta'));
    expect(app(DashboardAgenda::class)->forUser($user)['currentClass'])->toBeNull();
    $this->travelTo(Carbon::parse('2026-11-04 12:00', 'Asia/Jakarta'));
    $data = app(DashboardAgenda::class)->forUser($user);
    expect($data['currentClass'])->toBeNull()->and($data['nextClass'])->toBeNull();
    $this->actingAs($user)->get('/dashboard')->assertSee('Kelas hari ini sudah selesai.');
});

it('bounds rendered lists and retrieves the agenda in two queries', function () {
    $this->travelTo(Carbon::parse('2026-11-04 07:00', 'Asia/Jakarta'));
    $user = User::factory()->create();
    Task::factory()->for($user)->count(12)->create(['status' => 'todo']);
    foreach (range(8, 13) as $hour) {
        Schedule::factory()->for($user)->create(['day_of_week' => 3, 'start_time' => sprintf('%02d:00', $hour), 'end_time' => sprintf('%02d:45', $hour)]);
    }
    DB::enableQueryLog();
    $data = app(DashboardAgenda::class)->forUser($user);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect($data['pendingTasks'])->toHaveCount(4)->and($data['todaySchedules'])->toHaveCount(4)->and($data['todayScheduleCount'])->toBe(6)->and($data['remainingSchedules'])->toBe(2);
    expect(count($queries))->toBe(2);
});

it('reflects edits and deletions without caching stale data and handles empty data', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create(['status' => 'todo']);
    expect(app(DashboardAgenda::class)->forUser($user)['pendingTasks'])->toHaveCount(1);
    $task->update(['status' => 'done']);
    expect(app(DashboardAgenda::class)->forUser($user)['pendingTasks'])->toBeEmpty();
    $this->actingAs($user)->get('/dashboard')->assertSee('Semua tugas sudah selesai.')->assertSee('Tidak ada kelas hari ini.');
    $task->delete();
    $this->get('/dashboard')->assertSee('Belum ada tugas.');
});
