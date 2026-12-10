import test from 'node:test';
import assert from 'node:assert/strict';
import { targetSimulator, validTarget, validCredits } from '../../resources/js/target-simulator.js';

const initial = { mode: 'cumulative', endpoint: '/academic/simulations/cumulative' };
const opts = fetcher => ({ fetcher, csrfToken: 'csrf', debounce: 10 });
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
const data = (target = '3.50', extra = {}) => ({ mode: 'cumulative', semester_id: null, current_gpa: '3.00', target_gpa: target,
    current_credits: 3, planned_credits: 18, required_average: '3.58', effective_minimum_average: '3.59', minimum_possible: '0.43',
    maximum_possible: '3.86', status: 'achievable', message: 'Dari server', recommendations: { message: 'Bukan jaminan hasil.' }, ...extra });
const response = value => ({ ok: true, json: async () => ({ data: value }) });
const semesters = [{ id: 7, endpoint: '/academic/semesters/7/simulate-target', summary: { graded_credits: 3, ungraded_credits: 6, gpa_label: '3.00' } },
    { id: 8, endpoint: '/academic/semesters/8/simulate-target', summary: { graded_credits: 0, ungraded_credits: 0, gpa_label: 'Belum tersedia' } }];

test('numeric typing and slider share one target, normalize on blur, and reject invalid ranges', () => {
    const ui = targetSimulator(initial);
    ui.targetInput('2.7');
    assert.equal(ui.sliderTarget, '2.7');
    assert.equal(ui.targetLabel, '2.70');
    ui.normalizeTarget();
    assert.equal(ui.target, '2.70');
    assert.equal(ui.sliderTarget, '2.70');
    ui.targetInput('');
    assert.equal(ui.result, null);
    assert.equal(ui.state, 'invalid');
    assert.equal(ui.targetLabel, '—');
    for (const value of ['-1', '4.01', '5', 'abc', '3.333', '3e0']) assert.equal(validTarget(value), false);
    for (const value of ['0', '0.00', '4.00', '3.99']) assert.equal(validTarget(value), true);
    for (const value of [0, 25, 1.5, '', true]) assert.equal(validCredits(value), false);
    ui.destroy();
});

test('debounce sends only the latest target and correct CSRF POST payload', async () => {
    const calls = [];
    const ui = targetSimulator(initial, opts(async (url, init) => {
        calls.push([url, init]); return response(data(JSON.parse(init.body).target_gpa));
    }));
    ui.targetInput('2.50');
    ui.targetInput('3.00');
    ui.targetInput('3.75');
    assert.equal(ui.state, 'waiting');
    assert.equal(ui.result, null);
    await delay(35);
    assert.equal(calls.length, 1);
    assert.equal(calls[0][0], initial.endpoint);
    assert.equal(calls[0][1].headers['X-CSRF-TOKEN'], 'csrf');
    assert.equal(calls[0][1].headers.Accept, 'application/json');
    assert.equal(calls[0][1].credentials, 'same-origin');
    assert.deepEqual(JSON.parse(calls[0][1].body), { target_gpa: '3.75', planned_credits: 18 });
    assert.equal(ui.result.target_gpa, '3.75');
    ui.destroy();
});

test('input changes immediately remove old results and expose loading until confirmation', async () => {
    let resolve;
    const ui = targetSimulator(initial, opts(() => new Promise(done => { resolve = done; })));
    ui.result = data();
    ui.targetInput('3.20');
    assert.equal(ui.result, null);
    assert.equal(ui.busy, false);
    const pending = ui.runNow();
    assert.equal(ui.busy, true);
    assert.equal(ui.state, 'loading');
    resolve(response(data('3.20')));
    await pending;
    assert.equal(ui.state, 'success');
    assert.equal(ui.busy, false);
    ui.destroy();
});

test('late responses cannot replace the latest result even if abort is ignored', async () => {
    const calls = [];
    const ui = targetSimulator(initial, opts((_url, init) => new Promise(resolve => calls.push({ init, resolve }))));
    const first = ui.runNow();
    ui.targetInput('3.90');
    assert.equal(calls[0].init.signal.aborted, true);
    const second = ui.runNow();
    calls[1].resolve(response(data('3.90')));
    await second;
    calls[0].resolve(response(data('3.50')));
    await first;
    assert.equal(ui.result.target_gpa, '3.90');
    assert.equal(ui.busy, false);
    ui.destroy();
});

test('late JSON parsing cannot restore a result after inputs become invalid', async () => {
    let finishJson;
    const ui = targetSimulator(initial, opts(async () => ({ ok: true, json: () => new Promise(resolve => { finishJson = resolve; }) })));
    const pending = ui.runNow();
    await delay(1);
    ui.creditsInput('25');
    finishJson({ data: data() });
    await pending;
    assert.equal(ui.result, null);
    assert.equal(ui.state, 'invalid');
    assert.match(ui.error, /SKS/);
    ui.destroy();
});

