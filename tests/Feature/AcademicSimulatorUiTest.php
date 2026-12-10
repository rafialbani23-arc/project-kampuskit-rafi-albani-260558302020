<?php

use App\Enums\AcademicGrade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('protects the simulator page and renders genuine owned summary with grade reference', function () {
    $this->get(route('academic.simulator'))->assertRedirect(route('login'));
    $user = User::factory()->create();
    $semester = $user->academicSemesters()->create(['name' => 'Semester milik saya', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $semester->courses()->create(['course_name' => 'Kelas', 'credits' => 3, 'grade' => 'AB']);
    $semester->courses()->create(['course_name' => 'Kelas baru', 'credits' => 2]);
    $foreign = User::factory()->create()->academicSemesters()->create(['name' => 'Semester rahasia', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $foreign->courses()->create(['course_name' => 'Rahasia', 'credits' => 6, 'grade' => 'A']);
    $this->actingAs($user)->get(route('academic.simulator'))->assertOk()->assertSee('Target Grade Simulator')
        ->assertSee('Semester milik saya')->assertDontSee('Semester rahasia')
        ->assertViewHas('summary', fn ($summary) => $summary['gpa'] === '3.50' && $summary['graded_credits'] === 3 && $summary['ungraded_credits'] === 2)
        ->assertViewHas('semesters', fn ($items) => $items->count() === 1 && $items[0]['summary']['graded_credits'] === 3)
        ->assertSee('Referensi bobot nilai akademik KampusKit');
});

it('renders labelled native keyboard inputs and live accessible status regions in the themed layout', function () {
    $user = User::factory()->create();
    $user->academicSemesters()->create(['name' => 'Semester', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $response = $this->actingAs($user)->get(route('academic.simulator'))->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    foreach (['cumulative', 'semester'] as $mode) {
        expect($xpath->query('//input[@id="'.$mode.'-slider" and @type="range" and @min="0" and @max="4" and @step="0.01"]')->length)->toBe(1);
        expect($xpath->query('//input[@id="'.$mode.'-target" and @type="number"]')->length)->toBe(1);
        expect($xpath->query('//label[@for="'.$mode.'-target"]')->length)->toBe(1);
    }
    expect($xpath->query('//input[@id="planned-credits" and @min="1" and @max="24"]')->length)->toBe(1);
    expect($xpath->query('//div[@role="status" and @aria-live="polite"]')->length)->toBeGreaterThanOrEqual(2);
    expect($xpath->query('//table/tbody/tr')->length)->toBe(count(AcademicGrade::cases()));
    $html = $response->getContent();
    expect(strpos($html, "localStorage.getItem('kampuskit-theme')"))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
    $response->assertSee('Ganti tema')->assertSee('target-simulator-grid', false);
});

it('handles absent semesters and no GPA without fake data', function () {
    $this->actingAs(User::factory()->create())->get(route('academic.simulator'))->assertOk()
        ->assertSee('IPK belum tersedia.')->assertSee('Belum ada semester.')->assertDontSee('id="semester-selection"', false)
        ->assertViewHas('summary', fn ($summary) => $summary['gpa'] === null && $summary['graded_credits'] === 0);
});

it('preselects only owned semesters and escapes student controlled labels', function () {
    $user = User::factory()->create();
    $name = '<script>alert("xss")</script>';
    $semester = $user->academicSemesters()->create(['name' => $name, 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $this->actingAs($user)->get(route('academic.simulator', ['semester' => $semester->id]))->assertOk()
        ->assertViewHas('selectedSemester', $semester->id)->assertSee($name)->assertDontSee($name, false);
    $foreign = User::factory()->create()->academicSemesters()->create(['name' => 'Secret', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $this->get(route('academic.simulator', ['semester' => $foreign->id]))->assertNotFound();
    $this->getJson(route('academic.simulator', ['semester' => 'bad']))->assertUnprocessable();
});

it('provides working overview and semester shortcuts without modifying records', function () {
    $user = User::factory()->create();
    $semester = $user->academicSemesters()->create(['name' => 'Semester', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $this->actingAs($user)->get(route('academic.semesters.index'))->assertSee('href="'.route('academic.simulator').'"', false);
    $this->get(route('academic.semesters.show', $semester))->assertSee('href="'.route('academic.simulator', ['semester' => $semester->id]).'"', false);
    $before = DB::table('academic_semesters')->get()->toJson();
    DB::enableQueryLog();
    $this->get(route('academic.simulator'))->assertOk();
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => preg_match('/^\s*(insert|update|delete|replace|create|alter|drop)\b/i', $sql)))->toHaveCount(0);
    expect($queries->filter(fn ($sql) => str_contains($sql, 'academic_courses')))->toHaveCount(2);
    expect(DB::table('academic_semesters')->get()->toJson())->toBe($before);
});
