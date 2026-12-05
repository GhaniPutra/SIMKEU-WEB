document.querySelectorAll('[data-loading-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }

        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (!button) return;

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.querySelector('[data-submit-label]') || button;
        label.textContent = form.dataset.loadingLabel || 'Memuat...';
    });
});

document.querySelector('[data-error-summary]')?.focus();
