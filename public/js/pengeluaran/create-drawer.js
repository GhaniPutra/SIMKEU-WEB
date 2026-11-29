document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('expenseCreateDrawer');
    if (!drawer || !window.bootstrap?.Modal) return;

    if (drawer.dataset.returnUrl) {
        drawer.addEventListener('hidden.bs.modal', () => {
            window.location.assign(drawer.dataset.returnUrl);
        }, { once: true });
    }

    if (drawer.dataset.autoOpen !== 'true') return;

    drawer.addEventListener('shown.bs.modal', () => {
        const target = drawer.querySelector('[aria-invalid="true"]') || drawer.querySelector('input, select, textarea');
        target?.focus({ preventScroll: true });
    }, { once: true });

    window.bootstrap.Modal.getOrCreateInstance(drawer).show();
});
