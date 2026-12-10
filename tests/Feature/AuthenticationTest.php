<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

it('renders authentication pages with csrf fields', function (string $path) {
    $this->get($path)->assertOk()->assertSee('name="_token"', false);
})->with(['/login', '/register']);

it('registers a student with a hashed password and a fresh session', function () {
    Event::fake([Registered::class]);
    $this->get('/register');
    $sessionId = session()->getId();

    $this->post('/register', [
        'name' => 'Ayu Mahasiswa',
        'email' => 'AYU@kampus.ac.id',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

    $user = User::where('email', 'ayu@kampus.ac.id')->sole();
    expect(Hash::check('password123', $user->password))->toBeTrue();
    expect($user->password)->not->toBe('password123');
    expect(session()->getId())->not->toBe($sessionId);
    $this->assertAuthenticatedAs($user);
    Event::assertDispatched(Registered::class);
});

it('validates registration input', function (array $overrides, string $field) {
    $data = array_merge([
        'name' => 'Ayu', 'email' => 'ayu@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ], $overrides);

    $this->post('/register', $data)->assertSessionHasErrors($field);
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'invalid email' => [['email' => 'invalid'], 'email'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'mismatched confirmation' => [['password_confirmation' => 'different'], 'password'],
    'missing confirmation' => [['password_confirmation' => ''], 'password'],
]);

it('rejects an email already registered regardless of input casing', function () {
    User::factory()->create(['email' => 'ayu@example.com']);
    $this->post('/register', [
        'name' => 'Other', 'email' => 'AYU@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('email');
    $this->assertDatabaseCount('users', 1);
    $this->assertGuest();
});

it('logs in and regenerates the session', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);
    $this->get('/login');
    $sessionId = session()->getId();
    $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
        ->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionId);
});

it('rejects incorrect login credentials without flashing passwords', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email')->assertSessionMissing('_old_input.password');
    $this->assertGuest();
});

it('requires valid login input', function () {
    $this->post('/login', ['email' => 'invalid', 'password' => ''])
        ->assertSessionHasErrors(['email', 'password']);
    $this->assertGuest();
});

it('throttles repeated failed logins even when the correct password follows', function () {
    $user = User::factory()->create(['email' => 'throttle@example.com']);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    }
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Terlalu banyak');
    $this->assertGuest();
    RateLimiter::clear('throttle@example.com|127.0.0.1');
});

it('redirects guests from dashboard and returns them after login', function () {
    $user = User::factory()->create();
    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
});

it('shows only the authenticated students profile on dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($user->name)->assertSee($user->email);
});

it('redirects authenticated users away from guest routes', function (string $path) {
    $this->actingAs(User::factory()->create())->get($path)->assertRedirect(route('dashboard'));
})->with(['/login', '/register']);

it('logs out through post and invalidates session data and csrf token', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['private-data' => 'secret'])->get('/dashboard');
    $sessionId = session()->getId();
    $token = session()->token();

    $this->post('/logout')->assertRedirect(route('login'))->assertSessionMissing('private-data');
    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionId);
    expect(session()->token())->not->toBe($token);
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('does not allow logout through get', function () {
    $this->actingAs(User::factory()->create())->get('/logout')->assertStatus(405);
    $this->assertAuthenticated();
});

it('rejects authentication post requests without a csrf token', function (string $path) {
    $this->actingAs(User::factory()->create());
    $this->app['env'] = 'local';

    try {
        $this->post($path)->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
})->with(['/login', '/register', '/logout']);

it('keeps registration password errors in Indonesian and passwords out of old input', function () {
    $this->post('/register', [
        'name' => 'Ayu', 'email' => 'ayu@example.com',
        'password' => 'short', 'password_confirmation' => 'short',
    ])->assertSessionHasErrors(['password' => 'Password minimal 8 karakter.'])
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation');
});
