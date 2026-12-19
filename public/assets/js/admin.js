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

(() => {
    const form = document.querySelector('[data-custom-attrs-form]');
    if (!form) return;

    const rowsEl = form.querySelector('[data-custom-attrs-rows]');
    const addExistingBtn = form.querySelector('[data-add-existing-attr]');
    const addNewBtn = form.querySelector('[data-add-new-attr]');
    const dirtyEl = form.querySelector('[data-attrs-dirty]');
    const errorEl = form.querySelector('[data-attrs-error]');
    let available = [];
    let defaultNames = [];
    try {
        available = JSON.parse(form.dataset.availableAttrs || '[]');
        defaultNames = JSON.parse(form.dataset.defaultNames || '[]');
    } catch {
        available = [];
        defaultNames = [];
    }
    const availableMap = new Map(available.map(item => [String(item.id), item]));
    let seq = Date.now();

    function markDirty() {
        if (dirtyEl) dirtyEl.hidden = false;
        if (errorEl) errorEl.hidden = true;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function buildValueControl(attr, rowKey) {
        if (!attr) {
            return `<input class="form-control" type="text" name="custom_attr_val[${escapeHtml(rowKey)}]" placeholder="Chọn thuộc tính trước" disabled>`;
        }
        if (attr.value_type === 'choice') {
            const opts = Object.entries(attr.options || {})
                .map(([id, label]) => `<option value="${escapeHtml(id)}">${escapeHtml(label)}</option>`)
                .join('');
            return `<select class="form-select" name="custom_attr_val[${escapeHtml(rowKey)}]" required><option value="">Chọn giá trị</option>${opts}</select>`;
        }
        if (attr.value_type === 'multi_choice') {
            const opts = Object.entries(attr.options || {})
                .map(([id, label]) => `<option value="${escapeHtml(id)}">${escapeHtml(label)}</option>`)
                .join('');
            return `<select class="form-select" name="custom_attr_val[${escapeHtml(rowKey)}][]" multiple size="4" required>${opts}</select>`;
        }
        if (attr.value_type === 'number') {
            const placeholder = attr.unit ? `Nhập số (${attr.unit})` : 'Nhập số';
            return `<input class="form-control" type="number" step="any" name="custom_attr_val[${escapeHtml(rowKey)}]" maxlength="13" placeholder="${escapeHtml(placeholder)}" required>`;
        }
        return `<input class="form-control" type="text" name="custom_attr_val[${escapeHtml(rowKey)}]" maxlength="500" placeholder="Nhập giá trị" required>`;
    }

    function createExistingRow() {
        const rowKey = 'ex_' + (++seq);
        const optionsHtml = available
            .map(a => `<option value="${escapeHtml(a.id)}">${escapeHtml(a.name + (a.unit ? ' (' + a.unit + ')' : ''))}</option>`)
            .join('');
        const row = document.createElement('div');
        row.className = 'custom-attr-row';
        row.dataset.customRow = 'existing';
        row.dataset.rowKey = rowKey;
        row.innerHTML = `
            <input type="hidden" name="custom_attr_row[]" value="${escapeHtml(rowKey)}">
            <label class="admin-field">
                <span>Thuộc tính có sẵn</span>
                <select class="form-select" name="custom_attr_id[]" data-existing-attr-select required>
                    <option value="">Chọn thuộc tính</option>
                    ${optionsHtml}
                </select>
            </label>
            <label class="admin-field" data-existing-value-wrap>
                <span>Giá trị</span>
                ${buildValueControl(null, rowKey)}
            </label>
            <div class="custom-attr-remove-wrap">
                <button type="button" class="btn btn-outline-danger" data-remove-custom-row>Xóa</button>
            </div>
        `;
        rowsEl.appendChild(row);
        markDirty();
    }

    function createNewRow() {
        const row = document.createElement('div');
        row.className = 'custom-attr-row';
        row.dataset.customRow = 'new';
        row.innerHTML = `
            <label class="admin-field">
                <span>Tên thuộc tính mới</span>
                <input class="form-control" type="text" name="new_attr_name[]" maxlength="120" placeholder="Ví dụ: Kích thước" required>
            </label>
            <label class="admin-field">
                <span>Giá trị</span>
                <input class="form-control" type="text" name="new_attr_value[]" maxlength="500" placeholder="Ví dụ: 2,7 cm × 110 cm" required>
            </label>
            <div class="custom-attr-remove-wrap">
                <button type="button" class="btn btn-outline-danger" data-remove-custom-row>Xóa</button>
            </div>
        `;
        rowsEl.appendChild(row);
        markDirty();
    }

    addExistingBtn?.addEventListener('click', createExistingRow);
    addNewBtn?.addEventListener('click', createNewRow);

    rowsEl?.addEventListener('click', event => {
        const removeBtn = event.target.closest('[data-remove-custom-row]');
        if (!removeBtn) return;
        removeBtn.closest('.custom-attr-row')?.remove();
        markDirty();
    });

    rowsEl?.addEventListener('change', event => {
        const select = event.target.closest('[data-existing-attr-select]');
        if (!select) return;
        const row = select.closest('.custom-attr-row');
        const valueWrap = row?.querySelector('[data-existing-value-wrap]');
        if (!row || !valueWrap) return;
        const attr = availableMap.get(select.value) || null;
        valueWrap.innerHTML = `<span>Giá trị</span>${buildValueControl(attr, row.dataset.rowKey || '')}`;
        markDirty();
    });

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    form.addEventListener('submit', event => {
        const seen = new Set(defaultNames);
        let duplicate = '';

        form.querySelectorAll('[data-existing-attr-select]').forEach(sel => {
            const attr = availableMap.get(sel.value);
            if (!attr) return;
            const norm = attr.name.trim().toLowerCase();
            if (seen.has(norm)) duplicate = attr.name;
            seen.add(norm);
        });

        form.querySelectorAll('input[name="new_attr_name[]"]').forEach(input => {
            const raw = input.value.trim();
            if (!raw) return;
            const norm = raw.toLowerCase();
            if (seen.has(norm)) duplicate = raw;
            seen.add(norm);
        });

        if (duplicate) {
            event.preventDefault();
            if (errorEl) {
                errorEl.textContent = `Không được trùng tên thuộc tính “${duplicate}”.`;
                errorEl.hidden = false;
            }
        }
    });
})();

(() => {
    const picker = document.querySelector('[data-color-picker]');
    const hexInput = document.querySelector('[data-color-hex]');
    if (!picker || !hexInput) return;

    picker.addEventListener('input', () => {
        hexInput.value = picker.value.toUpperCase();
    });
    hexInput.addEventListener('input', () => {
        const val = hexInput.value.trim();
        if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
            picker.value = val;
        }
    });
})();
