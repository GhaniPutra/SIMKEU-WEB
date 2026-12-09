(() => {
    const formatRupiah = (value) => {
        const rounded = Math.max(0, Math.round(value));
        return `Rp ${rounded.toLocaleString('id-ID')}`;
    };

    const setButtonLoading = (form) => {
        const button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) return;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.querySelector('[data-submit-label]') || button;
        label.textContent = form.dataset.loadingLabel || 'Memuat...';
    };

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

    // Accessible AlertDialog for destructive deletes
    const dialog = document.getElementById('ev-confirm-dialog');
    if (dialog) {
        const titleEl = document.getElementById('ev-confirm-title');
        const messageEl = document.getElementById('ev-confirm-message');
        const cancelBtn = dialog.querySelector('[data-dialog-cancel]');
        const confirmBtn = dialog.querySelector('[data-dialog-confirm]');
        let targetFormId = null;
        let lastTrigger = null;

        const closeDialog = () => {
            if (dialog.open) {
                dialog.close();
            }
            targetFormId = null;
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
            lastTrigger = null;
        };

        document.querySelectorAll('[data-confirm-dialog]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                targetFormId = trigger.dataset.confirmForm || null;
                lastTrigger = trigger;
                if (titleEl) titleEl.textContent = trigger.dataset.confirmTitle || 'Konfirmasi penghapusan';
                if (messageEl) messageEl.textContent = trigger.dataset.confirmMessage || 'Tindakan ini tidak dapat dibatalkan.';
                if (confirmBtn) confirmBtn.textContent = trigger.dataset.confirmAction || 'Hapus';

                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                    cancelBtn?.focus();
                } else if (targetFormId && window.confirm(messageEl?.textContent || 'Hapus item ini?')) {
                    const form = document.getElementById(targetFormId);
                    if (form) {
                        setButtonLoading(form);
                        form.submit();
                    }
                }
            });
        });

        cancelBtn?.addEventListener('click', closeDialog);

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog();
            }
        });

        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeDialog();
        });

        confirmBtn?.addEventListener('click', () => {
            const form = targetFormId ? document.getElementById(targetFormId) : null;
            if (!form) {
                closeDialog();
                return;
            }
            confirmBtn.disabled = true;
            confirmBtn.setAttribute('aria-busy', 'true');
            setButtonLoading(form);
            form.submit();
        });
    }

    // Event Create/Edit Form enhancements: live summary, promo filter, live discount preview
    const eventForm = document.querySelector('[data-event-form]');
    if (eventForm) {
        const nameInput = eventForm.querySelector('#name');
        const statusSelect = eventForm.querySelector('#status');
        const startInput = eventForm.querySelector('#start_date');
        const endInput = eventForm.querySelector('#end_date');

        const summaryName = eventForm.querySelector('[data-summary-name]');
        const summaryStatus = eventForm.querySelector('[data-summary-status]');
        const summaryDuration = eventForm.querySelector('[data-summary-duration]');
        const summaryPromos = eventForm.querySelector('[data-summary-promos]');

        const promoSearch = eventForm.querySelector('[data-promo-search]');
        const promoOnlySelected = eventForm.querySelector('[data-promo-only-selected]');
        const promoRows = Array.from(eventForm.querySelectorAll('[data-promo-row]'));
        const promoEmpty = eventForm.querySelector('[data-promo-empty]');

        const updateSummary = () => {
            if (summaryName && nameInput) {
                summaryName.textContent = nameInput.value.trim() || 'Belum diisi';
            }

            if (summaryStatus && statusSelect) {
                const isActive = statusSelect.value === 'active';
                summaryStatus.textContent = isActive ? 'Aktif' : 'Nonaktif';
                summaryStatus.setAttribute('data-status-color', isActive ? 'success' : 'neutral');
            }

            if (summaryDuration && startInput && endInput) {
                if (startInput.value && endInput.value) {
                    const start = new Date(`${startInput.value}T00:00:00`);
                    const end = new Date(`${endInput.value}T00:00:00`);
                    const diffDays = Math.round((end - start) / 86400000) + 1;
                    summaryDuration.textContent = diffDays >= 1
                        ? `${diffDays} hari`
                        : 'Tanggal berakhir sebelum mulai';
                } else {
                    summaryDuration.textContent = 'Pilih tanggal mulai & berakhir';
                }
            }

            if (summaryPromos) {
                const selectedCount = promoRows.filter((row) => row.querySelector('[data-promo-check]')?.checked).length;
                summaryPromos.textContent = `${selectedCount} produk`;
            }
        };

        const updateRowPreview = (row) => {
            const check = row.querySelector('[data-promo-check]');
            const typeSelect = row.querySelector('[data-promo-type]');
            const valueInput = row.querySelector('[data-promo-value]');
            const previewEl = row.querySelector('[data-promo-preview]');
            const sellPrice = Number(row.dataset.sellPrice || 0);

            if (!check || !typeSelect || !valueInput || !previewEl) return;

            row.classList.toggle('is-selected', check.checked);
            previewEl.classList.remove('is-discounted', 'is-invalid-preview');

            if (!check.checked) {
                previewEl.textContent = formatRupiah(sellPrice);
                return;
            }

            const rawVal = Number(valueInput.value);
            if (!valueInput.value || Number.isNaN(rawVal) || rawVal <= 0) {
                previewEl.textContent = 'Isi nilai diskon';
                return;
            }

            if (typeSelect.value === 'percentage') {
                if (rawVal > 100) {
                    previewEl.textContent = 'Maks. 100%';
                    previewEl.classList.add('is-invalid-preview');
                    return;
                }
                const finalPrice = sellPrice * (1 - rawVal / 100);
                previewEl.textContent = formatRupiah(finalPrice);
                previewEl.classList.add('is-discounted');
                return;
            }

            if (rawVal > sellPrice) {
                previewEl.textContent = 'Melebihi harga jual';
                previewEl.classList.add('is-invalid-preview');
                return;
            }

            previewEl.textContent = formatRupiah(sellPrice - rawVal);
            previewEl.classList.add('is-discounted');
        };

        const filterPromoRows = () => {
            const query = (promoSearch?.value || '').trim().toLowerCase();
            const onlySelected = Boolean(promoOnlySelected?.checked);
            let visibleCount = 0;

            promoRows.forEach((row) => {
                const name = row.dataset.productName || '';
                const isChecked = Boolean(row.querySelector('[data-promo-check]')?.checked);
                const matchesQuery = query === '' || name.includes(query);
                const matchesSelected = !onlySelected || isChecked;
                const show = matchesQuery && matchesSelected;
                row.hidden = !show;
                if (show) visibleCount += 1;
            });

            if (promoEmpty) {
                promoEmpty.hidden = visibleCount > 0;
            }
        };

        promoRows.forEach((row) => {
            const check = row.querySelector('[data-promo-check]');
            const typeSelect = row.querySelector('[data-promo-type]');
            const valueInput = row.querySelector('[data-promo-value]');

            check?.addEventListener('change', () => {
                updateRowPreview(row);
                updateSummary();
                filterPromoRows();
            });

            typeSelect?.addEventListener('change', () => {
                if (check && !check.checked) check.checked = true;
                updateRowPreview(row);
                updateSummary();
            });

            valueInput?.addEventListener('input', () => {
                if (check && !check.checked && valueInput.value !== '') {
                    check.checked = true;
                }
                updateRowPreview(row);
                updateSummary();
            });

            updateRowPreview(row);
        });

        [nameInput, statusSelect, startInput, endInput].forEach((input) => {
            input?.addEventListener('input', updateSummary);
            input?.addEventListener('change', updateSummary);
        });

        promoSearch?.addEventListener('input', filterPromoRows);
        promoOnlySelected?.addEventListener('change', filterPromoRows);

        updateSummary();
        filterPromoRows();
    }
})();
