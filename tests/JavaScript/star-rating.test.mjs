import test from 'node:test';
import assert from 'node:assert/strict';
import { starRating, validScore } from '../../resources/js/star-rating.js';

const stats = (score = null) => ({ average_rating: score, total_ratings: score === null ? 0 : 1, current_user_rating: score });
const initial = (score = null) => ({ noteId: 7, endpoint: '/notes/7/ratings', ratingId: score === null ? null : 9, canRate: true, statistics: stats(score) });
const response = (score, id = 9) => ({ ok: true, json: async () => ({ data: { rating: { id, note_id: 7, rating: score }, statistics: stats(score) } }) });
const options = (fetcher) => ({ fetcher, csrfToken: 'csrf-test', confirm: () => true });

test('new rating POST then update PATCH then DELETE use authenticated CSRF requests', async () => {
    const calls = [];
    const ui = starRating(initial(), options(async (url, init) => {
        calls.push([url, init]);
        return response(init.body ? JSON.parse(init.body).rating : null);
    }));
    ui.selectedRating = 4;
    await ui.save();
    assert.equal(ui.savedRating, 4);
    assert.equal(ui.averageLabel, '4.0 / 5');
    assert.equal(ui.totalLabel, '1 penilaian');
    ui.selectedRating = 5;
    await ui.save();
    await ui.remove();
    assert.deepEqual(calls.map(([url, init]) => [url, init.method]), [
        ['/notes/7/ratings', 'POST'], ['/notes/7/ratings/9', 'PATCH'], ['/notes/7/ratings/9', 'DELETE'],
    ]);
    assert.equal(calls[0][1].headers['X-CSRF-TOKEN'], 'csrf-test');
    assert.equal(calls[0][1].credentials, 'same-origin');
    assert.deepEqual(JSON.parse(calls[0][1].body), { rating: 4 });
    assert.equal(ui.savedRating, null);
    assert.equal(ui.ratingId, null);
    assert.equal(ui.averageLabel, 'Belum ada penilaian');
});

test('preview and selection leave stored values intact; busy blocks duplicate submissions', async () => {
    let finish;
    let count = 0;
    const ui = starRating(initial(3), options(() => { count++; return new Promise(resolve => { finish = resolve; }); }));
    ui.preview(5);
    assert.equal(ui.highlightedValue, 5);
    assert.equal(ui.savedRating, 3);
    ui.clearPreview();
    ui.selectedRating = 4;
    const pending = ui.save();
    assert.equal(ui.busy, true);
    assert.equal(ui.statistics.average_rating, 3);
    await ui.save();
    await ui.remove();
    assert.equal(count, 1);
    finish(response(4));
    await pending;
    assert.equal(ui.busy, false);
    assert.equal(ui.savedRating, 4);
    assert.match(ui.message, /berhasil/);
});

for (const status of [401, 403, 404, 419, 422, 500]) {
    test(`HTTP ${status} restores selected score and preserves aggregates and rating ID`, async () => {
        const ui = starRating(initial(3), options(async () => ({ ok: false, status })));
        ui.selectedRating = 5;
        await ui.save();
        assert.equal(ui.selectedRating, 3);
        assert.equal(ui.savedRating, 3);
        assert.equal(ui.ratingId, 9);
        assert.deepEqual(ui.statistics, stats(3));
        assert.equal(ui.busy, false);
        assert.ok(ui.error);
        assert.equal(ui.message, '');
        await ui.remove();
        assert.equal(ui.ratingId, 9);
    });
}

for (const failure of [new TypeError('offline'), new SyntaxError('invalid JSON')]) {
    test(`${failure.name} preserves previous server state`, async () => {
        const ui = starRating(initial(2), options(async () => { throw failure; }));
        ui.selectedRating = 4;
        await ui.save();
        assert.equal(ui.selectedRating, 2);
        assert.equal(ui.averageLabel, '2.0 / 5');
        assert.ok(ui.error);
    });
}

test('malformed successful response never commits a fake value', async () => {
    const ui = starRating(initial(3), options(async () => response(4, 999)));
    ui.selectedRating = 4;
    await ui.save();
    assert.equal(ui.savedRating, 3);
    assert.equal(ui.ratingId, 9);
    assert.match(ui.error, /Konfirmasi server/);
});

test('timeout releases loading state and retains stored score', async () => {
    const ui = starRating(initial(3), { ...options((_url, init) => new Promise((_resolve, reject) => {
        init.signal.addEventListener('abort', () => reject(new DOMException('timeout', 'AbortError')));
    })), timeout: 1 });
    ui.selectedRating = 4;
    await ui.save();
    assert.equal(ui.selectedRating, 3);
    assert.equal(ui.busy, false);
    assert.match(ui.error, /belum merespons/);
});

test('private-note withdrawal does not invent statistics or keep form enabled', async () => {
    const ui = starRating(initial(4), options(async () => ({ ok: true, json: async () => ({ data: { statistics: null } }) })));
    await ui.remove();
    assert.equal(ui.statistics, null);
    assert.equal(ui.canRate, false);
    assert.equal(ui.savedRating, null);
});

test('readonly, unchanged, invalid and cancelled operations do not send requests', async () => {
    let calls = 0;
    const ui = starRating(initial(3), { ...options(async () => { calls++; }), confirm: () => false });
    await ui.save();
    await ui.remove();
    for (const score of [0, 6, 2.5, '4', true]) {
        assert.equal(validScore(score), false);
        ui.selectedRating = score;
        await ui.save();
    }
    ui.canRate = false;
    ui.selectedRating = 4;
    await ui.save();
    assert.equal(calls, 0);
});

test('missing CSRF token blocks a write before any request', async () => {
    let calls = 0;
    const ui = starRating(initial(), { ...options(async () => { calls++; }), csrfToken: '' });
    ui.selectedRating = 4;
    await ui.save();
    assert.equal(calls, 0);
    assert.equal(ui.savedRating, null);
    assert.equal(ui.selectedRating, null);
    assert.match(ui.error, /Sesi tidak tersedia/);
});

test('invalid aggregate confirmation cannot replace verified statistics', async () => {
    const ui = starRating(initial(2), options(async () => ({ ok: true, json: async () => ({
        data: { rating: { id: 9, note_id: 7, rating: 4 }, statistics: { average_rating: 99, total_ratings: 1, current_user_rating: 4 } },
    }) })));
    ui.selectedRating = 4;
    await ui.save();
    assert.deepEqual(ui.statistics, stats(2));
    assert.equal(ui.selectedRating, 2);
    assert.match(ui.error, /Konfirmasi server/);
});
