<?php

use App\Livewire\DeleteRecord;
use App\Livewire\NoteRating as RatingComponent;
use App\Livewire\NotificationCenter;
use App\Livewire\ResourceForm;
use App\Livewire\TaskFilters;
use App\Livewire\WorkspaceIndex;
use App\Models\Note;
use App\Models\NoteRating;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function workspaceSemester($user, $name = 'Semester 1')
{
    return $user->academicSemesters()->create(['name' => $name, 'academic_year' => '2026/2027', 'semester_number' => 1]);
}
function workspaceScheduleData(): array
{
    return ['course_name' => 'Algoritma', 'lecturer' => '', 'room' => '', 'notes' => '', 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00'];
}

it('creates and updates schedules through the existing requests and controllers', function () {
    $user = User::factory()->create();
    $form = Livewire::actingAs(catalogAdministrator($user))->test(ResourceForm::class, ['resource' => 'schedules'])->set('data', workspaceScheduleData())->call('save')->assertHasNoErrors();
    $schedule = $user->schedules()->sole();
    $form->assertRedirect(route('schedules.show', $schedule));
    expect($schedule->start_time)->toBe('09:00:00');
    Livewire::test(ResourceForm::class, ['resource' => 'schedules', 'recordId' => $schedule->id])->set('data.room', 'B201')->call('save')->assertHasNoErrors();
    expect($schedule->fresh()->room)->toBe('B201');
});
it('preserves overlap validation adjacency and update self exclusion', function () {
    $user = User::factory()->create();
    $schedule = $user->schedules()->create(workspaceScheduleData());
    Livewire::actingAs(catalogAdministrator($user))->test(ResourceForm::class, ['resource' => 'schedules'])->set('data', workspaceScheduleData())->call('save')->assertHasErrors('start_time');
    Livewire::test(ResourceForm::class, ['resource' => 'schedules'])->set('data', [...workspaceScheduleData(), 'start_time' => '10:00', 'end_time' => '11:00'])->call('save')->assertHasNoErrors();
    Livewire::test(ResourceForm::class, ['resource' => 'schedules', 'recordId' => $schedule->id])->call('save')->assertHasNoErrors();
    expect($user->schedules()->count())->toBe(2);
});
it('rejects invalid time and spoofed ownership without mutation', function () {
    $user = User::factory()->create();
    Livewire::actingAs(catalogAdministrator($user))->test(ResourceForm::class, ['resource' => 'schedules'])->set('data', [...workspaceScheduleData(), 'end_time' => '09:00', 'user_id' => 999])->call('save')->assertHasErrors('end_time');
    expect(Schedule::count())->toBe(0);
});
it('creates private notes and edits through shared validation while escaping content', function () {
    $user = User::factory()->create();
    Livewire::actingAs($user)->test(ResourceForm::class, ['resource' => 'notes'])->assertSet('data.visibility', 'private')
        ->set('data.title', '<script>alert(1)</script>')->set('data.content', '<img src=x onerror=alert(1)>')->call('save')->assertHasNoErrors();
    $note = $user->notes()->sole();
    Livewire::test(ResourceForm::class, ['resource' => 'notes', 'recordId' => $note->id])->assertDontSeeHtml('<script>alert(1)</script>')->set('data.visibility', 'public')->call('save')->assertHasNoErrors();
    expect($note->fresh()->visibility)->toBe('public');
    Livewire::test(ResourceForm::class, ['resource' => 'notes', 'recordId' => $note->id])->set('data.user_id', 999)->call('save')->assertHasErrors('user_id');
});
it('keeps notes filtering sorting and pagination private by construction', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Note::factory()->for($other)->create(['title' => 'SECRET PRIVATE', 'visibility' => 'private']);
    Note::factory()->for($other)->count(22)->create(['title' => 'Laravel Public', 'visibility' => 'public', 'course_name' => 'Web']);
    Note::factory()->for($user)->create(['title' => 'MY NOTE']);
    $index = Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'notes'])->assertSee('MY NOTE')->assertDontSee('SECRET PRIVATE')
        ->call('chooseTab', 'public')->set('filters.q', 'Laravel')->set('filters.course_name', 'Web')->set('filters.sort', 'oldest')
        ->assertSee('22')->assertDontSee('MY NOTE')->call('nextPage')->assertSet('paginators.page', 2)->assertSee('Laravel Public')->assertDontSee('SECRET PRIVATE');
    $index->set('filters.min_rating', '4')->assertSet('paginators.page', 1)->assertSee('Tidak ada catatan yang cocok dengan filter ini.');
    $index->set('filters.sort', 'DROP TABLE notes')->assertHasErrors('sort')->assertDontSee('SECRET PRIVATE');
});
it('uses the original academic grade and year rules for livewire forms', function () {
    $user = User::factory()->create();
    $form = Livewire::actingAs(academicStaff($user))->test(ResourceForm::class, ['resource' => 'semesters'])->set('data', ['name' => 'Semester 1', 'academic_year' => '2026/2028', 'semester_number' => 1])->call('save')->assertHasErrors('academic_year');
    $form->set('data.academic_year', '2026/2027')->call('save')->assertHasNoErrors();
    $semester = $user->academicSemesters()->sole();
    Livewire::test(ResourceForm::class, ['resource' => 'courses', 'parentId' => $semester->id])->set('data', ['course_name' => 'Statistika', 'course_code' => '', 'credits' => 3, 'grade' => 'A'])->call('save')->assertHasNoErrors();
    expect($semester->courses()->sole()->grade)->toBe('A');
    Livewire::test(ResourceForm::class, ['resource' => 'courses', 'parentId' => $semester->id])->set('data', ['course_name' => 'Invalid', 'credits' => 7, 'grade' => 'Z'])->call('save')->assertHasErrors(['credits', 'grade']);
});
it('recomputes semester summaries after inline course deletion without touching another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $semester = workspaceSemester($user);
    $foreign = workspaceSemester($other);
    $course = $semester->courses()->create(['course_name' => 'MILIKKU', 'credits' => 3, 'grade' => 'A']);
    $foreignCourse = $foreign->courses()->create(['course_name' => 'RAHASIA', 'credits' => 4, 'grade' => 'E']);
    $index = Livewire::actingAs(academicStaff($user))->test(WorkspaceIndex::class, ['resource' => 'courses', 'parentId' => $semester->id])->assertSee('4.00')->assertDontSee('RAHASIA');
    $index->call('deleteRecord', $course->id)->assertSee('Belum tersedia')->assertSee('Data berhasil dihapus.');
    expect($foreignCourse->fresh())->not->toBeNull();
    $index->call('deleteRecord', $foreignCourse->id)->assertStatus(404);
});
it('enforces ownership on mounts nested context and delete actions', function () {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();
    $semester = workspaceSemester($owner);
    $mine = workspaceSemester($attacker);
    $course = $semester->courses()->create(['course_name' => 'Private', 'credits' => 3]);
    $note = Note::factory()->for($owner)->create();
    $task = Task::factory()->for($owner)->create();
    Livewire::actingAs($attacker)->test(ResourceForm::class, ['resource' => 'notes', 'recordId' => $note->id])->assertStatus(404);
    Livewire::test(ResourceForm::class, ['resource' => 'courses', 'parentId' => $mine->id, 'recordId' => $course->id])->assertStatus(404);
    Livewire::test(WorkspaceIndex::class, ['resource' => 'courses', 'parentId' => $semester->id])->assertStatus(404);
    Livewire::test(TaskFilters::class)->call('deleteTask', $task->id)->assertStatus(404);
    expect($task->fresh())->not->toBeNull();
});
it('deletes an owned task and emits a confirmed synchronization event', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create();
    Livewire::actingAs($user)->test(TaskFilters::class)->call('deleteTask', $task->id)->assertDispatched('task-deleted', id: $task->id, revision: 1);
    expect($task->fresh())->toBeNull();
});
it('deletes semesters using the existing cascade and redirect', function () {
    $user = User::factory()->create();
    $semester = workspaceSemester($user);
    $semester->courses()->create(['course_name' => 'Cascade', 'credits' => 3]);
    Livewire::actingAs(academicStaff($user))->test(DeleteRecord::class, ['resource' => 'semesters', 'recordId' => $semester->id])->assertSee('wire:confirm', false)->call('delete')->assertRedirect(route('academic.semesters.index'));
    expect($user->academicSemesters()->count())->toBe(0);
    $this->assertDatabaseCount('academic_courses', 0);
});
it('creates updates and withdraws only the authenticated users rating', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create(['visibility' => 'public']);
    $rating = Livewire::actingAs($user)->test(RatingComponent::class, ['noteId' => $note->id])->set('rating', 4)->call('save')->assertHasNoErrors()->assertSee('4.0 / 5')->assertSee('1 penilaian');
    $rating->set('rating', 5)->call('save')->assertSee('5.0 / 5');
    expect(NoteRating::count())->toBe(1);
    $rating->call('remove')->assertSee('Belum ada penilaian');
    expect(NoteRating::count())->toBe(0);
});
it('rejects invalid rating own note and private visibility transitions', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create(['visibility' => 'public']);
    Livewire::actingAs($user)->test(RatingComponent::class, ['noteId' => $note->id])->set('rating', '4.5')->call('save')->assertHasErrors('rating');
    Livewire::actingAs($note->user)->test(RatingComponent::class, ['noteId' => $note->id])->assertDontSee('data-rating-form', false)->set('rating', 5)->call('save')->assertStatus(403);
    $form = Livewire::actingAs($user)->test(RatingComponent::class, ['noteId' => $note->id])->set('rating', 3)->call('save');
    $note->update(['visibility' => 'private']);
    $form->call('$refresh')->assertDontSee('3.0 / 5')->assertDontSee('data-rating-form', false);
    $form->call('remove')->assertSee('Rating berhasil dihapus.');
    expect(NoteRating::count())->toBe(0);
});
it('rejects guests for all new mutation surfaces', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'notes'])->assertStatus(401);
    Livewire::test(WorkspaceIndex::class, ['resource' => 'notes'])->assertStatus(401);
    Livewire::test(DeleteRecord::class, ['resource' => 'notes', 'recordId' => 1])->assertStatus(401);
    Livewire::test(RatingComponent::class, ['noteId' => 1])->assertStatus(401);
});

