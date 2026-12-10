<?php

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function validScheduleData(array $overrides = []): array
{
    return array_merge([
        'course_name' => 'Rekayasa Perangkat Lunak', 'lecturer' => 'Dosen Pengampu',
        'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:30',
        'room' => 'Ruang A-101', 'notes' => 'Bawa laptop.',
    ], $overrides);
}

it('redirects guests from every schedule action without mutating data', function (string $method, string $path) {
    $schedule = Schedule::factory()->create();
    $this->call($method, str_replace('{schedule}', $schedule->id, $path), validScheduleData())
        ->assertRedirect(route('login'));
    $this->assertDatabaseCount('schedules', 1);
    expect($schedule->fresh()->getAttributes())->toEqual($schedule->getAttributes());
})->with([
    ['GET', '/schedules'], ['GET', '/schedules/create'], ['POST', '/schedules'],
    ['GET', '/schedules/{schedule}'], ['GET', '/schedules/{schedule}/edit'],
    ['PUT', '/schedules/{schedule}'], ['PATCH', '/schedules/{schedule}'], ['DELETE', '/schedules/{schedule}'],
]);

it('lists only owned schedules in ISO weekday and start time order', function () {
    $user = User::factory()->create();
    $sunday = Schedule::factory()->for($user)->create(['day_of_week' => 7, 'start_time' => '08:00']);
    $mondayLate = Schedule::factory()->for($user)->create(['day_of_week' => 1, 'start_time' => '13:00', 'end_time' => '14:00']);
    $mondayEarly = Schedule::factory()->for($user)->create(['day_of_week' => 1, 'start_time' => '07:30']);
    $tuesday = Schedule::factory()->for($user)->create(['day_of_week' => 2, 'start_time' => '06:00']);
    $other = Schedule::factory()->create(['course_name' => 'Private course from another student']);
    $this->actingAs($user)->get(route('schedules.index'))->assertOk()->assertDontSee($other->course_name)
        ->assertDontSee(route('schedules.show', $other), false)
        ->assertViewHas('schedules', fn ($items) => $items->pluck('id')->all() === [$mondayEarly->id, $mondayLate->id, $tuesday->id, $sunday->id]);
});

it('loads the complete owned week without pagination truncation', function () {
    $user = User::factory()->create();
    Schedule::factory()->for($user)->count(21)->create();
    Schedule::factory()->count(3)->create();
    $this->actingAs($user)->get(route('schedules.index'))->assertOk()
        ->assertViewHas('schedules', fn ($items) => $items->count() === 21 && $items->every(fn ($schedule) => $schedule->user_id === $user->id));
});

it('renders a clear empty list and a protected create form', function () {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->get(route('schedules.index'))->assertOk()->assertSee('Belum ada jadwal kuliah.');
    $this->get(route('schedules.create'))->assertOk()->assertSee('name="_token"', false)->assertSee('Senin')->assertSee('Minggu');
});

it('creates an owned schedule with normalized times and rejects forged ownership', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $response = $this->actingAs(catalogAdministrator($user))->post(route('schedules.store'), validScheduleData([
        'user_id' => $other->id, 'id' => 999999, 'created_at' => '2000-01-01',
    ]))->assertSessionHasNoErrors();
    $schedule = $user->schedules()->sole();
    $response->assertRedirect(route('schedules.show', $schedule))->assertSessionHas('status', 'Jadwal kuliah berhasil dibuat.');
    expect($schedule->user->is($user))->toBeTrue();
    expect($schedule->day_of_week)->toBe(1);
    expect($schedule->start_time)->toBe('09:00:00');
    expect($schedule->end_time)->toBe('10:30:00');
    expect($schedule->id)->not->toBe(999999);
    expect($schedule->created_at->year)->not->toBe(2000);
    expect($schedule->isFillable('user_id'))->toBeFalse();
});

