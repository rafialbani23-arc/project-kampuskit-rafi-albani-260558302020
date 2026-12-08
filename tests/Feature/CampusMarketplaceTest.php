<?php

use App\Livewire\Campus\Marketplace;
use App\Models\CampusPreference;
use App\Models\MarketListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);
function marketForm(): array
{
    return ['title' => 'Buku', 'description' => 'Baik', 'category' => 'books', 'price' => 50000, 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'seller@example.test', 'allow_contact' => true];
}
it('creates an owned listing with a private validated image and protected delivery', function () {
    Storage::fake('local');
    $u = User::factory()->create();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jmb0AAAAASUVORK5CYII=');
    Livewire::actingAs($u)->test(Marketplace::class)->set('form', marketForm())->set('photo', UploadedFile::fake()->createWithContent('book.png', $png))->call('save')->assertHasNoErrors();
    $r = MarketListing::sole();
    Storage::disk('local')->assertExists($r->image_path);
    $this->get(route('campus.market-image', $r))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    Livewire::test(Marketplace::class)->call('sold', $r->id);
    expect($r->fresh()->status)->toBe('sold');
    Livewire::test(Marketplace::class)->call('delete', $r->id);
    Storage::disk('local')->assertMissing($r->image_path);
});
it('hides contacts by default and prevents cross user writes', function () {
    $owner = User::factory()->create();
    Livewire::actingAs($owner)->test(Marketplace::class)->set('form', marketForm())->call('save');
    $r = MarketListing::sole();
    $other = User::factory()->create();
    Livewire::actingAs($other)->test(Marketplace::class)->assertDontSee('seller@example.test')->call('revealContact', $r->id)->assertStatus(403);
    CampusPreference::forceCreate(['user_id' => $owner->id, 'share_contact' => true]);
    Livewire::test(Marketplace::class)->call('revealContact', $r->id)->assertSee('seller@example.test');
    Livewire::test(Marketplace::class)->call('delete', $r->id)->assertStatus(404);
});
it('rejects executable image content and invalid prices', function () {
    Storage::fake('local');
    Livewire::actingAs(User::factory()->create())->test(Marketplace::class)->set('form', marketForm())->set('photo', UploadedFile::fake()->createWithContent('evil.svg', '<svg onload="alert(1)"></svg>'))->call('save')->assertHasErrors('photo');
    expect(MarketListing::count())->toBe(0);
});

it('accepts and filters prices above the former one hundred million cap', function () {
    $u = User::factory()->create();
    $form = array_replace(marketForm(), ['title' => 'Barang bernilai tinggi', 'price' => 2500000000]);
    Livewire::actingAs($u)->test(Marketplace::class)->set('form', $form)->call('save')->assertHasNoErrors();
    $listing = MarketListing::sole();
    expect($listing->price)->toBe(2500000000);
    Livewire::test(Marketplace::class)->call('edit', $listing->id)->set('form.price', 5000000000)->call('save')->assertHasNoErrors();
    expect($listing->fresh()->price)->toBe(5000000000);
    Livewire::test(Marketplace::class)->set('maxPrice', '6000000000')->assertHasNoErrors()->assertSee('Barang bernilai tinggi');
    Livewire::test(Marketplace::class)->set('maxPrice', '4000000000')->assertHasNoErrors()->assertDontSee('Barang bernilai tinggi');
    Livewire::test(Marketplace::class)->set('form', array_replace($form, ['price' => -1]))->call('save')->assertHasErrors(['form.price']);
    Livewire::test(Marketplace::class)->set('form', array_replace($form, ['price' => '12.5']))->call('save')->assertHasErrors(['form.price']);
});
