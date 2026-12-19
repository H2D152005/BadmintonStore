'use strict';

function quantityWithinLimit(value, max) {
    return Math.max(1, Math.min(max, Math.trunc(Number(value)) || 1));
}

const megaButton = document.querySelector('[data-mega-toggle]');
const megaMenu = document.getElementById('mega-menu');
function setMega(open) {
    megaButton.setAttribute('aria-expanded', String(open));
    megaMenu.hidden = !open;
}
megaButton.addEventListener('click', () => setMega(megaMenu.hidden));
document.addEventListener('click', event => {
    if (!megaMenu.contains(event.target) && !megaButton.contains(event.target)) {
        setMega(false);
    }
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !megaMenu.hidden) {
        setMega(false);
        megaButton.focus();
    }
});

const homeFilters = document.querySelectorAll('[data-home-filter]');
const homeCards = document.querySelectorAll('[data-home-item]');
homeFilters.forEach(button => {
    button.addEventListener('click', () => {
        homeFilters.forEach(option => {
            option.setAttribute('aria-pressed', String(option === button));
        });
        const grid = document.querySelector('[data-home-grid]');
        const render = () => homeCards.forEach(card => {
            card.hidden = Boolean(button.dataset.homeFilter && card.dataset.homeItem !== button.dataset.homeFilter);
        });
        if (!window.GlassMotion) return render();
        GlassMotion.swap(grid, () => {
            render();
            GlassMotion.mount(grid, {enter:true});
        }, {enter:true});
    });
});

const filterForm = document.querySelector('[data-filter-form]');
if (filterForm) {
    filterForm.addEventListener('change', event => {
        if (event.target.type === 'checkbox' && matchMedia('(min-width: 992px)').matches) filterForm.requestSubmit();
    });
    document.getElementById('catalog-filters').addEventListener('hidden.bs.offcanvas', () => filterForm.reset());
}
document.querySelector('[data-auto-sort] select')?.addEventListener('change', event => {
    event.target.form.requestSubmit();
});

