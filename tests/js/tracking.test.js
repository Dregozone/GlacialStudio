import assert from 'node:assert/strict';
import { test } from 'node:test';
import { eventForClick, startTracking } from '../../resources/js/tracking.js';

/**
 * A tiny element with dataset and closest(), enough for the tracker.
 */
function element(dataset = {}, parent = null) {
    return {
        dataset,
        parent,
        closest(selector) {
            const attribute = selector.slice(1, -1).replace('data-', '').replace(/-([a-z])/g, (_, letter) => letter.toUpperCase());

            for (let node = this; node; node = node.parent) {
                if (node.dataset[attribute] !== undefined) {
                    return node;
                }
            }

            return null;
        },
    };
}

function fakePage({ webdriver = false, sendBeacon = true } = {}) {
    const listeners = {};
    const beacons = [];

    const page = {
        window: { location: { pathname: '/' } },
        document: {
            addEventListener: (event, listener) => {
                (listeners[event] ??= []).push(listener);
            },
        },
        navigator: {
            webdriver,
            ...(sendBeacon ? { sendBeacon: (url, body) => beacons.push({ url, body: Object.fromEntries(body) }) } : {}),
        },
    };

    return {
        beacons,
        start: (options = {}) => startTracking({ ...page, endpoint: '/e', token: 'test-token', ...options }),
        fire: (event, target) => (listeners[event] ?? []).forEach((listener) => listener({ target })),
        get localStorageUsed() {
            return 'localStorage' in page.window || 'cookie' in page.document;
        },
    };
}

test('finds the tracked element a click landed in', () => {
    const button = element({ track: 'cta', trackTarget: 'hero-start' });
    const icon = element({}, button);

    assert.deepEqual(eventForClick(icon), { name: 'cta_click', target: 'hero-start' });
    assert.deepEqual(eventForClick(element({ track: 'product', trackTarget: 'scribe-mes' })), { name: 'product_click', target: 'scribe-mes' });
    assert.equal(eventForClick(element({ track: 'unknown' })), null);
    assert.equal(eventForClick(element()), null);
    assert.equal(eventForClick(null), null);
});

test('sends a beacon for CTA and product clicks', () => {
    const page = fakePage();
    assert.equal(page.start(), true);

    page.fire('click', element({ track: 'cta', trackTarget: 'hero-start' }));
    page.fire('click', element({ track: 'product', trackTarget: 'scribe-mes' }));
    page.fire('click', element());

    assert.deepEqual(page.beacons, [
        { url: '/e', body: { token: 'test-token', name: 'cta_click', target: 'hero-start', path: '/' } },
        { url: '/e', body: { token: 'test-token', name: 'product_click', target: 'scribe-mes', path: '/' } },
    ]);
});

test('sends form_start once per page view, on the first focus in the form', () => {
    const page = fakePage();
    page.start();

    const form = element({ trackForm: 'contact' });
    page.fire('focusin', element({}, form));
    page.fire('focusin', element({}, form));
    page.fire('focusin', element());

    assert.deepEqual(page.beacons, [{ url: '/e', body: { token: 'test-token', name: 'form_start', target: 'contact', path: '/' } }]);
});

test('never tracks a browser driven by automation, or without sendBeacon or a token', () => {
    for (const [pageOptions, startOptions] of [[{ webdriver: true }, {}], [{ sendBeacon: false }, {}], [{}, { token: '' }]]) {
        const page = fakePage(pageOptions);

        assert.equal(page.start(startOptions), false);
        page.fire('click', element({ track: 'cta', trackTarget: 'hero-start' }));
        assert.equal(page.beacons.length, 0);
    }
});

test('stores nothing in the browser', () => {
    const page = fakePage();
    page.start();
    page.fire('click', element({ track: 'cta', trackTarget: 'hero-start' }));

    assert.equal(page.localStorageUsed, false);
});
