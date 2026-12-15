(() => {
    const panel = document.getElementById('qr-trial');
    const actions = panel.querySelector('[data-trial-actions]');
    const status = panel.querySelector('[role=status]');
    const retry = panel.querySelector('[data-retry]');
    const qr = qrcode(0, 'M');
    qr.addData('BADMINTON STORE | DEMO ONLY | ' + panel.dataset.amount + ' VND | KHONG CHUYEN TIEN');
    qr.make();
    panel.querySelector('[data-matrix]').innerHTML = qr.createSvgTag(4, 16);
    function render(result) {
        status.textContent = result || 'Đang chờ mô phỏng';
        actions.hidden = Boolean(result);
        retry.hidden = !result;
        (result ? retry : actions.querySelector('[data-ok]')).focus({preventScroll:true});
    }
    const form = panel.closest('form');
    const ok = actions.querySelector('[data-ok]');
    ok.onclick = () => {
        if (panel.hidden || actions.hidden || !form.reportValidity()) return;
        const submit = document.createElement('button');
        submit.type = 'submit';
        submit.name = 'action';
        submit.value = 'simulate';
        submit.hidden = true;
        form.append(submit);
        form.requestSubmit(submit);
        ok.disabled = true;
        status.textContent = 'Đang tạo đơn…';
    };
    window.addEventListener('pageshow', () => { ok.disabled = false; });
    actions.querySelector('[data-fail]').onclick = () => render('Mô phỏng thất bại · Giỏ hàng được giữ nguyên.');
    retry.onclick = () => render('');
    const reset = () => { panel.hidden = true; };
    for (const event of ['input','change']) panel.closest('form').addEventListener(event, reset);
    panel.scrollIntoView({block:'center'});
})();
