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

(() => {
    const panel = document.querySelector('[data-admin-images-panel]');
    const form = document.querySelector('[data-admin-upload-form]');
    if (!panel || !form) return;

    const fileInput = form.querySelector('[data-admin-upload-files]');
    const previewsEl = form.querySelector('[data-admin-upload-previews]');
    const statusEl = form.querySelector('[data-admin-upload-status]');
    const submitBtn = form.querySelector('[data-admin-upload-submit]');
    const tableBody = panel.querySelector('[data-admin-images-table] tbody');
    const urlInput = form.querySelector('input[name="image_url"]');
    const sortInput = form.querySelector('input[name="sort_order"]');
    const productId = panel.dataset.productId || '';
    const csrf = panel.dataset.csrf || '';
    const MAX_BYTES = 4 * 1024 * 1024;
    const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    let queuedFiles = [];

    function showStatus(kind, message) {
        if (!statusEl) return;
        statusEl.className = 'alert mb-3 alert-' + (kind === 'error' ? 'danger' : kind === 'info' ? 'info' : 'success');
        statusEl.textContent = message;
        statusEl.hidden = false;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function renderPreviews() {
        if (!previewsEl) return;
        if (!queuedFiles.length) {
            previewsEl.innerHTML = '';
            previewsEl.hidden = true;
            return;
        }
        previewsEl.hidden = false;
        previewsEl.innerHTML = '';
        queuedFiles.forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'admin-preview-card';
            const img = document.createElement('img');
            img.alt = file.name;
            const reader = new FileReader();
            reader.onload = e => { img.src = String(e.target?.result || ''); };
            reader.readAsDataURL(file);

            const meta = document.createElement('div');
            meta.className = 'admin-preview-meta';
            const kb = Math.max(1, Math.round(file.size / 1024));
            meta.innerHTML = `<span title="${escapeHtml(file.name)}">${escapeHtml(file.name)}</span><small>${kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB'}</small>`;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'admin-preview-remove';
            removeBtn.setAttribute('aria-label', 'Bỏ ảnh ' + file.name);
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', () => {
                queuedFiles.splice(index, 1);
                renderPreviews();
            });

            card.append(img, meta, removeBtn);
            previewsEl.appendChild(card);
        });
    }

    function appendImageRow(image) {
        if (!tableBody) return;
        tableBody.querySelector('[data-admin-images-empty]')?.remove();
        const tr = document.createElement('tr');
        tr.dataset.imageRow = String(image.id);
        tr.innerHTML = `
            <td><img class="admin-thumb" src="${escapeHtml(image.thumb_url)}" alt="${escapeHtml(image.alt_text)}"></td>
            <td>${escapeHtml(image.variant_label)}</td>
            <td>
                <form method="post" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="csrf" value="${escapeHtml(csrf)}">
                    <input type="hidden" name="action" value="image-order">
                    <input type="hidden" name="id" value="${escapeHtml(productId)}">
                    <input type="hidden" name="image_id" value="${escapeHtml(image.id)}">
                    <input class="form-control admin-sort-input" type="number" name="sort_order" min="0" max="65535" value="${escapeHtml(image.sort_order)}" aria-label="Thứ tự">
                    <button class="btn btn-outline-primary btn-sm" type="submit">Lưu</button>
                </form>
            </td>
            <td>
                <form method="post" data-confirm="Xóa ảnh này khỏi sản phẩm?">
                    <input type="hidden" name="csrf" value="${escapeHtml(csrf)}">
                    <input type="hidden" name="action" value="remove-image">
                    <input type="hidden" name="id" value="${escapeHtml(productId)}">
                    <input type="hidden" name="image_id" value="${escapeHtml(image.id)}">
                    <button class="btn btn-outline-danger btn-sm">Xóa ảnh</button>
                </form>
            </td>
        `;
        tableBody.appendChild(tr);
    }

    fileInput?.addEventListener('change', () => {
        const picked = Array.from(fileInput.files || []);
        const rejected = [];
        picked.forEach(file => {
            if (!ALLOWED_TYPES.includes(file.type)) {
                rejected.push(`${file.name} (chỉ hỗ trợ JPEG, PNG, WebP)`);
                return;
            }
            if (file.size < 1 || file.size > MAX_BYTES) {
                rejected.push(`${file.name} (vượt quá 4 MB)`);
                return;
            }
            queuedFiles.push(file);
        });
        fileInput.value = '';
        renderPreviews();
        if (rejected.length) {
            showStatus('error', 'Một số tệp không hợp lệ đã bị bỏ qua: ' + rejected.join('; '));
        } else if (statusEl) {
            statusEl.hidden = true;
        }
    });

    form.addEventListener('submit', async event => {
        const manualUrl = urlInput ? urlInput.value.trim() : '';
        if (!queuedFiles.length && manualUrl === '') {
            event.preventDefault();
            showStatus('error', 'Chọn ít nhất một ảnh từ máy hoặc nhập URL ảnh.');
            return;
        }

        event.preventDefault();
        submitBtn.disabled = true;
        const baseSort = Number(sortInput?.value || 0);
        const total = queuedFiles.length || 1;
        let successCount = 0;
        const errors = [];

        if (queuedFiles.length) {
            const remaining = [];
            for (let i = 0; i < queuedFiles.length; i++) {
                const file = queuedFiles[i];
                showStatus('info', `Đang tải ảnh ${i + 1}/${total}: ${file.name}...`);
                const body = new FormData(form);
                body.set('image', file);
                body.delete('image_url');
                body.set('sort_order', String(baseSort + i));
                try {
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body,
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        throw new Error(data.error || 'Tải ảnh thất bại.');
                    }
                    appendImageRow(data.image);
                    successCount++;
                } catch (err) {
                    remaining.push(file);
                    errors.push(`${file.name}: ${err instanceof Error ? err.message : 'Lỗi không xác định'}`);
                }
            }
            queuedFiles = remaining;
            renderPreviews();
        } else {
            showStatus('info', 'Đang lưu URL ảnh...');
            const body = new FormData(form);
            body.delete('image');
            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body,
                });
                const data = await response.json();
                if (!response.ok || !data.ok) {
                    throw new Error(data.error || 'Không thể lưu URL ảnh.');
                }
                appendImageRow(data.image);
                successCount = 1;
                if (urlInput) urlInput.value = '';
            } catch (err) {
                errors.push(err instanceof Error ? err.message : 'Lỗi không xác định');
            }
        }

        if (sortInput && successCount > 0) {
            sortInput.value = String(baseSort + successCount);
        }
        submitBtn.disabled = false;

        if (errors.length && successCount > 0) {
            showStatus('error', `Đã tải ${successCount}/${total} ảnh. Lỗi: ${errors.join(' | ')}`);
        } else if (errors.length) {
            showStatus('error', errors.join(' | '));
        } else {
            showStatus('success', `Đã tải thành công ${successCount} ảnh.`);
        }
    });
})();
