import test from 'node:test';
import assert from 'node:assert/strict';
import { kanban } from '../../resources/js/kanban.js';
import { registerTaskFilterRequests } from '../../resources/js/task-filter-requests.js';
const tasks = [{ id: 1, title: 'Alpha', status: 'todo', priority: 'medium', deadline: null, status_url: '/tasks/1/status' },
    { id: 2, title: 'Beta', status: 'done', priority: 'high', deadline: '2026-11-02' }];
const filters = { query: '', status: '', priority: '', deadline: '' };
const snapshot = (extra = {}) => ({ ids: [1, 2], filters, revision: 0, today: '2026-11-01', ...extra });

test('server matching IDs control visible cards while complete statistics stay unfiltered', () => {
    const ui = kanban(tasks, '2026-11-01', { serverFiltering: true });
    ui.applyServerFilters(snapshot({ ids: [1] }));
    assert.deepEqual(ui.filteredTasks.map(task => task.id), [1]);
    assert.equal(ui.statistics.total, 2);
    assert.equal(ui.statistics.completed, 1);
});

test('late filter results and pre-status revisions never replace the current selection', () => {
    const ui = kanban(tasks, '2026-11-01', { serverFiltering: true });
    ui.markFiltersPending({ target: { name: 'query', value: 'Beta' } });
    ui.applyServerFilters(snapshot({ ids: [1] }));
    assert.equal(ui.filterBusy, true);
    ui.applyServerFilters(snapshot({ ids: [2], filters: { ...filters, query: 'Beta' } }));
    assert.deepEqual(ui.filteredTasks.map(task => task.id), [2]);
    ui.serverRevision = 1;
    ui.filterDirty = true;
    ui.applyServerFilters(snapshot({ filters: { ...filters, query: 'Beta' } }));
    assert.equal(ui.filterBusy, true);
});

test('successful status PATCH preserves existing API and requests filter resync after confirmation', async () => {
    const notifications = [];
    const ui = kanban(tasks, '2026-11-01', { serverFiltering: true, csrfToken: 'token', notifyStatusSaved: revision => notifications.push(revision),
        fetcher: async (url, init) => {
            assert.equal(url, '/tasks/1/status');
            assert.equal(init.method, 'PATCH');
            return { ok: true, json: async () => ({ data: { task: { id: 1, status: 'done' } } }) };
        } });
    await ui.moveTask(1, 'done');
    assert.equal(ui.tasks[0].id, 2);
    assert.equal(ui.tasks.find(task => task.id === 1).status, 'done');
    assert.deepEqual(notifications, [1]);
    assert.equal(ui.filterBusy, true);
    ui.applyServerFilters(snapshot({ revision: 0, ids: [1] }));
    assert.equal(ui.filterBusy, true);
    ui.applyServerFilters(snapshot({ revision: 1, ids: [] }));
    assert.equal(ui.filterBusy, false);
    assert.equal(ui.filteredTasks.length, 0);
    assert.equal(ui.statistics.completed, 2);
});

test('filter loading prevents a simultaneous drag/status write; network failure unlocks retry', async () => {
    let called = false;
    const ui = kanban(tasks, '2026-11-01', { serverFiltering: true, fetcher: async () => { called = true; } });
    ui.markFiltersPending({ target: { name: 'status', value: 'done' } });
    await ui.moveTask(1, 'done');
    assert.equal(called, false);
    ui.filterFailure();
    assert.equal(ui.filterBusy, false);
    assert.ok(ui.error);
    ui.resetExpectedFilters();
    ui.applyServerFilters(snapshot());
    assert.equal(ui.filterBusy, false);
    assert.equal(ui.error, '');
});

test('Livewire 4 message hooks isolate task filters and finish loading on HTTP or network failure', () => {
    let intercept;
    const events = [];
    registerTaskFilterRequests({ interceptMessage(callback) { intercept = callback; } }, name => events.push(name));
    const callbacks = {};
    intercept({ message: { component: { name: 'task-filters' } }, ...Object.fromEntries(['onSend', 'onFailure', 'onError', 'onSuccess', 'onFinish'].map(name => [name, callback => callbacks[name] = callback])) });
    callbacks.onSend(); callbacks.onFailure(); callbacks.onFinish();
    assert.deepEqual(events, ['task-filter-started', 'task-filter-failed', 'task-filter-settled']);
    events.length = 0;
    callbacks.onSuccess({ payload: { effects: {} }, onRender: callback => callback() });
    assert.deepEqual(events, ['task-filter-failed']);
    intercept({ message: { component: { name: 'integration-counter' } } });
});

test('failed status writes never request a filter refresh or change the confirmed column', async () => {
    let notifications = 0;
    const ui = kanban(tasks, '2026-11-01', { serverFiltering: true, csrfToken: 'token', notifyStatusSaved: () => notifications++,
        fetcher: async () => ({ ok: false, status: 419 }) });
    await ui.moveTask(1, 'done');
    assert.equal(notifications, 0);
    assert.equal(ui.serverRevision, 0);
    assert.equal(ui.tasks.find(task => task.id === 1).status, 'todo');
    assert.equal(ui.filterBusy, false);
});

test('cancelled unsent messages cannot decrement another pending request counter', () => {
    let intercept;
    const events = [];
    registerTaskFilterRequests({ interceptMessage(callback) { intercept = callback; } }, name => events.push(name));
    const hooks = {};
    intercept({ message: { component: { name: 'task-filters' } }, ...Object.fromEntries(['onSend', 'onFailure', 'onError', 'onSuccess', 'onFinish'].map(name => [name, callback => hooks[name] = callback])) });
    hooks.onFinish();
    assert.deepEqual(events, []);
    hooks.onSend(); hooks.onSend(); hooks.onFinish(); hooks.onFinish();
    assert.deepEqual(events, ['task-filter-started', 'task-filter-settled']);
});
