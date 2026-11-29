document.addEventListener('DOMContentLoaded', () => {
    const createModal = document.getElementById('productCreateModal');
    const editModal = document.getElementById('productEditModal');
    const editForm = editModal?.querySelector('[data-product-form]');

    const clearErrors = (form) => {
        form.querySelectorAll('.pc-form-errors, .pc-field-error').forEach((element) => element.remove());
        form.querySelectorAll('.is-invalid').forEach((element) => element.classList.remove('is-invalid'));
        form.querySelectorAll('[aria-invalid="true"]').forEach((element) => element.removeAttribute('aria-invalid'));
        form.querySelectorAll('[aria-describedby]').forEach((element) => {
            const ids = element.getAttribute('aria-describedby').split(/\s+/).filter((id) => !id.endsWith('-error'));
            if (ids.length) element.setAttribute('aria-describedby', ids.join(' '));
            else element.removeAttribute('aria-describedby');
        });
    };

    const renderImage = (preview, imageUrl, altText) => {
        if (!preview) return;
        if (!imageUrl) {
            preview.innerHTML = '<span class="pc-upload-icon" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></span><span class="pc-upload-title">Pilih gambar produk</span><span class="pc-upload-description">JPEG, PNG, atau WEBP<br>Maksimal 2 MB</span>';
            return;
        }

        const image = document.createElement('img');
        image.className = 'pc-upload-preview';
        image.src = imageUrl;
        image.alt = altText;
        preview.replaceChildren(image);
    };

    const openEditDrawer = (trigger) => {
        if (!editModal || !editForm || !window.bootstrap?.Modal) return;
        clearErrors(editForm);

        const id = trigger.dataset.productId;
        const name = trigger.dataset.productName || '';
        editForm.action = `${editForm.dataset.updateUrl}/${encodeURIComponent(id)}`;
        editForm.querySelector('[name="edit_product_id"]').value = id;
        editForm.querySelector('[data-product-field="name"]').value = name;
        editForm.querySelector('[data-product-field="category_id"]').value = trigger.dataset.productCategory || '';
        editForm.querySelector('[data-product-field="buy_price"]').value = trigger.dataset.productBuyPrice || '0';
        editForm.querySelector('[data-product-field="sell_price"]').value = trigger.dataset.productSellPrice || '0';
        editForm.querySelector('[data-product-field="tax_rate"]').value = trigger.dataset.productTaxRate || '0';
        editForm.querySelector('[data-product-field="discount_rate"]').value = trigger.dataset.productDiscountRate || '0';
        editForm.querySelector('[data-product-field="stock"]').value = trigger.dataset.productStock || '0';
        editForm.querySelector('[data-product-field="unit"]').value = trigger.dataset.productUnit || 'pcs';
        editForm.querySelector('[name="image"]').value = '';

        const subtitle = editModal.querySelector('[data-product-edit-subtitle]');
        if (subtitle) subtitle.textContent = name;
        const stockNote = editForm.querySelector('[data-product-stock-note]');
        if (stockNote) {
            stockNote.hidden = false;
            stockNote.textContent = `Stok saat ini: ${trigger.dataset.productStock || 0} ${trigger.dataset.productUnit || ''}. Untuk penyesuaian bertahap, gunakan tombol Sesuaikan Stok.`;
        }
        renderImage(editForm.querySelector('[data-product-image-preview]'), trigger.dataset.productImage || '', `Gambar ${name}`);
        window.bootstrap.Modal.getOrCreateInstance(editModal).show();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-product-edit-trigger]');
        if (trigger) openEditDrawer(trigger);
    });

    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-product-image-input]');
        const file = input?.files?.[0];
        const preview = input?.closest('[data-product-image-zone]')?.querySelector('[data-product-image-preview]');
        if (!file || !preview || !file.type.startsWith('image/')) return;

        const reader = new FileReader();
        reader.addEventListener('load', () => renderImage(preview, reader.result, 'Pratinjau gambar produk'));
        reader.readAsDataURL(file);
    });

    [createModal, editModal].forEach((modal) => {
        if (!modal) return;
        if (modal.dataset.autoOpen === 'true' && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
        modal.addEventListener('shown.bs.modal', () => {
            const target = modal.querySelector('.is-invalid') || modal.querySelector('input:not([type="hidden"]), select, textarea');
            target?.focus({ preventScroll: true });
        });
    });
});
