document.addEventListener('DOMContentLoaded', () => {
    const createModal = document.getElementById('employeeCreateModal');
    const editModal = document.getElementById('employeeEditModal');

    if (createModal?.dataset.autoOpen === 'true' && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(createModal).show();
    }

    const resetEditErrors = (form) => {
        form.querySelectorAll('.employee-form-errors, .employee-field-error').forEach((element) => element.remove());
        form.querySelectorAll('.is-invalid').forEach((element) => element.classList.remove('is-invalid'));
        form.querySelectorAll('[aria-describedby]').forEach((element) => {
            const ids = element.getAttribute('aria-describedby').split(/\s+/).filter((id) => !id.endsWith('-error'));
            if (ids.length) element.setAttribute('aria-describedby', ids.join(' '));
            else element.removeAttribute('aria-describedby');
        });
    };

    const openEditDrawer = (trigger) => {
        if (!editModal || !window.bootstrap?.Modal) return;
        const form = editModal.querySelector('[data-employee-edit-form]');
        if (!form) return;

        resetEditErrors(form);
        const id = trigger.dataset.employeeId;
        const name = trigger.dataset.employeeName || '';
        const avatar = trigger.dataset.employeeAvatar || '';
        form.action = `${form.dataset.updateUrl}/${encodeURIComponent(id)}`;
        form.querySelector('[name="edit_employee_id"]').value = id;
        form.querySelector('[name="name"]').value = name;
        form.querySelector('[name="email"]').value = trigger.dataset.employeeEmail || '';
        form.querySelector('[name="role_id"]').value = trigger.dataset.employeeRole || '';
        form.querySelector('[name="password"]').value = '';
        form.querySelector('[name="password_confirmation"]').value = '';
        form.querySelector('[name="profile_photo"]').value = '';
        form.querySelector('[name="remove_profile_photo"]').checked = false;

        const preview = form.querySelector('[data-employee-photo-preview]');
        const fallback = form.querySelector('[data-employee-photo-fallback]');
        const removeControl = form.querySelector('[data-remove-photo-control]');
        if (preview) {
            preview.src = avatar;
            preview.hidden = !avatar;
        }
        if (fallback) {
            fallback.textContent = name.trim().charAt(0).toLocaleUpperCase('id-ID') || 'P';
            fallback.hidden = Boolean(avatar);
        }
        if (removeControl) removeControl.hidden = !avatar;

        window.bootstrap.Modal.getOrCreateInstance(editModal).show();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-employee-edit-trigger]');
        if (trigger) openEditDrawer(trigger);
    });

    if (editModal?.dataset.autoOpen === 'true' && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(editModal).show();
    }

    editModal?.addEventListener('shown.bs.modal', () => {
        const target = editModal.querySelector('.is-invalid') || editModal.querySelector('input:not([type="hidden"]), select, textarea');
        target?.focus({ preventScroll: true });
    });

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

    document.querySelectorAll('.employee-account-form').forEach((form) => {
        const nameInput = form.querySelector('[name="name"]');
        const fallback = form.querySelector('[data-employee-photo-fallback]');
        const preview = form.querySelector('[data-employee-photo-preview]');
        nameInput?.addEventListener('input', () => {
            if (fallback && !preview?.hidden) return;
            if (fallback) fallback.textContent = nameInput.value.trim().charAt(0).toLocaleUpperCase('id-ID') || 'P';
        });
    });
});
