<?php

use App\Livewire\Campus\Budget;
use App\Livewire\Campus\Events;
use App\Livewire\Campus\Forum;
use App\Livewire\Campus\Hotline;
use App\Livewire\Campus\Marketplace;
use App\Livewire\Campus\Opportunities;
use App\Livewire\Campus\Reminders;
use App\Livewire\Campus\Settings;
use App\Models\BudgetTransaction;
use App\Models\CampusEvent;
use App\Models\CampusPreference;
use App\Models\EventMark;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\MonthlyBudget;
use App\Models\Opportunity;
use App\Models\OpportunityMark;
use App\Models\User;
use App\Services\SyncCampusReminders;
use App\Support\Campus\Modules;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('requires authentication for each new module', function ($module) {
    $this->get(Modules::ALL[$module][1])->assertRedirect('/login');
})->with(['budget', 'reminders', 'opportunities', 'events', 'marketplace', 'forum', 'hotline', 'settings']);
it('renders every implemented workspace and keeps its component protected', function ($component, $module) {
    $u = User::factory()->create();
    if (getenv('KAMPUSKIT_CAMPUS_FIXTURES')) {
        Vite::useHotFile('/tmp/kampuskit-no-campus-hot');
    }
    $response = $this->actingAs($u)->get(Modules::ALL[$module][1])->assertOk()->assertSeeLivewire($component);
    if (getenv('KAMPUSKIT_CAMPUS_FIXTURES')) {
        file_put_contents('/tmp/kampuskit-sidebar-'.$module.'.html', str_replace('http://localhost:8000/', 'file://'.public_path().'/', $response->getContent()));
    }
    auth()->logout();
    Livewire::test($component)->assertStatus(401);
})->with([[Budget::class, 'budget'], [Reminders::class, 'reminders'], [Opportunities::class, 'opportunities'], [Events::class, 'events'], [Marketplace::class, 'marketplace'], [Forum::class, 'forum'], [Hotline::class, 'hotline'], [Settings::class, 'settings']]);
it('handles unapplied new schema gracefully without touching existing records', function () {
    $u = User::factory()->create();
    Schema::drop('budget_transactions');
    request()->attributes->remove('campus.schema.tables');
    $this->actingAs($u)->get('/budget')->assertStatus(503)->assertSee('belum diterapkan');
    $this->get('/dashboard')->assertOk()->assertSee('Menunggu migration');
    expect(User::find($u->id))->not->toBeNull();
});
it('computes monthly budget totals separately from the category display filter', function () {
    $u = User::factory()->create();
    $c = Livewire::actingAs($u)->test(Budget::class);
    $month = now('Asia/Jakarta')->format('Y-m');
    foreach ([['income', 'pemasukan', 100000], ['expense', 'makan', 20000], ['expense', 'kos', 30000]] as [$type,$cat,$amount]) {
        BudgetTransaction::forceCreate(['user_id' => $u->id, 'title' => 'Row', 'type' => $type, 'category' => $cat, 'amount' => $amount, 'occurred_on' => $month.'-01']);
    }
    $c->set('category', 'makan')->assertViewHas('totals', fn ($t) => (int) $t->income === 100000 && (int) $t->expense === 50000)->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
    $c->set('month', 'invalid')->assertHasErrors('month');
});
it('paginates public catalogs without exposing another users saved application', function () {
    $u = User::factory()->create();
    $other = User::factory()->create();
    for ($i = 0; $i < 14; $i++) {
        $r = Opportunity::forceCreate(['user_id' => $other->id, 'title' => 'Catalog '.$i, 'type' => 'scholarship', 'organization' => 'Example', 'description' => 'Text']);
        $m = new OpportunityMark(['status' => 'accepted']);
        $m->user_id = $other->id;
        $m->opportunity_id = $r->id;
        $m->save();
    }
    $c = Livewire::actingAs($u)->test(Opportunities::class)->assertViewHas('rows', fn ($rows) => $rows->total() === 14 && $rows->first()->marks->isEmpty());
    $c->call('nextPage')->assertSet('paginators.page', 2)->set('savedOnly', true)->assertViewHas('rows', fn ($rows) => $rows->total() === 0);
});
it('respects event opt out and excludes past and cancelled events', function () {
    $u = User::factory()->create();
    $this->travelTo(Carbon::parse('2026-11-02 10:00', 'Asia/Jakarta'));
    foreach ([['going', '2026-11-02 09:00'], ['cancelled', '2026-11-02 12:00']] as [$status,$date]) {
        $e = CampusEvent::forceCreate(['user_id' => $u->id, 'title' => 'x', 'type' => 'academic', 'organization' => 'x', 'location' => 'x', 'description' => 'x', 'starts_at' => $date]);
        $m = new EventMark(['status' => $status]);
        $m->user_id = $u->id;
        $m->campus_event_id = $e->id;
        $m->save();
    }
    expect(app(SyncCampusReminders::class)->forUser($u))->toBe(0);
    CampusPreference::forceCreate(['user_id' => $u->id, 'event_notifications' => false]);
    expect(app(SyncCampusReminders::class)->forUser($u))->toBe(0);
    $this->travelBack();
});
it('uses database foreign keys and unique membership constraints', function () {
    expect((int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys)->toBe(1);
    $u = User::factory()->create();
    $t = ForumTopic::forceCreate(['user_id' => $u->id, 'title' => 't', 'body' => 'b', 'category' => 'course']);
    $r = ForumReply::forceCreate(['user_id' => $u->id, 'forum_topic_id' => $t->id, 'body' => 'r']);
    $t->delete();
    expect($r->fresh())->toBeNull();
    MonthlyBudget::forceCreate(['user_id' => $u->id, 'month' => '2026-11', 'amount' => 100]);
    expect(fn () => MonthlyBudget::forceCreate(['user_id' => $u->id, 'month' => '2026-11', 'amount' => 200]))->toThrow(UniqueConstraintViolationException::class);
});
it('does not allow locked record identifiers to be changed by the browser', function () {
    $c = Livewire::actingAs(User::factory()->create())->test(Hotline::class);
    expect(fn () => $c->set('editing', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});
it('keeps consent withdrawals effective on subsequent contact renders', function () {
    $u = User::factory()->create();
    $other = User::factory()->create();
    $r = MarketListing::forceCreate(['user_id' => $u->id, 'title' => 'x', 'description' => 'x', 'category' => 'books', 'price' => 1, 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'private@example.test', 'allow_contact' => true]);
    $p = CampusPreference::forceCreate(['user_id' => $u->id, 'share_contact' => true]);
    $c = Livewire::actingAs($other)->test(Marketplace::class)->call('revealContact', $r->id)->assertSee('private@example.test');
    $p->update(['share_contact' => false]);
    $c->call('$refresh')->assertDontSee('private@example.test');
});
it('keeps password unchanged after a bad confirmation', function () {
    $u = User::factory()->create(['password' => 'OldPassword123']);
    $old = $u->password;
    Livewire::actingAs($u)->test(Settings::class)->set('currentPassword', 'OldPassword123')->set('newPassword', 'NewPassword123')->set('newPassword_confirmation', 'different')->call('savePassword')->assertHasErrors('newPassword');
    expect($u->fresh()->password)->toBe($old);
});

it('keeps changed email compatible with the existing normalized login flow', function () {
    $u = User::factory()->create(['password' => 'OldPassword123']);
    Livewire::actingAs($u)->test(Settings::class)->set('profile.email', ' NEW@EXAMPLE.TEST ')->set('currentPassword', 'OldPassword123')->call('saveProfile')->assertHasNoErrors();
    expect($u->fresh()->email)->toBe('new@example.test');
    auth()->logout();
    $this->post('/login', ['email' => 'NEW@EXAMPLE.TEST', 'password' => 'OldPassword123'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($u);
});
