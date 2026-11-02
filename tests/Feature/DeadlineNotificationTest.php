<?php

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskDeadlineNotification;
use App\Services\SyncTaskDeadlineNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-30 18:00:00', 'UTC'));
});

it('generates the three deadline categories only for the current owners unfinished tasks', function () {
    $user = User::factory()->create();
    foreach (['overdue' => '2026-10-30', 'today' => '2026-10-31', 'tomorrow' => '2026-11-01'] as $name => $deadline) {
        Task::factory()->for($user)->create(['title' => $name, 'deadline' => $deadline, 'status' => 'in_progress']);
    }
    Task::factory()->for($user)->create(['deadline' => '2026-10-30', 'status' => 'done']);
    Task::factory()->for($user)->create(['deadline' => '2026-11-02']);
    Task::factory()->for($user)->create(['deadline' => null]);
    $foreign = Task::factory()->create(['deadline' => '2026-10-31']);

    expect(app(SyncTaskDeadlineNotifications::class)->forUser($user))->toBe(3);
    $notifications = $user->notifications()->get();
    expect($notifications)->toHaveCount(3);
    expect($notifications->pluck('data.category')->sort()->values()->all())->toBe(['overdue', 'today', 'tomorrow']);
    expect($notifications->pluck('data.notification_date')->unique()->all())->toBe(['2026-10-31']);
    expect($notifications->pluck('data.task_id')->all())->not->toContain($foreign->id);
    expect($foreign->user->notifications()->count())->toBe(0);
    foreach ($notifications as $notification) {
        expect($notification->type)->toBe(TaskDeadlineNotification::class);
        expect($notification->data['message'])->toContain('Tugas');
        expect($notification->read_at)->toBeNull();
    }
});

it('does not duplicate notifications across repeated syncs or reset read state', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    $service = app(SyncTaskDeadlineNotifications::class);
    expect($service->forUser($task->user))->toBe(1);
    $notification = $task->user->notifications()->sole();
    $notification->markAsRead();
    $readAt = $notification->fresh()->read_at;
    $task->update(['title' => 'Updated task title']);
    expect($service->forUser($task->user))->toBe(0);
    expect($service->forUser($task->user))->toBe(0);
    expect($task->user->notifications()->count())->toBe(1);
    expect($notification->fresh()->read_at->equalTo($readAt))->toBeTrue();
});

it('permits a new category and a new days reminder while keeping daily sync idempotent', function () {
    $task = Task::factory()->create(['deadline' => '2026-11-01']);
    $service = app(SyncTaskDeadlineNotifications::class);
    $service->forUser($task->user);
    $this->travelTo(CarbonImmutable::parse('2026-11-01 08:00:00', 'Asia/Jakarta'));
    expect($service->forUser($task->user))->toBe(1);
    $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
    expect($service->forUser($task->user))->toBe(1);
    expect($service->forUser($task->user))->toBe(0);
    expect($task->user->notifications()->pluck('data')->pluck('category')->sort()->values()->all())->toBe(['overdue', 'today', 'tomorrow']);
});

it('uses the database primary key to reject duplicate delivery', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    $one = new TaskDeadlineNotification($task, 'today', '2026-10-31');
    $two = new TaskDeadlineNotification($task, 'today', '2026-10-31');
    expect($one->id)->toBe($two->id);
    $task->user->notify($one);
    expect(fn () => $task->user->notify($two))->toThrow(UniqueConstraintViolationException::class);
    expect($task->user->notifications()->count())->toBe(1);
    expect($one->via($task->user))->toBe(['database']);
});

it('stops generating reminders after a task is completed and never modifies tasks', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-30']);
    $before = $task->getAttributes();
    $service = app(SyncTaskDeadlineNotifications::class);
    $service->forUser($task->user);
    expect($task->fresh()->getAttributes())->toEqual($before);
    $task->update(['status' => 'done']);
    $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
    expect($service->forUser($task->user))->toBe(0);
    expect($task->user->notifications()->count())->toBe(1);
});

it('scopes idempotency to each owner and task and handles more than one batch', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->count(103)->create(['deadline' => '2026-10-31']);
    $other = Task::factory()->create(['deadline' => '2026-10-31']);
    $service = app(SyncTaskDeadlineNotifications::class);
    expect($service->forUser($user))->toBe(103);
    expect($service->forUser($user))->toBe(0);
    expect($service->forUser($other->user))->toBe(1);
    expect($user->notifications()->count())->toBe(103);
    expect($other->user->notifications()->count())->toBe(1);
});
