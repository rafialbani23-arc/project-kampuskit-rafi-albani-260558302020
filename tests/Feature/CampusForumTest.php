<?php

use App\Livewire\Campus\Forum;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);
it('supports topic reply CRUD and escapes all community content', function () {
    $u = User::factory()->create();
    $c = Livewire::actingAs($u)->test(Forum::class)->set('form.title', 'Topik')->set('form.body', '<script>alert(1)</script>')->call('save')->assertHasNoErrors();
    $t = ForumTopic::sole();
    $c->call('open', $t->id)->assertDontSeeHtml('<script>alert(1)</script>')->set('reply', 'Jawaban')->call('saveReply')->assertHasNoErrors();
    $r = ForumReply::sole();
    $c->call('editReply', $r->id)->set('reply', 'Perbaikan')->call('saveReply')->assertSee('Perbaikan')->call('deleteReply', $r->id);
    expect(ForumReply::count())->toBe(0);
});
it('denies foreign reply changes and rate limits repeated posting', function () {
    $this->freezeTime();
    $u = User::factory()->create();
    $c = Livewire::actingAs($u)->test(Forum::class)->set('form.title', 't')->set('form.body', 'b')->call('save');
    $t = ForumTopic::sole();
    $c->call('open', $t->id)->set('reply', 'x')->call('saveReply');
    $r = ForumReply::sole();
    Livewire::actingAs(User::factory()->create())->test(Forum::class)->call('open', $t->id)->call('deleteReply', $r->id)->assertStatus(404);
    $c = Livewire::actingAs($u)->test(Forum::class)->call('open', $t->id);
    for ($i = 0; $i < 12; $i++) {
        $c->set('reply', 'x')->call('saveReply');
    }$c->assertHasErrors('reply');
    expect(ForumReply::count())->toBeLessThanOrEqual(10);
    $this->travelBack();
});
