<?php

use App\Livewire\Campus\Hotline;
use App\Models\EmergencyContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('protects private contacts and never supplies fabricated official numbers', function () {
    $u = catalogAdministrator(User::factory()->create());
    $c = Livewire::actingAs($u)->test(Hotline::class)->assertSee('Kontak baru hanya ditambahkan admin')->set('form.name', 'Nomor keluarga rahasia')->set('form.phone', '0800000000')->call('save')->assertHasNoErrors();
    $r = EmergencyContact::sole();
    expect($r->visibility)->toBe('private');
    Livewire::actingAs(User::factory()->create())->test(Hotline::class)->set('tab', 'public')->assertDontSee('Nomor keluarga rahasia')->call('edit', $r->id)->assertStatus(404);
});
it('renders a safe telephone link and rejects script injection in numbers', function () {
    $u = catalogAdministrator(User::factory()->create());
    $c = Livewire::actingAs($u)->test(Hotline::class)->set('form.name', 'Layanan contoh')->set('form.phone', 'javascript:alert(1)')->call('save')->assertHasErrors('form.phone');
    $c->set('form.phone', '0800000000')->set('form.visibility', 'private')->call('save')->assertSee('tel:0800000000', false);
    $this->get('/hotline')->assertOk();
    $c->set('form.name', 'Kontak internal contoh')->set('form.phone', '12 3')->call('save')->assertHasNoErrors()->assertSee('tel:123', false);
    $c->set('form.name', 'Tidak valid')->set('form.phone', '0----')->call('save')->assertHasErrors('form.phone');
});
