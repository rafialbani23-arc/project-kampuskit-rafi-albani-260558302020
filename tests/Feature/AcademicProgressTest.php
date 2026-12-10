<?php

use App\Models\User;
use App\Services\AcademicProgressService;
use App\Support\AcademicProgressChart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function progressSemester(User $user, string $year, int $number, array $entries = [], ?string $name = null)
{
    $semester = $user->academicSemesters()->create(['name' => $name ?? 'Semester '.$number, 'academic_year' => $year, 'semester_number' => $number]);
    foreach ($entries as [$grade, $credits]) {
        $semester->courses()->create(['course_name' => 'Kuliah', 'credits' => $credits, 'grade' => $grade]);
    }

    return $semester;
}

it('orders academic years and semester numbers independently from creation order with weighted cumulative totals', function () {
    $user = User::factory()->create();
    $fourth = progressSemester($user, '2025/2026', 2, [['C', 6], ['E', 2]]);
    $fifth = progressSemester($user, '2026/2027', 1, [[null, 4]]);
    $second = progressSemester($user, '2024/2025', 2, [[null, 3]]);
    $third = progressSemester($user, '2025/2026', 1, [['A', 3], ['B', 1]]);
    $first = progressSemester($user, '2024/2025', 1);
    $result = app(AcademicProgressService::class)->forUser($user);
    expect(array_column($result['points'], 'id'))->toBe([$first->id, $second->id, $third->id, $fourth->id, $fifth->id]);
    expect(array_column($result['points'], 'semester_gpa'))->toBe([null, null, '3.75', '1.50', null]);
    expect(array_column($result['points'], 'cumulative_gpa'))->toBe([null, null, '3.75', '2.25', '2.25']);
    expect(array_column($result['points'], 'total_credits'))->toBe([0, 3, 4, 8, 4]);
    expect(array_column($result['points'], 'graded_credits'))->toBe([0, 0, 4, 8, 0]);
    expect($result['trend']['latest']['id'])->toBe($fourth->id);
    expect($result['trend']['previous']['id'])->toBe($third->id);
    expect($result['trend']['difference'])->toBe('−2.25');
    expect($result['trend']['status'])->toBe('down');
    expect($result['summary']['gpa'])->toBe('2.25');
});

it('does not use rounded semester GPAs to compute cumulative GPA', function () {
    $user = User::factory()->create();
    progressSemester($user, '2026/2027', 1, [['A', 2], ['C', 1]]); // 10/3 = 3.3333...
    progressSemester($user, '2026/2027', 2, [['A', 1]]); // 14/4 = 3.50 cumulative.
    $result = app(AcademicProgressService::class)->forUser($user);
    expect(array_column($result['points'], 'semester_gpa'))->toBe(['3.33', '4.00']);
    expect($result['points'][1]['cumulative_gpa'])->toBe('3.50');
});

it('compares the last two graded semesters and reports rising falling or steady semester trends', function ($before, $after, $status, $difference) {
    $user = User::factory()->create();
    progressSemester($user, '2026/2027', 1, [[$before, 3]]);
    progressSemester($user, '2026/2027', 2, [[null, 6]]);
    progressSemester($user, '2026/2027', 3, [[$after, 2]]);
    $trend = app(AcademicProgressService::class)->forUser($user)['trend'];
    expect($trend['status'])->toBe($status);
    expect($trend['difference'])->toBe($difference);
    expect($trend['message'])->toContain('IP semester')->not->toContain('IPK');
})->with([['B', 'A', 'up', '+1.00'], ['A', 'B', 'down', '−1.00'], ['AB', 'AB', 'steady', '0.00']]);

