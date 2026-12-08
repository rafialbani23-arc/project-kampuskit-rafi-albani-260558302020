import test from 'node:test';
import assert from 'node:assert/strict';
import { jakartaClock, orderedSchedules, filterSchedules, classState, scheduleSummary, weeklySchedule } from '../../resources/js/weekly-schedule.js';

const item = (id, values = {}) => ({ id, course_name: `Mata kuliah ${id}`, day_of_week: 7, start_time: '09:00:00', end_time: '10:00:00', show_url: `/schedules/${id}`, ...values });
const sundayClock = jakartaClock(new Date('2026-11-01T02:15:00Z'));
const classes = [
    item(1, { start_time: '08:00:00', end_time: '09:00:00' }),
    item(2),
    item(3, { start_time: '10:00:00', end_time: '11:30:00' }),
    item(4, { day_of_week: 1, start_time: '07:00:00', end_time: '08:00:00' }),
];

test('Jakarta clock uses ISO weekdays and the correct date across the UTC day boundary', () => {
    const clock = jakartaClock(new Date('2026-11-01T17:30:00Z'));
    assert.equal(clock.isoDate, '2026-11-02');
    assert.equal(clock.dayOfWeek, 1);
    assert.equal(clock.time, '00:30:00');
    assert.equal(clock.timeLabel, '00:30 WIB');
    assert.match(clock.dateLabel, /Senin/);
    assert.equal(sundayClock.dayOfWeek, 7);
});

test('filtering sorts by ISO weekday and start time without mutating the input', () => {
    const input = [item(3, { course_name: 'Biologi', start_time: '12:00:00' }), item(2, { course_name: 'BIOLOGI', start_time: '08:00:00' }), item(1, { course_name: 'Praktikum biologi', day_of_week: 1 })];
    assert.deepEqual(filterSchedules(input, ' BIOLOGI ').map((course) => course.id), [1, 2, 3]);
    assert.deepEqual(filterSchedules(input, 'biologi', '7').map((course) => course.id), [2, 3]);
    assert.deepEqual(filterSchedules(input, 'absent'), []);
    assert.deepEqual(input.map((course) => course.id), [3, 2, 1]);
    assert.deepEqual(orderedSchedules([item(9), item(8)]).map((course) => course.id), [8, 9]);
});

test('class state treats exact start as ongoing and exact end as finished', () => {
    const course = item(1);
    assert.equal(classState(course, { ...sundayClock, time: '08:59:59' }), 'upcoming');
    assert.equal(classState(course, { ...sundayClock, time: '09:00:00' }), 'ongoing');
    assert.equal(classState(course, { ...sundayClock, time: '10:00:00' }), 'finished');
    assert.equal(classState(course, { ...sundayClock, dayOfWeek: 1 }), 'weekly');
});

test('current and next classes exclude completed classes and days outside today', () => {
    const state = weeklySchedule(classes, sundayClock);
    assert.equal(state.currentClass.id, 2);
    assert.equal(state.nextClass.id, 3);
    assert.deepEqual(state.todayClasses.map((course) => course.id), [1, 2, 3]);
    state.refreshClock(new Date('2026-11-01T03:00:00Z'));
    assert.equal(state.currentClass.id, 3);
    assert.equal(state.nextClass, null);
    state.refreshClock(new Date('2026-11-01T04:30:00Z'));
    assert.equal(state.currentClass, null);
    assert.equal(state.nextClass, null);
    assert.equal(state.stateLabel(3), 'Selesai');
});

test('summary sums real class durations and unique active days', () => {
    assert.deepEqual(scheduleSummary(classes, 7), { total: 4, active_days: 2, duration_minutes: 270, today_count: 3 });
    const state = weeklySchedule(classes, sundayClock);
    assert.equal(state.formatDuration(state.summary.duration_minutes), '4 jam 30 menit');
    assert.equal(state.formatDuration(60), '1 jam');
    assert.equal(state.formatDuration(45), '45 menit');
    assert.equal(state.formatDuration(0), '0 menit');
});

