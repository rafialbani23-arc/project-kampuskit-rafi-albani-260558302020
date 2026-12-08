<?php

use App\Models\User;
use App\Services\AcademicGpaCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function gpaSemester(User $user, array $courses = [])
{
    $semester = $user->academicSemesters()->create(['name' => 'Semester '.$user->academicSemesters()->count(), 'academic_year' => '2026/2027', 'semester_number' => 1]);
    foreach ($courses as [$grade, $credits]) {
        $semester->courses()->create(['course_name' => 'Kuliah berulang', 'credits' => $credits, 'grade' => $grade]);
    }

    return $semester;
}

it('computes weighted semester and cumulative GPA instead of averaging semester GPA', function () {
    $user = User::factory()->create();
    $first = gpaSemester($user, [['A', 3], ['B', 1]]); // 15 / 4 = 3.75
    $second = gpaSemester($user, [['C', 6], ['E', 2], [null, 4]]); // 12 / 8 = 1.50
    gpaSemester($user, [[null, 6]]);
    $calculator = app(AcademicGpaCalculator::class);
    expect($calculator->forSemester($first)['gpa'])->toBe('3.75');
    expect($calculator->forSemester($second)['gpa'])->toBe('1.50');
    $summary = $calculator->forUser($user);
    expect($summary['gpa'])->toBe('2.25'); // (15 + 12) / (4 + 8), not (3.75 + 1.50) / 2.
    expect($summary['weighted_points_scaled'])->toBe(2700);
    expect($summary['weighted_points_label'])->toBe('27.00');
    expect($summary['graded_credits'])->toBe(12);
    expect($summary['ungraded_credits'])->toBe(10);
    expect($summary['total_credits'])->toBe(22);
    $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()->assertSee('IPK Kumulatif')->assertSee('2.25')
        ->assertSee('3.75')->assertSee('1.50')->assertSee('Total SKS Dinilai')->assertSee('Total SKS Belum Dinilai');
    $this->get(route('academic.semesters.show', $second))->assertOk()->assertSee('Ringkasan Nilai')->assertSee('12.00')
        ->assertViewHas('summary', fn ($data) => $data['gpa'] === '1.50' && $data['graded_credits'] === 8);
});

it('uses every supported enum grade including E as a graded zero', function ($grade, $expected, $weighted) {
    $user = User::factory()->create();
    $semester = gpaSemester($user, [[$grade, 3]]);
    $summary = app(AcademicGpaCalculator::class)->forSemester($semester);
    expect($summary['gpa'])->toBe($expected);
    expect($summary['weighted_points_scaled'])->toBe($weighted);
    expect($summary['graded_credits'])->toBe(3);
    expect($summary['ungraded_credits'])->toBe(0);
})->with([
    ['A', '4.00', 1200], ['AB', '3.50', 1050], ['B', '3.00', 900], ['BC', '2.50', 750],
    ['C', '2.00', 600], ['D', '1.00', 300], ['E', '0.00', 0],
]);

it('represents missing grades and empty semesters as unavailable rather than a zero GPA', function ($courses, $ungraded) {
    $user = User::factory()->create();
    $semester = gpaSemester($user, $courses);
    $calculator = app(AcademicGpaCalculator::class);
    foreach ([$calculator->forSemester($semester), $calculator->forUser($user)] as $summary) {
        expect($summary['gpa'])->toBeNull();
        expect($summary['gpa_label'])->toBe('Belum tersedia');
        expect($summary['graded_credits'])->toBe(0);
        expect($summary['ungraded_credits'])->toBe($ungraded);
    }
    $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()->assertSee('IPK belum tersedia.');
    $this->get(route('academic.semesters.show', $semester))->assertOk()->assertSee('IP Semester belum tersedia');
})->with([[[], 0], [[[null, 3], [null, 2]], 5]]);