it('allows optional schedule fields to be blank', function () {
    $user = User::factory()->create();
    $this->actingAs(catalogAdministrator($user))->post(route('schedules.store'), validScheduleData(['lecturer' => '', 'room' => '', 'notes' => '']))
        ->assertSessionHasNoErrors();
    $schedule = $user->schedules()->sole();
    expect($schedule->lecturer)->toBeNull();
    expect($schedule->room)->toBeNull();
    expect($schedule->notes)->toBeNull();
});

it('shows and edits only owned schedule details', function () {
    $schedule = Schedule::factory()->create(['start_time' => '09:30', 'end_time' => '11:00']);
    $this->actingAs($schedule->user)->get(route('schedules.show', $schedule))->assertOk()->assertSee($schedule->course_name)->assertSee('09:30');
    $this->get(route('schedules.edit', $schedule))->assertOk()->assertSee($schedule->course_name)
        ->assertSee('value="09:30"', false)->assertSee('name="_method" value="PUT"', false);
});

it('updates an owned schedule without treating itself as a conflict or changing owner', function (string $method) {
    $schedule = Schedule::factory()->create(['day_of_week' => 1]);
    $other = User::factory()->create();
    $this->actingAs($schedule->user)->call($method, route('schedules.update', $schedule), validScheduleData([
        'course_name' => 'Nama diperbarui', 'user_id' => $other->id, 'lecturer' => null, 'room' => null, 'notes' => null,
    ]))->assertRedirect(route('schedules.show', $schedule))->assertSessionHasNoErrors();
    $updated = $schedule->fresh();
    expect($updated->course_name)->toBe('Nama diperbarui');
    expect($updated->user_id)->toBe($schedule->user_id);
    expect($updated->lecturer)->toBeNull();
    expect($updated->room)->toBeNull();
    expect($updated->notes)->toBeNull();
})->with(['PUT', 'PATCH']);

it('deletes only the requested schedule and preserves users and tasks', function () {
    $schedule = Schedule::factory()->create();
    $other = Schedule::factory()->create();
    $task = Task::factory()->for($schedule->user)->create();
    $usersBefore = DB::table('users')->orderBy('id')->get()->toJson();
    $tasksBefore = DB::table('tasks')->orderBy('id')->get()->toJson();
    $this->actingAs($schedule->user)->delete(route('schedules.destroy', $schedule))
        ->assertRedirect(route('schedules.index'))->assertSessionHas('status', 'Jadwal kuliah berhasil dihapus.');
    $this->assertModelMissing($schedule);
    $this->assertModelExists($other);
    $this->assertModelExists($task);
    expect(DB::table('users')->orderBy('id')->get()->toJson())->toBe($usersBefore);
    expect(DB::table('tasks')->orderBy('id')->get()->toJson())->toBe($tasksBefore);
});

it('conceals other users schedules and rejects every cross user operation', function (string $method, string $suffix) {
    $schedule = Schedule::factory()->create();
    $this->actingAs(User::factory()->create())->call($method, '/schedules/'.$schedule->id.$suffix, validScheduleData())
        ->assertNotFound();
    expect($schedule->fresh()->getAttributes())->toEqual($schedule->getAttributes());
})->with([['GET', ''], ['GET', '/edit'], ['PUT', ''], ['PATCH', ''], ['DELETE', '']]);

it('authorizes updates before validating input or checking conflicts', function () {
    $schedule = Schedule::factory()->create();
    $this->actingAs(User::factory()->create())->put(route('schedules.update', $schedule), ['start_time' => []])
        ->assertNotFound()->assertSessionHasNoErrors();
});

it('returns not found for missing schedules', function () {
    $this->actingAs(User::factory()->create())->get('/schedules/999999')->assertNotFound();
});

