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

// Incident detail: confirm a status change before submitting it.
(() => {
    const select = document.getElementById('new-status');
    const modalElement = document.getElementById('status-modal');

    if (!select || !modalElement) {
        return;
    }

    const modal = new bootstrap.Modal(modalElement);

    // Choosing a status only asks for confirmation; the modal submits the form.
    select.addEventListener('change', () => {
        if (select.value === '') {
            return;
        }

        document.getElementById('status-modal-target').textContent = select.selectedOptions[0].dataset.label;
        modal.show();
    });

    modalElement.addEventListener('shown.bs.modal', () => {
        document.getElementById('status-modal-confirm').focus();
    });

    // Cancelled by button, Escape or a click outside: back to the current status.
    modalElement.addEventListener('hidden.bs.modal', () => {
        select.value = '';
        select.focus();
    });
})();