it('rounds only the final GPA to two decimals using exact half up rounding', function ($courses, $expected) {
    $user = User::factory()->create();
    $semester = gpaSemester($user, $courses);
    expect(app(AcademicGpaCalculator::class)->forSemester($semester)['gpa'])->toBe($expected);
})->with([
    [[['A', 2], ['C', 1]], '3.33'],
    [[['A', 2], ['B', 1]], '3.67'],
    [[['A', 1], ['B', 6], ['B', 1]], '3.13'], // 25 / 8 = 3.125 exactly.
]);

it('does not average or round the intermediate semester results when calculating cumulative GPA', function () {
    $user = User::factory()->create();
    gpaSemester($user, [['A', 2], ['C', 1]]); // 3.333...
    gpaSemester($user, [['A', 1]]); // 4.00
    expect(app(AcademicGpaCalculator::class)->forUser($user)['gpa'])->toBe('3.50');
});

it('reflects grade credits create delete and semester deletion immediately without stored GPA', function () {
    $user = User::factory()->create();
    $semester = gpaSemester($user, [['A', 3], ['C', 1]]);
    $course = $semester->courses()->first();
    $other = $semester->courses()->latest('id')->first();
    $calculator = app(AcademicGpaCalculator::class);
    $url = route('academic.semesters.courses.update', [$semester, $course]);
    $this->actingAs(academicStaff($user));
    expect($calculator->forUser($user)['gpa'])->toBe('3.50');
    $this->put($url, ['course_name' => 'Kuliah', 'credits' => 3, 'grade' => 'B'])->assertRedirect();
    expect($calculator->forUser($user)['gpa'])->toBe('2.75');
    $this->put($url, ['course_name' => 'Kuliah', 'credits' => 1, 'grade' => 'B'])->assertRedirect();
    expect($calculator->forUser($user)['gpa'])->toBe('2.50');
    $this->put($url, ['course_name' => 'Kuliah', 'credits' => 1, 'grade' => null])->assertRedirect();
    expect($calculator->forUser($user)['gpa'])->toBe('2.00');
    $this->delete(route('academic.semesters.courses.destroy', [$semester, $other]))->assertRedirect();
    expect($calculator->forUser($user)['gpa'])->toBeNull();
    $this->post(route('academic.semesters.courses.store', $semester), ['course_name' => 'Baru', 'credits' => 2, 'grade' => 'A'])->assertRedirect();
    expect($calculator->forUser($user)['gpa'])->toBe('4.00');
    $this->delete(route('academic.semesters.destroy', $semester))->assertRedirect();
    expect($calculator->forUser($user)['gpa'])->toBeNull();
    expect($calculator->forUser($user)['total_credits'])->toBe(0);
});

it('isolates the current users cumulative and semester data', function () {
    $user = User::factory()->create();
    gpaSemester($user, [['E', 2]]);
    $foreign = gpaSemester(User::factory()->create(), [['A', 6]]);
    $this->actingAs($user)->get(route('academic.semesters.index'))->assertOk()
        ->assertViewHas('gpa', fn ($summary) => $summary['gpa'] === '0.00' && $summary['graded_credits'] === 2);
    $this->get(route('academic.semesters.show', $foreign))->assertNotFound();
    $this->get(route('academic.semesters.index', ['user_id' => $foreign->user_id]))->assertOk()
        ->assertViewHas('gpa', fn ($summary) => $summary['gpa'] === '0.00');
});

it('uses bounded aggregate queries for large paginated semester collections', function () {
    $user = User::factory()->create();
    foreach (range(1, 22) as $index) {
        gpaSemester($user, [['A', 3], ['E', 2], [null, 1]]);
    }
    DB::enableQueryLog();
    $response = $this->actingAs($user)->get(route('academic.semesters.index', ['page' => 2]));
    $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => str_contains($sql, 'academic_courses'));
    DB::disableQueryLog();
    $response->assertOk()->assertViewHas('gpa', fn ($summary) => $summary['gpa'] === '2.40' && $summary['graded_credits'] === 110)
        ->assertViewHas('semesters', fn ($pages) => $pages->count() === 2 && $pages[0]->gpa_summary['gpa'] === '2.40');
    expect($queries)->toHaveCount(2);
    expect($queries->last())->toContain('limit 20')->toContain('group by');
});
