<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders editorial guest pages with labelled inputs CSRF and accessible independent password toggles', function ($path, $passwords, $title) {
    $response = $this->get($path)->assertOk()->assertSee($title)->assertSee('auth-stage', false)
        ->assertDontSee('bg-gradient-to-r')->assertDontSee('name="remember"', false);
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//h1')->length)->toBe(1);
    expect($xpath->query('//form[@method="POST"]//input[@name="_token"]')->length)->toBe(1);
    expect($xpath->query('//input[@type="password"]')->length)->toBe($passwords);
    foreach ($xpath->query('//input[not(@type="hidden")]') as $input) {
        expect($xpath->query('//label[@for="'.$input->getAttribute('id').'"]')->length)->toBe(1);
    }
    foreach ($xpath->query('//button[@aria-controls]') as $button) {
        expect($button->getAttribute('type'))->toBe('button');
        expect($xpath->query('//input[@id="'.$button->getAttribute('aria-controls').'"]')->length)->toBe(1);
        expect($button->hasAttribute('x-cloak'))->toBeTrue();
    }
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
})->with([['/login', 1, 'Selamat Datang Kembali'], ['/register', 2, 'Mulai Cerita Akademikmu']]);

it('preserves safe old input and links password errors to both hint and message', function () {
    $this->followingRedirects()->from('/register')->post('/register', [
        'name' => '<script>alert("xss")</script>', 'email' => 'student@example.com', 'password' => 'short', 'password_confirmation' => 'short',
    ])->assertOk()->assertSee('<script>alert("xss")</script>')->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('aria-describedby="password-hint password-error"', false)->assertSee('Password minimal 8 karakter.')
        ->assertDontSee('value="short"', false);
});

it('renders validation errors safely when non scalar input is submitted', function () {
    $this->followingRedirects()->from('/login')->post('/login', ['email' => ['invalid'], 'password' => 'wrong'])
        ->assertOk()->assertSee('Email harus berupa teks.')->assertSee('role="alert"', false);
});

it('preserves native post and password manager fields while providing recoverable submit feedback', function ($path) {
    $response = $this->get($path)->assertOk()->assertSee('x-data="authSubmit"', false)
        ->assertSee('@pageshow.window="reset()"', false)->assertSee('@pagehide.window="reset()"', false)
        ->assertSee('role="status"', false)->assertSee(':disabled="submitting"', false);
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    foreach ($xpath->query('//input') as $input) {
        expect($input->hasAttribute('disabled'))->toBeFalse();
    }
    expect($xpath->query('//input[@name="email" and @autocomplete="username"]')->length)->toBe(1);
    expect($xpath->query('//input[@name="password" and @autocomplete="'.($path === '/login' ? 'current-password' : 'new-password').'"]')->length)->toBe(1);
})->with(['/login', '/register']);
