<?php

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskDeadlineNotification;
use App\Services\SyncTaskDeadlineNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-31 10:00:00', 'Asia/Jakarta'));
});

it('syncs lazy reminders in authenticated workspaces and never duplicates on page refresh', function (string $route) {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    $this->actingAs($task->user)->get(route($route))->assertOk();
    $this->get(route($route))->assertOk();
    expect($task->user->notifications()->count())->toBe(1);
    $this->assertDatabaseCount('jobs', 0);
})->with(['dashboard', 'tasks.index', 'schedules.index', 'notifications.index']);

it('renders actual notifications with an accurate unread count and owned task links', function () {
    $user = User::factory()->create();
    $owned = Task::factory()->for($user)->create(['title' => 'Owned deadline', 'deadline' => '2026-10-31']);
    $foreign = Task::factory()->create(['title' => 'Foreign hidden reminder', 'deadline' => '2026-10-31']);
    app(SyncTaskDeadlineNotifications::class)->forUser($foreign->user);
    $this->actingAs($user)->get(route('notifications.index'))->assertOk()
        ->assertSee('Owned deadline')->assertDontSee('Foreign hidden reminder')
        ->assertSee('Deadline tugas hari ini')->assertSee(route('tasks.show', $owned), false)
        ->assertSee('Notifikasi, 1 belum dibaca')->assertSee('31 Oktober 2026, 10:00 WIB');
});

it('marks an owned notification read without changing its payload or generating a replacement', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    app(SyncTaskDeadlineNotifications::class)->forUser($task->user);
    $notification = $task->user->notifications()->sole();
    $payload = $notification->data;
    $this->actingAs($task->user)->patch(route('notifications.read', $notification->id))
        ->assertRedirect(route('notifications.index'));
    expect($notification->fresh()->read())->toBeTrue();
    expect($notification->fresh()->data)->toBe($payload);
    $readAt = $notification->fresh()->read_at;
    $this->get(route('dashboard'))->assertOk()->assertSee('Notifikasi, 0 belum dibaca');
    $this->patch(route('notifications.read', $notification->id))->assertRedirect();
    expect($notification->fresh()->read_at->equalTo($readAt))->toBeTrue();
    expect($task->user->notifications()->count())->toBe(1);
});

it('marks all notifications read only for the current recipient despite forged input', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->count(2)->create(['deadline' => '2026-10-31']);
    $foreign = Task::factory()->create(['deadline' => '2026-10-31']);
    $sync = app(SyncTaskDeadlineNotifications::class);
    $sync->forUser($user);
    $sync->forUser($foreign->user);
    $this->actingAs($user)->post(route('notifications.read-all'), ['user_id' => $foreign->user_id])->assertRedirect();
    expect($user->unreadNotifications()->count())->toBe(0);
    expect($foreign->user->unreadNotifications()->count())->toBe(1);
});

it('denies marking another recipients notification read with a 404 response', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    app(SyncTaskDeadlineNotifications::class)->forUser($task->user);
    $notification = $task->user->notifications()->sole();
    $this->actingAs(User::factory()->create())->patch(route('notifications.read', $notification->id))->assertNotFound();
    expect($notification->fresh()->unread())->toBeTrue();
});

it('requires authentication for all notification routes', function (string $method, string $path) {
    $this->call($method, $path)->assertRedirect(route('login'));
    $this->assertDatabaseCount('notifications', 0);
})->with([
    ['GET', '/notifications'], ['POST', '/notifications/read-all'],
    ['PATCH', '/notifications/12345678-1234-4234-8234-123456789abc/read'],
]);

it('rejects a missing or malformed notification identifier', function (string $id) {
    $this->actingAs(User::factory()->create())->patch('/notifications/'.$id.'/read')->assertNotFound();
})->with(['12345678-1234-4234-8234-123456789abc', 'invalid']);

it('requires csrf protection for individual and bulk read actions', function (string $action) {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    app(SyncTaskDeadlineNotifications::class)->forUser($task->user);
    $notification = $task->user->notifications()->sole();
    $this->actingAs($task->user);
    $this->app['env'] = 'local';
    try {
        if ($action === 'all') {
            $this->post(route('notifications.read-all'))->assertStatus(419);
        } else {
            $this->patch(route('notifications.read', $notification->id))->assertStatus(419);
        }
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($notification->fresh()->unread())->toBeTrue();
})->with(['one', 'all']);

it('filters unread notifications and paginates without leaking other recipients', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->count(22)->create(['deadline' => '2026-10-31']);
    app(SyncTaskDeadlineNotifications::class)->forUser($user);
    $user->notifications()->first()->markAsRead();
    $this->actingAs($user)->get(route('notifications.index'))->assertOk()
        ->assertViewHas('notifications', fn ($items) => $items->total() === 22 && $items->count() === 20);
    $this->get(route('notifications.index', ['filter' => 'unread']))->assertOk()
        ->assertViewHas('notifications', fn ($items) => $items->total() === 21 && $items->every(fn ($item) => $item->unread()));
    $this->get(route('notifications.index', ['filter' => 'unread', 'page' => 2]))->assertOk()
        ->assertViewHas('notifications', fn ($items) => $items->count() === 1);
});

it('retains reminder history but removes links to deleted tasks', function () {
    $task = Task::factory()->create(['title' => 'Deleted task history', 'deadline' => '2026-10-31']);
    $user = $task->user;
    app(SyncTaskDeadlineNotifications::class)->forUser($user);
    $url = route('tasks.show', $task);
    $task->delete();
    $this->actingAs($user)->get(route('notifications.index'))->assertOk()
        ->assertSee('Deleted task history')->assertSee('Tugas sudah tidak tersedia.')
        ->assertDontSee('href="'.$url.'"', false);
    expect($user->notifications()->count())->toBe(1);
});

it('escapes untrusted task titles in previews and notification bodies', function () {
    $payload = '<script>alert("deadline")</script>';
    $task = Task::factory()->create(['title' => $payload, 'deadline' => '2026-10-31']);
    $this->actingAs($task->user)->get(route('notifications.index'))->assertOk()
        ->assertSee($payload)->assertDontSee($payload, false);
    $this->get(route('dashboard'))->assertOk()->assertSee($payload)->assertDontSee($payload, false);
});

it('treats a simultaneous duplicate insertion as an idempotent sync', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    $inserted = false;
    Event::listen(NotificationSending::class, function ($event) use (&$inserted): void {
        if (! $inserted && $event->notification instanceof TaskDeadlineNotification) {
            $inserted = true;
            app(DatabaseChannel::class)->send($event->notifiable, $event->notification);
        }
    });
    expect(app(SyncTaskDeadlineNotifications::class)->forUser($task->user))->toBe(0);
    expect($task->user->notifications()->count())->toBe(1);
});
