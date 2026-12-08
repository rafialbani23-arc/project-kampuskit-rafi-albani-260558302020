import test from 'node:test';
import assert from 'node:assert/strict';
import { menuSearch, findMenuResults, normalizeMenuQuery } from '../../resources/js/menu-search.js';

const menus = [
    { label: 'Tugas', href: '/tasks', group: 'Akademik', keywords: 'kanban deadline pekerjaan' },
    { label: 'Jadwal kuliah', href: '/schedules', group: 'Akademik', keywords: 'kelas kalender' },
    { label: 'Pengingat Jadwal', href: '/reminders', keywords: 'reminder kelas' },
    { label: 'Kontak darurat', href: '/hotline', group: 'Bantuan', keywords: 'hotline telepon emergency' },
];
function ui() {
    const navigated = [];
    const state = menuSearch();
    globalThis.window = { location: { href: 'http://kampuskit.test/dashboard', origin: 'http://kampuskit.test', assign: url => navigated.push(url) } };
    state.$el = { dataset: { menuItems: JSON.stringify(menus) } };
    state.$refs = {};
    state.$nextTick = fn => fn();
    state.desktop = true;
    state.initMenuSearch();
    return { state, navigated };
}
function key(value, composing = false) {
    return { key: value, isComposing: composing, prevented: false, preventDefault() { this.prevented = true; }, stopPropagation() {} };
}

test('normalizes case accents and whitespace and searches visible labels and aliases', () => {
    assert.equal(normalizeMenuQuery('  KÉLAS   KULIAH  '), 'kelas kuliah');
    assert.equal(findMenuResults(menus, 'kontak')[0].href, '/hotline');
    assert.equal(findMenuResults(menus, 'HOTLINE')[0].label, 'Kontak darurat');
    assert.equal(findMenuResults(menus, 'kelas kuliah')[0].href, '/schedules');
    assert.equal(findMenuResults(menus, 'kanban')[0].href, '/tasks');
});
test('ranks exact labels before partial matches and keeps ties deterministic', () => {
    const items = [...menus, {label: 'Jadwal', href: '/weekly'}];
    assert.deepEqual(findMenuResults(items, 'jadwal').map(item => item.href), ['/weekly', '/schedules', '/reminders']);
    assert.equal(findMenuResults(Array.from({length:20}, (_,i) => ({label:`Menu ${i}`,href:`/${i}`})), 'menu').length, 12);
});
test('Enter opens the best matching menu once rather than opening a filtered sidebar', () => {
    const { state, navigated } = ui();
    state.updateMenuSearch('tugas');
    state.handleMenuSearchKey(key('Enter'));
    state.showSearchResults();
    assert.deepEqual(navigated, ['http://kampuskit.test/tasks']);
    assert.equal(state.searchNavigating, true);
    state.resetMenuSearch();
    assert.equal(state.searchNavigating, false);
});
test('arrow keys select another result and Enter follows that selection', () => {
    const { state, navigated } = ui();
    state.updateMenuSearch('jadwal');
    const arrow = key('ArrowDown');
    state.handleMenuSearchKey(arrow);
    assert.equal(arrow.prevented, true);
    assert.equal(state.searchActiveIndex, 1);
    state.handleMenuSearchKey(key('Enter'));
    assert.deepEqual(navigated, ['http://kampuskit.test/reminders']);
});
test('empty and unmatched queries never navigate to an unrelated page', () => {
    const { state, navigated } = ui();
    for (const query of ['', ' ', 'xyznotamenu']) {
        state.updateMenuSearch(query);
        state.showSearchResults();
    }
    assert.equal(navigated.length, 0);
    assert.equal(state.searchPopupVisible, true);
    state.moveMenuSelection(-1);
    assert.equal(state.searchActiveIndex, 0);
});
test('Escape closes the results and returns focus to the mobile trigger', () => {
    const { state } = ui();
    let focused = false;
    state.desktop = false;
    state.searchOpen = true;
    state.$refs.searchTrigger = {focus: () => { focused = true; }};
    state.updateMenuSearch('kontak');
    state.handleMenuSearchKey(key('Escape'));
    assert.equal(state.searchPopupVisible, false);
    assert.equal(state.searchOpen, false);
    assert.equal(focused, true);
});
test('query changes reset selection and IME confirmation does not navigate', () => {
    const { state, navigated } = ui();
    state.updateMenuSearch('jadwal');
    state.moveMenuSelection(1);
    state.updateMenuSearch('kontak');
    assert.equal(state.searchActiveIndex, 0);
    state.handleMenuSearchKey(key('Enter', true));
    assert.equal(navigated.length, 0);
    state.handleMenuSearchKey(key('Tab'));
    assert.equal(state.searchPopupVisible, false);
});
test('rejects external and script destinations even if the client state is tampered with', () => {
    const { state, navigated } = ui();
    state.$el.dataset.menuItems = JSON.stringify([{label:'Unsafe',href:'javascript:alert(1)'},{label:'External',href:'https://example.org'},{label:'Allowed',href:'/tasks'}]);
    state.initMenuSearch();
    assert.equal(state.menuItems.length, 1);
    state.menuItems = [{label:'Unsafe',href:'javascript:alert(1)'}];
    state.updateMenuSearch('Unsafe');
    state.showSearchResults();
    assert.equal(navigated.length, 0);
});
test('malformed menu data fails safely without breaking the surrounding dashboard', () => {
    const { state } = ui();
    state.$el.dataset.menuItems = 'bad json';
    assert.doesNotThrow(() => state.initMenuSearch());
    assert.deepEqual(state.menuItems, []);
});
