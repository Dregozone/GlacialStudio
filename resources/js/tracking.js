/**
 * Anonymous, cookieless event counting: CTA clicks, product click-outs and the first
 * focus in a form. Nothing is stored in the browser; each event is one sendBeacon.
 *
 * Mark elements with data-track="cta" or data-track="product" plus data-track-target,
 * and forms with data-track-form="<name>".
 */
export const TRACKED_KINDS = {
    cta: 'cta_click',
    product: 'product_click',
};

/**
 * The event for a click, or null when the click wasn't on a tracked element.
 *
 * @param {EventTarget|null} target
 * @returns {{name: string, target: string}|null}
 */
export function eventForClick(target) {
    const element = target && typeof target.closest === 'function' ? target.closest('[data-track]') : null;
    const name = element ? TRACKED_KINDS[element.dataset.track] : undefined;

    return name ? { name, target: element.dataset.trackTarget ?? '' } : null;
}

/**
 * Start listening for tracked clicks and form starts.
 *
 * @param {{window: Window, document: Document, navigator: Navigator, endpoint: string, token: string}} options
 * @returns {boolean} whether tracking started
 */
export function startTracking({ window, document, navigator, endpoint, token }) {
    if (!endpoint || !token || navigator.webdriver === true || typeof navigator.sendBeacon !== 'function') {
        return false;
    }

    const send = (name, target) => {
        navigator.sendBeacon(endpoint, new URLSearchParams({
            token,
            name,
            target: target ?? '',
            path: window.location.pathname,
        }));
    };

    document.addEventListener('click', (event) => {
        const tracked = eventForClick(event.target);

        if (tracked) {
            send(tracked.name, tracked.target);
        }
    }, { capture: true });

    const startedForms = new Set();

    document.addEventListener('focusin', (event) => {
        const form = event.target && typeof event.target.closest === 'function'
            ? event.target.closest('[data-track-form]')
            : null;

        if (!form || startedForms.has(form.dataset.trackForm)) {
            return;
        }

        startedForms.add(form.dataset.trackForm);
        send('form_start', form.dataset.trackForm);
    });

    return true;
}
