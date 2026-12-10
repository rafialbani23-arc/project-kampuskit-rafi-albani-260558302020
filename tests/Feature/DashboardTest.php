<?php

use App\Models\User;
use App\Support\Campus\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('renders dashboard widgets and honest unavailable states without feature links', function () {
    $response = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();

    foreach (['Total Tugas', 'Tugas Selesai', 'Deadline Mendekat', 'Jadwal Hari Ini', 'Tugas terdekat', 'Jadwal hari ini', 'Progres produktivitas', 'Aktivitas terbaru', 'Aksi cepat', 'Pintasan akademik', 'Belum tersedia', 'Buka jadwal'] as $text) {
        $response->assertSee($text);
    }

    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $navigation = $xpath->query('//nav[@aria-label="Menu KampusKit"]')->item(0);
    $links = $xpath->query('.//a', $navigation);
    expect($links->length)->toBe(5 + count(Modules::ALL));
    expect($links->item(0)->getAttribute('href'))->toBe(route('dashboard'));

    $buttons = $xpath->query('.//button', $navigation);
    expect($buttons->length)->toBe(8 - count(Modules::ALL));
    foreach ($buttons as $button) {
        expect($button->hasAttribute('disabled'))->toBeTrue();
        expect($button->textContent)->toContain('Segera Hadir');
    }
});

it('escapes the students name and does not leak another students profile', function () {
    $user = User::factory()->create(['name' => '<script>alert("x")</script>']);
    $other = User::factory()->create(['name' => 'Other Student', 'email' => 'other-student@example.com']);

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee($user->name)
        ->assertDontSee($user->name, false)
        ->assertDontSee($other->email)
        ->assertDontSee($other->name);
});

it('applies dashboard theme before loading assets and preserves the protected route', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
    $response = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
    $response->assertSee('x-data="dashboard"', false)
        ->assertSee('Buka navigasi')->assertSee('Notifikasi')->assertSee('Menu profil')
        ->assertSee('action="'.route('logout').'"', false);
});

it('uses the current Jakarta date and a time appropriate greeting', function (string $time, string $greeting) {
    $this->travelTo(Carbon::parse('2026-10-30 '.$time, 'Asia/Jakarta'));
    $user = User::factory()->create(['name' => 'Rafi']);

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee($greeting.', Rafi.')
        ->assertSee('Jumat, 30 Oktober 2026')
        ->assertSee('datetime="2026-10-30"', false);

    $this->travelBack();
})->with([
    'morning' => ['08:00:00', 'Selamat pagi'],
    'afternoon' => ['13:00:00', 'Selamat siang'],
    'evening' => ['16:00:00', 'Selamat sore'],
    'night' => ['20:00:00', 'Selamat malam'],
]);

it('only renders working navigation destinations and a protected post logout form', function () {
    $response = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);

    foreach ($xpath->query('//a[@href]') as $link) {
        expect($link->getAttribute('href'))->toBeIn([route('reviews.index'), route('account.security.index'), route('dashboard'), route('tasks.index'), route('tasks.create'), route('schedules.index'), route('notifications.index'), route('notes.index'), route('notes.create'), route('schedules.create'), route('academic.semesters.index'), '#main-content', ...array_map(fn ($module) => route($module[2]), array_values(Modules::ALL))]);
    }
    $forms = $xpath->query('//form[@action]');
    expect($forms->length)->toBe(1);
    expect($forms->item(0)->getAttribute('action'))->toBe(route('logout'));
    expect(strtolower($forms->item(0)->getAttribute('method')))->toBe('post');
    expect($xpath->query('.//input[@name="_token"]', $forms->item(0))->length)->toBe(1);
});
