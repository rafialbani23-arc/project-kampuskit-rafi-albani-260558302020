import test from 'node:test';
import assert from 'node:assert/strict';
import { characterCount, noteEditor } from '../../resources/js/note-editor.js';

function editor(values = {}) {
    const fields = { title: { value: '' }, content: { value: '' }, visibility: { value: 'private' } };
    for (const [name, value] of Object.entries(values)) fields[name].value = value;
    const state = noteEditor();
    state.$el = { querySelector: (selector) => fields[selector.match(/name="(.*?)"/)[1]] };
    state.init();
    return { state, fields };
}

test('initializes counters from existing escaped form fields without changing their contents', () => {
    const content = '</textarea><script>alert("text")</script>';
    const { state, fields } = editor({ title: 'Catatan', content });
    assert.equal(state.titleLength, 7);
    assert.equal(state.contentLength, characterCount(content));
    assert.equal(fields.content.value, content);
});

test('preserves public edit visibility from the server selected field during Alpine initialization', () => {
    const { state, fields } = editor({ visibility: 'public' });
    assert.equal(state.visibility, 'public');
    assert.equal(fields.visibility.value, 'public');
    assert.match(state.privacyMessage, /Hanya kamu/);
    state.visibility = 'private';
    assert.match(state.privacyMessage, /hanya dapat dibaca olehmu/);
});

test('updates title and content counts including Unicode characters and line breaks', () => {
    const { state, fields } = editor();
    fields.title.value = 'A😀漢';
    fields.content.value = 'Satu\nDua';
    state.updateCounts();
    assert.equal(state.titleLength, 3);
    assert.equal(state.contentLength, 8);
    assert.equal(characterCount(''), 0);
});
