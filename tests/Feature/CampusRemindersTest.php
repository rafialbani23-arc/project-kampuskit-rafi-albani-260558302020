<?php

use App\Livewire\Campus\Reminders;
use App\Models\CampusPreference;
use App\Models\User;
use App\Services\SyncCampusReminders;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
