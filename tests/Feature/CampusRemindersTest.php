<?php

use App\Livewire\Campus\Reminders;
use App\Models\CampusPreference;
use App\Models\User;
use App\Services\SyncCampusReminders;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('creates one Jakarta class reminder and ignores finished classes and disabled users', function () {
    $u = User::factory()->create();
    $this->travelTo(Carbon::parse('2026-11-02 08:50', 'Asia/Jakarta'));
    $u->schedules()->create(['course_name' => 'Aljabar', 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00']);
    $s = app(SyncCampusReminders::class);
    expect($s->forUser($u))->toBe(0);
    Livewire::actingAs($u)->test(Reminders::class)->set('form.schedule_notifications', true)->call('save')->assertHasNoErrors();
    expect($s->forUser($u))->toBe(1);
    expect($s->forUser($u))->toBe(0);
    expect($u->notifications()->count())->toBe(1);
    $this->travelTo(Carbon::parse('2026-11-02 09:01', 'Asia/Jakarta'));
    expect($s->forUser($u))->toBe(0);
    $this->travelBack();
});
it('validates lead time scopes preferences and exposes only in app notifications', function () {
    $u = User::factory()->create();
    Livewire::actingAs($u)->test(Reminders::class)->set('form.minutes_before', 999)->call('save')->assertHasErrors('form.minutes_before');
    expect(CampusPreference::count())->toBe(0);
    $this->get('/reminders')->assertOk();
    $this->artisan('kampuskit:sync-campus-reminders')->assertSuccessful();
});

it('checks reminder duplicates once per chunk rather than once per schedule', function () {
    $user = User::factory()->create();
    CampusPreference::forceCreate(['user_id' => $user->id, 'schedule_notifications' => true, 'minutes_before' => 15]);
    $this->travelTo(Carbon::parse('2026-12-07 08:50', 'Asia/Jakarta'));
    foreach (range(1, 5) as $number) {
        $user->schedules()->create(['course_name' => 'Kelas '.$number, 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00']);
    }
    $service = app(SyncCampusReminders::class);
    expect($service->forUser($user))->toBe(5);
    DB::enableQueryLog();
    try {
        expect($service->forUser($user))->toBe(0);
        $reads = collect(DB::getQueryLog())->filter(fn ($query) => str_starts_with(strtolower($query['query']), 'select') && str_contains($query['query'], '"notifications"'));
        expect($reads)->toHaveCount(1);
    } finally {
        DB::disableQueryLog();
        $this->travelBack();
    }
    expect($user->notifications()->count())->toBe(5);
});
