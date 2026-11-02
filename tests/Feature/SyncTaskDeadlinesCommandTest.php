<?php

use App\Models\Task;
use App\Models\User;
use App\Services\SyncTaskDeadlineNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-30 23:00:00', 'UTC'));
});

function deadlineScheduledEvent(): Event
{
    $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command ?? '', 'kampuskit:sync-deadlines'));
    expect($events)->toHaveCount(1);

    return $events->sole();
}

it('successfully syncs all users in Jakarta time without changing task or user records', function () {
    $one = User::factory()->create();
    $two = User::factory()->create();
    foreach ([[$one, '2026-10-30'], [$one, '2026-10-31'], [$two, '2026-11-01']] as [$user, $deadline]) {
        Task::factory()->for($user)->create(['deadline' => $deadline]);
    }
    Task::factory()->for($one)->create(['deadline' => '2026-10-30', 'status' => 'done']);
    Task::factory()->for($two)->create(['deadline' => '2026-11-02']);
    Task::factory()->for($two)->create(['deadline' => null]);
    $tasksBefore = DB::table('tasks')->orderBy('id')->get()->toJson();
    $usersBefore = DB::table('users')->orderBy('id')->get()->toJson();

    $this->artisan('kampuskit:sync-deadlines')
        ->expectsOutput('Sinkronisasi deadline selesai: 2 pengguna, 3 notifikasi baru, 0 gagal.')
        ->assertSuccessful();

    expect($one->notifications()->count())->toBe(2);
    expect($two->notifications()->count())->toBe(1);
    foreach ([$one, $two] as $user) {
        foreach ($user->notifications()->get() as $notification) {
            expect($notification->data['notification_date'])->toBe('2026-10-31');
            expect($user->tasks()->whereKey($notification->data['task_id'])->exists())->toBeTrue();
        }
    }
    expect(DB::table('tasks')->orderBy('id')->get()->toJson())->toBe($tasksBefore);
    expect(DB::table('users')->orderBy('id')->get()->toJson())->toBe($usersBefore);
    $this->assertDatabaseCount('jobs', 0);
});

it('remains idempotent alongside middleware and preserves read notifications', function () {
    $task = Task::factory()->create(['deadline' => '2026-10-31']);
    $this->actingAs($task->user)->get(route('dashboard'))->assertOk();
    $notification = $task->user->notifications()->sole();
    $notification->markAsRead();
    $before = $notification->fresh()->getAttributes();

    $this->artisan('kampuskit:sync-deadlines')->expectsOutput('Sinkronisasi deadline selesai: 1 pengguna, 0 notifikasi baru, 0 gagal.')->assertSuccessful();
    $this->artisan('kampuskit:sync-deadlines')->assertSuccessful();
    $this->get(route('notifications.index'))->assertOk();

    $this->assertDatabaseCount('notifications', 1);
    expect($notification->fresh()->getAttributes())->toEqual($before);
});

it('succeeds with an empty database and with users without eligible tasks', function () {
    $this->artisan('kampuskit:sync-deadlines')->expectsOutput('Sinkronisasi deadline selesai: 0 pengguna, 0 notifikasi baru, 0 gagal.')->assertSuccessful();
    $user = User::factory()->create();
    Task::factory()->for($user)->create(['status' => 'done', 'deadline' => '2026-10-30']);
    $this->artisan('kampuskit:sync-deadlines')->expectsOutput('Sinkronisasi deadline selesai: 1 pengguna, 0 notifikasi baru, 0 gagal.')->assertSuccessful();
    $this->assertDatabaseCount('notifications', 0);
});

it('processes more than one user batch without skipping or mixing recipients', function () {
    $users = User::factory()->count(103)->create();
    foreach ($users as $user) {
        Task::factory()->for($user)->create(['deadline' => '2026-10-31']);
    }
    $this->artisan('kampuskit:sync-deadlines')->expectsOutput('Sinkronisasi deadline selesai: 103 pengguna, 103 notifikasi baru, 0 gagal.')->assertSuccessful();
    $this->artisan('kampuskit:sync-deadlines')->expectsOutput('Sinkronisasi deadline selesai: 103 pengguna, 0 notifikasi baru, 0 gagal.')->assertSuccessful();
    $this->assertDatabaseCount('notifications', 103);
    foreach ($users as $user) {
        expect($user->notifications()->count())->toBe(1);
        expect($user->tasks()->whereKey($user->notifications()->sole()->data['task_id'])->exists())->toBeTrue();
    }
});

it('reports a per user failure, continues other users, and returns a failed exit code', function () {
    Exceptions::fake([RuntimeException::class]);
    $first = User::factory()->create();
    $second = User::factory()->create();
    Task::factory()->for($second)->create(['deadline' => '2026-10-31']);
    $service = new SyncTaskDeadlineNotifications;
    $this->mock(SyncTaskDeadlineNotifications::class)->shouldReceive('forUser')->twice()->andReturnUsing(function (User $user) use ($first, $service) {
        if ($user->id === $first->id) {
            throw new RuntimeException('Simulated sync failure');
        }

        return $service->forUser($user);
    });

    $this->artisan('kampuskit:sync-deadlines')
        ->expectsOutput('Sinkronisasi pengguna ID '.$first->id.' gagal. Lihat log aplikasi untuk detail.')
        ->expectsOutput('Sinkronisasi deadline selesai: 2 pengguna, 1 notifikasi baru, 1 gagal.')
        ->assertFailed();
    Exceptions::assertReported(RuntimeException::class);
    expect($second->notifications()->count())->toBe(1);
});

it('registers one daily schedule at 06:00 Asia Jakarta with overlapping disabled', function () {
    $event = deadlineScheduledEvent();
    expect($event->expression)->toBe('0 6 * * *');
    expect($event->timezone)->toBe('Asia/Jakarta');
    expect($event->withoutOverlapping)->toBeTrue();
    expect($event->runInBackground)->toBeFalse();

    expect($event->isDue($this->app))->toBeTrue();
    $this->travelTo(CarbonImmutable::parse('2026-10-30 22:59:00', 'UTC'));
    expect($event->isDue($this->app))->toBeFalse();
    $this->travelTo(CarbonImmutable::parse('2026-10-30 23:01:00', 'UTC'));
    expect($event->isDue($this->app))->toBeFalse();
});

it('uses a real scheduler mutex to skip an overlapping run and allows the next run after release', function () {
    $event = deadlineScheduledEvent();
    try {
        expect($event->shouldSkipDueToOverlapping())->toBeFalse();
        expect($event->shouldSkipDueToOverlapping())->toBeTrue();
        $event->mutex->forget($event);
        expect($event->shouldSkipDueToOverlapping())->toBeFalse();
    } finally {
        $event->mutex->forget($event);
    }
});