dataset('invalid schedule input', [
    'empty course' => [['course_name' => ''], 'course_name'],
    'array course' => [['course_name' => []], 'course_name'],
    'long course' => [['course_name' => str_repeat('a', 256)], 'course_name'],
    'array lecturer' => [['lecturer' => ['x']], 'lecturer'],
    'long lecturer' => [['lecturer' => str_repeat('a', 256)], 'lecturer'],
    'empty day' => [['day_of_week' => ''], 'day_of_week'],
    'zero day' => [['day_of_week' => 0], 'day_of_week'],
    'day eight' => [['day_of_week' => 8], 'day_of_week'],
    'fractional day' => [['day_of_week' => 1.5], 'day_of_week'],
    'array day' => [['day_of_week' => [1]], 'day_of_week'],
    'empty start' => [['start_time' => ''], 'start_time'],
    'hour only start' => [['start_time' => '09'], 'start_time'],
    'un-padded start' => [['start_time' => '9:00'], 'start_time'],
    'invalid hour' => [['start_time' => '24:00'], 'start_time'],
    'invalid minute' => [['start_time' => '09:60'], 'start_time'],
    'seconds in start' => [['start_time' => '09:00:00'], 'start_time'],
    'array start' => [['start_time' => ['09:00']], 'start_time'],
    'empty end' => [['end_time' => ''], 'end_time'],
    'invalid end' => [['end_time' => '25:00'], 'end_time'],
    'array end' => [['end_time' => ['11:00']], 'end_time'],
    'equal time' => [['end_time' => '09:00'], 'end_time'],
    'earlier end' => [['end_time' => '08:59'], 'end_time'],
    'overnight' => [['start_time' => '23:00', 'end_time' => '01:00'], 'end_time'],
    'array room' => [['room' => ['x']], 'room'],
    'long room' => [['room' => str_repeat('a', 256)], 'room'],
    'array notes' => [['notes' => ['x']], 'notes'],
]);

it('validates schedule creation and re-renders invalid old input safely', function (array $overrides, string $field) {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->from(route('schedules.create'))
        ->post(route('schedules.store'), validScheduleData($overrides))->assertRedirect(route('schedules.create'))
        ->assertSessionHasErrors($field);
    $this->assertDatabaseCount('schedules', 0);
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('schedules.create'))
        ->assertOk()->assertSee('Jadwal belum disimpan.');
})->with('invalid schedule input');

it('validates schedule updates without altering persisted data', function (array $overrides, string $field) {
    $schedule = Schedule::factory()->create(['day_of_week' => 1]);
    $this->actingAs($schedule->user)->from(route('schedules.edit', $schedule))
        ->put(route('schedules.update', $schedule), validScheduleData($overrides))
        ->assertRedirect(route('schedules.edit', $schedule))->assertSessionHasErrors($field);
    expect($schedule->fresh()->getAttributes())->toEqual($schedule->getAttributes());
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('schedules.edit', $schedule))->assertOk();
})->with('invalid schedule input');

it('uses Indonesian validation messages for invalid time ranges', function () {
    $this->actingAs(catalogAdministrator(User::factory()->create()))->post(route('schedules.store'), validScheduleData(['end_time' => '09:00']))
        ->assertSessionHasErrors(['end_time' => 'Waktu selesai harus lebih akhir dari waktu mulai pada hari yang sama.']);
});

dataset('overlapping schedule intervals', [
    'same interval' => ['09:00', '10:30'],
    'inside existing' => ['09:15', '10:00'],
    'encloses existing' => ['08:00', '11:00'],
    'overlaps beginning' => ['08:30', '09:30'],
    'overlaps ending' => ['10:00', '11:00'],
]);

it('rejects all overlapping intervals on the same owners day', function (string $start, string $end) {
    $schedule = Schedule::factory()->create(['day_of_week' => 1]);
    $otherUser = User::factory()->create();
    $this->actingAs(catalogAdministrator($schedule->user))->post(route('schedules.store'), validScheduleData([
        'start_time' => $start, 'end_time' => $end, 'user_id' => $otherUser->id,
    ]))->assertSessionHasErrors(['start_time' => 'Jadwal bentrok dengan jadwal kuliah lain pada hari dan waktu yang sama.']);
    $this->assertDatabaseCount('schedules', 1);
})->with('overlapping schedule intervals');

