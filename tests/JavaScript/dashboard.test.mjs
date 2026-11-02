import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { dashboard } from '../../resources/js/dashboard.js';

const layout = readFileSync(new URL('../../resources/views/components/layout.blade.php', import.meta.url), 'utf8');
const themeScript = layout.match(/<script>([\s\S]*?)<\/script>/)[1];

function environment(saved = null, blocked = false) {
    const classes = new Set();
    const values = new Map(saved ? [['kampuskit-theme', saved]] : []);
    const localStorage = {
        getItem(key) { if (blocked) throw Error('Storage blocked'); return values.get(key) ?? null; },
        setItem(key, value) { if (blocked) throw Error('Storage blocked'); values.set(key, value); },
    };
    const document = {
        documentElement: { classList: { contains: (key) => classes.has(key), toggle: (key, value) => value ? classes.add(key) : classes.delete(key) }, style: {} },
        body: { style: {} },
    };
    const listeners = new Map();
    const media = { matches: false, addEventListener: (_, cb) => listeners.set('media', cb), removeEventListener: () => listeners.delete('media') };
    const window = { localStorage, matchMedia: () => media, addEventListener: (key, cb) => listeners.set(key, cb), removeEventListener: (key) => listeners.delete(key) };
    globalThis.window = window;
    globalThis.document = document;
    const boot = () => vm.runInNewContext(themeScript, { localStorage, document });
    boot();
    const state = dashboard();
    state.$nextTick = (fn) => fn();
    state.$refs = { sidebarClose: { focus() {} }, sidebarTrigger: { focus() {} } };
    return { state, classes, values, document, listeners, boot };
}

test('defaults to light, toggles dark and restores saved theme before Alpine starts', () => {
    const { state, classes, values, document, boot } = environment();
    assert.equal(state.dark, false);
    assert.equal(document.documentElement.style.colorScheme, 'light');
    state.toggleTheme();
    assert.equal(classes.has('dark'), true);
    assert.equal(values.get('kampuskit-theme'), 'dark');
    classes.clear();
    boot();
    assert.equal(classes.has('dark'), true);
    assert.equal(dashboard().dark, true);
    state.toggleTheme();
    assert.equal(classes.has('dark'), false);
    assert.equal(values.get('kampuskit-theme'), 'light');
});

test('ignores invalid preference and still toggles when localStorage is blocked', () => {
    assert.equal(environment('invalid').state.dark, false);
    const { state, classes } = environment('dark', true);
    assert.equal(state.dark, false);
    assert.doesNotThrow(() => state.toggleTheme());
    assert.equal(classes.has('dark'), true);
});

test('opens mobile navigation, locks scrolling and cleans up when switching to desktop', () => {
    const { state, document, listeners } = environment();
    state.init();
    state.notificationsOpen = true;
    state.openSidebar();
    assert.equal(state.sidebarOpen, true);
    assert.equal(state.notificationsOpen, false);
    assert.equal(document.body.style.overflow, 'hidden');
    state.closeSidebar();
    assert.equal(state.sidebarOpen, false);
    assert.equal(document.body.style.overflow, '');
    state.openSidebar();
    listeners.get('media')({ matches: true });
    assert.equal(state.desktop, true);
    assert.equal(state.sidebarOpen, false);
    assert.equal(document.body.style.overflow, '');
    state.openSidebar();
    assert.equal(state.sidebarOpen, false);
    state.destroy();
    assert.equal(listeners.size, 0);
});

test('synchronizes theme changes and resets to light when preference is removed', () => {
    const { state, classes, listeners } = environment();
    state.init();
    listeners.get('storage')({ key: 'kampuskit-theme', newValue: 'dark' });
    assert.equal(state.dark, true);
    assert.equal(classes.has('dark'), true);
    listeners.get('storage')({ key: 'kampuskit-theme', newValue: null });
    assert.equal(state.dark, false);
    assert.equal(classes.has('dark'), false);
});

test('searches navigation labels and handles unmatched queries', () => {
    const { state } = environment();
    state.query = '  JADWAL  ';
    assert.equal(state.matches('Manajemen Tugas & Jadwal'), true);
    assert.equal(state.matches('Dashboard'), false);
    state.query = 'missing';
    assert.equal(state.hasMatches(['Dashboard', 'Pengaturan']), false);
});

test('desktop collapse persists while mobile drawer remains independent', () => {
    const { state, values, classes, boot } = environment();
    state.desktop = true;
    state.toggleSidebar();
    assert.equal(state.collapsed, true);
    assert.equal(classes.has('sidebar-collapsed'), true);
    assert.equal(values.get('kampuskit-sidebar'), 'collapsed');
    classes.clear();
    boot();
    assert.equal(dashboard().collapsed, true);
    state.desktop = false;
    state.openSidebar();
    assert.equal(state.sidebarOpen, true);
    assert.equal(state.collapsed, true);
    state.closeSidebar();
    state.desktop = true;
    state.showSearchResults();
    assert.equal(state.collapsed, false);
    assert.equal(values.get('kampuskit-sidebar'), 'expanded');
});

test('desktop collapse remains usable with blocked localStorage', () => {
    const { state } = environment(null, true);
    state.desktop = true;
    assert.doesNotThrow(() => state.toggleSidebar());
    assert.equal(state.collapsed, true);
});

test('drawer keeps keyboard focus inside and restores focus to its trigger', () => {
    const { state, document } = environment();
    const focused = [];
    const first = { focus() { focused.push('first'); }, getClientRects: () => [1] };
    const last = { focus() { focused.push('last'); }, getClientRects: () => [1] };
    state.$refs.sidebar = { querySelectorAll: () => [first, last] };
    state.$refs.sidebarTrigger.focus = () => focused.push('trigger');
    state.openSidebar();
    let prevented = 0;
    document.activeElement = first;
    state.trapSidebar({ shiftKey: true, preventDefault() { prevented++; } });
    document.activeElement = last;
    state.trapSidebar({ shiftKey: false, preventDefault() { prevented++; } });
    state.closeSidebar();
    assert.deepEqual(focused, ['last', 'first', 'trigger']);
    assert.equal(prevented, 2);
});

test('settings theme confirmation updates the shared shell and removes its listener on destroy', () => {
    const { state, classes, values, listeners } = environment();
    state.init();
    listeners.get('campus-theme-saved')({ detail: { theme: 'dark' } });
    assert.equal(state.dark, true);
    assert.equal(classes.has('dark'), true);
    assert.equal(values.get('kampuskit-theme'), 'dark');
    listeners.get('campus-theme-saved')({ detail: { theme: 'invalid' } });
    assert.equal(state.dark, true);
    state.destroy();
    assert.equal(listeners.size, 0);
});

test('server theme preference is used before paint when no valid local preference exists', () => {
    const { document, classes, values, boot } = environment();
    document.documentElement.dataset = { preferredTheme: 'dark' };
    boot();
    assert.equal(classes.has('dark'), true);
    values.set('kampuskit-theme', 'light');
    boot();
    assert.equal(classes.has('dark'), false);
});