for (const status of [401, 403, 404, 419, 422, 500]) {
    test(`HTTP ${status} leaves no stale result and allows retry`, async () => {
        const ui = targetSimulator(initial, opts(async () => ({ ok: false, status })));
        ui.result = data();
        await ui.runNow();
        assert.equal(ui.result, null);
        assert.equal(ui.busy, false);
        assert.equal(ui.state, 'error');
        assert.ok(ui.error);
        ui.destroy();
    });
}

for (const error of [new TypeError('offline'), new SyntaxError('bad JSON')]) {
    test(`${error.name} shows a safe error state`, async () => {
        const ui = targetSimulator(initial, opts(async () => { throw error; }));
        await ui.runNow();
        assert.equal(ui.result, null);
        assert.equal(ui.state, 'error');
        assert.ok(ui.error);
        ui.destroy();
    });
}

test('timeout ends loading without inventing a calculation', async () => {
    const ui = targetSimulator(initial, { ...opts((_url, init) => new Promise((_resolve, reject) => {
        init.signal.addEventListener('abort', () => reject(new DOMException('timeout', 'AbortError')));
    })), timeout: 1 });
    await ui.runNow();
    assert.equal(ui.busy, false);
    assert.equal(ui.result, null);
    assert.match(ui.error, /belum merespons/);
    ui.destroy();
});

test('missing CSRF and malformed or mismatched confirmations cannot produce results', async () => {
    let calls = 0;
    const missing = targetSimulator(initial, { ...opts(async () => { calls++; }), csrfToken: '' });
    await missing.runNow();
    assert.equal(calls, 0);
    assert.equal(missing.state, 'error');
    for (const value of [null, data('2.00'), data('3.50', { status: 'unknown' }), data('3.50', { planned_credits: 9 })]) {
        const ui = targetSimulator(initial, opts(async () => response(value)));
        await ui.runNow();
        assert.equal(ui.result, null);
        assert.equal(ui.state, 'error');
        ui.destroy();
    }
});

test('semester selection uses only owned metadata and never submits planned credits', async () => {
    const calls = [];
    const ui = targetSimulator({ mode: 'semester', semesters, semesterId: null }, opts(async (url, init) => {
        calls.push([url, JSON.parse(init.body)]);
        return response(data('3.50', { mode: 'semester', semester_id: 7, planned_credits: 6 }));
    }));
    ui.init();
    assert.equal(ui.state, 'idle');
    ui.selectSemester('999');
    await ui.runNow();
    assert.equal(calls.length, 0);
    ui.selectSemester('7');
    await ui.runNow();
    assert.equal(ui.selectedSemester.summary.ungraded_credits, 6);
    assert.deepEqual(calls, [['/academic/semesters/7/simulate-target', { target_gpa: '3.50' }]]);
    assert.equal(ui.result.semester_id, 7);
    ui.selectSemester('8');
    assert.equal(ui.result, null);
    ui.destroy();
});

for (const [status, label] of [['achievable', 'Target Memungkinkan'], ['already_secured', 'Target Sudah Aman'], ['impossible', 'Target Tidak Memungkinkan']]) {
    test(`${status} is displayed from backend status without recalculating GPA`, async () => {
        const ui = targetSimulator(initial, opts(async () => response(data('3.50', { status, required_average: status === 'impossible' ? '5.00' : '3.58' }))));
        await ui.runNow();
        assert.equal(ui.statusLabel, label);
        assert.equal(ui.result.required_average, status === 'impossible' ? '5.00' : '3.58');
        ui.destroy();
    });
}

for (const status of ['empty', 'no_remaining_credits']) {
    test(`semester ${status} retains the server explanation with no fake required value`, async () => {
        const ui = targetSimulator({ mode: 'semester', semesters, semesterId: 8 }, opts(async () => response(data('3.50', {
            mode: 'semester', semester_id: 8, status, planned_credits: 0, required_average: null, effective_minimum_average: null,
        }))));
        await ui.runNow();
        assert.equal(ui.result.required_average, null);
        assert.ok(ui.statusLabel);
        ui.destroy();
    });
}

test('destroy cancels queued work and prevents stale writes', async () => {
    let count = 0;
    const ui = targetSimulator(initial, opts(async () => { count++; }));
    ui.init();
    ui.destroy();
    await delay(25);
    assert.equal(count, 0);
    assert.equal(ui.result, null);
});

test('an obsolete request error cannot clear a newer successful result', async () => {
    const pending = [];
    const ui = targetSimulator(initial, opts(() => new Promise((resolve, reject) => pending.push({ resolve, reject }))));
    const first = ui.runNow();
    ui.targetInput('3.80');
    const second = ui.runNow();
    pending[1].resolve(response(data('3.80')));
    await second;
    pending[0].reject(new TypeError('old failure'));
    await first;
    assert.equal(ui.result.target_gpa, '3.80');
    assert.equal(ui.error, '');
    assert.equal(ui.state, 'success');
    ui.destroy();
});
