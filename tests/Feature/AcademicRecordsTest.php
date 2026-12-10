<?php

use App\Enums\AcademicGrade;
use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function semesterData(): array
{
    return ['name' => 'Semester 1', 'academic_year' => '2026/2027', 'semester_number' => 1];
}
function courseData(): array
{
    return ['course_name' => 'Basis Data', 'course_code' => 'IF101', 'credits' => 3, 'grade' => 'AB'];
}
function academicFixture(): array
{
    $user = User::factory()->create();
    $semester = $user->academicSemesters()->create(semesterData());
    $course = $semester->courses()->create(courseData());

    return [$user, $semester, $course];
}

it('allows authorized staff to create read update and delete a semester', function () {
    $user = User::factory()->create();
    $this->actingAs(academicStaff($user))->get('/academic/semesters/create')->assertOk()->assertSee('name="_token"', false);
    $this->post('/academic/semesters', semesterData())->assertRedirect();
    $semester = $user->academicSemesters()->sole();
    expect($semester->user->is($user))->toBeTrue();
    $this->get('/academic/semesters')->assertOk()->assertSee($semester->name);
    $this->get('/academic/semesters/'.$semester->id)->assertOk();
    $this->get('/academic/semesters/'.$semester->id.'/edit')->assertOk();
    $this->put('/academic/semesters/'.$semester->id, array_replace(semesterData(), ['name' => 'Semester baru']))->assertRedirect();
    expect($semester->fresh()->name)->toBe('Semester baru');
    $this->delete('/academic/semesters/'.$semester->id)->assertRedirect('/academic/semesters');
    $this->assertModelMissing($semester);
});

it('allows authorized staff to manage courses without affecting other academic data', function () {
    [$user, $semester] = academicFixture();
    [, $otherSemester, $otherCourse] = academicFixture();
    $url = '/academic/semesters/'.$semester->id.'/courses';
    $this->actingAs(academicStaff($user))->get($url)->assertRedirect();
    $this->get($url.'/create')->assertOk()->assertSee('name="_token"', false);
    $this->post($url, array_replace(courseData(), ['grade' => null]))->assertRedirect();
    $course = $semester->courses()->latest('id')->first();
    expect($course->gradePoints())->toBeNull();
    expect($course->academicSemester->is($semester))->toBeTrue();
    $this->get($url.'/'.$course->id)->assertOk()->assertSee('Nilai belum tersedia');
    $this->get($url.'/'.$course->id.'/edit')->assertOk();
    $this->patch($url.'/'.$course->id, array_replace(courseData(), ['grade' => 'A', 'credits' => 6]))->assertRedirect();
    expect($course->fresh()->gradePoints())->toBe(400);
    expect($course->fresh()->credits)->toBe(6);
    $this->delete($url.'/'.$course->id)->assertRedirect();
    $this->assertModelMissing($course);
    $this->assertModelExists($otherSemester);
    $this->assertModelExists($otherCourse);
});

