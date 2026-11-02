import test from 'node:test';
import assert from 'node:assert/strict';
import { columns, deadlineState, filterTasks, kanban, sortTasks, taskStatistics } from '../../resources/js/kanban.js';

const today = '2026-10-31';
const task = (id, values = {}) => ({ id, title: `Tugas ${id}`, description: 'Analisis praktikum', deadline: null, priority: 'medium', status: 'todo', status_url: `/tasks/${id}/status`, ...values });
const initial = [task(1), task(2, { deadline: today, status: 'in_progress', priority: 'high' }), task(3, { deadline: '2026-10-29', status: 'done' })];
const reply = (id, status, meta = {}) => ({ ok: true, status: 200, json: async () => ({ data: { task: { id, status } }, meta }) });
const event = () => ({ prevented: false, target: { closest: () => null }, dataTransfer: { data: {}, setData(key, value) { this.data[key] = value; } }, preventDefault() { this.prevented = true; } });

test('groups actual tasks by status and sorts deadline ties by id with null last', () => {
    const state = kanban([...initial, task(4, { deadline: today }), task(5, { deadline: '2026-10-28' })], today);
    assert.deepEqual(columns.map((column) => column.status), ['todo', 'in_progress', 'done']);
    assert.deepEqual(state.tasksIn('todo').map((t) => t.id), [5, 4, 1]);
    assert.deepEqual(sortTasks([task(9, { deadline: today }), task(8, { deadline: today }), task(10)]).map((t) => t.id), [8, 9, 10]);
    assert.deepEqual(initial.map((t) => t.id), [1, 2, 3], 'Sorting does not mutate input');
});

test('searches case insensitively in full descriptions and combines priority, status and deadline filters', () => {
    const tasks = [
        task(1, { title: 'Laporan BIOLOGI', deadline: '2026-11-04', priority: 'high' }),
        task(2, { description: 'x'.repeat(180) + ' Biologi', deadline: today, priority: 'high' }),
        task(3, { title: 'Biologi', deadline: null, priority: 'low' }),
    ];
    assert.deepEqual(filterTasks(tasks, { query: ' BIOLOGI ' }, today).map((t) => t.id), [2, 1, 3]);
    assert.deepEqual(filterTasks(tasks, { query: 'biologi', priority: 'high', status: 'todo', deadline: 'today' }, today).map((t) => t.id), [2]);
    assert.deepEqual(filterTasks(tasks, { query: 'missing' }, today), []);
    assert.deepEqual(filterTasks(tasks, { deadline: 'none' }, today).map((t) => t.id), [3]);
});

test('deadline indicators exclude completed tasks from overdue', () => {
    assert.equal(deadlineState(task(1, { deadline: '2026-10-30' }), today), 'overdue');
    assert.equal(deadlineState(task(1, { deadline: today }), today), 'today');
    assert.equal(deadlineState(task(1, { deadline: '2026-11-01' }), today), 'upcoming');
    assert.equal(deadlineState(task(1), today), 'none');
    assert.equal(deadlineState(task(1, { deadline: '2026-10-29', status: 'done' }), today), 'completed');
    assert.equal(deadlineState(task(1, { status: 'done' }), today), 'none');
});

test('progress statistics use all tasks even when filters hide them', () => {
    const tasks = [...initial, task(4, { deadline: '2026-10-29' })];
    assert.deepEqual(taskStatistics(tasks, today), { total: 4, completed: 1, in_progress: 1, overdue: 1, completion_percentage: 25 });
    const state = kanban(tasks, today);
    state.priority = 'high';
    assert.equal(state.filteredTasks.length, 1);
    assert.equal(state.statistics.total, 4);
    state.resetFilters();
    assert.equal(state.filteredTasks.length, 4);
    assert.equal(taskStatistics([], today).completion_percentage, 0);
});

test('drag and drop waits for server confirmation, sends CSRF and inserts in deadline order', async () => {
    let confirm;
    let request;
    const state = kanban(initial, today, { csrfToken: 'csrf-test', fetcher: (url, options) => {
        request = { url, options };
        return new Promise((resolve) => { confirm = resolve; });
    } });
    const drag = event();
    state.startDrag(drag, 2);
    assert.equal(drag.dataTransfer.data['text/plain'], '2');
    assert.equal(drag.dataTransfer.effectAllowed, 'move');
    const drop = event();
    const pending = state.dropTask(drop, 'todo');
    assert.equal(drop.prevented, true);
    assert.equal(state.tasks.find((t) => t.id === 2).status, 'in_progress');
    assert.equal(state.pendingId, 2);
    assert.equal(state.draggedId, null);
    assert.equal(request.url, '/tasks/2/status');
    assert.equal(request.options.method, 'PATCH');
    assert.equal(request.options.credentials, 'same-origin');
    assert.equal(request.options.headers['X-CSRF-TOKEN'], 'csrf-test');
    assert.equal(request.options.headers.Accept, 'application/json');
    assert.deepEqual(JSON.parse(request.options.body), { status: 'todo' });
    confirm(reply(2, 'todo'));
    await pending;
    assert.deepEqual(state.tasksIn('todo').map((t) => t.id), [2, 1]);
    assert.equal(state.pendingId, null);
    assert.equal(state.error, '');
    assert.match(state.message, /To-Do/);
});

