<?php

use App\Livewire\Campus\Events;
use App\Livewire\Campus\Forum;
use App\Livewire\Campus\Hotline;
use App\Livewire\Campus\Marketplace;
use App\Livewire\Campus\Opportunities;
use App\Livewire\TaskFilters;
use App\Livewire\WorkspaceIndex;
use App\Models\CampusEvent;
use App\Models\EmergencyContact;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\Note;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function searchableCampusRecord(string $component, User $user, string $title): void
{
    $common = ['user_id' => $user->id, 'title' => $title, 'description' => 'Isi pengujian'];
    match ($component) {
        Marketplace::class => MarketListing::forceCreate([...$common, 'category' => 'books', 'price' => 5000, 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'private@example.test']),
        Forum::class => ForumTopic::forceCreate(['user_id' => $user->id, 'title' => $title, 'body' => 'Isi pengujian', 'category' => 'course']),
        Hotline::class => EmergencyContact::forceCreate(['user_id' => $user->id, 'name' => $title, 'category' => 'personal', 'phone' => '08123456789', 'visibility' => 'private']),
        Opportunities::class => Opportunity::forceCreate([...$common, 'type' => 'internship', 'organization' => 'Kampus Uji']),
        Events::class => CampusEvent::forceCreate([...$common, 'type' => 'event', 'organization' => 'Kampus Uji', 'location' => 'Kampus', 'starts_at' => now()->addDays(2)]),
    };
}

it('submits campus searches resets pagination reports empty results and clears filters', function (string $component) {
    $user = User::factory()->create();
    searchableCampusRecord($component, $user, 'Unik 100% pilihan');
    searchableCampusRecord($component, $user, 'Berbeda 100 persen');
    Livewire::actingAs($user)->test($component)->assertSeeHtml('wire:submit="applySearch"')
        ->set('q', '100%')->call('setPage', 2)->call('applySearch')->assertSet('paginators.page', 1)
        ->assertSee('Unik 100% pilihan')->assertDontSee('Berbeda 100 persen')
        ->set('q', 'tidak ditemukan')->call('applySearch')->assertDontSee('Unik 100% pilihan')
        ->call('resetFilters')->assertSet('q', '')->assertSee('Unik 100% pilihan')->assertSee('Berbeda 100 persen');
})->with([Marketplace::class, Forum::class, Hotline::class, Opportunities::class, Events::class]);

it('recovers search validation after invalid input is corrected', function (string $component) {
    $user = User::factory()->create();
    searchableCampusRecord($component, $user, 'Pencarian valid');
    Livewire::actingAs($user)->test($component)->set('q', str_repeat('x', 121))->call('applySearch')->assertHasErrors('q')
        ->set('q', 'valid')->call('applySearch')->assertHasNoErrors('q')->assertSee('Pencarian valid');
})->with([Marketplace::class, Forum::class, Hotline::class, Opportunities::class, Events::class]);

it('keeps private notes contacts and tasks scoped to their owners when searching', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Note::factory()->for($other)->create(['title' => 'Rahasia catatan', 'visibility' => 'private']);
    searchableCampusRecord(Hotline::class, $other, 'Rahasia kontak');
    $other->tasks()->create(['title' => 'Rahasia tugas', 'status' => 'todo', 'priority' => 'medium']);
    Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'notes'])->set('filters.q', 'Rahasia')->call('applySearch')->assertDontSee('Rahasia catatan');
    Livewire::test(Hotline::class)->set('q', 'Rahasia')->call('applySearch')->assertDontSee('Rahasia kontak');
    Livewire::test(TaskFilters::class)->set('query', 'Rahasia')->call('synchronize', 0)->assertDontSee('Rahasia tugas')->assertSee('0 dari 0');
});

it('submits note searches using the latest query and resets pagination', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['title' => 'Catatan Algoritma', 'visibility' => 'private']);
    Note::factory()->for($user)->create(['title' => 'Catatan Sejarah', 'visibility' => 'private']);
    Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'notes'])->set('filters.q', 'Algoritma')->call('setPage', 2)->call('applySearch')
        ->assertSet('paginators.page', 1)->assertSee('Catatan Algoritma')->assertDontSee('Catatan Sejarah');
});

it('keeps submitted schedule results and the complete summary consistent across repeated searches', function () {
    $user = User::factory()->create();
    $base = ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '10:00'];
    $course = $user->schedules()->create([...$base, 'course_name' => 'Algoritma']);
    $user->schedules()->create([...$base, 'course_name' => 'Sejarah', 'start_time' => '11:00', 'end_time' => '12:00']);
    Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'schedules'])
        ->set('filters.q', 'Algoritma')->call('applySearch')
        ->assertViewHas('groupedSchedules', fn ($groups) => $groups->flatten()->pluck('id')->all() === [$course->id])
        ->assertViewHas('weeklySummary', fn ($summary) => $summary['total'] === 2)
        ->set('filters.q', 'TidakAdaKelas')->call('applySearch')
        ->assertViewHas('groupedSchedules', fn ($groups) => $groups->isEmpty())
        ->call('resetFilters')->assertViewHas('groupedSchedules', fn ($groups) => $groups->flatten()->count() === 2);
});

it('retains Enter forms and real results for native admin account student and assignment searches', function () {
    $student = User::factory()->create(['name' => 'Mahasiswa Pilihan', 'email' => 'chosen@example.test']);
    $other = User::factory()->create(['name' => 'Mahasiswa Lain', 'email' => 'other@example.test']);
    $student->tasks()->forceCreate(['title' => 'Penugasan pilihan', 'priority' => 'medium', 'status' => 'todo', 'is_official' => true]);
    $other->tasks()->forceCreate(['title' => 'Penugasan berbeda', 'priority' => 'medium', 'status' => 'todo', 'is_official' => true]);
    $this->actingAs(catalogAdministrator(User::factory()->create()));
    $this->get('/admin?q=chosen')->assertOk()->assertSee($student->email)->assertDontSee($other->email)->assertSee('method="GET"', false);
    $this->get('/admin/students?q=Pilihan')->assertOk()->assertSee($student->email)->assertDontSee($other->email);
    $this->get('/admin/assignments?q=pilihan')->assertOk()->assertSee('Penugasan pilihan')->assertDontSee('Penugasan berbeda');
});
