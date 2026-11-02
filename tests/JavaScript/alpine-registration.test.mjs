import test from 'node:test';
import assert from 'node:assert/strict';
import { registerAlpine } from '../../resources/js/register-alpine.js';

test('both entrypoints can register every existing Alpine feature on their single provided instance', () => {
    const registrations = new Map();
    const Alpine = { data(name, callback) {
        assert.equal(registrations.has(name), false);
        registrations.set(name, callback);
    } };
    registerAlpine(Alpine);
    assert.deepEqual([...registrations.keys()].sort(), ['authSubmit', 'academicProgress', 'dashboard', 'kanban', 'weeklySchedule', 'noteEditor', 'starRating', 'targetSimulator'].sort());
    for (const callback of registrations.values()) assert.equal(typeof callback, 'function');
});
