<?php

use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function moderationListing(User $owner, string $title): MarketListing
{
    return MarketListing::forceCreate(['user_id' => $owner->id, 'title' => $title, 'description' => 'Description', 'category' => 'books', 'price' => 100, 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'private@example.test']);
}

it('renders labelled responsive filters with automatic submission and a manual fallback', function () {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->get('/admin/moderation')
        ->assertOk()->assertSee('moderation-filters', false)->assertSee('for="moderation-type"', false)
        ->assertSee('for="moderation-state"', false)->assertSee('for="moderation-sort"', false)
        ->assertSee('$el.form.requestSubmit()', false)->assertSee('Tampilkan')->assertSee('Reset filter')
        ->assertSee('0 konten ditemukan')->assertSee('Belum ada catatan publik.');
});

it('returns the chosen content type without disclosing private notes or seller contacts', function () {
    $owner = User::factory()->create();
    Note::factory()->for($owner)->create(['title' => 'Visible lecture', 'visibility' => 'public']);
    Note::factory()->for($owner)->create(['title' => 'Private lecture', 'visibility' => 'private']);
    moderationListing($owner, 'Buku kuliah');
    $topic = ForumTopic::forceCreate(['user_id' => $owner->id, 'title' => 'Topik kampus', 'category' => 'course', 'body' => 'Pembahasan']);
    ForumReply::forceCreate(['user_id' => $owner->id, 'forum_topic_id' => $topic->id, 'body' => 'Balasan kampus']);
    $this->actingAs(catalogAdministrator(User::factory()->create()));
    foreach (['notes' => 'Visible lecture', 'marketplace' => 'Buku kuliah', 'topics' => 'Topik kampus', 'replies' => 'Balasan kampus'] as $type => $title) {
        $this->get('/admin/moderation?type='.$type)->assertOk()->assertSee($title)->assertSee('1 konten ditemukan')->assertDontSee('Private lecture')->assertDontSee('private@example.test');
    }
});

it('combines title searching with visible and hidden filters and escapes user content', function () {
    $owner = User::factory()->create();
    $visible = Note::factory()->for($owner)->create(['title' => 'Laravel <script>alert(1)</script>', 'visibility' => 'public']);
    $hidden = Note::factory()->for($owner)->create(['title' => 'Laravel hidden', 'visibility' => 'public']);
    $hidden->forceFill(['moderated_at' => now()])->save();
    $this->actingAs(catalogAdministrator(User::factory()->create()))->get('/admin/moderation?q=Laravel')
        ->assertOk()->assertSee($visible->title)->assertDontSee($visible->title, false)->assertDontSee($hidden->title);
    $this->get('/admin/moderation?q=Laravel&state=hidden')->assertOk()->assertSee($hidden->title)->assertDontSee($visible->title)->assertSee('Pulihkan konten');
    $this->get('/admin/moderation?q=nomatches')->assertOk()->assertSee('Tidak ada konten yang cocok.')->assertSee('0 konten ditemukan');
});

it('sorts and paginates deterministically while keeping the selected filters', function () {
    $owner = User::factory()->create();
    $first = moderationListing($owner, 'Buku pertama');
    for ($i = 0; $i < 20; $i++) {
        $last = moderationListing($owner, 'Buku '.$i);
    }
    $this->actingAs(catalogAdministrator(User::factory()->create()))->get('/admin/moderation?type=marketplace&q=Buku&state=visible&sort=oldest')
        ->assertOk()->assertSeeInOrder([$first->title, 'Buku 0'])->assertDontSee($last->title.'<', false)
        ->assertViewHas('rows', fn ($rows) => $rows->first()->id === $first->id && $rows->total() === 21 && str_contains($rows->nextPageUrl(), 'sort=oldest') && str_contains($rows->nextPageUrl(), 'type=marketplace') && str_contains($rows->nextPageUrl(), 'q=Buku'));
    $this->get('/admin/moderation?type=marketplace&sort=newest')->assertOk()->assertViewHas('rows', fn ($rows) => $rows->first()->id === $last->id);
    $this->get('/admin/moderation?type=marketplace&q=Buku&sort=oldest&page=2')->assertOk()->assertSee($last->title);
});

it('can browse real content before moderation migrations and explains unavailable hidden results', function () {
    Schema::table('market_listings', fn ($table) => $table->dropIndex('market_listings_moderated_at_index'));
    Schema::table('market_listings', fn ($table) => $table->dropColumn('moderated_at'));
    app()->forgetScopedInstances();
    $item = moderationListing(User::factory()->create(), 'Existing marketplace item');
    $this->actingAs(catalogAdministrator(User::factory()->create()))->get('/admin/moderation?type=marketplace')->assertOk()->assertSee($item->title)->assertSee('Konten tetap bisa dilihat dan dicari.')->assertDontSee('Alasan moderasi');
    $this->get('/admin/moderation?type=marketplace&state=hidden')->assertOk()->assertSee('Penyembunyian konten belum aktif.')->assertDontSee($item->title);
    $this->delete(route('admin.moderation.destroy', ['marketplace', $item->id]), ['reason' => 'Test reason'])->assertStatus(503);
    expect($item->fresh()->title)->toBe('Existing marketplace item');
});

it('validates allowlisted filters and keeps moderation restricted to administrators', function () {
    $this->get('/admin/moderation')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/moderation?type=marketplace')->assertForbidden();
    $this->actingAs(catalogAdministrator(User::factory()->create()));
    foreach (['sort' => 'title desc', 'type' => 'users', 'state' => 'all', 'q' => str_repeat('x', 121)] as $key => $value) {
        $this->getJson('/admin/moderation?'.http_build_query([$key => $value]))->assertUnprocessable()->assertJsonValidationErrors($key);
    }
});
