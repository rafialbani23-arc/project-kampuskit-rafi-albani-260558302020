import test from 'node:test';
import assert from 'node:assert/strict';
import { registerWorkspaceRequests } from '../../resources/js/workspace-requests.js';
import { kanban } from '../../resources/js/kanban.js';

function harness(name = 'resource-form') {
    let callback;
    const events = [];
    registerWorkspaceRequests({ interceptMessage: cb => callback = cb }, detail => events.push(detail));
    const hooks = {};
    callback({ message: { component: { name, id: 'owned-component' } }, onSend: cb => hooks.send = cb, onFailure: cb => hooks.failure = cb, onError: cb => hooks.error = cb });
    return { events, hooks };
}
test('workspace transport clears old errors on retry and reports connection failure per component', () => {
    const { events, hooks } = harness();
    hooks.send(); hooks.failure(); hooks.send();
    assert.equal(events[0].error, '');
    assert.match(events[1].error, /belum dapat dikonfirmasi/);
    assert.equal(events[1].id, 'owned-component');
    assert.equal(events[2].error, '');
});
test('workspace server failures are visible without changing saved business state', () => {
    for (const name of ['workspace-index', 'delete-record', 'note-rating', 'notification-center']) {
        const { events, hooks } = harness(name);
        hooks.error();
        assert.equal(events.length, 1);
        assert.match(events[0].error, /muat ulang/);
    }
});
test('workspace hooks leave existing task transport and unrelated components alone', () => {
    for (const name of ['task-filters', 'create-task', 'integration-counter']) {
        const { events, hooks } = harness(name);
        assert.deepEqual(hooks, {}); assert.deepEqual(events, []);
    }
});
test('confirmed task deletion refreshes board and statistics without moving other cards', () => {
    const tasks = [{ id: 1, title: 'A', status: 'todo', priority: 'medium', deadline: null }, { id: 2, title: 'B', status: 'done', priority: 'high', deadline: '2026-11-01' }];
    const board = kanban(tasks, '2026-11-01', { serverFiltering: true });
    board.confirmDeletedTask({ id: 1, revision: 1 });
    assert.deepEqual(board.tasks, [tasks[1]]);
    assert.deepEqual(board.serverIds, [2]);
    assert.equal(board.statistics.total, 1);
    assert.equal(board.statistics.completion_percentage, 100);
    assert.equal(board.serverRevision, 1);
});
test('invalid or stale deletion confirmations never remove task cards', () => {
    const task = { id: 1, status: 'todo', priority: 'medium', deadline: null };
    const board = kanban([task], '2026-11-01', { serverFiltering: true });
    for (const payload of [{ id: '1', revision: 1 }, { id: 1, revision: 0 }, { id: 1 }]) board.confirmDeletedTask(payload);
    assert.deepEqual(board.tasks, [task]);
});

test('weekly workspace synchronizes URL hydration and resets without a second filter owner', async () => {
    const { weeklySchedule } = await import('../../resources/js/weekly-schedule.js');
    const board = weeklySchedule([
        { id: 1, course_name: 'Basis Data', day_of_week: 2, start_time: '09:00:00', end_time: '10:00:00' },
        { id: 2, course_name: 'Algoritma', day_of_week: 1, start_time: '09:00:00', end_time: '10:00:00' },
    ], { dayOfWeek: 1 });
    board.applyWorkspaceFilters({ q: 'Basis', day: '2' });
    assert.deepEqual(board.filteredSchedules.map(item => item.id), [1]);
    assert.equal(board.countInDay(1), 0);
    board.applyWorkspaceFilters({});
    assert.equal(board.filteredSchedules.length, 2);
    board.applyWorkspaceFilters({ q: ['invalid'], day: '99' });
    assert.equal(board.search, '');
    assert.equal(board.day, '');
});

test('new campus workspaces receive component scoped transport failures and clear them on retry', () => {
    for (const module of ['budget','reminders','opportunities','events','marketplace','forum','hotline','settings']) {
        const { events, hooks } = harness(`campus.${module}`);
        hooks.failure(); hooks.send();
        assert.match(events[0].error, /belum dapat dikonfirmasi/);
        assert.equal(events[0].id, 'owned-component');
        assert.equal(events[1].error, '');
    }
});