it('distinguishes empty histories ungraded histories and a single graded semester including E', function ($entries, $status, $hasGrades) {
    $user = User::factory()->create();
    if ($entries !== null) {
        progressSemester($user, '2026/2027', 1, $entries);
    }
    $result = app(AcademicProgressService::class)->forUser($user);
    expect($result['has_grades'])->toBe($hasGrades);
    expect($result['trend']['status'])->toBe($status);
    $response = $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()->assertSee('Perkembangan Akademik');
    if ($hasGrades) {
        $response->assertSee('Data belum cukup untuk membandingkan tren IP semester.')->assertSee('progress-chart', false);
        expect($result['points'][0]['semester_gpa'])->toBe('0.00');
    } else {
        $response->assertDontSee('class="progress-chart"', false);
    }
})->with([[null, 'empty', false], [[], 'empty', false], [[[null, 3]], 'empty', false], [[['E', 2], [null, 3]], 'insufficient', true]]);

it('uses one owned aggregate query and never writes records or loads courses per semester', function () {
    $user = User::factory()->create();
    foreach (range(1, 25) as $index) {
        progressSemester($user, '2026/2027', 1, [['B', 3]]);
    }
    $foreign = progressSemester(User::factory()->create(), '2026/2027', 1, [['A', 6]], 'Other private semester');
    $before = DB::table('academic_courses')->orderBy('id')->get()->toJson();
    DB::enableQueryLog();
    $result = app(AcademicProgressService::class)->forUser($user);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect($queries)->toHaveCount(1);
    expect($queries[0]['query'])->toContain('group by');
    expect($result['summary']['gpa'])->toBe('3.00');
    expect(array_column($result['points'], 'id'))->not->toContain($foreign->id);
    expect(DB::table('academic_courses')->orderBy('id')->get()->toJson())->toBe($before);
    $this->actingAs($user)->get(route('academic.semesters.index', ['page' => 2]))->assertOk()->assertDontSee('Other private semester')
        ->assertViewHas('progress', fn ($data) => count($data['points']) === 25);
});

it('renders chart points and accessible table cells from identical owned data with safe escaping', function () {
    $user = User::factory()->create();
    $name = '<script>alert("xss")</script>';
    progressSemester($user, '2026/2027', 1, [['AB', 3]], $name);
    progressSemester($user, '2026/2027', 2, [[null, 3]]);
    $response = $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()->assertSee($name)->assertDontSee($name, false);
    $points = $response->viewData('progress')['points'];
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    foreach ($points as $index => $point) {
        $row = $xpath->query('//tr[@data-progress-row="'.$point['id'].'"]')->item(0);
        $cells = $xpath->query('./td', $row);
        expect($cells->item(1)->textContent)->toBe($point['semester_gpa'] ?? 'Belum tersedia');
        expect($cells->item(2)->textContent)->toBe($point['cumulative_gpa'] ?? 'Belum tersedia');
        $marker = $xpath->query('//*[@data-progress-point="'.$index.'"]')->item(0);
        expect($marker->getAttribute('tabindex'))->toBe('0');
        expect($marker->getAttribute('aria-label'))->toContain($point['semester_gpa'] ?? 'Belum tersedia');
    }
    expect($xpath->query('//div[@class="progress-chart-viewport" and @tabindex="0"]')->length)->toBe(1);
    expect($xpath->query('//table/caption')->length)->toBe(1);
});

it('projects nulls as gaps rather than zero points and uses fixed zero to four geometry', function () {
    $points = [['semester_gpa' => '4.00', 'cumulative_gpa' => '4.00'], ['semester_gpa' => null, 'cumulative_gpa' => '4.00'], ['semester_gpa' => '0.00', 'cumulative_gpa' => '2.00']];
    $chart = app(AcademicProgressChart::class)->layout($points);
    expect($chart['points'][0]['semester_gpa'])->toBe(25.0);
    expect($chart['points'][1]['semester_gpa'])->toBeNull();
    expect($chart['points'][2]['semester_gpa'])->toBe(245.0);
    expect(substr_count($chart['paths']['semester_gpa'], ' M '))->toBe(2);
    expect(substr_count($chart['paths']['cumulative_gpa'], ' M '))->toBe(1);
});