document.addEventListener('click', event => {
    const step = event.target.closest('[data-step]');
    if (step) {
        const input = step.closest('[data-stepper]').querySelector('input');
        input.value = quantityWithinLimit(Number(input.value) + Number(step.dataset.step), Number(input.max));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
});

document.querySelectorAll('[data-gallery-view]').forEach(button => {
    button.addEventListener('click', () => {
        document.querySelectorAll('[data-gallery-view]').forEach(option => {
            option.setAttribute('aria-pressed', String(button === option));
        });
        document.querySelector('.detail-image').classList.toggle('detail-image-close', button.dataset.galleryView === 'close');
    });
});

function activateGalleryButton(button) {
    if (!button) return;
    document.querySelectorAll('[data-gallery-image]').forEach(option =>
        option.setAttribute('aria-pressed', String(option === button))
    );
    document.querySelectorAll('[data-gallery-main]').forEach(image => {
        const isModal = Boolean(image.closest('.modal'));
        image.src = (isModal && button.dataset.galleryModal) ? button.dataset.galleryModal : button.dataset.galleryImage;
        image.alt = button.dataset.galleryAlt || '';
    });
    button.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
}

document.querySelectorAll('[data-gallery-image]').forEach(button => {
    button.addEventListener('click', () => activateGalleryButton(button));
});

document.querySelectorAll('[data-gallery-scroll]').forEach(button => {
    button.addEventListener('click', () => {
        const track = document.querySelector('[data-gallery-thumbs]');
        if (!track) return;
        track.scrollBy({ left: Number(button.dataset.galleryScroll || 1) * 210, behavior: 'smooth' });
    });
});

document.querySelector('[data-gallery-overview]')?.addEventListener('click', () => {
    const thumbs = Array.from(document.querySelectorAll('[data-gallery-image]'));
    const overview = thumbs.find(btn => btn.dataset.variantId === '0' && !(btn.dataset.colorName || '').trim()) || thumbs[0];
    activateGalleryButton(overview);
});

const purchaseForm = document.querySelector('[data-purchase]');
function pickGalleryForVariant(variantId, colorName) {
    const thumbs = Array.from(document.querySelectorAll('[data-gallery-image]'));
    if (!thumbs.length) return;
    const normColor = (colorName || '').trim().toLowerCase();
    const matched = thumbs.find(btn => btn.dataset.variantId === String(variantId))
        || (normColor ? thumbs.find(btn => (btn.dataset.colorName || '').trim().toLowerCase() === normColor) : null)
        || thumbs.find(btn => btn.dataset.variantId === '0' && !(btn.dataset.colorName || '').trim())
        || thumbs[0];
    activateGalleryButton(matched);
}

function selectVariant() {
    if (!purchaseForm || purchaseForm.dataset.variantMatrix) return;
    const variant = purchaseForm.querySelector('[name="variant"]:checked');
    if (!variant) return;
    const { stock, price, old, sku } = variant.dataset;
    const quantity = purchaseForm.elements.quantity;
    quantity.max = stock;
    quantity.value = quantityWithinLimit(quantity.value, Number(stock));
    document.querySelector('[data-current-sku]').textContent = sku;
    document.querySelector('[data-current-price]').textContent = price;
    document.querySelector('[data-current-price]').classList.toggle('sale-price', Boolean(old));
    document.querySelector('[data-current-old]').textContent = old;
    document.querySelector('[data-current-old]').hidden = !old;
    pickGalleryForVariant(variant.value, '');
}

if (purchaseForm && !purchaseForm.dataset.variantMatrix) {
    purchaseForm.addEventListener('change', selectVariant);
    selectVariant();
}

if (purchaseForm && purchaseForm.dataset.variantMatrix) {
    let variants = [];
    try {
        variants = JSON.parse(purchaseForm.dataset.variantMatrix || '[]');
    } catch {
        variants = [];
    }
    const hiddenVariantInput = purchaseForm.querySelector('[data-matrix-variant-id]');
    const colorBtns = Array.from(purchaseForm.querySelectorAll('[data-color-option]'));
    const sizeBtns = Array.from(purchaseForm.querySelectorAll('[data-size-option]'));
    const colorLabelEl = purchaseForm.querySelector('[data-selected-color-label]');
    const skuEl = document.querySelector('[data-current-sku]');
    const priceEl = document.querySelector('[data-current-price]');
    const oldEl = document.querySelector('[data-current-old]');
    const stockTagEl = document.querySelector('[data-stock-tag]');
    const qtyInput = purchaseForm.elements.quantity;
    const actionBtns = Array.from(purchaseForm.querySelectorAll('.purchase-actions button'));

    const initialVariant = variants.find(v => String(v.id) === String(hiddenVariantInput?.value)) || variants[0];
    let selectedColor = initialVariant?.color_name || '';
    let selectedSize = initialVariant?.size_label || '';

    function findMatch(color, size) {
        return variants.find(v =>
            (!colorBtns.length || v.color_name === color) &&
            (!sizeBtns.length || v.size_label === size)
        ) || null;
    }

    function renderMatrix(shouldChangePhoto = false) {
        let current = findMatch(selectedColor, selectedSize);
        if (!current && selectedColor) {
            current = variants.find(v => v.color_name === selectedColor && v.stock > 0)
                || variants.find(v => v.color_name === selectedColor)
                || null;
            if (current) selectedSize = current.size_label;
        }
        if (!current && selectedSize) {
            current = variants.find(v => v.size_label === selectedSize && v.stock > 0)
                || variants.find(v => v.size_label === selectedSize)
                || null;
            if (current) selectedColor = current.color_name;
        }
        current = current || variants[0];

        colorBtns.forEach(btn => {
            const c = btn.dataset.colorOption || '';
            const hasAnyInStock = variants.some(v => v.color_name === c && v.stock > 0);
            const active = c === selectedColor;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
            btn.disabled = !hasAnyInStock && !active;
        });

        sizeBtns.forEach(btn => {
            const s = btn.dataset.sizeOption || '';
            const match = findMatch(selectedColor, s);
            const available = Boolean(match && match.stock > 0);
            const active = s === selectedSize;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
            btn.disabled = !match || (!available && !active);
        });

        if (colorLabelEl) colorLabelEl.textContent = selectedColor || '—';
        if (current) {
            if (hiddenVariantInput) hiddenVariantInput.value = String(current.id);
            if (skuEl) skuEl.textContent = current.sku;
            if (priceEl) {
                priceEl.textContent = current.price_text;
                priceEl.classList.toggle('sale-price', Boolean(current.old_text));
            }
            if (oldEl) {
                oldEl.textContent = current.old_text;
                oldEl.hidden = !current.old_text;
            }
            const inStock = current.stock > 0;
            if (stockTagEl) {
                stockTagEl.textContent = inStock ? `Còn hàng (${current.stock})` : 'Hết hàng';
                stockTagEl.classList.toggle('out', !inStock);
            }
            if (qtyInput) {
                qtyInput.max = String(Math.max(1, current.stock));
                qtyInput.value = String(quantityWithinLimit(qtyInput.value, Math.max(1, current.stock)));
            }
            actionBtns.forEach(btn => { btn.disabled = !inStock; });
            if (shouldChangePhoto) {
                pickGalleryForVariant(current.id, current.color_name);
            }
        }
    }

    colorBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            selectedColor = btn.dataset.colorOption || '';
            renderMatrix(true);
        });
    });

    sizeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            selectedSize = btn.dataset.sizeOption || '';
            renderMatrix(false);
        });
    });

    renderMatrix(false);
}

