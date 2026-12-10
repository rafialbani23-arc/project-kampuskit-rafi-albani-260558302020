<?php

use App\Models\User;
use App\Services\AcademicTargetSimulator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function targetSemester(User $user, array $entries = [])
{
    $semester = $user->academicSemesters()->create(['name' => 'Semester simulasi', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    foreach ($entries as [$grade, $credits]) {
        $semester->courses()->create(['course_name' => 'Kuliah', 'credits' => $credits, 'grade' => $grade]);
    }

    return $semester;
}

it('simulates cumulative targets using genuine weighted totals rather than rounded current GPA', function () {
    $user = User::factory()->create();
    targetSemester($user, [['A', 2], ['C', 1], [null, 6]]); // Actual quality=10, GPA displays 3.33.
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '3.50', 'planned_credits' => 1])
        ->assertOk()->assertJsonPath('data.current_gpa', '3.33')->assertJsonPath('data.current_credits', 3)
        ->assertJsonPath('data.current_weighted_points_scaled', 1000)
        ->assertJsonPath('data.required_average', '4.00')->assertJsonPath('data.status', 'achievable')
        ->assertJsonPath('data.minimum_possible', '2.50')->assertJsonPath('data.maximum_possible', '3.50')
        ->assertJsonPath('data.mathematically_possible', true);
});

it('classifies impossible and secured targets with clamped effective minimums', function ($target, $status, $required, $effective, $sufficient) {
    $user = User::factory()->create();
    targetSemester($user, [['B', 3]]); // quality 9, current credits 3, next credits 3.
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => $target, 'planned_credits' => 3])
        ->assertOk()->assertJsonPath('data.status', $status)->assertJsonPath('data.required_average', $required)
        ->assertJsonPath('data.effective_minimum_average', $effective)->assertJsonPath('data.effective_minimum_is_sufficient', $sufficient);
})->with([
    ['4.00', 'impossible', '5.00', '4.00', false],
    ['1.00', 'already_secured', '-1.00', '0.00', true],
    ['1.50', 'already_secured', '0.00', '0.00', true],
    ['3.50', 'achievable', '4.00', '4.00', true],
]);

it('compares full precision even when displayed requirements round to zero or four', function ($target, $status, $display) {
    $user = User::factory()->create();
    targetSemester($user, [['B', 1]]);
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => $target, 'planned_credits' => 24])
        ->assertOk()->assertJsonPath('data.status', $status)->assertJsonPath('data.required_average', $display);
})->with([
    ['3.960001', 'impossible', '4.00'], ['0.119999', 'already_secured', '0.00'], ['0.120001', 'achievable', '0.00'],
]);

it('supports both target boundaries and credit boundaries with no existing data', function ($credits, $target, $status) {
    $user = User::factory()->create();
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => $target, 'planned_credits' => $credits])
        ->assertOk()->assertJsonPath('data.current_gpa', null)->assertJsonPath('data.current_credits', 0)
        ->assertJsonPath('data.status', $status)->assertJsonPath('data.minimum_possible', '0.00')
        ->assertJsonPath('data.maximum_possible', '4.00')->assertJsonPath('data.required_average', $target);
})->with([[1, '0.00', 'already_secured'], [24, '4.00', 'achievable'], [1, '4.00', 'achievable'], [24, '0.00', 'already_secured']]);

it('rounds required averages half up and exposes an exact rational for frontend interpretation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '3.125', 'planned_credits' => 8])
        ->assertOk()->assertJsonPath('data.required_average', '3.13')
        ->assertJsonPath('data.required_average_exact.numerator', 25000000)
        ->assertJsonPath('data.required_average_exact.denominator', 8000000)
        ->assertJsonPath('data.target_exact.numerator', 3125000);
});

it('uses ungraded course credits to simulate a partially graded semester including E', function () {
    $user = User::factory()->create();
    $semester = targetSemester($user, [['B', 3], ['E', 1], [null, 2]]); // (3*6 - 9)/2 = 4.5.
    $this->actingAs($user)->postJson(route('academic.semesters.simulate-target', $semester), ['target_gpa' => '3.00'])
        ->assertOk()->assertJsonPath('data.current_credits', 4)->assertJsonPath('data.current_gpa', '2.25')
        ->assertJsonPath('data.planned_credits', 2)->assertJsonPath('data.required_average', '4.50')
        ->assertJsonPath('data.minimum_possible', '1.50')->assertJsonPath('data.maximum_possible', '2.83')
        ->assertJsonPath('data.status', 'impossible')->assertJsonPath('data.semester_id', $semester->id);
});

it('distinguishes semester no-grades empty and fully-graded conditions', function ($entries, $status, $planned, $required) {
    $user = User::factory()->create();
    $semester = targetSemester($user, $entries);
    $this->actingAs($user)->postJson(route('academic.semesters.simulate-target', $semester), ['target_gpa' => '3.00'])
        ->assertOk()->assertJsonPath('data.status', $status)->assertJsonPath('data.planned_credits', $planned)
        ->assertJsonPath('data.required_average', $required);
})->with([
    [[[null, 3], [null, 2]], 'achievable', 5, '3.00'],
    [[], 'empty', 0, null],
    [[['A', 3], ['B', 1]], 'no_remaining_credits', 0, null],
    [[['E', 3]], 'no_remaining_credits', 0, null],
]);

