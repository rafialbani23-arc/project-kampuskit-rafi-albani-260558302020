<?php

use App\Models\Schedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders a full week with real statistics and Jakarta current and next classes', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-01 02:15:00', 'UTC'));
    $user = User::factory()->create();
    Schedule::factory()->for($user)->create(['day_of_week' => 7, 'start_time' => '08:00', 'end_time' => '09:00']);
    $ongoing = Schedule::factory()->for($user)->create(['day_of_week' => 7, 'start_time' => '09:00', 'end_time' => '10:00']);
    $next = Schedule::factory()->for($user)->create(['day_of_week' => 7, 'start_time' => '10:00', 'end_time' => '11:30']);
    Schedule::factory()->for($user)->create(['day_of_week' => 7, 'start_time' => '13:00', 'end_time' => '14:00']);
    Schedule::factory()->for($user)->create(['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:30']);
    $foreign = Schedule::factory()->create(['course_name' => 'Private class excluded from weekly UI', 'day_of_week' => 7]);

    $response = $this->actingAs($user)->get(route('schedules.index'))->assertOk()
        ->assertSee('Minggu, 01 November 2026')->assertSee('09:15 WIB')
        ->assertSee('Jadwal Hari Ini')->assertSee('KELAS BERIKUTNYA')->assertDontSee($foreign->course_name)
        ->assertViewHas('weeklySummary', ['total' => 5, 'active_days' => 2, 'duration_minutes' => 360, 'today_count' => 4])
        ->assertViewHas('currentClass', fn ($schedule) => $schedule->is($ongoing))
        ->assertViewHas('nextClass', fn ($schedule) => $schedule->is($next))
        ->assertViewHas('todaySchedules', fn ($items) => $items->count() === 4)
        ->assertViewHas('scheduleItems', fn ($items) => count($items) === 5 && ! array_key_exists('user_id', $items[0]));

    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $days = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " weekly-day ")]');
    expect($days->length)->toBe(7);
    $highlight = $xpath->query('//section[@data-today="true"]');
    expect($highlight->length)->toBe(1);
    expect($highlight->item(0)->getAttribute('aria-labelledby'))->toBe('schedule-day-7');
    $this->travelBack();
});

it('does not choose ended or ongoing classes as the next class', function (string $time, ?string $current, ?string $next) {
    $this->travelTo(CarbonImmutable::parse('2026-11-01 '.$time, 'Asia/Jakarta'));
    $user = User::factory()->create();
    $classes = [];
    foreach ([['early', '08:00', '09:00'], ['middle', '09:00', '10:00'], ['late', '10:00', '11:00']] as [$name, $start, $end]) {
        $classes[$name] = Schedule::factory()->for($user)->create(['day_of_week' => 7, 'course_name' => $name, 'start_time' => $start, 'end_time' => $end]);
    }
    $this->actingAs($user)->get(route('schedules.index'))->assertOk()
        ->assertViewHas('currentClass', fn ($schedule) => $schedule?->id === ($current ? $classes[$current]->id : null))
        ->assertViewHas('nextClass', fn ($schedule) => $schedule?->id === ($next ? $classes[$next]->id : null));
    $this->travelBack();
})->with([
    ['07:59:59', null, 'early'],
    ['08:00:00', 'early', 'middle'],
    ['09:00:00', 'middle', 'late'],
    ['10:00:00', 'late', null],
    ['11:00:00', null, null],
]);

it('uses the Jakarta weekday when UTC and Jakarta are on different days', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-01 17:30:00', 'UTC'));
    $user = User::factory()->create();
    $monday = Schedule::factory()->for($user)->create(['day_of_week' => 1, 'start_time' => '07:00', 'end_time' => '08:00']);
    Schedule::factory()->for($user)->create(['day_of_week' => 7, 'start_time' => '09:00', 'end_time' => '10:00']);
    $this->actingAs($user)->get(route('schedules.index'))->assertOk()
        ->assertViewHas('clock', fn ($clock) => $clock['dayOfWeek'] === 1 && $clock['isoDate'] === '2026-11-02')
        ->assertViewHas('nextClass', fn ($schedule) => $schedule->is($monday))
        ->assertViewHas('weeklySummary', fn ($summary) => $summary['today_count'] === 1);
    $this->travelBack();
});

it('shows honest empty states and zero statistics for a new workspace', function () {
    Schedule::factory()->create();
    $this->actingAs(User::factory()->create())->get(route('schedules.index'))->assertOk()
        ->assertSee('Belum ada jadwal kuliah.')
        ->assertSee('Hari ini belum memiliki jadwal kelas.')
        ->assertViewHas('weeklySummary', ['total' => 0, 'active_days' => 0, 'duration_minutes' => 0, 'today_count' => 0])
        ->assertViewHas('nextClass', null)->assertViewHas('currentClass', null);
});

it('keeps correct CRUD URLs and csrf protection for every schedule card', function () {
    $schedule = Schedule::factory()->create();
    $response = $this->actingAs($schedule->user)->get(route('schedules.index'))->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $article = $xpath->query('//article[@data-schedule-id="'.$schedule->id.'"]')->item(0);
    $links = $xpath->query('.//a[@href]', $article);
    foreach ($links as $link) {
        expect($link->getAttribute('href'))->toBeIn([route('schedules.show', $schedule), route('schedules.edit', $schedule)]);
    }
    $form = $xpath->query('.//form', $article)->item(0);
    expect($form->getAttribute('method'))->toBe('POST');
    expect($form->getAttribute('action'))->toBe(route('schedules.destroy', $schedule));
    expect($xpath->query('.//input[@name="_method" and @value="DELETE"]', $form)->length)->toBe(1);
    expect($xpath->query('.//input[@name="_token"]', $form)->length)->toBe(1);
    $response->assertSee('wire:confirm="Hapus jadwal kuliah ini?"', false);
});

it('marks only the schedule navigation entry active in the workspace sidebar', function () {
    $response = $this->actingAs(User::factory()->create())->get(route('schedules.index'))->assertOk();
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $links = $xpath->query('//nav[@aria-label="Menu KampusKit"]//a[@aria-current="page"]');
    expect($links->length)->toBe(1);
    expect($links->item(0)->getAttribute('href'))->toBe(route('schedules.index'));
});