const checkout = document.querySelector('[data-checkout]');
if (checkout) {
    const address = checkout.querySelector('[data-checkout-address]');
    const manual = checkout.querySelector('[data-checkout-manual]');
    const shipping = checkout.elements.shipping_id;
    address.addEventListener('change', () => {
        manual.hidden = address.value !== 'manual';
        shipping.value = '';
    });
    const placeOrder = checkout.querySelector('[data-place-order]');
    if (placeOrder) {
        checkout.addEventListener('input', () => { placeOrder.disabled = true; });
        checkout.addEventListener('change', () => { placeOrder.disabled = true; });
    }
}

document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const shown = input.type === 'password';
        input.type = shown ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(shown));
        button.textContent = shown ? 'Ẩn' : 'Hiện';
    });
});

const demoContact = document.querySelector('[data-demo-form="contact"]');
if (demoContact) {
    demoContact.querySelector('[type="submit"]').disabled = false;
    demoContact.addEventListener('submit', event => {
        event.preventDefault();
        const feedback = demoContact.querySelector('.form-feedback');
        feedback.textContent = 'Đã kiểm tra nội dung. Bản thử nghiệm chưa gửi tin nhắn.';
        feedback.hidden = false;
    });
}

const account = document.querySelector('[data-account]');
if (account && location.hash === '#orders') {
    bootstrap.Tab.getOrCreateInstance(document.getElementById('orders-tab')).show();
}

function showToast(message) {
    const toast = document.querySelector('[data-toast]');
    if (!toast) return;
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => { toast.hidden = true; }, 2600);
}

document.addEventListener('click', async event => {
    const copyBtn = event.target.closest('[data-copy]');
    if (!copyBtn) return;
    try {
        await navigator.clipboard.writeText(copyBtn.dataset.copy);
        showToast('Đã sao chép: ' + copyBtn.dataset.copy);
    } catch {
        showToast('Không thể tự sao chép. Hãy bôi đen và sao chép thủ công.');
    }
});

const imageSearchInput = document.querySelector('[data-image-search-input]');
const imageSearchPreview = document.querySelector('[data-image-search-preview]');
const imageSearchForm = document.querySelector('[data-image-search-form]');
if (imageSearchInput && imageSearchPreview) {
    imageSearchInput.addEventListener('change', () => {
        const file = imageSearchInput.files?.[0];
        if (!file) {
            imageSearchInput.setCustomValidity('');
            imageSearchPreview.hidden = true;
            return;
        }
        imageSearchInput.setCustomValidity(file.size > 5 * 1024 * 1024 ? 'Ảnh phải có dung lượng tối đa 5 MB.' : '');
        if (!imageSearchInput.validity.valid) {
            imageSearchPreview.hidden = true;
            imageSearchInput.reportValidity();
            return;
        }
        const reader = new FileReader();
        reader.onload = () => {
            const img = imageSearchPreview.querySelector('img');
            img.src = String(reader.result || '');
            imageSearchPreview.hidden = false;
        };
        reader.readAsDataURL(file);
    });
}
if (imageSearchForm) {
    imageSearchForm.addEventListener('submit', () => {
        const submit = imageSearchForm.querySelector('[data-image-search-submit]');
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Đang nhận diện…';
        }
    });
}

