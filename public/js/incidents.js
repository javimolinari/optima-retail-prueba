'use strict';

// Incident list: instant filter over the rows the server already returned.
(() => {
    // --- State -------------------------------------------------------------
    const state = { status: '' }; // '' means "all"

    const quickFilter = document.getElementById('quick-filter');
    const emptyMessage = document.getElementById('quick-filter-empty');

    if (!quickFilter || !emptyMessage) {
        return;
    }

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

        quickFilter.querySelectorAll('[data-quick-status]').forEach((chip) => {
            const active = chip.dataset.quickStatus === state.status;
            chip.classList.toggle('active', active);
            chip.setAttribute('aria-pressed', String(active));
        });

        document.querySelector('.incident-table').classList.toggle('d-none', visibleRows === 0);
        emptyMessage.classList.toggle('d-none', visibleRows > 0);
    }

    // --- Event handlers ----------------------------------------------------
    function onQuickFilterClick(event) {
        const chip = event.target.closest('[data-quick-status]');

        if (chip) {
            state.status = chip.dataset.quickStatus;
            render();
        }
    }

    quickFilter.addEventListener('click', onQuickFilterClick);
    emptyMessage.addEventListener('click', onQuickFilterClick);
})();

// Incident detail: choose a status in the modal, then confirm it.
(() => {
    const modalElement = document.getElementById('status-modal');

    if (!modalElement) {
        return;
    }

    const form = modalElement.querySelector('form');
    const error = document.getElementById('new-status-error');
    const chosen = () => form.querySelector('[name="status"]:checked');

    function showStep(confirming) {
        document.getElementById('status-step-choose').classList.toggle('d-none', confirming);
        document.getElementById('status-step-confirm').classList.toggle('d-none', !confirming);
    }

    function focusOptions() {
        (chosen() ?? form.querySelector('[name="status"]')).focus();
    }

    // "Guardar" only asks for confirmation; "Confirmar" submits the form.
    document.getElementById('status-save').addEventListener('click', () => {
        const option = chosen();
        error.classList.toggle('d-none', option !== null);

        if (option === null) {
            focusOptions();
            return;
        }

        document.getElementById('status-modal-target').textContent = option.dataset.label;
        showStep(true);
        document.getElementById('status-confirm').focus();
    });

    document.getElementById('status-back').addEventListener('click', () => {
        showStep(false);
        focusOptions();
    });

    form.addEventListener('change', () => error.classList.add('d-none'));

    // Start clean every time it opens, whatever was left half done before.
    modalElement.addEventListener('show.bs.modal', () => {
        form.reset();
        error.classList.add('d-none');
        showStep(false);
    });

    modalElement.addEventListener('shown.bs.modal', focusOptions);
})();
