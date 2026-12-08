<?php

use App\Livewire\Campus\Hotline;
use App\Livewire\Campus\HotlineCreate;
use App\Livewire\CreateTask;
use App\Livewire\ResourceForm;
use App\Models\EmergencyContact;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('denies student creation through every HTTP entry point even with forged admin fields', function () {
    $student = User::factory()->create();
    $this->actingAs($student);
    foreach (['tasks', 'schedules'] as $resource) {
        $this->get(route($resource.'.create'))->assertForbidden();
        $this->postJson(route($resource.'.store'), ['role' => 'admin', 'user_id' => $student->id])->assertForbidden();
    }
    $this->get(route('campus.hotline.create'))->assertForbidden();
    expect(Task::count())->toBe(0)->and(Schedule::count())->toBe(0)->and(EmergencyContact::count())->toBe(0)->and($student->fresh()->role)->toBe('user');
});

it('rejects direct and hydrated Livewire creation by students', function () {
    $student = User::factory()->create();
    Livewire::actingAs($student)->test(CreateTask::class)->assertForbidden();
    Livewire::test(ResourceForm::class, ['resource' => 'schedules'])->assertForbidden();
    Livewire::test(HotlineCreate::class)->assertForbidden();
    Livewire::test(Hotline::class)->set('form.name', 'Kontak baru')->set('form.phone', '0800000000')->call('save')->assertForbidden();
    $admin = catalogAdministrator(User::factory()->create());
    $form = Livewire::actingAs($admin)->test(HotlineCreate::class)->set('form.name', 'Kontak contoh')->set('form.phone', '0800000000');
    $admin->forceFill(['role' => 'user'])->save();
    $form->call('save')->assertForbidden();
    expect(EmergencyContact::count())->toBe(0);
});

it('keeps all three creation flows available to admins with existing validation and ownership', function () {
    $admin = catalogAdministrator(User::factory()->create());
    $this->actingAs($admin);
    foreach (['tasks.create', 'schedules.create', 'campus.hotline.create'] as $route) {
        $this->get(route($route))->assertOk()->assertSee('name="_token"', false);
    }
    $this->post(route('tasks.store'), ['title' => 'Tugas admin', 'priority' => 'medium', 'status' => 'todo'])->assertRedirect();
    $this->post(route('schedules.store'), ['course_name' => 'Kelas admin', 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00'])->assertRedirect();
    Livewire::actingAs($admin)->test(HotlineCreate::class)->set('form.name', 'Kontak contoh')->set('form.phone', '0800000000')->call('save')->assertHasNoErrors();
    expect(Task::sole()->user_id)->toBe($admin->id)->and(Schedule::sole()->user_id)->toBe($admin->id)->and(EmergencyContact::sole()->user_id)->toBe($admin->id);
});

it('hides student add actions but preserves reading and task progress on existing data', function () {
    $student = User::factory()->create();
    $task = Task::factory()->for($student)->create();
    $schedule = Schedule::factory()->for($student)->create();
    $this->actingAs($student)->get('/tasks')->assertOk()->assertDontSee('href="'.route('tasks.create').'"', false)->assertSee('Tugas baru ditambahkan oleh admin');
    $this->get('/schedules')->assertOk()->assertDontSee('href="'.route('schedules.create').'"', false)->assertSee($schedule->course_name);
    $this->get('/hotline')->assertOk()->assertDontSee('href="'.route('campus.hotline.create').'"', false);
    $this->get('/dashboard')->assertOk()->assertDontSee('href="'.route('tasks.create').'"', false)->assertDontSee('href="'.route('schedules.create').'"', false);
    $this->patchJson(route('tasks.status', $task), ['status' => 'done'])->assertOk();
    expect($task->fresh()->status)->toBe('done')->and($schedule->fresh())->not->toBeNull();
});

it('removes the redundant academic refresh button and keeps account tools out of primary navigation', function () {
    $this->actingAs(User::factory()->create())->get('/academic/semesters')->assertOk()->assertDontSee('Perbarui ringkasan akademik');
    $response = $this->get('/settings')->assertOk()->assertSee('Kelola autentikasi dua langkah')->assertSee('Lihat pengajuan dan tanggapan');
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    foreach (['account.security.index', 'reviews.index'] as $route) {
        expect($xpath->query('//nav[@aria-label="Menu KampusKit"]//a[@href="'.route($route).'"]')->length)->toBe(0);
    }
    $response->assertSee('x-ref="sidebarNavigation"', false)->assertSee('rememberSidebarNavigation($event)', false);
});

it('does not advertise account tools whose migrations are still pending', function () {
    Schema::drop('review_requests');
    Schema::table('users', fn ($table) => $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
    $this->actingAs(User::factory()->create())->get('/settings')->assertOk()->assertDontSee('Kelola autentikasi dua langkah')->assertDontSee('Lihat pengajuan dan tanggapan');
});
