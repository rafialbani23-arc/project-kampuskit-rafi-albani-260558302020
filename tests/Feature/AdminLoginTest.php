<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

it('provides one login page and redirects the old admin login link', function () {
    $this->get('/login')->assertOk()->assertSee('Selamat Datang Kembali')
        ->assertSee('action="'.route('login').'"', false)
        ->assertSee('name="_token"', false)->assertSee('autocomplete="current-password"', false)
        ->assertSee('x-data="authSubmit"', false)->assertSee('aria-controls="password"', false)
        ->assertDontSee('Masuk sebagai admin')->assertDontSee('name="role"', false);
    $this->get('/admin/login')->assertRedirect(route('login'));
});

it('uses the stored role to redirect shared login and ignores forged privileges', function ($role, $destination) {
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();
    $this->post('/login', [
        'email' => $user->email, 'password' => 'password', 'role' => 'admin', 'is_admin' => true,
    ])->assertRedirect(route($destination))->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->role)->toBe($role);
    if ($role === User::ROLE_USER) {
        $this->get('/admin')->assertForbidden();
    } else {
        $this->get('/admin')->assertOk()->assertSee('Panel admin');
    }
})->with([[User::ROLE_USER, 'dashboard'], [User::ROLE_ADMIN, 'admin.dashboard']]);

it('regenerates the admin session and normalizes the email through shared login', function () {
    $admin = User::factory()->create(['email' => 'admin-login@example.test']);
    $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
    $this->get('/login');
    $oldSession = session()->getId();
    $this->post('/login', ['email' => ' ADMIN-LOGIN@EXAMPLE.TEST ', 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'))->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($admin);
    expect(session()->getId())->not->toBe($oldSession);
});

it('validates credentials on the shared login', function ($data, $fields) {
    $this->from('/login')->post('/login', $data)
        ->assertRedirect('/login')->assertSessionHasErrors($fields)->assertSessionMissing('_old_input.password');
    $this->assertGuest();
})->with([
    [['email' => 'invalid', 'password' => ''], ['email', 'password']],
    [['email' => ['invalid'], 'password' => 'password'], ['email']],
    [['email' => 'missing@example.test', 'password' => 'wrong'], ['email']],
]);

it('requires the correct password for an email registered as admin', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
    $this->post('/login', ['email' => $admin->email, 'password' => 'wrong', 'role' => 'admin'])
        ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
    $this->assertGuest();
});

it('shares rate limiting with the old admin post endpoint', function () {
    $email = 'portal-throttle@example.test';
    $admin = User::factory()->create(['email' => $email]);
    $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $path = $attempt % 2 === 0 ? '/admin/login' : '/login';
        $this->post($path, ['email' => $email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    }
    $this->post('/login', ['email' => $email, 'password' => 'password'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan login');
    $this->assertGuest();
    RateLimiter::clear($email.'|127.0.0.1');
});

it('redirects signed in users away from both login links', function ($role, $destination) {
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();
    $this->actingAs($user)->get('/login')->assertRedirect(route($destination));
    $this->get('/admin/login')->assertRedirect(route($destination));
    $this->post('/admin/login')->assertRedirect(route($destination));
})->with([[User::ROLE_USER, 'dashboard'], [User::ROLE_ADMIN, 'admin.dashboard']]);

it('keeps students out of admin pages after an intended admin visit', function () {
    $student = User::factory()->create();
    $this->get('/admin')->assertRedirect(route('login'));
    $this->post('/login', ['email' => $student->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($student);
    $this->get('/admin')->assertForbidden();
});

it('retains csrf protection on the old admin post endpoint', function () {
    $this->app['env'] = 'local';
    try {
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'password'])->assertStatus(419);
        $this->assertGuest();
    } finally {
        $this->app['env'] = 'testing';
    }
});