it('validates semester input for both writes', function ($field, $value) {
    [$user, $semester] = academicFixture();
    $data = array_replace(semesterData(), [$field => $value]);
    $this->actingAs(academicStaff($user))->postJson('/academic/semesters', $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->putJson('/academic/semesters/'.$semester->id, $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    expect($semester->fresh()->name)->toBe('Semester 1');
})->with([
    ['name', ''], ['name', str_repeat('a', 256)], ['name', []],
    ['academic_year', '2026/2028'], ['academic_year', '2026/2026'], ['academic_year', '2026-2027'], ['academic_year', '26/27'], ['academic_year', []],
    ['semester_number', 0], ['semester_number', 15], ['semester_number', 1.5], ['semester_number', null],
]);

it('validates course input for both writes', function ($field, $value) {
    [$user, $semester, $course] = academicFixture();
    $url = '/academic/semesters/'.$semester->id.'/courses';
    $data = array_replace(courseData(), [$field => $value]);
    $this->actingAs(academicStaff($user))->postJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->putJson($url.'/'.$course->id, $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    expect($course->fresh()->grade)->toBe('AB');
})->with([
    ['course_name', ''], ['course_name', str_repeat('a', 256)], ['course_code', []], ['course_code', str_repeat('x', 256)],
    ['credits', 0], ['credits', 7], ['credits', 1.5], ['credits', null],
    ['grade', 'F'], ['grade', 'a'], ['grade', []], ['grade', 4],
]);

it('uses the single integer grade scale for all supported grades', function ($grade, $points) {
    [$user, $semester] = academicFixture();
    $this->actingAs(academicStaff($user))->post('/academic/semesters/'.$semester->id.'/courses', array_replace(courseData(), ['grade' => $grade, 'credits' => 1]))->assertRedirect();
    expect($semester->courses()->latest('id')->first()->gradePoints())->toBe($points);
    expect(AcademicGrade::from($grade)->points())->toBe($points);
    expect(AcademicGrade::SCALE)->toBe(100);
})->with([['A', 400], ['AB', 350], ['B', 300], ['BC', 250], ['C', 200], ['D', 100], ['E', 0]]);

it('blocks all cross user semester and course access', function () {
    [, $semester, $course] = academicFixture();
    $user = User::factory()->create();
    $url = '/academic/semesters/'.$semester->id;
    $this->actingAs($user)->get('/academic/semesters')->assertOk()->assertDontSee($semester->name);
    foreach ([$url, $url.'/edit', $url.'/courses', $url.'/courses/create', $url.'/courses/'.$course->id, $url.'/courses/'.$course->id.'/edit'] as $path) {
        $this->get($path)->assertNotFound();
    }
    $this->putJson($url, semesterData())->assertNotFound();
    $this->deleteJson($url)->assertNotFound();
    $this->postJson($url.'/courses', courseData())->assertNotFound();
    $this->putJson($url.'/courses/'.$course->id, courseData())->assertNotFound();
    $this->deleteJson($url.'/courses/'.$course->id)->assertNotFound();
    $this->assertModelExists($semester);
    $this->assertModelExists($course);
});

it('rejects courses routed under the wrong semester even for the same owner', function () {
    [$user, $semester, $course] = academicFixture();
    $second = $user->academicSemesters()->create(semesterData());
    $url = '/academic/semesters/'.$second->id.'/courses/'.$course->id;
    $this->actingAs($user)->get($url)->assertNotFound();
    $this->get($url.'/edit')->assertNotFound();
    $this->putJson($url, courseData())->assertNotFound();
    $this->deleteJson($url)->assertNotFound();
    expect($course->fresh()->academic_semester_id)->toBe($semester->id);
});

it('requires authentication on every resource action', function () {
    [, $semester, $course] = academicFixture();
    $url = '/academic/semesters/'.$semester->id;
    foreach (['/academic/semesters', '/academic/semesters/create', $url, $url.'/edit', $url.'/courses', $url.'/courses/create', $url.'/courses/'.$course->id, $url.'/courses/'.$course->id.'/edit'] as $path) {
        $this->get($path)->assertRedirect('/login');
    }
    foreach ([['POST', '/academic/semesters'], ['PUT', $url], ['DELETE', $url], ['POST', $url.'/courses'], ['PUT', $url.'/courses/'.$course->id], ['DELETE', $url.'/courses/'.$course->id]] as [$method, $path]) {
        $this->call($method, $path)->assertRedirect('/login');
    }
});

it('rejects forged ownership and parent IDs on create and update', function () {
    [$user, $semester, $course] = academicFixture();
    $this->actingAs(academicStaff($user))->postJson('/academic/semesters', semesterData() + ['user_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('user_id');
    $this->putJson('/academic/semesters/'.$semester->id, semesterData() + ['user_id' => null])->assertUnprocessable()->assertJsonValidationErrors('user_id');
    foreach (['user_id', 'academic_semester_id'] as $field) {
        $url = '/academic/semesters/'.$semester->id.'/courses';
        $this->postJson($url, courseData() + [$field => 999])->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->putJson($url.'/'.$course->id, courseData() + [$field => null])->assertUnprocessable()->assertJsonValidationErrors($field);
    }
    expect((new AcademicSemester)->isFillable('user_id'))->toBeFalse();
    expect((new AcademicCourse)->isFillable('academic_semester_id'))->toBeFalse();
});

it('enforces foreign keys and cascades without affecting other users', function () {
    [$user, $semester, $course] = academicFixture();
    [, $otherSemester, $otherCourse] = academicFixture();
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    expect((int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys)->toBe(1);
    expect(fn () => DB::table('academic_courses')->insert(['academic_semester_id' => 999999, 'course_name' => 'Orphan', 'credits' => 3]))->toThrow(QueryException::class);
    $this->actingAs(academicStaff($user))->delete('/academic/semesters/'.$semester->id)->assertRedirect();
    $this->assertModelMissing($course);
    $this->assertModelExists($otherCourse);
    $this->assertModelExists($otherSemester);
});

it('supports repeating a course in another semester and optional fields', function () {
    [$user, $semester] = academicFixture();
    $other = $user->academicSemesters()->create(array_replace(semesterData(), ['semester_number' => 14]));
    $this->actingAs(academicStaff($user))->post('/academic/semesters/'.$other->id.'/courses', ['course_name' => 'Basis Data', 'credits' => 6])->assertRedirect();
    $course = $other->courses()->sole();
    expect($course->grade)->toBeNull();
    expect($course->course_code)->toBeNull();
});

it('escapes user controlled academic text in lists details and edit forms', function () {
    [$user, $semester, $course] = academicFixture();
    $script = '<script>alert("xss")</script>';
    $semester->update(['name' => $script]);
    $course->update(['course_name' => $script, 'course_code' => $script]);
    $base = '/academic/semesters/'.$semester->id;
    foreach (['/academic/semesters', $base, $base.'/edit', $base.'/courses/'.$course->id, $base.'/courses/'.$course->id.'/edit'] as $path) {
        $this->actingAs(academicStaff($user))->get($path)->assertOk()->assertSee($script)->assertDontSee($script, false);
    }
});

it('requires CSRF for every academic mutation', function ($resource, $method) {
    [$user, $semester, $course] = academicFixture();
    $url = '/academic/semesters';
    if ($resource === 'course') {
        $url .= '/'.$semester->id.'/courses';
    }
    if ($method !== 'POST') {
        $url .= '/'.($resource === 'course' ? $course->id : $semester->id);
    }
    $this->actingAs($user);
    $this->app['env'] = 'local';
    try {
        $this->call($method, $url, $resource === 'course' ? courseData() : semesterData())->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    $this->assertModelExists($semester);
    $this->assertModelExists($course);
})->with(['semester', 'course'])->with(['POST', 'PUT', 'PATCH', 'DELETE']);
