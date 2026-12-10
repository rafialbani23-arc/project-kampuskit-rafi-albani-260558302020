<?php

use App\Livewire\Campus\Events;
use App\Models\CampusEvent;
use App\Models\EventMark;
use App\Models\User;
use App\Services\SyncCampusReminders;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('creates event with Jakarta time and notifies saved attendees only once', function () {
    $this->travelTo(Carbon::parse('2026-11-02 08:00', 'Asia/Jakarta'));
    $u = User::factory()->create();
    $c = Livewire::actingAs(catalogAdministrator($u))->test(Events::class)->set('form.title', 'Lomba')->set('form.organization', 'Kampus')->set('form.location', 'Aula')->set('form.description', 'Detail')->set('form.starts_at', '2026-11-02T12:00')->call('save')->assertHasNoErrors();
    $e = CampusEvent::sole();
    expect($e->starts_at->format('H:i'))->toBe('05:00');
    $c->call('mark', $e->id, 'going');
    $sync = app(SyncCampusReminders::class);
    expect($sync->forUser($u))->toBe(1);
    expect($sync->forUser($u))->toBe(0);
    expect(EventMark::count())->toBe(1);
    $this->travelBack();
});
it('prevents cross user editing event records', function () {
    $u = User::factory()->create();
    $e = CampusEvent::forceCreate(['user_id' => $u->id, 'title' => 'x', 'type' => 'academic', 'organization' => 'x', 'location' => 'x', 'description' => 'x', 'starts_at' => '2026-12-02 09:00']);
    Livewire::actingAs(User::factory()->create())->test(Events::class)->call('delete', $e->id)->assertStatus(403);
    expect($e->fresh())->not->toBeNull();
});
