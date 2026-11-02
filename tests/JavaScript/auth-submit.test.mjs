import test from 'node:test';
import assert from 'node:assert/strict';
import { authSubmit } from '../../resources/js/auth-submit.js';

function event(valid = true) {
    return { defaultPrevented: false, target: { checkValidity: () => valid, reportValidity() { this.reported = true; } },
        preventDefault() { this.defaultPrevented = true; } };
}

test('valid submit sets loading and allows the native POST without intercepting credentials', () => {
    const ui = authSubmit();
    const first = event();
    ui.submit(first);
    assert.equal(ui.submitting, true);
    assert.equal(first.defaultPrevented, false);
    const duplicate = event();
    ui.submit(duplicate);
    assert.equal(duplicate.defaultPrevented, true);
});

test('invalid browser input never locks the form', () => {
    const ui = authSubmit();
    const invalid = event(false);
    ui.submit(invalid);
    assert.equal(ui.submitting, false);
    assert.equal(invalid.defaultPrevented, true);
    assert.equal(invalid.target.reported, true);
    ui.submit(event());
    assert.equal(ui.submitting, true);
});

test('navigation reset restores form after back-forward cache or failed navigation recovery', () => {
    const ui = authSubmit();
    ui.submit(event());
    ui.reset();
    assert.equal(ui.submitting, false);
    const retry = event();
    ui.submit(retry);
    assert.equal(retry.defaultPrevented, false);
    assert.equal(ui.submitting, true);
});

test('already cancelled submissions do not enable loading', () => {
    const ui = authSubmit();
    const cancelled = event();
    cancelled.preventDefault();
    ui.submit(cancelled);
    assert.equal(ui.submitting, false);
});
