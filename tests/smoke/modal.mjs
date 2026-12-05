import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';

const source = await readFile(new URL('../../webroot/js/modules/modal.js', import.meta.url), 'utf8');
const {initModal} = await import('data:text/javascript;base64,' + Buffer.from(source).toString('base64'));
const cases = [
    ['network failure', async () => { throw new Error('Offline'); }, true, false],
    ['invalid JSON', async () => ({ok: true, status: 200, json: async () => { throw new Error('Invalid JSON'); }}), true, false],
    ['missing redirect', async () => ({ok: true, status: 200, json: async () => ({})}), true, false],
    ['HTTP error', async () => ({ok: false, status: 500, text: async () => 'error'}), true, false],
    ['validation error', async () => ({ok: false, status: 422, text: async () => 'validation'}), false, false],
    ['success', async () => ({ok: true, status: 200, json: async () => ({redirect: '/list'})}), false, true],
];

const logError = console.error;
console.error = () => {};
try {
    for (const [name, fetch, expectAlert, expectHide] of cases) {
        const handlers = {};
        const button = {disabled: false};
        const modal = {
            dataset: {submitError: 'Check the list.'},
            innerHTML: 'original form',
            addEventListener() {},
            querySelectorAll: () => [],
        };
        const form = {
            closest: () => form,
            querySelector: () => button,
            getAttribute: () => null,
        };
        let alerted = false;
        let hidden = false;
        let calls = 0;
        globalThis.document = {
            getElementById: () => modal,
            dispatchEvent() {},
            addEventListener: (type, handler) => { handlers[type] = handler; },
        };
        globalThis.window = {
            location: {href: '/form'},
            alert: message => { assert.equal(message, 'Check the list.'); alerted = true; },
        };
        globalThis.FormData = class {};
        globalThis.bootstrap = {Modal: {getInstance: () => ({hide: () => { hidden = true; }})}};
        globalThis.fetch = (...args) => { calls++; return fetch(...args); };
        initModal();
        const event = {target: form, preventDefault() {}};
        const pending = handlers.submit(event);
        assert.equal(button.disabled, true, name);
        await handlers.submit(event);
        await pending;
        assert.equal(calls, 1, name);
        assert.equal(button.disabled, false, name);
        assert.equal(alerted, expectAlert, name);
        assert.equal(hidden, expectHide, name);
        assert.equal(window.location.href, expectHide ? '/list' : '/form', name);
        assert.equal(modal.innerHTML, name === 'validation error' ? 'validation' : 'original form', name);
    }
} finally {
    console.error = logError;
}
console.log(`Modal submit smoke test passed (${cases.length} cases).`);
