<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('keeps login CRUD GPA progress and simulations consistent throughout an academic journey', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    academicStaff($user);
    $foreign = User::factory()->create()->academicSemesters()->create(['name' => 'Semester asing', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $foreign->courses()->create(['course_name' => 'Kelas asing', 'credits' => 6, 'grade' => 'A']);
    $this->get(route('academic.semesters.index'))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-password'])->assertRedirect(route('academic.semesters.index'));
    $this->assertAuthenticatedAs($user);
    $this->get(route('academic.semesters.index'))->assertOk()->assertViewHas('gpa', fn ($summary) => $summary['gpa'] === null);
    $this->post(route('academic.semesters.store'), ['name' => 'Semester pertama', 'academic_year' => '2026/2027', 'semester_number' => 1])->assertRedirect();
    $semester = $user->academicSemesters()->sole();
    $this->put(route('academic.semesters.update', $semester), ['name' => 'Semester revisi', 'academic_year' => '2026/2027', 'semester_number' => 2])->assertRedirect();
    foreach ([['A', 2], ['C', 1], [null, 3]] as [$grade, $credits]) {
        $this->post(route('academic.semesters.courses.store', $semester), ['course_name' => 'Kuliah', 'credits' => $credits, 'grade' => $grade])->assertRedirect();
    }
    $assertAll = function (?string $gpa, int $graded, int $weighted) use ($semester) {
        $response = $this->get(route('academic.semesters.index'))->assertOk()->assertDontSee('Semester asing');
        expect($response->viewData('gpa')['gpa'])->toBe($gpa);
        expect($response->viewData('gpa')['weighted_points_scaled'])->toBe($weighted);
        expect($response->viewData('progress')['points'][0]['semester_gpa'])->toBe($gpa);
        expect($response->viewData('progress')['points'][0]['cumulative_gpa'])->toBe($gpa);
        expect($response->viewData('semesters')[0]->gpa_summary['gpa'])->toBe($gpa);
        $this->get(route('academic.semesters.show', $semester))->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['gpa'] === $gpa && $summary['graded_credits'] === $graded);
        $this->get(route('academic.simulator'))->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['gpa'] === $gpa);
        $this->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '3.50', 'planned_credits' => 1])
            ->assertOk()->assertJsonPath('data.current_gpa', $gpa)->assertJsonPath('data.current_credits', $graded)
            ->assertJsonPath('data.current_weighted_points_scaled', $weighted);
        $this->postJson(route('academic.semesters.simulate-target', $semester), ['target_gpa' => '3.50'])
            ->assertOk()->assertJsonPath('data.current_gpa', $gpa)->assertJsonPath('data.current_weighted_points_scaled', $weighted);
    };
    $assertAll('3.33', 3, 1000); // 10 / 3, not reconstructed from 3.33.
    $this->postJson(route('academic.simulations.cumulative'), ['target_gpa' => '3.50', 'planned_credits' => 1])
        ->assertJsonPath('data.required_average', '4.00');
    $course = $semester->courses()->orderBy('id')->first();
    $this->put(route('academic.semesters.courses.update', [$semester, $course]), ['course_name' => 'Kuliah revisi', 'credits' => 2, 'grade' => 'E'])->assertRedirect();
    $assertAll('0.67', 3, 200); // E remains in the denominator.
    $this->put(route('academic.semesters.courses.update', [$semester, $course]), ['course_name' => 'Kuliah revisi', 'credits' => 6, 'grade' => null])->assertRedirect();
    $assertAll('2.00', 1, 200); // Null excluded despite increased credits.
    $gradedCourse = $semester->courses()->whereNotNull('grade')->sole();
    $this->delete(route('academic.semesters.courses.destroy', [$semester, $gradedCourse]))->assertRedirect();
    $assertAll(null, 0, 0);
    $this->assertModelExists($foreign);
    expect($foreign->courses()->sole()->grade)->toBe('A');
});

it('renders unique IDs resolvable aria references and labels across every academic form', function () {
    $user = User::factory()->create();
    $semester = $user->academicSemesters()->create(['name' => 'Semester', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $course = $semester->courses()->create(['course_name' => 'Kelas', 'credits' => 3, 'grade' => 'B']);
    $urls = [route('academic.semesters.index'), route('academic.semesters.create'), route('academic.semesters.edit', $semester),
        route('academic.semesters.show', $semester), route('academic.semesters.courses.create', $semester),
        route('academic.semesters.courses.edit', [$semester, $course]), route('academic.simulator')];
    foreach ($urls as $url) {
        $response = $this->actingAs(academicStaff($user))->get($url)->assertOk();
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new DOMXPath($dom);
        $seen = [];
        foreach ($xpath->query('//*[@id]') as $element) {
            $id = $element->getAttribute('id');
            expect(in_array($id, $seen, true))->toBeFalse();
            $seen[] = $id;
        }
        foreach ($xpath->query('//*[@aria-describedby or @aria-labelledby]') as $element) {
            foreach (['aria-describedby', 'aria-labelledby'] as $attribute) {
                foreach (preg_split('/\s+/', trim($element->getAttribute($attribute)), -1, PREG_SPLIT_NO_EMPTY) as $id) {
                    expect(in_array($id, $seen, true))->toBeTrue();
                }
            }
        }
        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " academic-workspace ")]//input[not(@type="hidden")] | //*[contains(concat(" ", normalize-space(@class), " "), " academic-workspace ")]//select') as $control) {
            expect($xpath->query('//label[@for="'.$control->getAttribute('id').'"]')->length > 0 || $control->hasAttribute('aria-label'))->toBeTrue();
        }
    }
});

it('keeps overview query counts bounded and read only regardless of the displayed semester page', function () {
    $user = User::factory()->create();
    foreach (range(1, 30) as $index) {
        $semester = $user->academicSemesters()->create(['name' => 'Semester '.$index, 'academic_year' => '2026/2027', 'semester_number' => 1]);
        $semester->courses()->create(['course_name' => 'Kelas', 'credits' => 3, 'grade' => 'AB']);
    }
    DB::enableQueryLog();
    $this->actingAs($user)->get(route('academic.semesters.index', ['page' => 2]))->assertOk()
        ->assertViewHas('gpa', fn ($summary) => $summary['gpa'] === '3.50' && $summary['graded_credits'] === 90);
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => str_contains($sql, 'academic_courses')))->toHaveCount(2);
    expect($queries->filter(fn ($sql) => preg_match('/^\s*(insert|update|delete|replace|create|alter|drop)\b/i', $sql)))->toHaveCount(0);
});