const chatbot = document.querySelector('[data-chatbot]');
if (chatbot) {
    const toggle = chatbot.querySelector('[data-chat-toggle]');
    const panel = document.getElementById('store-chatbot');
    const closeBtn = chatbot.querySelector('[data-chat-close]');
    const resetBtn = chatbot.querySelector('[data-chat-reset]');
    const messagesEl = chatbot.querySelector('[data-chat-messages]');
    const form = chatbot.querySelector('[data-chat-form]');
    const input = chatbot.querySelector('[data-chat-input]');
    const submitBtn = chatbot.querySelector('[data-chat-submit]');
    const promptBtns = chatbot.querySelectorAll('[data-chat-prompt]');

    function setChatOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            input.focus();
        }
    }

    function appendMessage(role, text, products = []) {
        const box = document.createElement('div');
        box.className = 'chatbot-msg ' + (role === 'user' ? 'is-user' : role === 'error' ? 'is-error' : 'is-bot');
        const p = document.createElement('p');
        p.textContent = text;
        box.appendChild(p);
        if (Array.isArray(products) && products.length > 0) {
            const list = document.createElement('div');
            list.className = 'chatbot-products';
            products.forEach(item => {
                const card = document.createElement('a');
                card.className = 'chatbot-product-card';
                card.href = item.url;
                const img = document.createElement('img');
                img.src = item.image;
                img.alt = '';
                img.width = 48;
                img.height = 48;
                const meta = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = item.name;
                const price = document.createElement('span');
                price.textContent = item.price + (item.in_stock ? '' : ' · Hết hàng');
                meta.appendChild(title);
                meta.appendChild(price);
                card.appendChild(img);
                card.appendChild(meta);
                list.appendChild(card);
            });
            box.appendChild(list);
        }
        messagesEl.appendChild(box);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return box;
    }

    async function sendMessage(text) {
        const clean = text.trim();
        if (!clean || submitBtn.disabled) return;
        appendMessage('user', clean);
        input.value = '';
        submitBtn.disabled = true;
        resetBtn.disabled = true;
        const thinking = appendMessage('bot', 'Đang suy nghĩ…');
        try {
            const body = new FormData(form);
            body.set('message', clean);
            const res = await fetch(form.action, { method: 'POST', body });
            const data = await res.json();
            thinking.remove();
            if (!res.ok) {
                appendMessage('error', data.error || 'Chưa nhận được phản hồi từ trợ lý AI.');
                return;
            }
            appendMessage('bot', data.reply || '', data.products || []);
        } catch {
            thinking.remove();
            appendMessage('error', 'Không thể kết nối tới máy chủ. Hãy thử lại.');
        } finally {
            submitBtn.disabled = false;
            resetBtn.disabled = false;
            if (!panel.hidden) input.focus();
        }
    }

    toggle.addEventListener('click', () => setChatOpen(panel.hidden));
    closeBtn.addEventListener('click', () => { setChatOpen(false); toggle.focus(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) {
            setChatOpen(false);
            toggle.focus();
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        sendMessage(input.value);
    });
    promptBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (panel.hidden) setChatOpen(true);
            sendMessage(btn.dataset.chatPrompt || '');
        });
    });
    resetBtn.addEventListener('click', async () => {
        if (submitBtn.disabled) return;
        submitBtn.disabled = true;
        resetBtn.disabled = true;
        const body = new FormData(form);
        body.set('action', 'reset');
        body.delete('message');
        try {
            const response = await fetch(form.action, { method: 'POST', body });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error();
            messagesEl.replaceChildren();
            appendMessage('bot', 'Đã bắt đầu cuộc trò chuyện mới. Bạn cần tư vấn sản phẩm nào?');
        } catch {
            appendMessage('error', 'Chưa thể bắt đầu cuộc trò chuyện mới. Hãy thử lại.');
        } finally {
            submitBtn.disabled = false;
            resetBtn.disabled = false;
        }
    });
}

const reduceStorefrontMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const homeHero = document.querySelector('[data-home-hero]');
if (homeHero && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    let lightFrame = 0;
    homeHero.addEventListener('pointermove', event => {
        if (reduceStorefrontMotion.matches || event.pointerType !== 'mouse' || lightFrame) return;
        lightFrame = requestAnimationFrame(() => {
            const rect = homeHero.getBoundingClientRect();
            homeHero.style.setProperty('--light-x', ((event.clientX - rect.left) / rect.width * 100) + '%');
            homeHero.style.setProperty('--light-y', ((event.clientY - rect.top) / rect.height * 100) + '%');
            lightFrame = 0;
        });
    });
    homeHero.addEventListener('pointerleave', () => {
        cancelAnimationFrame(lightFrame);
        lightFrame = 0;
        homeHero.style.removeProperty('--light-x');
        homeHero.style.removeProperty('--light-y');
    });
}

