<?php

use App\Livewire\ActiveUsers;
use App\Models\User;
use App\Services\ActiveWorkspaceUsers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function activeSession(?int $user, int $time, string $id): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user, 'last_activity' => $time, 'payload' => 'private-session-payload', 'ip_address' => '192.0.2.1', 'user_agent' => 'private-browser-info']);
}

it('counts recent accounts once excluding guests stale future and deleted users', function () {
    config(['session.driver' => 'database']);
    $viewer = User::factory()->create();
    $active = User::factory()->create(['name' => 'Dara Mahasiswa']);
    $inactive = User::factory()->create();
    $now = now()->timestamp;
    activeSession($active->id, $now - 20, 'first');
    activeSession($active->id, $now - 10, 'second');
    activeSession($inactive->id, $now - 301, 'old');
    activeSession($inactive->id, $now + 10, 'future');
    activeSession(null, $now, 'guest');
    activeSession(999999, $now, 'orphan');
    $presence = app(ActiveWorkspaceUsers::class)->forViewer($viewer);
    expect($presence['count'])->toBe(2)->and($presence['users']->pluck('id')->all())->toBe([$viewer->id, $active->id]);
    expect($presence['users']->last()['name'])->toBe('Dara');
});

it('expires old activity and removes sessions that have ended', function () {
    config(['session.driver' => 'database']);
    $viewer = User::factory()->create();
    $active = User::factory()->create();
    activeSession($active->id, now()->timestamp - 300, 'boundary');
    expect(app(ActiveWorkspaceUsers::class)->forViewer($viewer)['count'])->toBe(2);
    $this->travel(1)->seconds();
    expect(app(ActiveWorkspaceUsers::class)->forViewer($viewer)['count'])->toBe(1);
    DB::table('sessions')->where('id', 'boundary')->update(['last_activity' => now()->timestamp]);
    expect(app(ActiveWorkspaceUsers::class)->forViewer($viewer)['count'])->toBe(2);
    DB::table('sessions')->where('id', 'boundary')->delete();
    expect(app(ActiveWorkspaceUsers::class)->forViewer($viewer)['count'])->toBe(1);
});

it('bounds the displayed list and database query count', function () {
    config(['session.driver' => 'database']);
    $viewer = User::factory()->create();
    foreach (User::factory()->count(12)->create() as $i => $user) {
        activeSession($user->id, now()->timestamp, 'session-'.$i);
    }
    DB::enableQueryLog();
    $presence = app(ActiveWorkspaceUsers::class)->forViewer($viewer);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect($presence['count'])->toBe(13)->and($presence['users'])->toHaveCount(8)->and($presence['remaining'])->toBe(5);
    expect(count($queries))->toBeLessThanOrEqual(4);
});

it('renders escaped first names without exposing session or account details', function () {
    $viewer = User::factory()->create();
    $active = User::factory()->create(['name' => '<script>alert(1)</script> Rahasia', 'email' => 'hidden-presence@example.test']);
    config(['session.driver' => 'database']);
    activeSession($active->id, now()->timestamp, 'private-id');
    Livewire::actingAs($viewer)->test(ActiveUsers::class)->assertSee('Pengguna aktif')->assertSee('5 menit')->assertSee('wire:poll.visible.60s', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('Rahasia')->assertDontSee('hidden-presence@example.test')->assertDontSee('private-session-payload')->assertDontSee('192.0.2.1')->assertDontSee('private-browser-info');
});

it('requires authentication for component updates', function () {
    Livewire::test(ActiveUsers::class)->assertUnauthorized();
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('shows an honest unavailable state for unsupported session storage', function () {
    config(['session.driver' => 'array']);
    Livewire::actingAs(User::factory()->create())->test(ActiveUsers::class)->assertSee('Informasi pengguna aktif belum tersedia.');
    expect(app(ActiveWorkspaceUsers::class)->forViewer(auth()->user())['count'])->toBeNull();
});
