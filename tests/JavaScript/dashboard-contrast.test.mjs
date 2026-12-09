import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

function readStylesheet(url) {
    return readFileSync(url, 'utf8').replace(/@import ['"](\.[^'"]+\.css)['"];?/g,
        (_, path) => readStylesheet(new URL(path, url)));
}
const css = readStylesheet(new URL('../../resources/css/app.css', import.meta.url));
const tokens = (selector) => Object.assign({}, ...[...css.matchAll(new RegExp(`${selector} \\{([\\s\\S]*?)\\}`, 'g'))].map((block) => Object.fromEntries([...block[1].matchAll(/(--ws-[\w-]+):\s*([^;]+);/g)].map(([, name, value]) => [name, value]))));
const light = tokens(':root');
const dark = { ...light, ...tokens('\\.dark') };
test('sticky topbar has an opaque themed panel above scrolling content', () => {
    const declarations = Object.assign({}, ...[...css.matchAll(/\.workspace-topbar\s*\{([^}]+)\}/g)]
        .map(([, block]) => Object.fromEntries([...block.matchAll(/([\w-]+):\s*([^;]+);/g)]
            .map(([, property, value]) => [property, value.trim()]))));

    assert.equal(declarations.position, 'sticky');
    assert.equal(declarations.background, 'var(--ws-surface)');
    assert.equal(declarations['border-radius'], '18px');
    assert.equal(declarations['z-index'], '30');
    for (const theme of [light, dark]) {
        assert.match(color(theme, '--ws-surface'), /^#[\da-f]{6}$/i);
    }
});

function color(theme, name) {
    const value = theme[name];
    return value.startsWith('var(') ? color(theme, value.slice(4, -1)) : value;
}
function rgb(hex) { return [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255); }
function luminance(values) {
    return values.reduce((sum, v, i) => sum + (v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4) * [.2126, .7152, .0722][i], 0);
}
function contrast(fg, bg) {
    const [a, b] = [luminance(fg), luminance(bg)].sort((x, y) => x - y);
    return (b + .05) / (a + .05);
}
for (const [name, theme] of [['light', light], ['dark', dark]]) {
    test(`${name} form control boundaries meet non-text contrast`, () => {
        for (const surface of ['--ws-bg', '--ws-surface']) {
            const ratio = contrast(rgb(color(theme, '--ws-control-border')), rgb(color(theme, surface)));
            assert.ok(ratio >= 3, `control border on ${surface}: ${ratio.toFixed(2)}:1`);
        }
    });
    test(`${name} editorial text tokens meet WCAG AA against their surfaces`, () => {
        const pairs = [
            ['--ws-text', '--ws-bg'], ['--ws-text', '--ws-surface'],
            ...['--ws-bg', '--ws-surface', '--ws-sidebar', '--ws-forest-surface', '--ws-gold-surface'].map((surface) => ['--ws-readable', surface]),
            ['--ws-accent-ink', '--ws-soft'], ['--ws-accent-ink', '--ws-bg'], ['--ws-accent-ink', '--ws-nav-hover'],
            ['--ws-burgundy', '--ws-bg'], ['--ws-on-burgundy', '--ws-burgundy-surface'],
            ['--ws-muted-burgundy', '--ws-burgundy-surface'],
            ['--ws-progress-text', '--ws-progress-bg'], ['--ws-progress-muted', '--ws-progress-bg'],
            ['--ws-gold', '--ws-progress-bg'],
            ['--ws-forest', '--ws-surface'], ['--ws-forest', '--ws-forest-surface'],
            ['--ws-accent-ink', '--ws-gold-surface'], ['--ws-accent-ink', '--ws-surface'],
            ['--ws-accent-hover', '--ws-surface'],
        ];
        for (const [fg, bg] of pairs) {
            const ratio = contrast(rgb(color(theme, fg)), rgb(color(theme, bg)));
            assert.ok(ratio >= 4.5, `${fg} on ${bg}: ${ratio.toFixed(2)}:1`);
        }

    });
}