test('search and day filters preserve the complete summary and today panel', () => {
    const state = weeklySchedule(classes, sundayClock);
    state.day = '1';
    state.search = 'MATA KULIAH';
    assert.deepEqual(state.filteredSchedules.map((course) => course.id), [4]);
    assert.equal(state.matches(4), true);
    assert.equal(state.matches(1), false);
    assert.equal(state.countInDay(7), 0);
    assert.equal(state.summary.total, 4);
    assert.equal(state.summary.today_count, 3);
    assert.equal(state.nextClass.id, 3);
    state.resetFilters();
    assert.equal(state.filteredSchedules.length, 4);
    assert.equal(state.countInDay(7), 3);
});

test('midnight rollover updates today classes, summary and next class without reloading', () => {
    const state = weeklySchedule(classes, sundayClock);
    state.refreshClock(new Date('2026-11-01T17:00:00Z'));
    assert.equal(state.clock.isoDate, '2026-11-02');
    assert.equal(state.clock.dayOfWeek, 1);
    assert.deepEqual(state.todayClasses.map((course) => course.id), [4]);
    assert.equal(state.summary.today_count, 1);
    assert.equal(state.nextClass.id, 4);
    assert.equal(state.currentClass, null);
});

test('empty workspaces have zero derived statistics and no fabricated next class', () => {
    const state = weeklySchedule([], sundayClock);
    assert.deepEqual(state.summary, { total: 0, active_days: 0, duration_minutes: 0, today_count: 0 });
    assert.equal(state.currentClass, null);
    assert.equal(state.nextClass, null);
    assert.deepEqual(state.todayClasses, []);
});

test('delete confirmation cancels submission when declined and allows it when accepted', () => {
    let prevented = 0;
    const event = { preventDefault() { prevented++; } };
    weeklySchedule([], sundayClock, { confirm: () => false }).confirmDeletion(event);
    assert.equal(prevented, 1);
    weeklySchedule([], sundayClock, { confirm: () => true }).confirmDeletion(event);
    assert.equal(prevented, 1);
});

test('clock refreshes periodically and on visibility changes and cleans up its listeners', () => {
    let tick;
    let visibility;
    let cleared;
    let removed = false;
    let now = new Date('2026-11-01T02:15:00Z');
    globalThis.document = {
        visibilityState: 'visible',
        addEventListener(type, callback) { assert.equal(type, 'visibilitychange'); visibility = callback; },
        removeEventListener(type, callback) { removed = type === 'visibilitychange' && callback === visibility; },
    };
    const state = weeklySchedule(classes, sundayClock, {
        now: () => now,
        setInterval(callback, milliseconds) { tick = callback; assert.equal(milliseconds, 30000); return 1; },
        clearInterval(id) { cleared = id; },
    });
    state.init();
    now = new Date('2026-11-01T03:00:00Z');
    tick();
    assert.equal(state.currentClass.id, 3);
    now = new Date('2026-11-01T17:00:00Z');
    visibility();
    assert.equal(state.clock.dayOfWeek, 1);
    state.destroy();
    assert.equal(cleared, 1);
    assert.equal(removed, true);
    delete globalThis.document;
});

test('Livewire remains the filter source after refreshing schedule items or recreating Alpine state', () => {
    let filters = { q: 'Aljabar', day: '' };
    const items = [
        { id: 1, course_name: 'Aljabar', day_of_week: 1, start_time: '09:00', end_time: '10:00' },
        { id: 2, course_name: 'Sejarah', day_of_week: 2, start_time: '09:00', end_time: '10:00' },
    ];
    const options = { getFilters: () => filters };
    const board = weeklySchedule(items, sundayClock, options);
    assert.deepEqual(board.filteredSchedules.map(item => item.id), [1]);
    board.items = [...items];
    assert.equal(board.countInDay(1), 1);
    filters = { q: 'Tidak ada', day: '' };
    assert.equal(board.filteredSchedules.length, 0);
    const recreated = weeklySchedule(items, sundayClock, options);
    assert.equal(recreated.filteredSchedules.length, 0);
    filters = { q: '', day: '2' };
    assert.deepEqual(recreated.filteredSchedules.map(item => item.id), [2]);
    assert.equal(recreated.activeFilters.day, '2');
    filters = { q: '', day: '' };
    assert.equal(recreated.filteredSchedules.length, 2);
});