it('does not trust rounded GPA when indicating whether a fully graded target is met', function () {
    $user = User::factory()->create();
    $semester = targetSemester($user, [['A', 2], ['C', 1]]); // 3.3333...
    $this->actingAs($user)->postJson(route('academic.semesters.simulate-target', $semester), ['target_gpa' => '3.333334'])
        ->assertOk()->assertJsonPath('data.current_gpa', '3.33')->assertJsonPath('data.target_met_now', false)
        ->assertJsonPath('data.status', 'no_remaining_credits');
});

it('authorizes semester ownership before validation and isolates cumulative data', function () {
    $user = User::factory()->create();
    targetSemester($user, [['E', 2]]);
    $foreign = targetSemester(User::factory()->create(), [['A', 6]]);
    $this->actingAs($user)->postJson(route('academic.semesters.simulate-target', $foreign), ['target_gpa' => '3.00'])->assertNotFound();
    $this->postJson(route('academic.semesters.simulate-target', $foreign), ['target_gpa' => 'bad'])->assertNotFound();
    $this->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '2.00', 'planned_credits' => 2])
        ->assertOk()->assertJsonPath('data.current_gpa', '0.00')->assertJsonPath('data.required_average', '4.00');
    expect(fn () => app(AcademicTargetSimulator::class)->semester($foreign, '3.00'))->toThrow(AuthorizationException::class);
});

it('requires authentication for both endpoints', function () {
    $semester = targetSemester(User::factory()->create());
    foreach ([route('academic.simulations.cumulative'), route('academic.semesters.simulate-target', $semester)] as $url) {
        $this->postJson($url, ['target_gpa' => '3.00', 'planned_credits' => 6])->assertUnauthorized();
        $this->post($url)->assertRedirect(route('login'));
    }
});

it('validates targets and planned credits on cumulative requests', function ($field, $value) {
    $this->actingAs(User::factory()->create())->postJson(route('academic.simulations.cumulative'), array_replace(['target_gpa' => '3.00', 'planned_credits' => 12], [$field => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['target_gpa', null], ['target_gpa', 'abc'], ['target_gpa', -0.01], ['target_gpa', 4.01], ['target_gpa', []],
    ['target_gpa', true], ['target_gpa', '3.0000001'], ['target_gpa', '3e0'],
    ['planned_credits', 0], ['planned_credits', 25], ['planned_credits', 2.5], ['planned_credits', null], ['planned_credits', []],
]);

it('validates semester target and rejects caller supplied remaining credits', function () {
    $user = User::factory()->create();
    $semester = targetSemester($user, [[null, 3]]);
    $url = route('academic.semesters.simulate-target', $semester);
    $this->actingAs($user)->postJson($url, ['target_gpa' => 'bad'])->assertUnprocessable()->assertJsonValidationErrors('target_gpa');
    $this->postJson($url, ['target_gpa' => 3, 'planned_credits' => 24])->assertUnprocessable()->assertJsonValidationErrors('planned_credits');
});

it('rejects forged ownership or academic totals on both endpoints', function ($field) {
    $user = User::factory()->create();
    $semester = targetSemester($user, [[null, 3]]);
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => 3, 'planned_credits' => 12, $field => 999])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->postJson(route('academic.semesters.simulate-target', $semester), ['target_gpa' => 3, $field => null])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['user_id', 'semester_id', 'academic_semester_id', 'current_gpa', 'current_credits', 'weighted_points_scaled', 'current_weighted_points_scaled', 'total_weighted_points']);

it('returns a consistent JSON contract with recommendations from the enum without writing any records', function () {
    $user = User::factory()->create();
    $semester = targetSemester($user, [['AB', 3], [null, 3]]);
    $tables = ['users', 'academic_semesters', 'academic_courses'];
    $snapshot = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->toJson()])->all();
    $before = $snapshot();
    DB::enableQueryLog();
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '3.00', 'planned_credits' => 12])
        ->assertOk()->assertJsonStructure(['data' => ['mode', 'current_gpa', 'target_gpa', 'current_credits', 'planned_credits', 'required_average', 'required_average_exact', 'effective_minimum_average', 'minimum_possible', 'maximum_possible', 'status', 'message', 'recommendations' => ['grade_scale', 'message']]])
        ->assertJsonPath('data.recommendations.grade_scale.0.grade', 'A')->assertJsonPath('data.recommendations.grade_scale.0.weight', '4.00')
        ->assertJsonPath('data.recommendations.grade_scale.6.grade', 'E')->assertJsonPath('data.recommendations.grade_scale.6.weight', '0.00');
    $this->postJson(route('academic.semesters.simulate-target', $semester), ['target_gpa' => '3.00'])->assertOk();
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => preg_match('/^\s*(insert|update|delete|replace|create|alter|drop)\b/i', $sql)))->toHaveCount(0);
    expect($queries->filter(fn ($sql) => str_contains($sql, 'academic_courses')))->toHaveCount(2);
    expect($snapshot())->toEqual($before);
});

it('retains CSRF protection for simulator endpoints', function () {
    $user = User::factory()->create();
    $semester = targetSemester($user);
    $this->actingAs($user);
    $this->app['env'] = 'local';
    try {
        foreach ([route('academic.simulations.cumulative'), route('academic.semesters.simulate-target', $semester)] as $url) {
            $this->postJson($url, ['target_gpa' => 3, 'planned_credits' => 6])->assertStatus(419);
        }
    } finally {
        $this->app['env'] = 'testing';
    }
});

it('rounds the effective minimum upward without overstating the ordinary display precision', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '3.333333', 'planned_credits' => 3])
        ->assertOk()->assertJsonPath('data.required_average', '3.33')->assertJsonPath('data.effective_minimum_average', '3.34')
        ->assertJsonPath('data.status', 'achievable');
});
