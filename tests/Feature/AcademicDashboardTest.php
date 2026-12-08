<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('shows genuine academic overview and semester aggregates scoped to the owner', function () {
    $user = User::factory()->create();
    $first = $user->academicSemesters()->create(['name' => 'Semester Satu', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $second = $user->academicSemesters()->create(['name' => 'Semester Dua', 'academic_year' => '2026/2027', 'semester_number' => 2]);
    foreach ([['credits' => 3, 'grade' => 'A'], ['credits' => 4, 'grade' => null]] as $attributes) {
        $first->courses()->create(['course_name' => 'Kuliah'] + $attributes);
    }
    $foreign = User::factory()->create()->academicSemesters()->create(['name' => 'Semester rahasia', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $foreign->courses()->create(['course_name' => 'Rahasia', 'credits' => 6]);
    $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()->assertSee('Ruang akademik.')
        ->assertDontSee('Semester rahasia')->assertSee('Akademik &amp; IPK', false)
        ->assertViewHas('overview', ['semesters' => 2, 'courses' => 2, 'credits' => 7])
        ->assertViewHas('semesters', fn ($items) => $items[0]->courses_count === 2 && (int) $items[0]->courses_sum_credits === 7 && $items[1]->courses_count === 0);
    $this->get(route('academic.semesters.show', $first))->assertOk()->assertSee('7</strong> total SKS', false)
        ->assertSee('Nilai A')->assertSee('Belum dinilai')->assertDontSee('Rahasia');
});

it('shows empty states and actual zero statistics', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()->assertSee('Mulai dari semester pertamamu.')
        ->assertViewHas('overview', ['semesters' => 0, 'courses' => 0, 'credits' => 0]);
    $semester = $user->academicSemesters()->create(['name' => 'Semester 1', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $this->get(route('academic.semesters.show', $semester))->assertOk()->assertSee('Ruang untuk ilmu baru.')->assertSee('0</strong> total SKS', false);
});

it('keeps overview totals independent of pagination without per card queries', function () {
    $user = User::factory()->create();
    foreach (range(1, 21) as $index) {
        $semester = $user->academicSemesters()->create(['name' => 'Semester '.$index, 'academic_year' => '2026/2027', 'semester_number' => 1]);
        $semester->courses()->create(['course_name' => 'Kuliah', 'credits' => 3]);
    }
    DB::enableQueryLog();
    $response = $this->actingAs($user)->get(route('academic.semesters.index'));
    $queries = collect(DB::getQueryLog())->filter(fn ($entry) => str_contains($entry['query'], 'academic_courses'));
    DB::disableQueryLog();
    $response->assertOk()->assertViewHas('overview', ['semesters' => 21, 'courses' => 21, 'credits' => 63]);
    expect($queries)->toHaveCount(2);
    $this->get(route('academic.semesters.index', ['page' => 2]))->assertOk()
        ->assertViewHas('overview', ['semesters' => 21, 'courses' => 21, 'credits' => 63])
        ->assertViewHas('semesters', fn ($items) => $items->count() === 1);
});

it('marks academic sidebar navigation active and provides labelled responsive forms', function () {
    $user = User::factory()->create();
    $semester = $user->academicSemesters()->create(['name' => 'Semester 1', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $response = $this->actingAs(academicStaff($user))->get(route('academic.semesters.create'))->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//a[@href="'.route('academic.semesters.index').'" and @aria-current="page"]')->length)->toBe(1);
    foreach (['name', 'academic_year', 'semester_number'] as $field) {
        expect($xpath->query('//label[@for="'.$field.'"]')->length)->toBe(1);
    }
    $this->get(route('academic.semesters.courses.create', $semester))->assertOk()->assertSee('academic-form-fields', false)
        ->assertSee('Nilai belum tersedia')->assertSee('name="_token"', false);
});

it('keeps semester summaries complete when course lists are paginated', function () {
    $user = User::factory()->create();
    $semester = $user->academicSemesters()->create(['name' => 'Semester lengkap', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    foreach (range(1, 21) as $index) {
        $semester->courses()->create(['course_name' => 'Kuliah '.$index, 'credits' => 2, 'grade' => $index % 2 ? null : 'BC']);
    }
    $this->actingAs($user)->get(route('academic.semesters.show', [$semester, 'page' => 2]))->assertOk()
        ->assertSee('21</strong> mata kuliah', false)->assertSee('42</strong> total SKS', false)
        ->assertViewHas('courses', fn ($courses) => $courses->count() === 1);
});

it('retains invalid form input and associates error messages with controls', function () {
    $user = User::factory()->create();
    $this->actingAs(academicStaff($user))->followingRedirects()->from(route('academic.semesters.create'))
        ->post(route('academic.semesters.store'), [
            'name' => 'Semester percobaan', 'academic_year' => '2026/2029', 'semester_number' => 1,
        ])->assertOk()->assertSee('Tahun akademik harus berurutan')
        ->assertSee('value="Semester percobaan"', false)
        ->assertSee('aria-describedby="academic_year-hint academic_year-error"', false)
        ->assertSee('id="academic_year-error"', false);
});
