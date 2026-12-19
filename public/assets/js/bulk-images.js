(() => {
    'use strict';

    const root = document.querySelector('[data-bulk-color-images]');
    if (!root) return;

    const endpoint = root.dataset.endpoint || location.href;
    const csrf = root.dataset.csrf || document.querySelector('input[name="csrf"]')?.value || '';
    const onlySlug = root.dataset.onlySlug || '';
    const productId = root.dataset.productId || '0';

    const excelInput = root.querySelector('[data-bi-excel-input]');
    const zipInput = root.querySelector('[data-bi-zip-input]');
    const dropZone = root.querySelector('[data-bi-drop]');
    const filesLabel = root.querySelector('[data-bi-files-label]');
    const dupModeEl = root.querySelector('[data-bi-dup-mode]');
    const templateBtn = root.querySelector('[data-bi-template]');
    const previewBtn = root.querySelector('[data-bi-preview]');
    const commitBtn = root.querySelector('[data-bi-commit]');
    const errorsBtn = root.querySelector('[data-bi-errors]');
    const statusEl = root.querySelector('[data-bi-status]');
    const statsEl = root.querySelector('[data-bi-stats]');
    const reviewWrap = root.querySelector('[data-bi-review]');
    const tbody = root.querySelector('[data-bi-review] tbody');
    const progressWrap = root.querySelector('[data-bi-progress]');
    const progressBar = root.querySelector('[data-bi-progress-bar]');
    const progressText = root.querySelector('[data-bi-progress-text]');

    const MAX_FILES = 200;
    const MAX_UNZIPPED_BYTES = 100 * 1024 * 1024;
    const MAX_SINGLE_BYTES = 4 * 1024 * 1024;
    const ALLOWED_EXT = new Set(['png', 'jpg', 'jpeg', 'webp']);
    const MIME_BY_EXT = { png: 'image/png', jpg: 'image/jpeg', jpeg: 'image/jpeg', webp: 'image/webp' };
    const FORBIDDEN_EXT = new Set(['php', 'phtml', 'js', 'mjs', 'html', 'htm', 'exe', 'bat', 'cmd', 'sh', 'zip', 'rar', '7z', 'tar', 'gz']);

    let excelFile = null;
    let zipFile = null;
    let zipFilesMap = new Map(); // lowercase basename -> { name, blob, url }
    let previewPlan = [];
    let busy = false;

    function say(msg, kind = 'info') {
        if (!statusEl) return;
        statusEl.className = 'alert mb-3 alert-' + (kind === 'error' ? 'danger' : kind === 'success' ? 'success' : 'info');
        statusEl.textContent = msg;
        statusEl.hidden = false;
    }

    function resetPreview() {
        previewPlan = [];
        if (reviewWrap) reviewWrap.hidden = true;
        if (commitBtn) commitBtn.disabled = true;
        if (errorsBtn) errorsBtn.hidden = true;
        if (statsEl) statsEl.hidden = true;
        if (progressWrap) progressWrap.hidden = true;
    }

    function updateFilesLabel() {
        if (!filesLabel) return;
        const parts = [];
        if (excelFile) parts.push('Excel: ' + excelFile.name);
        if (zipFile) parts.push('ZIP: ' + zipFile.name + ` (${zipFilesMap.size} ảnh)`);
        filesLabel.textContent = parts.length ? parts.join(' · ') : 'Kéo thả file AnhTheoMau.xlsx và/hoặc file .zip vào đây';
    }

    function normHeader(v) {
        return String(v ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').trim().toLowerCase().replace(/\s+/g, ' ');
    }

    async function extractZip(file) {
        if (!window.JSZip) throw new Error('Thiếu thư viện JSZip để giải nén.');
        if (file.size > 120 * 1024 * 1024) throw new Error('File ZIP vượt quá 120 MB.');

        const zip = await JSZip.loadAsync(await file.arrayBuffer());
        const map = new Map();
        let count = 0;
        let totalSize = 0;

        for (const [entryName, entry] of Object.entries(zip.files)) {
            if (entry.dir) continue;
            if (entryName.startsWith('__MACOSX/') || entryName.endsWith('.DS_Store')) continue;
            if (entryName.includes('..') || entryName.startsWith('/') || entryName.startsWith('\\')) {
                throw new Error('ZIP chứa đường dẫn không an toàn: ' + entryName);
            }
            const base = entryName.split('/').pop().split('\\').pop();
            const ext = (base.split('.').pop() || '').toLowerCase();
            if (FORBIDDEN_EXT.has(ext)) {
                throw new Error('ZIP chứa tệp không được phép: ' + base);
            }
            if (!ALLOWED_EXT.has(ext)) continue;

            count++;
            if (count > MAX_FILES) throw new Error(`ZIP vượt quá giới hạn ${MAX_FILES} ảnh.`);

            const u8 = await entry.async('uint8array');
            totalSize += u8.byteLength;
            if (totalSize > MAX_UNZIPPED_BYTES) throw new Error('Tổng dung lượng giải nén vượt quá 100 MB.');
            if (u8.byteLength < 1 || u8.byteLength > MAX_SINGLE_BYTES) {
                throw new Error(`Ảnh ${base} vượt quá 4 MB.`);
            }

            const blob = new Blob([u8], { type: MIME_BY_EXT[ext] || 'application/octet-stream' });
            map.set(base.toLowerCase(), { name: base, blob, url: URL.createObjectURL(blob) });
        }

        if (!map.size) throw new Error('Không tìm thấy ảnh hợp lệ (PNG, JPG, WebP) trong file ZIP.');
        return map;
    }

    async function readExcelRows(file) {
        if (!window.ExcelJS) throw new Error('Thiếu thư viện ExcelJS.');
        const book = new ExcelJS.Workbook();
        await book.xlsx.load(await file.arrayBuffer());
        const tab = book.getWorksheet('AnhTheoMau') || book.worksheets[0];
        if (!tab) throw new Error('File Excel không có sheet dữ liệu.');

        const h1 = normHeader(tab.getRow(1).getCell(1).text);
        const h2 = normHeader(tab.getRow(1).getCell(2).text);
        const h3 = normHeader(tab.getRow(1).getCell(3).text);
        if (h1 !== 'slug' || h2 !== 'mau sac' || !h3.includes('ten file')) {
            throw new Error('Sheet AnhTheoMau cần các cột: Slug | Màu sắc | Tên file ảnh | Thứ tự | Mô tả.');
        }

        const rows = [];
        tab.eachRow((row, i) => {
            if (i === 1) return;
            const cell = j => {
                const v = row.getCell(j).value;
                if (v === null || v === undefined) return '';
                if (typeof v === 'object' && v.hyperlink && v.text === v.hyperlink) return String(v.text).trim();
                return String(v).trim();
            };
            const slug = cell(1);
            const color_name = cell(2);
            const filename = cell(3);
            const sort_order = Number(cell(4) || 0) || 0;
            const alt_text = cell(5);
            if (!slug && !color_name && !filename) return;
            const is_url = /^https:\/\/\S+$/i.test(filename);
            const fileObj = !is_url && filename ? zipFilesMap.get(filename.toLowerCase()) || null : null;
            rows.push({
                slug,
                color_name,
                filename,
                sort_order,
                alt_text,
                is_url,
                has_file: Boolean(fileObj),
                preview_url: is_url ? filename : (fileObj ? fileObj.url : ''),
                fileObj,
            });
        });
        return rows;
    }

    function buildRowsFromZipOnly() {
        const rows = [];
        let order = 1;
        for (const [, fileObj] of zipFilesMap) {
            const stem = fileObj.name.replace(/\.[^.]+$/, '');
            const sep = stem.lastIndexOf('_');
            if (sep <= 0 || sep === stem.length - 1) {
                rows.push({
                    slug: '',
                    color_name: '',
                    filename: fileObj.name,
                    sort_order: order++,
                    alt_text: '',
                    is_url: false,
                    has_file: true,
                    preview_url: fileObj.url,
                    fileObj,
                });
                continue;
            }
            const slug = stem.slice(0, sep);
            const color_name = stem.slice(sep + 1);
            rows.push({
                slug,
                color_name,
                filename: fileObj.name,
                sort_order: order++,
                alt_text: '',
                is_url: false,
                has_file: true,
                preview_url: fileObj.url,
                fileObj,
            });
        }
        return rows;
    }

    async function handleFileSelect(files) {
        for (const f of files) {
            const lower = f.name.toLowerCase();
            if (lower.endsWith('.xlsx')) {
                excelFile = f;
            } else if (lower.endsWith('.zip')) {
                say('Đang giải nén và kiểm tra an toàn file ZIP...', 'info');
                for (const [, item] of zipFilesMap) URL.revokeObjectURL(item.url);
                zipFilesMap = await extractZip(f);
                zipFile = f;
            }
        }
        resetPreview();
        updateFilesLabel();
        if (excelFile || zipFile) {
            say('Đã nạp tệp. Bấm "Xem trước" để kiểm tra đối chiếu trước khi tải lên.', 'info');
        }
    }

    root.querySelector('[data-bi-choose-excel]')?.addEventListener('click', () => excelInput?.click());
    root.querySelector('[data-bi-choose-zip]')?.addEventListener('click', () => zipInput?.click());
    excelInput?.addEventListener('change', async e => {
        try { await handleFileSelect(Array.from(e.target.files || [])); } catch (err) { say(err.message, 'error'); }
        e.target.value = '';
    });
    zipInput?.addEventListener('change', async e => {
        try { await handleFileSelect(Array.from(e.target.files || [])); } catch (err) { say(err.message, 'error'); }
        e.target.value = '';
    });
    dropZone?.addEventListener('dragover', e => e.preventDefault());
    dropZone?.addEventListener('drop', async e => {
        e.preventDefault();
        try { await handleFileSelect(Array.from(e.dataTransfer?.files || [])); } catch (err) { say(err.message, 'error'); }
    });

    templateBtn?.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        try {
            say('Đang tạo file Excel mẫu theo màu sắc thực tế...', 'info');
            const body = new FormData();
            body.set('csrf', csrf);
            body.set('task', 'color-image-template');
            body.set('product_id', productId);
            const res = await fetch(endpoint, { method: 'POST', body });
            const data = await res.json();
            if (!res.ok || data.error) throw new Error(data.error || 'Không thể tạo file mẫu.');

            const book = new ExcelJS.Workbook();
            const tab = book.addWorksheet('AnhTheoMau');
            tab.columns = [
                { header: 'Slug', width: 20 },
                { header: 'Màu sắc', width: 18 },
                { header: 'Tên file ảnh', width: 32 },
                { header: 'Thứ tự', width: 10 },
                { header: 'Mô tả', width: 38 },
            ];
            tab.addRows(data.rows || []);
            tab.getRow(1).eachCell(c => {
                c.font = { bold: true, color: { argb: 'FFFFFFFF' } };
                c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF146352' } };
            });
            const url = URL.createObjectURL(new Blob([await book.xlsx.writeBuffer()]));
            const a = document.createElement('a');
            a.href = url;
            a.download = onlySlug ? `AnhTheoMau-${onlySlug}.xlsx` : 'AnhTheoMau.xlsx';
            a.click();
            setTimeout(() => URL.revokeObjectURL(url), 30000);
            say('Đã tải file Excel mẫu AnhTheoMau.', 'success');
        } catch (err) {
            say(err.message, 'error');
        } finally {
            busy = false;
        }
    });

    previewBtn?.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        resetPreview();
        try {
            if (!excelFile && !zipFile) throw new Error('Vui lòng chọn file Excel AnhTheoMau.xlsx hoặc file ZIP chứa ảnh.');
            const rawRows = excelFile ? await readExcelRows(excelFile) : buildRowsFromZipOnly();
            if (!rawRows.length) throw new Error('Không có dòng dữ liệu nào để xem trước.');

            say('Đang đối chiếu sản phẩm và màu sắc...', 'info');
            const body = new FormData();
            body.set('csrf', csrf);
            body.set('task', 'color-image-preview');
            body.set('only_slug', onlySlug);
            body.set('payload', JSON.stringify(rawRows.map(r => ({
                slug: r.slug,
                color_name: r.color_name,
                filename: r.filename,
                sort_order: r.sort_order,
                alt_text: r.alt_text,
                is_url: r.is_url,
                has_file: r.has_file,
            }))));

            const res = await fetch(endpoint, { method: 'POST', body });
            const data = await res.json();
            if (!res.ok || data.error) throw new Error(data.error || 'Không thể xem trước.');

            previewPlan = data.plan.map((item, i) => ({
                ...item,
                is_url: rawRows[i]?.is_url || false,
                preview_url: rawRows[i]?.preview_url || '',
                fileObj: rawRows[i]?.fileObj || null,
            }));

            tbody.replaceChildren();
            for (const item of previewPlan) {
                const tr = tbody.insertRow();
                if (item.error) tr.className = 'bad';
                const imgCell = tr.insertCell();
                if (item.preview_url) {
                    const img = document.createElement('img');
                    img.src = item.preview_url;
                    img.alt = item.filename;
                    img.className = 'admin-thumb';
                    img.style.maxWidth = '48px';
                    img.style.maxHeight = '48px';
                    imgCell.appendChild(img);
                } else {
                    imgCell.textContent = '—';
                }
                tr.insertCell().textContent = item.product_name;
                tr.insertCell().textContent = item.slug || '—';
                tr.insertCell().textContent = item.color_name || '—';
                tr.insertCell().textContent = item.filename || '—';
                tr.insertCell().textContent = String(item.sku_count || 0);
                tr.insertCell().textContent = item.status;
            }

            const c = data.counts || { valid: 0, duplicate: 0, missing: 0, error: 0 };
            if (statsEl) {
                statsEl.textContent = `Hợp lệ: ${c.valid} · Trùng màu: ${c.duplicate} · Thiếu ảnh: ${c.missing} · Lỗi: ${c.error}`;
                statsEl.hidden = false;
            }
            if (reviewWrap) reviewWrap.hidden = false;
            if (errorsBtn) errorsBtn.hidden = (c.missing + c.error) === 0;

            const uploadable = previewPlan.filter(r => !r.error);
            if (commitBtn) commitBtn.disabled = uploadable.length === 0;
            say(uploadable.length ? 'Đã xem trước. Bấm "Xác nhận nhập ảnh" để tải lên.' : 'Không có ảnh hợp lệ để tải lên.', uploadable.length ? 'info' : 'error');
        } catch (err) {
            say(err.message, 'error');
        } finally {
            busy = false;
        }
    });

    errorsBtn?.addEventListener('click', async () => {
        const badRows = previewPlan.filter(r => r.error);
        if (!badRows.length || !window.ExcelJS) return;
        const book = new ExcelJS.Workbook();
        const tab = book.addWorksheet('LoiAnhTheoMau');
        tab.columns = [
            { header: 'Slug', width: 20 },
            { header: 'Màu sắc', width: 18 },
            { header: 'Tên file', width: 30 },
            { header: 'Lỗi', width: 45 },
        ];
        tab.addRows(badRows.map(r => [r.slug, r.color_name, r.filename, r.error]));
        const url = URL.createObjectURL(new Blob([await book.xlsx.writeBuffer()]));
        const a = document.createElement('a');
        a.href = url;
        a.download = 'Loi-nhap-anh.xlsx';
        a.click();
        setTimeout(() => URL.revokeObjectURL(url), 30000);
    });

    commitBtn?.addEventListener('click', async () => {
        if (busy) return;
        const queue = previewPlan.filter(r => !r.error);
        if (!queue.length) return;

        busy = true;
        commitBtn.disabled = true;
        const dupMode = dupModeEl ? dupModeEl.value : 'skip';
        if (progressWrap) progressWrap.hidden = false;

        let done = 0;
        let okCount = 0;
        let skipCount = 0;
        const failList = [];

        for (const item of queue) {
            if (progressText) progressText.textContent = `Đang tải ${done + 1}/${queue.length}: ${item.filename}`;
            if (progressBar) progressBar.style.width = Math.round((done / queue.length) * 100) + '%';

            const body = new FormData();
            body.set('csrf', csrf);
            body.set('task', 'color-image-commit');
            body.set('product_id', String(item.product_id));
            body.set('color_name', item.color_name);
            body.set('sort_order', String(item.sort_order));
            body.set('alt_text', item.alt_text || '');
            body.set('duplicate_mode', dupMode);
            if (item.is_url) {
                body.set('image_url', item.filename);
            } else if (item.fileObj) {
                body.set('image', item.fileObj.blob, item.fileObj.name);
            }

            try {
                const res = await fetch(endpoint, { method: 'POST', body });
                const data = await res.json();
                if (!res.ok || data.error) throw new Error(data.error || 'Lỗi tải ảnh.');
                if (data.status === 'skipped') skipCount++;
                else okCount++;
            } catch (err) {
                failList.push(`${item.filename}: ${err.message}`);
            }
            done++;
        }

        if (progressBar) progressBar.style.width = '100%';
        if (progressText) progressText.textContent = `Hoàn tất ${done}/${queue.length}`;

        if (failList.length) {
            say(`Đã nhập ${okCount} ảnh, bỏ qua ${skipCount} ảnh trùng. Lỗi ${failList.length}: ${failList.slice(0, 3).join(' | ')}`, 'error');
        } else {
            say(`Hoàn tất! Đã nhập ${okCount} ảnh theo màu` + (skipCount ? `, bỏ qua ${skipCount} ảnh đã có.` : '.'), 'success');
            setTimeout(() => location.reload(), 1200);
        }
        busy = false;
    });
})();

