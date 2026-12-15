const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('public/js/session-visibility.js', 'utf8');

test('counts continuous hidden periods, persists across reload and stops after submission', async () => {
    const storage = new Map();
    const requests = [];
    let now = 10000;
    let online = true;
    function load(id) {
        const dialog = { showModal() { this.open = true; }, close() { this.open = false; } };
        const message = {};
        const document = {
            hidden: false,
            getElementById: key => key === 'visibility-warning' ? dialog : message,
            addEventListener(name, fn) { this[name] = fn; },
        };
        const window = { addEventListener(name, fn) { this[name] = fn; } };
        const monitor = vm.runInNewContext(source + '\nSessionVisibility', {
            document, window, AbortSignal,
            Date: { now: () => now }, sessionStorage: {
                getItem: key => storage.get(key) ?? null,
                setItem: (key, value) => storage.set(key, value),
                removeItem: key => storage.delete(key),
            },
            ApiClient: { async request(url, options) {
                if (!online) throw new Error('offline');
                requests.push(options.body);
            } },
        });
        monitor.start(id);
        return { monitor, message, dialog, window, hide(hidden) {
            document.hidden = hidden;
            document.visibilitychange();
        }};
    }
    let page = load(7);
    page.hide(true);
    now += 2999;
    page.hide(false);
    assert.equal(requests.length, 0);
    for (const duration of [3000, 30000]) {
        page.hide(true);
        now += duration;
        page.hide(true);
        page.hide(false);
        page.hide(false);
        await page.monitor.flush();
        assert.equal(page.dialog.open, true);
        page.dialog.close();
    }
    assert.deepEqual(requests.map(r => r.action_data.duration_ms), [3000, 30000]);
    page.window.pagehide();
    page.hide(true);
    now += 6000;
    page = load(7);
    assert.equal(requests.length, 2);
    online = false;
    page.hide(true);
    now += 4000;
    page.hide(false);
    await page.monitor.flush();
    assert.match(page.message.textContent, /ke-3.*ditandai/);
    online = true;
    page = load(7);
    await page.monitor.flush();
    assert.equal(requests.length, 3);
    page.monitor.stop();
    page.hide(true);
    now += 4000;
    page.hide(false);
    assert.equal(requests.length, 3);
    page = load(8);
    page.hide(true);
    now += 3000;
    page.hide(false);
    assert.match(page.message.textContent, /ke-1/);
});
