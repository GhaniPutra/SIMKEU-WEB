<div class="modal fade expense-create-drawer" id="expenseCreateDrawer" tabindex="-1" aria-labelledby="expense-create-title" aria-hidden="true" data-auto-open="{{ ($autoOpen ?? false) || $errors->getBag('expenseCreate')->any() ? 'true' : 'false' }}" @if(!empty($returnUrl)) data-return-url="{{ $returnUrl }}" @endif>
    <div class="modal-dialog">
        <section class="modal-content">
            <header class="expense-drawer-header">
                <div>
                    <h2 id="expense-create-title">Tambah pengeluaran</h2>
                    <p>Catat tanggal, kategori, dan nilai transaksi.</p>
                </div>
                <button type="button" class="expense-drawer-close" data-bs-dismiss="modal" aria-label="Tutup form tambah pengeluaran">
                    <i class="fas fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form action="{{ route('pengeluaran.store') }}" method="POST" class="expense-drawer-form">
                @csrf

                <div class="expense-drawer-body">
                    @if($errors->getBag('expenseCreate')->any())
                        <section class="expense-drawer-errors" id="expense-create-errors" role="alert" tabindex="-1" aria-labelledby="expense-create-error-title">
                            <h3 id="expense-create-error-title">Periksa kembali isian berikut</h3>
                            <ul>
                                @foreach($errors->getBag('expenseCreate')->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <div class="expense-drawer-fields">
                        <div class="expense-drawer-field">
                            <label for="expense_date">Tanggal transaksi <span aria-hidden="true">*</span></label>
                            <input class="expense-drawer-control{{ $errors->getBag('expenseCreate')->has('expense_date') ? ' is-invalid' : '' }}" type="date" id="expense_date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required @if($errors->getBag('expenseCreate')->has('expense_date')) aria-invalid="true" aria-describedby="expense-date-error" @endif>
                            @error('expense_date', 'expenseCreate')<p class="expense-drawer-field-error" id="expense-date-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="expense-drawer-field">
                            <label for="category">Kategori <span aria-hidden="true">*</span></label>
                            <select class="expense-drawer-control{{ $errors->getBag('expenseCreate')->has('category') ? ' is-invalid' : '' }}" id="category" name="category" required aria-describedby="expense-category-help{{ $errors->getBag('expenseCreate')->has('category') ? ' expense-category-error' : '' }}" @if($errors->getBag('expenseCreate')->has('category')) aria-invalid="true" @endif>
                                <option value="">Pilih kategori biaya</option>
                                <option value="beli_stok" @selected(old('category') === 'beli_stok')>Beli stok</option>
                                <option value="gaji" @selected(old('category') === 'gaji')>Gaji</option>
                                <option value="listrik" @selected(old('category') === 'listrik')>Listrik</option>
                                <option value="air" @selected(old('category') === 'air')>Air</option>
                                <option value="sewa" @selected(old('category') === 'sewa')>Sewa</option>
                                <option value="transport" @selected(old('category') === 'transport')>Transport</option>
                                <option value="lainnya" @selected(old('category') === 'lainnya')>Lainnya</option>
                            </select>
                            <small id="expense-category-help">Pilih jenis biaya yang paling sesuai.</small>
                            @error('category', 'expenseCreate')<p class="expense-drawer-field-error" id="expense-category-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="expense-drawer-field">
                            <label for="amount">Nominal pengeluaran <span aria-hidden="true">*</span></label>
                            <div class="expense-drawer-amount">
                                <span aria-hidden="true">Rp</span>
                                <input class="expense-drawer-control{{ $errors->getBag('expenseCreate')->has('amount') ? ' is-invalid' : '' }}" type="number" id="amount" name="amount" value="{{ old('amount') }}" min="0" step="0.01" required @if($errors->getBag('expenseCreate')->has('amount')) aria-invalid="true" aria-describedby="expense-amount-error" @endif>
                            </div>
                            @error('amount', 'expenseCreate')<p class="expense-drawer-field-error" id="expense-amount-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="expense-drawer-field">
                            <label for="description">Keterangan <span class="expense-drawer-optional">Opsional</span></label>
                            <textarea class="expense-drawer-control{{ $errors->getBag('expenseCreate')->has('description') ? ' is-invalid' : '' }}" id="description" name="description" rows="4" maxlength="500" placeholder="Contoh: Biaya kirim pembelian stok" aria-describedby="expense-description-help{{ $errors->getBag('expenseCreate')->has('description') ? ' expense-description-error' : '' }}" @if($errors->getBag('expenseCreate')->has('description')) aria-invalid="true" @endif>{{ old('description') }}</textarea>
                            <small id="expense-description-help">Maksimal 500 karakter.</small>
                            @error('description', 'expenseCreate')<p class="expense-drawer-field-error" id="expense-description-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <footer class="expense-drawer-footer">
                    <button type="button" class="expense-drawer-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="expense-drawer-submit btn-qa-danger">
                        <i class="fas fa-check" aria-hidden="true"></i> Simpan pengeluaran
                    </button>
                </footer>
            </form>
        </section>
    </div>
</div>
