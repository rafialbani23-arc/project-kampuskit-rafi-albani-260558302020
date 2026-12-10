<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('public landing page includes csrf and sharing metadata', function () {
    $this->get('/')->assertOk()
        ->assertSee('name="csrf-token"', false)
        ->assertSee('name="description"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('favicon.svg');
});

test('protected pages reject guests while login remains public', function () {
    foreach (['/dashboard', '/admin', '/tasks', '/notes', '/academic/simulator'] as $path) {
        $this->get($path)->assertRedirect(route('login'));
    }
    $this->get('/login')->assertOk();
});

test('https responses receive security headers without breaking alpine', function () {
    $this->get('https://localhost/')->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('Content-Security-Policy');
});

test('plain http does not enable hsts', function () {
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
});

test('framework and controller technology headers are removed', function () {
    Route::get('/audit-header-check', fn () => response('ok')->header('X-Powered-By', 'PHP/test'));
    $this->get('/audit-header-check')->assertOk()->assertHeaderMissing('X-Powered-By');
});

test('validation summary works when callers omit subject and escapes errors', function () {
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['name' => '<script>alert(1)</script>']));
    $this->app['view']->share('errors', $errors);
    $html = Blade::render('<x-editor.errors />');
    expect($html)->toContain('Data belum disimpan', '&lt;script&gt;')->not->toContain('<script>');
});

test('two factor challenge and recovery endpoints reject unauthenticated requests', function (string $method, string $path) {
    $this->{$method}($path)->assertRedirect(route('login'));
    $this->assertGuest();
})->with([
    ['get', '/two-factor-challenge'],
    ['post', '/two-factor-challenge'],
    ['post', '/account/security/recovery-codes'],
]);
