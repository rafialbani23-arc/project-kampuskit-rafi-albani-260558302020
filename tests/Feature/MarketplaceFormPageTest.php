<?php

use App\Livewire\Campus\MarketplaceForm;
use App\Models\MarketListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps the selling form on a separate authenticated page', function () {
    $this->get(route('campus.marketplace.create'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create());
    $this->get(route('campus.marketplace'))->assertOk()->assertDontSee('id="marketplace-editor"', false)->assertSee(route('campus.marketplace.create'), false);
    $this->get(route('campus.marketplace.create'))->assertOk()->assertSeeLivewire(MarketplaceForm::class)->assertSee('id="marketplace-editor"', false);
});

it('saves through existing validation and returns to the catalog', function () {
    $u = User::factory()->create();
    Livewire::actingAs($u)->test(MarketplaceForm::class)->set('form', ['title' => 'Buku kuliah', 'description' => 'Kondisi baik', 'category' => 'books', 'price' => 25000, 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'seller@example.test', 'allow_contact' => false])->call('save')->assertHasNoErrors()->assertRedirect(route('campus.marketplace'));
    $listing = MarketListing::sole();
    expect($listing->user_id)->toBe($u->id);
    $this->get(route('campus.marketplace.edit', $listing))->assertOk()->assertSeeLivewire(MarketplaceForm::class);
    Livewire::test(MarketplaceForm::class, ['listingId' => $listing->id])->assertSet('form.title', 'Buku kuliah')->set('form.title', 'Buku revisi')->call('save')->assertRedirect(route('campus.marketplace'));
    expect($listing->fresh()->title)->toBe('Buku revisi');
    $this->actingAs(User::factory()->create())->get(route('campus.marketplace.edit', $listing))->assertNotFound();
    Livewire::test(MarketplaceForm::class, ['listingId' => $listing->id])->assertNotFound();
});
