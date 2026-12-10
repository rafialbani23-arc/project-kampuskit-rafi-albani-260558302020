<?php

use App\Livewire\Campus\Opportunities;
use App\Models\Opportunity;
use App\Models\OpportunityMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('publishes filters and tracks opportunities without cross user writes', function () {
    $u = User::factory()->create();
    $c = Livewire::actingAs(catalogAdministrator($u))->test(Opportunities::class)->set('form.title', 'Magang Laravel')->set('form.organization', 'Contoh')->set('form.description', 'Informasi')->call('save')->assertHasNoErrors();
    $r = Opportunity::sole();
    $c->call('mark', $r->id, 'applied')->call('mark', $r->id, 'accepted');
    expect(OpportunityMark::count())->toBe(1);
    $c->set('q', 'tidak cocok')->assertDontSee('Magang Laravel')->set('q', 'Laravel')->call('detail', $r->id)->assertSee('Informasi');
    Livewire::actingAs(User::factory()->create())->test(Opportunities::class)->call('edit', $r->id)->assertStatus(403);
});
it('rejects unsafe source links and invalid states and escapes public content', function () {
    $u = User::factory()->create();
    $c = Livewire::actingAs(catalogAdministrator($u))->test(Opportunities::class)->set('form.title', '<script>x</script>')->set('form.organization', 'x')->set('form.description', 'x')->set('form.url', 'javascript:alert(1)')->call('save')->assertHasErrors('form.url');
    $c->set('form.url', 'https://example.org/info')->call('save')->assertHasNoErrors()->assertDontSeeHtml('<script>x</script>');
    $c->call('mark', Opportunity::sole()->id, 'admin')->assertStatus(422);
});
