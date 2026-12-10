<?php

use App\Models\ForumTopic;
use App\Models\User;
use App\Support\Campus\EditPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function campusEditableFixture(string $module, User $user)
{
    $data = match ($module) {
        'budget' => ['title' => 'Belanja', 'type' => 'expense', 'category' => 'makan', 'amount' => 50000, 'occurred_on' => '2026-11-04'],
        'opportunities' => ['title' => 'Magang', 'type' => 'internship', 'organization' => 'Kampus', 'location' => 'Daring', 'description' => 'Informasi magang', 'deadline' => '2026-12-01'],
        'events' => ['title' => 'Seminar', 'type' => 'academic', 'organization' => 'Kampus', 'location' => 'Aula', 'description' => 'Informasi seminar', 'starts_at' => '2026-12-01 09:00:00', 'deadline' => '2026-11-30'],
        'hotline' => ['name' => 'Kontak pribadi', 'category' => 'personal', 'phone' => '081234567890', 'visibility' => 'private', 'notes' => 'Catatan'],
        'forum' => ['title' => 'Diskusi', 'category' => 'course', 'body' => 'Isi topik'],
        'forum.replies' => ['body' => 'Balasan awal', 'forum_topic_id' => ForumTopic::forceCreate(['user_id' => $user->id, 'title' => 'Diskusi', 'category' => 'course', 'body' => 'Isi topik'])->id],
    };

    return EditPages::ALL[$module][1]::forceCreate(['user_id' => $user->id, ...$data]);
}

it('opens a dedicated edit page with existing values and checks ownership', function (string $module) {
    $owner = User::factory()->create();
    if (in_array($module, ['opportunities', 'events'])) {
        catalogAdministrator($owner);
    }
    $record = campusEditableFixture($module, $owner);
    $url = route('campus.'.$module.'.edit', $record);
    $definition = EditPages::ALL[$module];
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($owner)->get($url)->assertOk()->assertSeeLivewire($definition[2])->assertSee('Kembali ke daftar');
    $editor = Livewire::test($definition[2], ['recordId' => $record->id]);
    $property = $module === 'forum.replies' ? 'reply' : ($module === 'hotline' ? 'form.name' : 'form.title');
    $original = $module === 'forum.replies' ? $record->body : ($module === 'hotline' ? $record->name : $record->title);
    $editor->assertSet($property, $original);
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    Livewire::test($definition[2], ['recordId' => $record->id])->assertStatus(in_array($module, ['opportunities', 'events']) ? 403 : 404);
})->with(array_keys(EditPages::ALL));

it('validates and saves only the selected record then returns to its list', function (string $module) {
    $owner = User::factory()->create();
    if (in_array($module, ['opportunities', 'events'])) {
        catalogAdministrator($owner);
    }
    $record = campusEditableFixture($module, $owner);
    $other = campusEditableFixture($module, User::factory()->create());
    $before = $other->fresh()->getRawOriginal();
    $definition = EditPages::ALL[$module];
    $reply = $module === 'forum.replies';
    $property = $reply ? 'reply' : ($module === 'hotline' ? 'form.name' : 'form.title');
    $action = $reply ? 'saveReply' : 'save';
    $component = Livewire::actingAs($owner)->test($definition[2], ['recordId' => $record->id]);
    $component->set($property, '')->call($action)->assertHasErrors([$property])->assertNoRedirect();
    $component->set($property, 'Diperbarui')->call($action)->assertHasNoErrors()->assertRedirect(route($definition[4]));
    expect($record->fresh()->getAttribute($reply ? 'body' : ($module === 'hotline' ? 'name' : 'title')))->toBe('Diperbarui');
    expect($other->fresh()->getRawOriginal())->toBe($before);
})->with(array_keys(EditPages::ALL));
