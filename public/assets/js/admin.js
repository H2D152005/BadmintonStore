'use strict';

const dialog = document.querySelector('[data-confirm-dialog]');
let pendingForm;
let pendingButton;
let confirmedForm;

document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.dataset.confirm || form === confirmedForm) return;
    event.preventDefault();
    pendingForm = form;
    pendingButton = event.submitter;
    dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
    dialog.showModal();
});
dialog.querySelector('[data-confirm-no]').addEventListener('click', () => dialog.close());
dialog.querySelector('[data-confirm-yes]').addEventListener('click', () => {
    dialog.close();
    confirmedForm = pendingForm;
    pendingForm.requestSubmit(pendingButton || undefined);
    confirmedForm = null;
});

document.addEventListener('DOMContentLoaded', () => {
    const adminModalEl = document.querySelector('[data-admin-modal]');
    if (!adminModalEl || !window.bootstrap?.Modal) return;
    if (adminModalEl.dataset.autoOpen === 'true') {
        window.bootstrap.Modal.getOrCreateInstance(adminModalEl).show();
    }
    const closeUrl = adminModalEl.dataset.closeUrl;
    if (closeUrl) {
        adminModalEl.addEventListener('hidden.bs.modal', () => {
            if (window.location.search.includes('id=') || window.location.search.includes('create=')) {
                window.history.replaceState(null, '', closeUrl);
            }
        });
    }
});
