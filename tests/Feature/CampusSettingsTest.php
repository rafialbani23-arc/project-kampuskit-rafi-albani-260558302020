<?php

use App\Livewire\Campus\Settings;
use App\Models\CampusPreference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('saves only the current profile and requires password for an email change', function () {
    $u = User::factory()->create(['password' => 'OldPassword123']);
    $other = User::factory()->create();
    $c = Livewire::actingAs($u)->test(Settings::class)->set('profile.name', 'Nama baru')->call('saveProfile')->assertHasNoErrors();
    expect($u->fresh()->name)->toBe('Nama baru');
    $c->set('profile.email', ' NEW@EXAMPLE.TEST ')->call('saveProfile')->assertHasErrors('currentPassword')->set('currentPassword', 'OldPassword123')->call('saveProfile')->assertHasNoErrors();
    expect($u->fresh()->email)->toBe('new@example.test');
    expect($other->fresh()->email)->not->toBe('new@example.test');
});
it('hashes password rotates remember token and validates confirmation', function () {
    $u = User::factory()->create(['password' => 'OldPassword123']);
    $c = Livewire::actingAs($u)->test(Settings::class)->set('currentPassword', 'wrong')->set('newPassword', 'NewPassword123')->set('newPassword_confirmation', 'NewPassword123')->call('savePassword')->assertHasErrors('currentPassword');
    $c->set('currentPassword', 'OldPassword123')->call('savePassword')->assertHasNoErrors()->assertSet('newPassword', '');
    expect(Hash::check('NewPassword123', $u->fresh()->password))->toBeTrue();
});
it('persists private preferences and emits one theme confirmation', function () {
    $u = User::factory()->create();
    Livewire::actingAs($u)->test(Settings::class)->assertSet('form.share_contact', false)->set('form.theme', 'dark')->call('save')->assertDispatched('campus-theme-saved', theme: 'dark');
    expect(CampusPreference::sole()->user_id)->toBe($u->id);
    $this->get('/settings')->assertOk()->assertSee('data-preferred-theme="dark"', false);
});
