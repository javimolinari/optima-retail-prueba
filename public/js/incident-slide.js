'use strict';

// Slides the incident in from the side of the arrow that was pressed.
(() => {
    const KEY = 'incident-slide';
    const direction = sessionStorage.getItem(KEY);

    if (direction) {
        sessionStorage.removeItem(KEY);
        document.documentElement.dataset.slide = direction;
    }

    document.addEventListener('click', (event) => {
        const arrow = event.target.closest('[data-slide-to]');

        // With a modifier key the link opens elsewhere and this page stays.
        if (arrow && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            sessionStorage.setItem(KEY, arrow.dataset.slideTo);
        }
    });
})();
