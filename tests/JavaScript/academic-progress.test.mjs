import test from 'node:test';
import assert from 'node:assert/strict';
import { academicProgress } from '../../resources/js/academic-progress.js';

const points = [{ name: 'Semester 1', semester_gpa: '3.50', cumulative_gpa: '3.50' }, { name: 'Semester 2', semester_gpa: null, cumulative_gpa: '3.50' }];

test('hover/focus selects exact server data without recalculating or replacing nulls', () => {
    const chart = academicProgress(points);
    assert.equal(chart.selected, null);
    chart.show(0);
    assert.equal(chart.selected, points[0]);
    chart.show(1);
    assert.equal(chart.selected.semester_gpa, null);
    assert.equal(chart.selected.cumulative_gpa, '3.50');
    chart.hide();
    assert.equal(chart.selected, null);
    assert.equal(points[1].semester_gpa, null);
});

test('invalid or absent point indexes cannot reveal an invented tooltip', () => {
    const chart = academicProgress(points);
    for (const index of [-1, 2, null, '0', NaN]) chart.show(index);
    assert.equal(chart.selected, null);
    assert.equal(academicProgress([]).selected, null);
});

test('left/right navigation focuses adjacent semester and respects boundaries', () => {
    const focused = [];
    const targets = [0, 1].map(index => ({ focus() { focused.push(index); } }));
    const chart = academicProgress(points);
    chart.$el = { querySelectorAll: () => targets };
    chart.move({ currentTarget: targets[0] }, 1);
    chart.move({ currentTarget: targets[1] }, -1);
    chart.move({ currentTarget: targets[0] }, -1);
    chart.move({ currentTarget: targets[1] }, 1);
    assert.deepEqual(focused, [1, 0]);
});

test('mouse leave restores keyboard-focused semester or clears the tooltip', () => {
    const chart = academicProgress(points);
    chart.$el = { querySelector: () => ({ dataset: { progressPoint: '0' } }) };
    chart.show(1);
    chart.leave();
    assert.equal(chart.selected, points[0]);
    chart.$el.querySelector = () => null;
    chart.leave();
    assert.equal(chart.selected, null);
});

test('Escape dismissal is not undone when leaving a chart that still has keyboard focus', () => {
    const chart = academicProgress(points);
    chart.$el = { querySelector: () => ({ dataset: { progressPoint: '0' } }) };
    chart.show(0);
    chart.hide();
    chart.leave();
    assert.equal(chart.selected, null);
});
