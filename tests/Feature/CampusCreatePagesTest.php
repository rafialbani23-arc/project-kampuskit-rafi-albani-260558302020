<?php

use App\Models\User;
use App\Support\Campus\CreatePages;
use App\Support\Campus\EditPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function campusCreateData(string $module): array
{
    return match ($module) {
        'budget' => ['title' => 'Belanja', 'type' => 'expense', 'category' => 'makan', 'amount' => 50000, 'occurred_on' => '2026-11-04'],
        'opportunities' => ['title' => 'Magang', 'type' => 'internship', 'organization' => 'Kampus', 'location' => 'Daring', 'description' => 'Informasi magang', 'deadline' => '2026-12-01', 'url' => ''],
        'events' => ['title' => 'Seminar', 'type' => 'academic', 'organization' => 'Kampus', 'location' => 'Aula', 'description' => 'Informasi seminar', 'starts_at' => '2026-12-01T09:00', 'deadline' => '2026-11-30', 'url' => ''],
        'hotline' => ['name' => 'Kontak pribadi', 'category' => 'personal', 'phone' => '081234567890', 'visibility' => 'private', 'notes' => 'Catatan', 'source_url' => ''],
        'forum' => ['title' => 'Diskusi', 'category' => 'course', 'body' => 'Isi topik'],
    };
}

it('opens each add form on its own authenticated page', function (string $module) {
    $page = CreatePages::ALL[$module];
    $url = route('campus.'.$module.'.create');
    $this->get($url)->assertRedirect(route('login'));
    $viewer = User::factory()->create();
    if (in_array($module, ['opportunities', 'events', 'hotline'])) {
        catalogAdministrator($viewer);
    }
    $this->actingAs($viewer)->get($url)->assertOk()->assertSeeLivewire($page[1])->assertSee('Kembali ke daftar');
    $this->get(route($page[3]))->assertOk()->assertSee($url, false)->assertDontSee('id="'.match ($module) {
        'opportunities', 'events' => 'discovery', default => $module,
    }.'-editor"', false);
    $this->get($url)->assertSee('href="'.route($page[3]).'">Batal', false);
})->with(array_keys(CreatePages::ALL));

it('reuses validation and creates only for the logged in owner then redirects', function (string $module) {
    $owner = User::factory()->create();
    if (in_array($module, ['opportunities', 'events', 'hotline'])) {
        catalogAdministrator($owner);
    }
    $other = User::factory()->create();
    $page = CreatePages::ALL[$module];
    $key = $module === 'hotline' ? 'name' : 'title';
    $component = Livewire::actingAs($owner)->test($page[1]);
    $component->set('form.'.$key, '')->call('save')->assertHasErrors(['form.'.$key])->assertNoRedirect();
    $component->set('form', [...campusCreateData($module), 'user_id' => $other->id])->call('save')->assertHasNoErrors()->assertRedirect(route($page[3]));
    $model = EditPages::ALL[$module][1];
    expect($model::sole()->user_id)->toBe($owner->id);
    expect($model::where('user_id', $other->id)->count())->toBe(0);
})->with(array_keys(CreatePages::ALL));