for (const code of [401, 403, 404, 419, 422, 500]) {
    test(`HTTP ${code} preserves the original column, counts and order`, async () => {
        const state = kanban(initial, today, { csrfToken: 'token', fetcher: async () => ({ ok: false, status: code }) });
        const before = structuredClone(state.tasks);
        const counts = state.statistics;
        await state.moveTask(2, 'done');
        assert.deepEqual(state.tasks, before);
        assert.deepEqual(state.statistics, counts);
        assert.equal(state.pendingId, null);
        assert.notEqual(state.error, '');
        assert.equal(state.message, '');
    });
}

test('network failure restores the status select and leaves the card in place', async () => {
    const state = kanban(initial, today, { csrfToken: 'token', fetcher: async () => { throw new TypeError('Offline'); } });
    const select = { target: { value: 'done' } };
    const current = state.tasks.find((t) => t.id === 2);
    const pending = state.changeStatus(select, current);
    assert.equal(select.target.value, 'in_progress');
    await pending;
    assert.equal(state.tasks.find((t) => t.id === 2).status, 'in_progress');
    assert.match(state.error, /Koneksi terputus/);
    assert.equal(state.pendingId, null);
});

test('keyboard and touch status selection follows the same confirmed update path', async () => {
    const state = kanban(initial, today, { csrfToken: 'token', fetcher: async () => reply(2, 'done') });
    await state.changeStatus({ target: { value: 'done' } }, state.tasks.find((t) => t.id === 2));
    assert.equal(state.tasksIn('done').length, 2);
    assert.equal(state.statistics.completion_percentage, 67);
});

test('external drops, unchanged status, invalid targets and overlapping writes are ignored', async () => {
    let calls = 0;
    let confirm;
    const state = kanban(initial, today, { csrfToken: 'token', fetcher: async () => { calls++; return new Promise((resolve) => { confirm = resolve; }); } });
    await state.dropTask(event(), 'done');
    await state.moveTask(1, 'todo');
    await state.moveTask(1, 'invalid');
    await state.moveTask(999, 'done');
    assert.equal(calls, 0);
    const first = state.moveTask(2, 'done');
    await state.moveTask(1, 'done');
    assert.equal(calls, 1);
    confirm(reply(2, 'done'));
    await first;
});

test('drags from links or while a save is pending do not initiate a move', () => {
    const state = kanban(initial, today);
    const linkDrag = event();
    linkDrag.target.closest = (selector) => selector === 'a,select,button' ? {} : null;
    state.startDrag(linkDrag, 1);
    assert.equal(linkDrag.prevented, true);
    state.pendingId = 2;
    const busyDrag = event();
    state.startDrag(busyDrag, 1);
    assert.equal(busyDrag.prevented, true);
    assert.equal(state.draggedId, null);
});

test('invalid confirmations and invalid JSON cannot move a card', async () => {
    for (const response of [reply(999, 'done'), reply(2, 'todo'), { ok: true, json: async () => { throw new SyntaxError('Invalid JSON'); } }]) {
        const state = kanban(initial, today, { csrfToken: 'token', fetcher: async () => response });
        await state.moveTask(2, 'done');
        assert.equal(state.tasks.find((t) => t.id === 2).status, 'in_progress');
        assert.match(state.error, /Konfirmasi server tidak valid/);
    }
});

test('timed out saves release the pending state without moving a card', async () => {
    const state = kanban(initial, today, { timeout: 1, csrfToken: 'token', fetcher: async (_, { signal }) => new Promise((_, reject) => {
        signal.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')));
    }) });
    await state.moveTask(2, 'done');
    assert.equal(state.tasks.find((t) => t.id === 2).status, 'in_progress');
    assert.match(state.error, /Server belum merespons/);
    assert.equal(state.pendingId, null);
});

test('missing CSRF token blocks the request and preserves the original status', async () => {
    let called = false;
    const state = kanban(initial, today, { csrfToken: '', fetcher: async () => { called = true; } });
    await state.moveTask(2, 'done');
    assert.equal(called, false);
    assert.equal(state.tasks.find((t) => t.id === 2).status, 'in_progress');
    assert.match(state.error, /Sesi tidak tersedia/);
});

test('dates are formatted in Jakarta regardless of process timezone', () => {
    const state = kanban(initial, today);
    assert.match(state.formatDeadline(today), /31/);
    assert.equal(state.formatDeadline(null), 'Tanpa deadline');
});