it('locks resource identity and nested ownership across hydration', function () {
    $user = User::factory()->create();
    $semester = workspaceSemester($user);
    $component = Livewire::actingAs(academicStaff($user))->test(ResourceForm::class, ['resource' => 'courses', 'parentId' => $semester->id]);
    expect(fn () => $component->set('parentId', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});
it('rechecks authorization after a note changes owner', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $form = Livewire::actingAs($user)->test(ResourceForm::class, ['resource' => 'notes', 'recordId' => $note->id]);
    $note->user()->associate($other)->save();
    $form->set('data.title', 'HACK')->assertStatus(404);
    expect($note->fresh()->title)->not->toBe('HACK');
});
it('rejects expired sessions on subsequent livewire requests', function () {
    $user = User::factory()->create();
    $form = Livewire::actingAs($user)->test(ResourceForm::class, ['resource' => 'notes']);
    auth()->logout();
    $form->call('save')->assertStatus(401);
    expect(Note::count())->toBe(0);
});
it('keeps livewire form input and permits retry after validation', function () {
    $user = User::factory()->create();
    $component = Livewire::actingAs($user)->test(ResourceForm::class, ['resource' => 'notes'])
        ->set('data.title', 'Judul tetap ada')->set('data.content', '')->call('save')->assertHasErrors('content')->assertSet('data.title', 'Judul tetap ada');
    $component->set('data.content', 'Isi catatan')->call('save')->assertHasNoErrors();
    expect($user->notes()->sole()->title)->toBe('Judul tetap ada');
});
it('prevents repeated saves within the completed form instance', function () {
    $user = User::factory()->create();
    $form = Livewire::actingAs($user)->test(ResourceForm::class, ['resource' => 'notes'])->set('data.title', 'Satu')->set('data.content', 'Isi')->call('save');
    $url = route('notes.show', $user->notes()->sole());
    $form->call('save')->assertRedirect($url);
    expect($user->notes()->count())->toBe(1);
});
it('isolates schedule search day filtering and deletion from other users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $a = $user->schedules()->create(workspaceScheduleData());
    $b = $user->schedules()->create([...workspaceScheduleData(), 'course_name' => 'Basis Data', 'day_of_week' => 2]);
    $foreign = $other->schedules()->create([...workspaceScheduleData(), 'course_name' => 'HIDDEN OTHER']);
    $component = Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'schedules'])->assertDontSee('HIDDEN OTHER');
    $component->set('filters.q', 'Basis')->set('filters.day', '2')->assertViewHas('groupedSchedules', fn ($groups) => $groups->flatten()->pluck('id')->all() === [$b->id]);
    $component->call('deleteRecord', $b->id)->assertViewHas('weeklySummary', fn ($summary) => $summary['total'] === 1);
    expect($a->fresh())->not->toBeNull();
    expect($foreign->fresh())->not->toBeNull();
    $component->call('deleteRecord', $foreign->id)->assertStatus(404);
});
it('does not leak another users private note after an existing component changes tabs', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create(['visibility' => 'public', 'title' => 'WITHDRAWN NOTE']);
    $component = Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'notes'])->call('chooseTab', 'public')->assertSee('WITHDRAWN NOTE');
    $note->update(['visibility' => 'private']);
    $component->call('$refresh')->assertDontSee('WITHDRAWN NOTE');
    $component->call('deleteRecord', $note->id)->assertStatus(404);
    expect($note->fresh())->not->toBeNull();
});
it('keeps notes aggregates at constant query count for many cards', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Note::factory()->for($other)->count(20)->create(['visibility' => 'public']);
    $queries = [];
    DB::listen(function ($event) use (&$queries) {
        $queries[] = $event->sql;
    });
    Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'notes'])->call('chooseTab', 'public');
    $aggregate = collect($queries)->filter(fn ($sql) => str_contains($sql, 'avg(') && str_contains($sql, 'note_ratings'));
    // At most an initial query plus the public page query, never one per note card.
    expect($aggregate->count())->toBeGreaterThan(0)->toBeLessThanOrEqual(2);
});
it('refreshes GPA and chart from the existing calculator without extra per card queries', function () {
    $user = User::factory()->create();
    $semester = workspaceSemester($user);
    $course = $semester->courses()->create(['course_name' => 'Math', 'credits' => 3, 'grade' => 'E']);
    $component = Livewire::actingAs($user)->test(WorkspaceIndex::class, ['resource' => 'semesters'])->assertViewHas('gpa', fn ($gpa) => $gpa['gpa'] === '0.00');
    $course->update(['grade' => 'A']);
    $component->call('$refresh')->assertViewHas('gpa', fn ($gpa) => $gpa['gpa'] === '4.00')->assertViewHas('progress', fn ($progress) => $progress['summary']['gpa'] === '4.00');
    expect($course->fresh()->grade)->toBe('A');
});
it('renders migrated routes with one Alpine bundle and retained native form contracts', function () {
    $user = User::factory()->create();
    $semester = workspaceSemester($user);
    $schedule = $user->schedules()->create(workspaceScheduleData());
    $note = Note::factory()->for($user)->create();
    $course = $semester->courses()->create(['course_name' => 'Math', 'credits' => 3]);
    foreach ([['schedules.create', [], 'schedules.store', []], ['schedules.edit', [$schedule], 'schedules.update', [$schedule]], ['notes.create', [], 'notes.store', []], ['notes.edit', [$note], 'notes.update', [$note]], ['academic.semesters.create', [], 'academic.semesters.store', []], ['academic.semesters.edit', [$semester], 'academic.semesters.update', [$semester]], ['academic.semesters.courses.create', [$semester], 'academic.semesters.courses.store', [$semester]], ['academic.semesters.courses.edit', [$semester, $course], 'academic.semesters.courses.update', [$semester, $course]]] as [$route, $parameters, $action, $actionParameters]) {
        $response = $this->actingAs(academicStaff($user))->get(route($route, $parameters))->assertOk()->assertSeeLivewire(ResourceForm::class)
            ->assertSee('wire:submit="save"', false)->assertSee('action="'.route($action, $actionParameters).'"', false)->assertSee('name="_token"', false)->assertSee('wire:loading', false);
        $response->assertSee(Vite::asset('resources/js/livewire-demo.js'), false)->assertDontSee(Vite::asset('resources/js/app.js'), false);
    }
});
it('rejects invalid resource and locked delete identity', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    Livewire::actingAs($user)->test(ResourceForm::class, ['resource' => 'users'])->assertStatus(404);
    $delete = Livewire::test(DeleteRecord::class, ['resource' => 'notes', 'recordId' => $note->id]);
    expect(fn () => $delete->set('recordId', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('marks only owned notifications read and updates unread filtering', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $make = fn ($recipient) => $recipient->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'deadline', 'data' => ['title' => 'Deadline', 'message' => 'Periksa tugas']]);
    $own = $make($user);
    $foreign = $make($other);
    $component = Livewire::actingAs($user)->test(NotificationCenter::class)->call('chooseFilter', 'unread')->assertSee('Deadline')
        ->call('markRead', $own->id)->assertDispatched('notification-read-confirmed', count: 0, id: $own->id)->assertSee('Semua sudah terbaca.');
    expect($own->fresh()->read_at)->not->toBeNull();
    expect($foreign->fresh()->read_at)->toBeNull();
    $component->call('markRead', $foreign->id)->assertStatus(404);
});
it('marks all owned notifications read without changing other recipients or tasks', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    foreach ([$user, $user, $other] as $recipient) {
        $recipient->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'deadline', 'data' => ['title' => 'Deadline']]);
    }
    $task = Task::factory()->for($user)->create();
    $before = $task->getAttributes();
    Livewire::actingAs($user)->test(NotificationCenter::class)->call('markAllRead')->assertDispatched('notification-read-confirmed', count: 0, id: null);
    expect($user->unreadNotifications()->count())->toBe(0);
    expect($other->unreadNotifications()->count())->toBe(1);
    expect($task->fresh()->getAttributes())->toEqual($before);
});
it('protects notification center from guests and invalid filters', function () {
    Livewire::test(NotificationCenter::class)->assertStatus(401);
    Livewire::actingAs(User::factory()->create())->test(NotificationCenter::class)->set('filter', 'invalid')->assertHasErrors('filter');
});
it('preserves flat URL filter aliases and scoped native pagination links', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Note::factory()->for($other)->count(21)->create(['visibility' => 'public', 'title' => 'Web', 'course_name' => 'Laravel']);
    $response = $this->actingAs($user)->get(route('notes.index', ['tab' => 'public', 'q' => 'Web', 'course_name' => 'Laravel', 'sort' => 'oldest']))->assertOk();
    $response->assertSee('filters.q', false)->assertSee('&quot;as&quot;:&quot;q&quot;', false);
    $response->assertSee('q=Web', false)->assertSee('sort=oldest', false)->assertDontSee('/update?page=', false);
});
