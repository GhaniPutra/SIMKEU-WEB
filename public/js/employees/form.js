document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute('aria-label', isVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            button.querySelector('i')?.classList.toggle('fa-eye', !isVisible);
            button.querySelector('i')?.classList.toggle('fa-eye-slash', isVisible);
        });
    });

    const nameInput = document.getElementById('employee-name');
    const fallback = document.getElementById('employee-photo-fallback');
    nameInput?.addEventListener('input', () => {
        if (fallback && !document.getElementById('employee-photo-preview')?.hidden) return;
        if (fallback) fallback.textContent = nameInput.value.trim().charAt(0).toLocaleUpperCase('id-ID') || 'P';
    });
});