const cartPage = document.querySelector('[data-cart-page]');
if (cartPage) {
    const selectAll = cartPage.querySelector('[data-cart-select-all]');
    const itemChecks = Array.from(cartPage.querySelectorAll('[data-cart-select]'));
    const enabledChecks = itemChecks.filter(input => !input.disabled);
    const subtotalEl = cartPage.querySelector('[data-cart-subtotal]');
    const countEl = cartPage.querySelector('[data-cart-selected-count]');
    const summaryEl = cartPage.querySelector('[data-cart-selected-summary]');
    const checkoutBtn = cartPage.querySelector('[data-cart-checkout]');
    const emptyMsg = cartPage.querySelector('[data-cart-empty-selection]');
    const checkoutForm = document.getElementById('cart-checkout-form');
    const currencyFormatter = new Intl.NumberFormat('vi-VN');
    let syncTimer = 0;

    function syncCartSelectionToServer() {
        if (!checkoutForm) return;
        const body = new FormData();
        const csrfInput = checkoutForm.querySelector('input[name="csrf"]');
        if (csrfInput) body.set('csrf', csrfInput.value);
        body.set('action', 'select');
        enabledChecks.forEach(input => {
            if (input.checked) body.append('selected[]', input.value);
        });
        fetch(checkoutForm.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            keepalive: true,
            body,
        }).catch(() => {});
    }

    function applyLineQuantityUI(line, qty) {
        const unitPrice = Number(line?.dataset.unitPrice || 0);
        const amount = unitPrice * qty;
        line.dataset.amount = String(amount);
        const amountEl = line.querySelector('[data-cart-line-amount]');
        if (amountEl) {
            amountEl.textContent = currencyFormatter.format(amount) + ' ₫';
        }
        updateCartSummary(false);
    }

    function updateCartHeaderBadge(count) {
        const cartLink = document.querySelector('.cart-link');
        if (!cartLink) return;
        let badge = cartLink.querySelector('b');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('b');
                cartLink.appendChild(badge);
            }
            badge.textContent = String(count);
        } else if (badge) {
            badge.remove();
        }
    }

    const qtyTimers = new WeakMap();
    cartPage.querySelectorAll('[data-cart-update-form]').forEach(form => {
        const input = form.querySelector('input[name="quantity"]');
        const line = form.closest('[data-cart-line]');
        if (!input || !line) return;

        const scheduleSave = () => {
            const qty = quantityWithinLimit(input.value, Number(input.max || 9999));
            input.value = String(qty);
            applyLineQuantityUI(line, qty);

            clearTimeout(qtyTimers.get(form));
            qtyTimers.set(form, setTimeout(async () => {
                const body = new FormData(form);
                body.set('action', 'update');
                body.set('quantity', String(qty));
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        keepalive: true,
                        body,
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        throw new Error(data.error || 'Không thể cập nhật số lượng.');
                    }
                    input.dataset.confirmedQty = String(data.quantity);
                    if (Number(input.value) !== data.quantity) {
                        input.value = String(data.quantity);
                        applyLineQuantityUI(line, data.quantity);
                    }
                    if (typeof data.cart_count === 'number') {
                        updateCartHeaderBadge(data.cart_count);
                    }
                } catch (err) {
                    const fallbackQty = Number(input.dataset.confirmedQty || 1);
                    input.value = String(fallbackQty);
                    applyLineQuantityUI(line, fallbackQty);
                    showToast(err instanceof Error ? err.message : 'Không thể cập nhật số lượng.');
                }
            }, 250));
        };

        input.addEventListener('change', scheduleSave);
        input.addEventListener('input', () => {
            const raw = Math.trunc(Number(input.value));
            if (raw >= 1 && raw <= Number(input.max || 9999)) {
                applyLineQuantityUI(line, raw);
            }
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            scheduleSave();
        });
    });

    function updateCartSummary(persist = true) {
        let selectedCount = 0;
        let selectedSubtotal = 0;
        enabledChecks.forEach(input => {
            const line = input.closest('[data-cart-line]');
            if (input.checked) {
                selectedCount += 1;
                selectedSubtotal += Number(line?.dataset.amount || 0);
                line?.classList.remove('is-unselected');
            } else {
                line?.classList.add('is-unselected');
            }
        });

        if (selectAll) {
            selectAll.checked = enabledChecks.length > 0 && selectedCount === enabledChecks.length;
            selectAll.indeterminate = selectedCount > 0 && selectedCount < enabledChecks.length;
        }
        if (subtotalEl) subtotalEl.textContent = currencyFormatter.format(selectedSubtotal) + ' ₫';
        if (countEl) countEl.textContent = selectedCount + ' sản phẩm';
        if (summaryEl) summaryEl.textContent = 'Đã chọn ' + selectedCount + '/' + enabledChecks.length;
        if (checkoutBtn) checkoutBtn.disabled = selectedCount === 0;
        if (emptyMsg) emptyMsg.hidden = selectedCount > 0;

        if (persist) {
            clearTimeout(syncTimer);
            syncCartSelectionToServer();
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            enabledChecks.forEach(input => { input.checked = selectAll.checked; });
            updateCartSummary(true);
        });
    }
    enabledChecks.forEach(input => {
        input.addEventListener('change', () => updateCartSummary(true));
    });
    updateCartSummary(false);
}

