import './bootstrap';
import { startTracking } from './tracking';

const scrollToHashTarget = () => {
    if (!window.location.hash) {
        return;
    }

    const targetId = decodeURIComponent(window.location.hash.slice(1));
    const target = document.getElementById(targetId);

    if (!target) {
        return;
    }

    requestAnimationFrame(() => {
        target.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'start',
        });
    });
};

window.addEventListener('load', scrollToHashTarget);
window.addEventListener('hashchange', scrollToHashTarget);
document.addEventListener('livewire:navigated', scrollToHashTarget);

const eventBeacon = document.querySelector('meta[name="gs-event-beacon"]');

if (eventBeacon) {
    startTracking({
        window,
        document,
        navigator,
        endpoint: eventBeacon.getAttribute('content'),
        token: eventBeacon.dataset.token,
    });
}
