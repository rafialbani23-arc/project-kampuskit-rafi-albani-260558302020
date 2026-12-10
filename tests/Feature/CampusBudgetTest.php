<?php

use App\Livewire\Campus\Budget;
use App\Models\BudgetTransaction;
use App\Models\MonthlyBudget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('creates edits deletes owned budget transactions and totals integer money', function () {
    $u = User::factory()->create();
    $c = Livewire::actingAs($u)->test(Budget::class)->set('form.title', 'Makan')->set('form.amount', 25000)->call('save')->assertHasNoErrors()->assertSee('25.000');
    $r = BudgetTransaction::sole();
    expect($r->user_id)->toBe($u->id);
    $c->call('edit', $r->id)->set('form.amount', 30000)->call('save')->assertHasNoErrors();
    expect($r->fresh()->amount)->toBe(30000);
    $c->call('delete', $r->id);
    expect(BudgetTransaction::count())->toBe(0);
});
it('validates money and isolates all budget actions', function () {
    $u = User::factory()->create();
    $r = BudgetTransaction::forceCreate(['user_id' => $u->id, 'title' => 'Private', 'type' => 'income', 'category' => 'pemasukan', 'amount' => 100, 'occurred_on' => now()->toDateString()]);
    Livewire::actingAs(User::factory()->create())->test(Budget::class)->assertDontSee('Private')->call('edit', $r->id)->assertStatus(404);
    Livewire::test(Budget::class)->set('form.title', 'x')->set('form.amount', 1.5)->call('save')->assertHasErrors('form.amount');
});
it('stores one budget per user and month and protects guest routes', function () {
    $this->get('/budget')->assertRedirect('/login');
    $u = User::factory()->create();
    Livewire::actingAs($u)->test(Budget::class)->set('limit', 500000)->call('saveLimit')->set('limit', 600000)->call('saveLimit')->assertHasNoErrors();
    expect(MonthlyBudget::count())->toBe(1);
    expect((int) MonthlyBudget::sole()->amount)->toBe(600000);
    $this->get('/budget')->assertOk();
});
