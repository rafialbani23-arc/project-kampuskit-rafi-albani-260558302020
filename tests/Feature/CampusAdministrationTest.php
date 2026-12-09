<?php

use App\Livewire\Campus\Hotline;
use App\Livewire\Campus\HotlineEditor;
use App\Livewire\Campus\Opportunities;
use App\Livewire\CreateTask;
use App\Livewire\EditTask;
use App\Livewire\ResourceForm;
use App\Livewire\WorkspaceIndex;
use App\Models\AcademicCourse;
use App\Models\EmergencyContact;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\AcademicGpaCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function campusOfficer(string $role = User::ROLE_ADMIN): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    return $user;
}

function officialAcademicData(): array
{
    $student = User::factory()->create();
    $semester = $student->academicSemesters()->create(['name' => 'Semester 1', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $course = $semester->courses()->create(['course_name' => 'Kalkulus', 'credits' => 3, 'grade' => 'B']);

    return [$student, $semester, $course];
}

it('keeps student academic records readable and protects every write entry point', function () {
    [$student, $semester, $course] = officialAcademicData();
    $this->actingAs($student)->get('/academic/semesters')->assertOk()->assertDontSee('Tambah semester');
    $this->get(route('academic.semesters.show', $semester))->assertOk()->assertSee('Kalkulus')->assertDontSee('Edit semester')->assertDontSee('Hapus semester');
    $this->get(route('academic.semesters.courses.show', [$semester, $course]))->assertOk()->assertDontSee('Edit mata kuliah');
    foreach (['/academic/semesters/create', "/academic/semesters/{$semester->id}/edit", "/academic/semesters/{$semester->id}/courses/create", "/academic/semesters/{$semester->id}/courses/{$course->id}/edit"] as $path) {
        $this->get($path)->assertForbidden();
    }
    foreach (['post' => '/academic/semesters', 'put' => "/academic/semesters/{$semester->id}", 'delete' => "/academic/semesters/{$semester->id}"] as $method => $path) {
        $this->$method($path)->assertForbidden();
    }
    $url = route('academic.semesters.courses.update', [$semester, $course]);
    $this->put($url, ['grade' => 'A'])->assertForbidden();
    $this->delete($url)->assertForbidden();
    Livewire::actingAs($student)->test(ResourceForm::class, ['resource' => 'semesters'])->assertForbidden();
    Livewire::test(ResourceForm::class, ['resource' => 'courses', 'recordId' => $course->id, 'parentId' => $semester->id])->assertForbidden();
    Livewire::test(WorkspaceIndex::class, ['resource' => 'semesters'])->call('deleteRecord', $semester->id)->assertForbidden();
    expect($course->fresh()->grade)->toBe('B');
});

it('allows authorized academic staff to manage a selected student and records accurate grade history', function () {
    [$student, $semester, $course] = officialAcademicData();
    $officer = campusOfficer();
    $this->actingAs($officer)->get(route('admin.students.index'))->assertOk()->assertSee($student->name);
    $this->get(route('admin.students.show', $student))->assertOk();
    $url = route('admin.students.semesters.courses.update', [$student, $semester, $course]);
    $data = ['course_name' => 'Kalkulus', 'credits' => 4, 'grade' => 'A', 'reason' => 'Koreksi hasil ujian'];
    $this->put($url, $data)->assertRedirect(route('admin.students.semesters.show', [$student, $semester]));
    $log = DB::table('academic_audit_logs')->sole();
    expect($log->actor_id)->toBe($officer->id)->and($log->student_id)->toBe($student->id)
        ->and(json_decode($log->before, true)['grade'])->toBe('B')->and(json_decode($log->after, true)['grade'])->toBe('A')
        ->and($log->reason)->toBe('Koreksi hasil ujian');
    expect(app(AcademicGpaCalculator::class)->forUser($student)['gpa'])->toBe('4.00');
    $this->put($url, $data)->assertRedirect();
    expect(DB::table('academic_audit_logs')->count())->toBe(1);
    $this->delete(route('admin.students.semesters.destroy', [$student, $semester]), ['reason' => 'Semester tercatat ganda'])->assertRedirect();
    expect(AcademicCourse::find($course->id))->toBeNull()->and(DB::table('academic_audit_logs')->count())->toBe(3);
    $this->get(route('admin.students.show', $student))->assertOk()->assertSee('Koreksi hasil ujian')->assertSee('Semester tercatat ganda');
});

it('rejects nested student and semester mismatches without changing records', function () {
    [$student, $semester, $course] = officialAcademicData();
    [$other, $otherSemester] = officialAcademicData();
    $this->actingAs(campusOfficer());
    $this->get(route('admin.students.semesters.show', [$other, $semester]))->assertNotFound();
    $this->putJson(route('admin.students.semesters.courses.update', [$student, $otherSemester, $course]), ['grade' => 'A'])->assertNotFound();
    $this->delete(route('admin.students.semesters.courses.destroy', [$other, $semester, $course]), ['reason' => 'Invalid nesting'])->assertNotFound();
    expect($course->fresh()->grade)->toBe('B');
});

it('validates school academic writes using the existing grade year and credits rules', function ($field, $value) {
    [$student, $semester, $course] = officialAcademicData();
    $this->actingAs(campusOfficer())->putJson(route('admin.students.semesters.courses.update', [$student, $semester, $course]), array_replace(['course_name' => 'Kalkulus', 'credits' => 3, 'grade' => 'A', 'reason' => 'Koreksi nilai'], [$field => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    expect($course->fresh()->grade)->toBe('B')->and(DB::table('academic_audit_logs')->count())->toBe(0);
})->with([['grade', 'Z'], ['credits', 7], ['credits', 0], ['course_name', ''], ['reason', ''], ['user_id', 999], ['academic_semester_id', 999]]);

it('rolls back academic changes when writing the audit fails', function () {
    [$student, $semester, $course] = officialAcademicData();
    DB::unprepared("CREATE TRIGGER reject_audit BEFORE INSERT ON academic_audit_logs BEGIN SELECT RAISE(ABORT, 'audit unavailable'); END");
    $this->actingAs(campusOfficer())->putJson(route('admin.students.semesters.courses.update', [$student, $semester, $course]), ['course_name' => 'Kalkulus', 'credits' => 3, 'grade' => 'A', 'reason' => 'Koreksi nilai'])->assertStatus(500);
    expect($course->fresh()->grade)->toBe('B');
});

it('keeps unrelated private student content inaccessible to academic staff and admins', function ($role) {
    [$student] = officialAcademicData();
    $task = $student->tasks()->create(['title' => 'Private task']);
    $this->actingAs(campusOfficer($role))->get(route('tasks.show', $task))->assertNotFound();
    $this->delete(route('tasks.destroy', $task))->assertNotFound();
})->with([User::ROLE_ADMIN, 'academic_staff']);

it('denies legacy staff administrative permission and uses student login destination', function () {
    $staff = campusOfficer('academic_staff');
    $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    $this->get('/admin/students')->assertForbidden();
    $this->get('/admin')->assertForbidden();
    $this->get(route('admin.users.edit', $staff))->assertForbidden();
    $this->get('/opportunities/create')->assertForbidden();
});

it('allows only admins to change account roles with password and explicit confirmation', function () {
    $admin = campusOfficer(User::ROLE_ADMIN);
    $student = User::factory()->create();
    $password = $student->password;
    $this->actingAs($admin)->get(route('admin.users.edit', $student))->assertOk();
    $url = route('admin.users.update', $student);
    $this->put($url, ['role' => User::ROLE_ADMIN, 'current_password' => 'wrong', 'confirm_access' => '1'])->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password');
    $this->put($url, ['role' => User::ROLE_ADMIN, 'current_password' => 'password'])->assertSessionHasErrors('confirm_access');
    $this->put($url, ['role' => User::ROLE_ADMIN, 'current_password' => 'password', 'confirm_access' => '1'])->assertRedirect();
    expect($student->fresh()->role)->toBe(User::ROLE_ADMIN)->and($student->fresh()->password)->toBe($password);
    $this->put(route('admin.users.update', $admin), ['role' => User::ROLE_USER, 'current_password' => 'password', 'confirm_access' => '1'])->assertSessionHasErrors('role');
    expect($admin->fresh()->isAdmin())->toBeTrue();
    $this->actingAs(User::factory()->create())->put($url, ['role' => 'admin'])->assertForbidden();
});

it('preserves existing personal tasks while recipients update official task progress', function () {
    $student = User::factory()->create();
    $other = User::factory()->create();
    $staff = campusOfficer();
    $this->actingAs($staff)->post(route('admin.assignments.store'), ['student_id' => $student->id, 'title' => 'Tugas kampus', 'description' => 'Kerjakan bab 1', 'priority' => 'high', 'status' => 'todo', 'deadline' => '2026-12-01'])->assertRedirect();
    $task = $student->tasks()->sole();
    expect($task->is_official)->toBeTrue()->and($task->assigned_by)->toBe($staff->id);
    $this->actingAs($student)->get(route('tasks.show', $task))->assertOk()->assertSee('Tugas kampus')->assertDontSee('Edit tugas');
    $this->put(route('tasks.update', $task), ['title' => 'Altered'])->assertForbidden();
    $this->delete(route('tasks.destroy', $task))->assertForbidden();
    Livewire::actingAs($student)->test(EditTask::class, ['task' => $task])->assertForbidden();
    $this->patchJson(route('tasks.status', $task), ['status' => 'done', 'is_official' => false, 'assigned_by' => $student->id])->assertOk();
    expect($task->fresh()->status)->toBe('done')->and($task->fresh()->is_official)->toBeTrue()->and($task->fresh()->title)->toBe('Tugas kampus');
    $this->actingAs($other)->patchJson(route('tasks.status', $task), ['status' => 'todo'])->assertNotFound();
    Livewire::actingAs($student)->test(CreateTask::class)->assertForbidden();
    $student->tasks()->create(['title' => 'Belajar mandiri']);
    $personal = $student->tasks()->where('title', 'Belajar mandiri')->sole();
    expect($personal->is_official)->toBeFalse();
    $this->actingAs($staff)->get(route('admin.assignments.edit', $personal))->assertNotFound();
});

it('restricts catalog publication to administrators and preserves student bookmarking', function () {
    $student = User::factory()->create();
    $admin = campusOfficer(User::ROLE_ADMIN);
    $this->actingAs($student)->get('/opportunities')->assertOk()->assertDontSee('href="'.route('campus.opportunities.create').'"', false);
    $this->get('/opportunities/create')->assertForbidden();
    Livewire::actingAs($student)->test(Opportunities::class)->call('save')->assertForbidden();
    $opportunity = Opportunity::forceCreate(['user_id' => $admin->id, 'title' => 'Peluang kampus', 'type' => 'internship', 'organization' => 'Kampus', 'description' => 'Informasi terperinci']);
    Livewire::actingAs($student)->test(Opportunities::class)->call('mark', $opportunity->id, 'saved')->assertHasNoErrors();
    Livewire::test(Opportunities::class)->call('delete', $opportunity->id)->assertForbidden();
    $this->actingAs($admin)->get(route('campus.opportunities.edit', $opportunity))->assertOk();
});

it('limits public contacts to admins while preserving private contacts and privacy', function () {
    $student = User::factory()->create();
    $admin = campusOfficer(User::ROLE_ADMIN);
    Livewire::actingAs($student)->test(Hotline::class)->set('form.visibility', 'public')->call('save')->assertForbidden();
    Livewire::actingAs($student)->test(Hotline::class)->set('form.name', 'Kontak keluarga')->set('form.phone', '0800000000')->call('save')->assertForbidden();
    EmergencyContact::forceCreate(['user_id' => $student->id, 'name' => 'Kontak keluarga', 'phone' => '0800000000', 'category' => 'personal', 'visibility' => 'private']);
    $contact = EmergencyContact::sole();
    $this->actingAs($admin)->get(route('campus.hotline.edit', $contact))->assertNotFound();
    Livewire::actingAs($admin)->test(Hotline::class)->set('form.name', 'Layanan terverifikasi')->set('form.phone', '0800000001')->set('form.visibility', 'public')->call('save')->assertHasErrors('form.source_url');
});

it('requires login for every new administration area', function ($path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/admin/students', '/admin/assignments', '/admin/users/1/edit']);

it('keeps migrations additive and prevents writes while the audit migration is pending', function () {
    [$student, $semester, $course] = officialAcademicData();
    Schema::drop('academic_audit_logs');
    $this->actingAs(campusOfficer())->putJson(route('admin.students.semesters.courses.update', [$student, $semester, $course]), ['course_name' => 'Kalkulus', 'credits' => 3, 'grade' => 'A', 'reason' => 'Koreksi nilai'])->assertStatus(503);
    expect($course->fresh()->grade)->toBe('B')->and(User::find($student->id))->not->toBeNull();
});

it('creates and updates selected student semesters with existing year validation', function () {
    $student = User::factory()->create();
    $this->actingAs(campusOfficer(User::ROLE_ADMIN));
    $data = ['name' => 'Semester resmi', 'academic_year' => '2026/2027', 'semester_number' => 1, 'reason' => 'Pencatatan semester baru'];
    $this->post(route('admin.students.semesters.store', $student), $data)->assertRedirect();
    $semester = $student->academicSemesters()->sole();
    $this->postJson(route('admin.students.semesters.store', $student), array_replace($data, ['academic_year' => '2026/2028']))->assertUnprocessable()->assertJsonValidationErrors('academic_year');
    $this->put(route('admin.students.semesters.update', [$student, $semester]), array_replace($data, ['name' => 'Semester diperbarui']))->assertRedirect();
    expect($semester->fresh()->name)->toBe('Semester diperbarui')->and(DB::table('academic_audit_logs')->count())->toBe(2);
    $this->post(route('admin.students.semesters.courses.store', [$student, $semester]), ['course_name' => 'Pengantar', 'credits' => 2, 'grade' => 'E', 'reason' => 'Pencatatan hasil ujian'])->assertRedirect();
    expect(app(AcademicGpaCalculator::class)->forUser($student)['gpa'])->toBe('0.00');
});

it('renders every administration form with labels csrf and escaped student names', function () {
    [$student, $semester, $course] = officialAcademicData();
    $student->update(['name' => '<script>student()</script>']);
    $this->actingAs(campusOfficer(User::ROLE_ADMIN));
    foreach ([route('admin.students.semesters.create', $student), route('admin.students.semesters.edit', [$student, $semester]), route('admin.students.semesters.courses.create', [$student, $semester]), route('admin.students.semesters.courses.edit', [$student, $semester, $course]), route('admin.users.edit', $student), route('admin.assignments.create', ['student' => $student->id])] as $url) {
        $response = $this->get($url)->assertOk()->assertSee('name="_token"', false)->assertDontSee('<script>student()</script>', false);
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//main//input[not(@type="hidden") and not(@type="checkbox")]|//main//select|//main//textarea') as $input) {
            expect($xpath->query('//label[@for="'.$input->getAttribute('id').'"]')->length)->toBe(1);
        }
    }
});

it('keeps student administration paginated searchable and limited to student accounts', function () {
    $staff = campusOfficer();
    $admin = campusOfficer(User::ROLE_ADMIN);
    User::factory()->count(21)->create();
    $this->actingAs($staff)->get(route('admin.students.index'))->assertOk()->assertViewHas('students', fn ($students) => $students->total() === 21 && $students->count() === 20);
    $this->get(route('admin.students.index', ['q' => '%_']))->assertOk()->assertViewHas('students', fn ($students) => $students->isEmpty());
    $this->get(route('admin.students.show', $admin))->assertNotFound();
});

it('denies all administration operations to students', function () {
    [$student, $semester, $course] = officialAcademicData();
    $this->actingAs($student);
    foreach ([route('admin.students.index'), route('admin.students.show', $student), route('admin.students.semesters.create', $student), route('admin.students.semesters.courses.edit', [$student, $semester, $course]), route('admin.assignments.index'), route('admin.users.edit', $student), route('admin.moderation.index')] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->post(route('admin.students.semesters.store', $student), [])->assertForbidden();
    $this->put(route('admin.students.semesters.courses.update', [$student, $semester, $course]), [])->assertForbidden();
    $this->delete(route('admin.students.semesters.destroy', [$student, $semester]), [])->assertForbidden();
    $this->post(route('admin.assignments.store'), [])->assertForbidden();
    $this->put(route('admin.users.update', $student), [])->assertForbidden();
});

it('rechecks staff authority during livewire hydration', function () {
    $staff = campusOfficer();
    $semester = $staff->academicSemesters()->create(['name' => 'Semester uji', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $form = Livewire::actingAs($staff)->test(ResourceForm::class, ['resource' => 'courses', 'parentId' => $semester->id]);
    $staff->forceFill(['role' => User::ROLE_USER])->save();
    $form->call('save')->assertForbidden();
    expect($semester->courses()->count())->toBe(0);
});

it('allows only admin publication of public contacts with a source', function () {
    $admin = campusOfficer(User::ROLE_ADMIN);
    $student = User::factory()->create();
    Livewire::actingAs($admin)->test(Hotline::class)->set('form.name', 'Kontak layanan contoh')->set('form.phone', '0800000000')->set('form.visibility', 'public')->set('form.source_url', 'https://example.org/services')->call('save')->assertHasNoErrors();
    $record = EmergencyContact::sole();
    Livewire::actingAs($student)->test(Hotline::class)->set('tab', 'public')->assertSee('Kontak layanan contoh')->call('edit', $record->id)->assertNotFound();
    // A legacy public contribution cannot bypass moderation by becoming private first.
    $record->forceFill(['user_id' => $student->id, 'visibility' => 'private'])->save();
    $editor = Livewire::actingAs($student)->test(HotlineEditor::class, ['recordId' => $record->id]);
    $record->update(['visibility' => 'public']);
    $editor->set('form.visibility', 'private')->call('save')->assertNotFound();
});

it('moderates public notes with an audit trail while preserving private notes', function () {
    $student = User::factory()->create();
    $public = $student->notes()->create(['title' => 'PUBLIC moderation sample', 'content' => 'Isi publik', 'visibility' => 'public']);
    $private = $student->notes()->create(['title' => 'PRIVATE secret', 'content' => 'Isi rahasia', 'visibility' => 'private']);
    $admin = campusOfficer(User::ROLE_ADMIN);
    $this->actingAs($admin)->get(route('admin.moderation.index'))->assertOk()->assertSee($public->title)->assertDontSee($private->title);
    $this->delete(route('admin.moderation.destroy', ['notes', $private->id]), ['reason' => 'Uji larangan akses'])->assertNotFound();
    $this->delete(route('admin.moderation.destroy', ['notes', $public->id]), ['reason' => 'Konten melanggar aturan'])->assertRedirect();
    expect($public->fresh())->not->toBeNull()->and($private->fresh())->not->toBeNull();
    expect(DB::table('academic_audit_logs')->where('subject_type', 'moderation_notes')->count())->toBe(1);
    $this->get(route('admin.audit.index', ['type' => 'moderation_notes']))->assertOk()->assertSee('Konten melanggar aturan')->assertDontSee($private->title);
    $this->actingAs($student)->delete(route('admin.moderation.destroy', ['notes', $private->id]), ['reason' => 'Uji bypass'])->assertForbidden();
    $this->get(route('admin.audit.index'))->assertForbidden();
});

it('retains csrf protection for administration mutations', function () {
    [$student, $semester, $course] = officialAcademicData();
    $admin = campusOfficer(User::ROLE_ADMIN);
    $this->actingAs($admin);
    $this->app['env'] = 'local';
    try {
        $this->post(route('admin.students.semesters.store', $student), [])->assertStatus(419);
        $this->put(route('admin.users.update', $student), [])->assertStatus(419);
        $this->delete(route('admin.students.semesters.courses.destroy', [$student, $semester, $course]), [])->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($course->fresh())->not->toBeNull();
});

it('shows student semesters in academic chronological order regardless of insertion order', function () {
    $student = User::factory()->create();
    $laterYear = $student->academicSemesters()->create(['name' => 'Tahun berikutnya', 'academic_year' => '2027/2028', 'semester_number' => 1]);
    $second = $student->academicSemesters()->create(['name' => 'Semester lanjutan', 'academic_year' => '2026/2027', 'semester_number' => 2]);
    $first = $student->academicSemesters()->create(['name' => 'Semester awal', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $this->actingAs(campusOfficer())->get(route('admin.students.show', $student))
        ->assertOk()
        ->assertViewHas('semesters', fn ($semesters) => $semesters->pluck('id')->all() === [$first->id, $second->id, $laterYear->id])
        ->assertSeeInOrder(['Semester awal', 'Semester lanjutan', 'Tahun berikutnya']);
});
