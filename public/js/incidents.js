'use strict';

(() => {
    // --- State -------------------------------------------------------------
    const state = { status: '' }; // '' means "all"

    const STATUSES_TO_CONFIRM = ['resolved', 'blocked'];

    // --- DOM updates -------------------------------------------------------
    function render() {
        const visibleByStatus = {};
        let visibleRows = 0;

        document.querySelectorAll('tr[data-status]').forEach((row) => {
            const visible = state.status === '' || row.dataset.status === state.status;
            row.classList.toggle('d-none', !visible);

            if (visible) {
                visibleRows += 1;
                visibleByStatus[row.dataset.status] = (visibleByStatus[row.dataset.status] ?? 0) + 1;
            }
        });

        document.querySelectorAll('[data-counter]').forEach((counter) => {
            counter.textContent = visibleByStatus[counter.dataset.counter] ?? 0;
        });

        document.querySelectorAll('[data-counter-total]').forEach((total) => {
            total.classList.toggle('d-none', state.status === '');
        });

        document.querySelectorAll('#quick-filter [data-quick-status]').forEach((chip) => {
            const active = chip.dataset.quickStatus === state.status;
            chip.classList.toggle('active', active);
            chip.setAttribute('aria-pressed', String(active));
        });

        document.querySelector('.incident-table')?.classList.toggle('d-none', visibleRows === 0);
        document.getElementById('quick-filter-empty')?.classList.toggle('d-none', visibleRows > 0);
    }

    // --- Event handlers ----------------------------------------------------
    function onQuickFilterClick(event) {
        const chip = event.target.closest('[data-quick-status]');

        if (chip) {
            state.status = chip.dataset.quickStatus;
            render();
        }
    }

    function onStatusFormSubmit(event) {
        const button = event.submitter;

        if (!button || !STATUSES_TO_CONFIRM.includes(button.value)) {
            return;
        }

        if (!window.confirm(`¿Seguro que quieres pasar esta incidencia a «${button.dataset.targetLabel}»?`)) {
            event.preventDefault();
        }
    }

    document.getElementById('quick-filter')?.addEventListener('click', onQuickFilterClick);
    document.getElementById('quick-filter-empty')?.addEventListener('click', onQuickFilterClick);
    document.getElementById('status-form')?.addEventListener('submit', onStatusFormSubmit);
})();
