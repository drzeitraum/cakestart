import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {runInNewContext} from 'node:vm';

const source = await readFile(new URL('../../webroot/js/modal-early.js', import.meta.url), 'utf8');

function setup() {
    const document = new EventTarget();
    const window = new EventTarget();
    const alerts = [];
    document.currentScript = {dataset: {loadError: 'Could not open the form.'}};
    window.alert = message => alerts.push(message);
    // Use a simple event registry to preserve capture-listener removal in Node.
    const listeners = new Map();
    document.addEventListener = (name, handler) => listeners.set(name, handler);
    document.removeEventListener = (name, handler) => {
        if (listeners.get(name) === handler) listeners.delete(name);
    };
    runInNewContext(source, {document, window});

    return {
        alerts,
        click(href, modal = true) {
            let prevented = false;
            listeners.get('click')?.({
                target: {closest: () => modal ? {href} : null},
                preventDefault() { prevented = true; },
            });
            return prevented;
        },
        ready(open) { listeners.get('cakestart:modal-ready')?.({detail: open}); },
        load() { window.dispatchEvent(new Event('load')); },
    };
}

const early = setup();
const opened = [];
assert.equal(early.click('/normal', false), false);
assert.equal(early.click('/add'), true);
assert.equal(early.click('/edit'), true);
assert.deepEqual(opened, []);
early.ready(url => opened.push(url));
assert.deepEqual(opened, ['/edit']);
assert.equal(early.click('/add'), false);
early.load();
assert.deepEqual(early.alerts, []);

const idle = setup();
idle.ready(() => assert.fail('No queued click'));
idle.load();
assert.deepEqual(idle.alerts, []);

const failed = setup();
assert.equal(failed.click('/add'), true);
failed.load();
assert.deepEqual(failed.alerts, ['Could not open the form.']);
assert.equal(failed.click('/add'), false);
failed.ready(() => assert.fail('Failed initialization has been released'));

console.log('Modal startup smoke test passed (early clicks, ordinary links, idle startup, failure cleanup).');
