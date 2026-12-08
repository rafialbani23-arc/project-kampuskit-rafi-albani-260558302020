<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function workspaceMenuIndex($response): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $node = (new DOMXPath($dom))->query('//*[@data-menu-items]')->item(0);

    return json_decode($node->getAttribute('data-menu-items'), true, 512, JSON_THROW_ON_ERROR);
}

it('renders an accessible menu combobox with clickable results and an Enter submit action', function () {
    $response = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
        ->assertSee('placeholder="Cari menu…"', false)->assertSee('role="combobox"', false)
        ->assertSee('role="listbox"', false)->assertSee('handleMenuSearchKey($event)', false)
        ->assertSee('@submit.prevent="showSearchResults()"', false)->assertSee('Buka hasil pencarian terpilih')
        ->assertSee('Coba kata lain')->assertDontSee('Cari di workspace');
    $items = workspaceMenuIndex($response);
    expect(collect($items)->firstWhere('label', 'Kontak darurat')['href'])->toBe(route('campus.hotline'));
    expect(collect($items)->firstWhere('label', 'Tugas')['href'])->toBe(route('tasks.index'));
    expect(collect($items)->firstWhere('label', 'Simulator Target IPK')['href'])->toBe(route('academic.simulator'));
});

it('never supplies administrative menu destinations or other users records to students', function () {
    $other = User::factory()->create(['name' => 'SECRET PERSON', 'email' => 'secret@example.test']);
    $other->notes()->create(['title' => 'SECRET NOTE CONTENT', 'content' => 'PRIVATE', 'visibility' => 'private']);
    $response = $this->actingAs(User::factory()->create())->get('/settings')->assertOk();
    $items = workspaceMenuIndex($response);
    foreach ($items as $item) {
        expect(parse_url($item['href'], PHP_URL_PATH))->not->toStartWith('/admin');
    }
    $response->assertDontSee('SECRET PERSON')->assertDontSee('secret@example.test')->assertDontSee('SECRET NOTE CONTENT');
    $this->get('/admin')->assertForbidden();
});

it('uses the same menu index for Blade and Livewire layouts without hiding sidebar links during search', function () {
    $user = User::factory()->create();
    $first = workspaceMenuIndex($this->actingAs($user)->get('/tasks')->assertOk());
    $second = workspaceMenuIndex($this->get('/account/security')->assertOk());
    expect($first)->toBe($second);
    $this->get('/dashboard')->assertDontSee('x-show="matches(', false)->assertDontSee('x-show="hasMatches(', false);
});

it('makes both administrative and personal destinations searchable for administrators', function () {
    $admin = catalogAdministrator(User::factory()->create());
    $items = workspaceMenuIndex($this->actingAs($admin)->get('/admin')->assertOk());
    $urls = array_column($items, 'href');
    expect($urls)->toContain(route('admin.students.index'), route('admin.assignments.index'), route('admin.dashboard'), route('tasks.index'));
    expect(count($urls))->toBe(count(array_unique($urls)));
});

it('excludes campus modules whose migrations are unavailable rather than linking to placeholders', function () {
    Schema::drop('opportunity_marks');
    Schema::drop('opportunities');
    $items = workspaceMenuIndex($this->actingAs(User::factory()->create())->get('/dashboard')->assertOk());
    expect(array_column($items, 'href'))->not->toContain(route('campus.opportunities'));
});
