<?php

use App\Livewire\Campus\Settings;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function administratorAccount(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->forceFill(['role' => User::ROLE_ADMIN])->save();

    return $user;
}

it('requires login and rejects ordinary users from admin pages', function () {
    $this->get('/admin')->assertRedirect(route('login'));
    $user = User::factory()->create();
    expect($user->fresh()->role)->toBe(User::ROLE_USER)->and($user->isAdmin())->toBeFalse();
    $this->actingAs($user)->get('/admin')->assertForbidden();
    $this->get('/dashboard')->assertDontSee(route('admin.dashboard'), false);
});

it('renders admin account summaries and directory with safe searchable pagination', function () {
    $admin = administratorAccount();
    User::factory()->count(17)->create();
    $match = User::factory()->create(['name' => '<script>alert(1)</script>', 'email' => 'directory-match@example.test']);
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Panel admin')->assertViewHas('totalAdmins', 1)->assertViewHas('totalAccounts', 19)->assertViewHas('accounts', fn ($accounts) => $accounts->count() === 15);
    $response = $this->get('/admin?q=directory-match')->assertOk()->assertSee($match->email)->assertSee($match->name)->assertDontSee($match->name, false)->assertViewHas('accounts', fn ($accounts) => $accounts->total() === 1);
    $response->assertDontSee($admin->password)->assertDontSee('remember_token');
    $this->get('/admin?q=not-found')->assertOk()->assertSee('Tidak ada akun yang cocok.');
});

it('uses the shared login and logout and redirects by role', function () {
    $admin = administratorAccount(['password' => Hash::make('password123')]);
    $this->post('/login', ['email' => $admin->email, 'password' => 'password123'])->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
    $this->get('/login')->assertRedirect(route('admin.dashboard'));
    $this->get('/register')->assertRedirect(route('admin.dashboard'));
    $this->get('/dashboard')->assertOk()->assertSee(route('admin.dashboard'), false)->assertSee('Administrator');
    $this->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
    $this->get('/admin')->assertRedirect(route('login'));
});

it('never accepts administrative privileges from registration or profile mass assignment', function () {
    $this->post('/register', ['name' => 'Mahasiswa', 'email' => 'student@example.test', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin', 'is_admin' => true])->assertRedirect(route('dashboard'));
    $user = User::sole();
    expect($user->role)->toBe(User::ROLE_USER);
    $user->fill(['role' => 'admin'])->save();
    expect($user->fresh()->role)->toBe(User::ROLE_USER);
    Livewire::actingAs($user)->test(Settings::class)->set('profile.role', 'admin')->call('saveProfile')->assertHasNoErrors();
    expect($user->fresh()->role)->toBe(User::ROLE_USER);
    $this->get('/admin')->assertForbidden();
});

it('does not bypass ownership or expose private student data to administrators', function () {
    $admin = administratorAccount();
    $owner = User::factory()->create();
    $task = Task::factory()->for($owner)->create(['title' => 'Private task content']);
    $note = Note::factory()->for($owner)->create(['title' => 'Private note content', 'visibility' => 'private']);
    $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee($task->title)->assertDontSee($note->title);
    $this->get(route('tasks.show', $task))->assertNotFound();
    $this->get(route('notes.show', $note))->assertNotFound();
    $this->delete(route('tasks.destroy', $task))->assertNotFound();
    expect($task->fresh())->not->toBeNull();
});

it('promotes an existing account through the server command without changing credentials', function () {
    $user = User::factory()->create(['email' => 'admin-target@example.test']);
    $other = User::factory()->create();
    $password = $user->password;
    $this->artisan('kampuskit:make-admin', ['email' => ' ADMIN-TARGET@EXAMPLE.TEST '])->assertSuccessful();
    expect(DB::table('academic_audit_logs')->where('action', 'role_changed')->count())->toBe(1);
    expect($user->fresh()->isAdmin())->toBeTrue()->and($user->fresh()->password)->toBe($password)->and($other->fresh()->isAdmin())->toBeFalse();
    $updated = $user->fresh()->updated_at;
    $this->travel(1)->hours();
    $this->artisan('kampuskit:make-admin', ['email' => $user->email])->assertSuccessful();
    expect($user->fresh()->updated_at->equalTo($updated))->toBeTrue();
});

it('does not create accounts or change data for invalid admin command input', function (string $email) {
    $user = User::factory()->create();
    $this->artisan('kampuskit:make-admin', ['email' => $email])->assertFailed();
    expect(User::count())->toBe(1)->and($user->fresh()->isAdmin())->toBeFalse();
})->with(['not-an-email', 'missing@example.test']);