it('rejects moving an existing schedule into another owned interval', function (string $start, string $end) {
    $owner = User::factory()->create();
    Schedule::factory()->for($owner)->create(['day_of_week' => 1]);
    $edited = Schedule::factory()->for($owner)->create(['day_of_week' => 2]);
    $this->actingAs($owner)->put(route('schedules.update', $edited), validScheduleData([
        'start_time' => $start, 'end_time' => $end, 'id' => 999999,
    ]))->assertSessionHasErrors('start_time');
    expect($edited->fresh()->getAttributes())->toEqual($edited->getAttributes());
})->with('overlapping schedule intervals');

it('allows adjacent or separate intervals for creation', function (string $start, string $end) {
    $existing = Schedule::factory()->create(['day_of_week' => 1]);
    $this->actingAs(catalogAdministrator($existing->user))->post(route('schedules.store'), validScheduleData(['start_time' => $start, 'end_time' => $end]))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('schedules', 2);
})->with([['08:00', '09:00'], ['10:30', '11:00'], ['11:00', '12:00']]);

it('allows moving a schedule next to an existing interval', function (string $start, string $end) {
    $owner = User::factory()->create();
    Schedule::factory()->for($owner)->create(['day_of_week' => 1]);
    $edited = Schedule::factory()->for($owner)->create(['day_of_week' => 2]);
    $this->actingAs($owner)->put(route('schedules.update', $edited), validScheduleData(['start_time' => $start, 'end_time' => $end]))
        ->assertRedirect(route('schedules.show', $edited))->assertSessionHasNoErrors();
})->with([['08:00', '09:00'], ['10:30', '11:00']]);

it('allows identical intervals on another day or for another user', function () {
    $existing = Schedule::factory()->create(['day_of_week' => 1]);
    $this->actingAs(catalogAdministrator($existing->user))->post(route('schedules.store'), validScheduleData(['day_of_week' => 2]))->assertSessionHasNoErrors();
    $this->actingAs(catalogAdministrator(User::factory()->create()))->post(route('schedules.store'), validScheduleData())->assertSessionHasNoErrors();
    $this->assertDatabaseCount('schedules', 3);
});

it('accepts all seven ISO weekdays and minute precision', function (int $day) {
    $user = User::factory()->create();
    $this->actingAs(catalogAdministrator($user))->post(route('schedules.store'), validScheduleData(['day_of_week' => $day, 'start_time' => '00:00', 'end_time' => '00:01']))
        ->assertSessionHasNoErrors();
    expect($user->schedules()->sole()->day_of_week)->toBe($day);
})->with([1, 2, 3, 4, 5, 6, 7]);

it('escapes course lecturer room and notes in every schedule view', function () {
    $payload = '<script>alert("course")</script>';
    $schedule = Schedule::factory()->create(['course_name' => $payload, 'lecturer' => $payload, 'room' => $payload, 'notes' => '</textarea>'.$payload]);
    $this->actingAs($schedule->user);
    foreach (['schedules.index', 'schedules.show', 'schedules.edit'] as $route) {
        $this->get(route($route, $route === 'schedules.index' ? [] : $schedule))->assertOk()->assertSee($payload)->assertDontSee($payload, false);
    }
});

it('requires csrf tokens for every schedule mutation', function (string $method) {
    $schedule = Schedule::factory()->create();
    $this->actingAs($schedule->user);
    $this->app['env'] = 'local';
    try {
        $this->call($method, $method === 'POST' ? '/schedules' : '/schedules/'.$schedule->id, validScheduleData())->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($schedule->fresh()->getAttributes())->toEqual($schedule->getAttributes());
    $this->assertDatabaseCount('schedules', 1);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('creates the complete schedules schema with a foreign key in the isolated test database', function () {
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    expect(Schema::hasColumns('schedules', ['id', 'user_id', 'course_name', 'lecturer', 'day_of_week', 'start_time', 'end_time', 'room', 'notes', 'created_at', 'updated_at']))->toBeTrue();
    expect(fn () => DB::table('schedules')->insert([
        'user_id' => 999999, 'course_name' => 'Orphan', 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00',
    ]))->toThrow(QueryException::class);
});
