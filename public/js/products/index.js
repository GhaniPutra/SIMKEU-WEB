/* =============================================================
   File: public/js/products/index.js
   Deskripsi: Skrip interaksi untuk halaman Daftar Produk & Stok
   Catatan: Semua fungsi dan blok diberi komentar dalam Bahasa Indonesia
   Agar mudah dipahami dan di-maintain.
   ============================================================= */

// Jalankan kode saat DOM sudah siap agar elemen tersedia
document.addEventListener('DOMContentLoaded', function () {
    // Terapkan warna avatar produk berdasarkan atribut data-hue (di-generate server-side)
    document.querySelectorAll('.product-avatar[data-hue]').forEach(el => {
        const hue = el.dataset.hue;
        if (hue !== undefined && hue !== null && hue !== '') {
            el.style.background = 'hsl(' + hue + ', 60%, 50%)';
        }
    });

    // Ambil elemen drawer penyesuaian stok
    const stockModal = document.getElementById('stockModal');
    const adjustStockForm = stockModal?.querySelector('[data-adjust-stock-form]');
    const stockAdjustInput = stockModal?.querySelector('[data-stock-adjustment-input]');
    const stockProductName = stockModal?.querySelector('[data-stock-product-name]');
    const stockCurrentValue = stockModal?.querySelector('[data-stock-current-value]');
    const stockCurrentUnit = stockModal?.querySelector('[data-stock-current-unit]');

    const clearStockErrors = () => {
        stockModal?.querySelector('.pc-form-errors')?.remove();
        stockModal?.querySelector('[data-stock-adjustment-error]')?.remove();
        stockAdjustInput?.classList.remove('is-invalid');
        stockAdjustInput?.removeAttribute('aria-invalid');
        stockAdjustInput?.setAttribute('aria-describedby', 'stock-adjustment-hint');
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-stock-adjust-trigger]') : null;
        if (!trigger || !stockModal || !adjustStockForm || !window.bootstrap?.Modal) return;

        clearStockErrors();
        const { productId, productName, productStock, productUnit } = trigger.dataset;
        const stock = Number.parseInt(productStock, 10) || 0;
        adjustStockForm.action = `${adjustStockForm.dataset.updateUrl}/${encodeURIComponent(productId)}/adjust-stock`;
        adjustStockForm.querySelector('[name="stock_product_id"]').value = productId;
        if (stockAdjustInput) stockAdjustInput.value = '';
        if (stockProductName) stockProductName.textContent = productName;
        if (stockCurrentValue) stockCurrentValue.textContent = stock;
        if (stockCurrentUnit) stockCurrentUnit.textContent = productUnit;
        window.bootstrap.Modal.getOrCreateInstance(stockModal).show();
    });

    if (stockModal) {
        stockModal.addEventListener('shown.bs.modal', () => stockAdjustInput?.focus({ preventScroll: true }));
        if (stockModal.dataset.autoOpen === 'true' && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(stockModal).show();
        }
    }

    // Tombol delete menggunakan data-delete-form-id untuk mengidentifikasi form yang harus disubmit
    document.querySelectorAll('.btn-action.delete[data-delete-form-id]').forEach(btn => {
        btn.addEventListener('click', function () {
            const formId = this.dataset.deleteFormId;
            const name = this.dataset.productName;
            const confirmed = confirm(
                'Apakah Anda yakin ingin menghapus produk "' + name + '"?\n\n' +
                'Tindakan ini tidak dapat dibatalkan.'
            );
            if (confirmed && formId) {
                const form = document.getElementById(formId);
                if (form) {
                    window.SimkeuLoading?.showSubmitLoadingAfterDelay(btn);
                    form.submit();
                }
            }
        });
    });

    document.querySelectorAll('.category-edit').forEach(button => {
        button.addEventListener('click', function () {
            const form = document.getElementById('categoryEditForm');
            form.action = this.dataset.updateUrl;
            form.elements.name.value = this.dataset.name;
            form.elements.description.value = this.dataset.description;
            form.elements._category_id.value = this.dataset.id;
        });
    });

    document.querySelectorAll('.category-delete').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('categoryDeleteForm').action = this.dataset.deleteUrl;
            const count = Number(this.dataset.productsCount) || 0;
            document.getElementById('categoryDeleteDescription').textContent =
                'Hapus kategori "' + this.dataset.name + '"? ' +
                (count ? count + ' produk akan menjadi tanpa kategori.' : 'Tindakan ini tidak dapat dibatalkan.');
        });
    });

    [['categoryAddModal', 'categoryAddName'], ['categoryEditModal', 'categoryEditName']].forEach(([modalId, inputId]) => {
        document.getElementById(modalId)?.addEventListener('shown.bs.modal', () => {
            document.getElementById(inputId).focus();
        });
    });

    const categoryModalState = document.getElementById('category-modal-state');
    if (categoryModalState && categoryModalState.dataset.modal) {
        const modalType = categoryModalState.dataset.modal;
        const modalId = modalType === 'add' ? 'categoryAddModal' : 'categoryEditModal';
        if (modalType === 'edit' && categoryModalState.dataset.id) {
            const url = new URL('/categories/' + encodeURIComponent(categoryModalState.dataset.id), window.location.origin);
            url.search = window.location.search;
            document.getElementById('categoryEditForm').action = url.toString();
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById(modalId)).show();
    }

});
