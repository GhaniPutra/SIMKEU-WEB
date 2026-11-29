{{-- ====================================================================
     Halaman: Manajemen Produk / Stok — SIMKEU
     Deskripsi: Halaman ini memungkinkan admin untuk melihat daftar
                seluruh produk beserta stok utama, menambah, mengedit,
                menghapus produk, serta menyesuaikan stok secara cepat.
     Extends: layouts.app (layout utama SIMKEU)
==================================================================== --}}
@extends('layouts.app')

{{-- =====================================================
     Judul halaman yang ditampilkan di tab browser
===================================================== --}}
@section('title', 'Produk & Stok — SIMKEU')

{{-- =====================================================
     Judul halaman dan breadcrumb di topbar
===================================================== --}}
@section('page-title', 'Produk & Stok')
@section('breadcrumb', 'Manajemen / Produk & Stok')

{{-- =====================================================
     CSS eksternal: Memuat stylesheet terpisah untuk halaman
     Daftar Produk & Stok. File CSS dipindahkan ke
     public/css/products/index.css agar mudah dikelola.
===================================================== --}}
@section('css')
    {{-- Link ke file CSS eksternal untuk halaman produk --}}
    <link rel="stylesheet" href="{{ asset('css/products/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/products/create.css') }}?v=5">
@endsection

{{-- =====================================================
     Konten Utama Halaman
===================================================== --}}
@section('content')

    @if($activeTab === 'produk')
    @php($canAdjustStock = Auth::user()->hasPermission('products.stock.adjust'))
    @php($canAddStock = $canAdjustStock || Auth::user()->hasPermission('products.stock.add'))
    @php($canReduceStock = $canAdjustStock || Auth::user()->hasPermission('products.stock.update'))
    {{-- ============================================================
         KPI CARDS — Ringkasan statistik stok utama
         Data dikirim dari ProductController::index()
    ============================================================ --}}
    <div class="kpi-grid" data-realtime-fragment="inventory-kpis" data-realtime-resource="inventory">

        {{-- Kartu: Total Produk --}}
        <div class="kpi-card primary fade-up">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-box"></i></span>
                <span class="kpi-label">Total Produk</span>
            </div>
            {{-- Tampilkan jumlah total produk dari database --}}
            <div class="kpi-value">{{ number_format($totalProducts) }}</div>
            <div class="kpi-sub">Jenis produk terdaftar</div>
        </div>

        {{-- Kartu: Total Stok Keseluruhan --}}
        <div class="kpi-card success fade-up">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-cubes"></i></span>
                <span class="kpi-label">Total Stok</span>
            </div>
            {{-- Total semua unit stok dari seluruh produk --}}
            <div class="kpi-value">{{ number_format($totalStock) }}</div>
            <div class="kpi-sub">Unit stok tersedia</div>
        </div>

        {{-- Kartu: Stok Rendah (peringatan) --}}
        <div class="kpi-card warning fade-up">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-triangle-exclamation"></i></span>
                <span class="kpi-label">Stok Rendah</span>
            </div>
            {{-- Jumlah produk dengan stok ≤ 10 unit --}}
            <div class="kpi-value">{{ number_format($lowStockCount) }}</div>
            <div class="kpi-sub">Produk perlu restock (≤10 unit)</div>
        </div>

        {{-- Kartu: Nilai Inventori --}}
        <div class="kpi-card danger fade-up">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-warehouse"></i></span>
                <span class="kpi-label">Nilai Inventori</span>
            </div>
            {{-- Total nilai inventori = SUM(harga beli × stok) --}}
            <div class="kpi-value">
                Rp {{ number_format($inventoryValue, 0, ',', '.') }}
            </div>
            <div class="kpi-sub">Nilai total stok (harga beli)</div>
        </div>

    </div>

    {{-- ============================================================
         TABEL DAFTAR PRODUK
    ============================================================ --}}
    <p class="section-title">
        <i class="fas fa-box-open" style="color:var(--icon-primary)"></i>
        Daftar Produk & Stok Utama
    </p>

    <div class="content-card fade-up">

        {{-- Header kartu: judul + tombol tambah produk baru --}}
        <div class="content-card-header">
            <span class="content-card-title">
                <i class="fas fa-table-list"></i>
                Stok Utama
            </span>
            {{-- Tombol membuka drawer form tambah produk --}}
            @if(Auth::user()->hasPermission('products.create'))<button type="button" class="btn-add" data-bs-toggle="modal" data-bs-target="#productCreateModal" aria-haspopup="dialog" aria-controls="productCreateModal">
                <i class="fas fa-plus"></i>
                Tambah Produk
            </button>@endif
        </div>

        {{-- ============================================================
             TOOLBAR — Pencarian dan Filter
        ============================================================ --}}
        <form method="GET" action="{{ route('products.index') }}" class="toolbar">
            <input type="hidden" name="tab" value="produk">
            <input type="hidden" name="category_search" value="{{ $categorySearch }}">
            @if(request('categories_page'))
                <input type="hidden" name="categories_page" value="{{ request('categories_page') }}">
            @endif

            {{-- Input pencarian berdasarkan nama produk --}}
            <div class="toolbar-search">
                <i class="fas fa-magnifying-glass search-icon"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Cari nama produk..."
                    value="{{ $search }}" {{-- Pertahankan nilai pencarian sebelumnya --}}
                >
            </div>

            {{-- Dropdown filter berdasarkan kategori --}}
            <select name="category_id">
                <option value="">Semua Kategori</option>
                {{-- Iterasi semua kategori yang tersedia --}}
                @foreach($categories as $category)
                    <option value="{{ $category->id }}"
                        {{-- Tandai opsi yang sedang dipilih --}}
                        {{ $categoryFilter == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            {{-- Tombol terapkan filter --}}
            <button type="submit" class="btn-add">
                <i class="fas fa-filter"></i> Filter
            </button>

            {{-- Tombol reset filter: hapus semua parameter pencarian --}}
            @if($search || $categoryFilter)
                <a href="{{ route('products.index', array_merge(request()->except(['search', 'category_id', 'products_page']), ['tab' => 'produk'])) }}" class="btn-add btn-reset reset-button">
                    <i class="fas fa-xmark"></i> Reset
                </a>
            @endif

        </form>

        {{-- ============================================================
             TABEL DATA PRODUK
        ============================================================ --}}
        <div class="content-card-body">
            <div style="overflow-x:auto;">
                <table class="data-table">

                    {{-- Header kolom tabel --}}
                    <thead>
                        <tr>
                            <th style="width:40px;">#</th>   {{-- Nomor urut --}}
                            <th>Produk</th>                   {{-- Nama & satuan --}}
                            <th>Kategori</th>                 {{-- Kategori produk --}}
                            <th>Harga Beli</th>               {{-- Harga modal pembelian --}}
                            <th>Harga Jual</th>               {{-- Harga yang ditawarkan ke pembeli --}}
                            <th>Stok</th>                     {{-- Jumlah stok saat ini --}}
                            <th style="width:120px;">Aksi</th>{{-- Tombol edit/hapus/stok --}}
                        </tr>
                    </thead>

                    <tbody data-realtime-fragment="inventory-table" data-realtime-resource="inventory">
                        {{-- ================================================
                             Tampilkan pesan jika tidak ada produk ditemukan
                        ================================================ --}}
                        @forelse($products as $index => $product)
                            <tr>
                                {{-- Nomor urut (mempertimbangkan halaman paginasi) --}}
                                <td style="color:var(--text-muted);font-size:0.75rem;">
                                    {{ $products->firstItem() + $index }}
                                </td>

                                {{-- Nama produk dengan avatar warna-warni --}}
                                <td>
                                    <div class="product-name-cell">
                                        {{-- Gunakan gambar produk jika tersedia; huruf awal menjadi fallback. --}}
                                        <div class="product-avatar"
                                            data-hue="{{ crc32($product->name) % 360 }}">
                                            @if($product->image)
                                                <img src="{{ asset('storage/' . $product->image) }}" alt="Gambar {{ $product->name }}">
                                            @else
                                                {{ strtoupper(substr($product->name, 0, 1)) }}
                                            @endif
                                        </div>
                                        <div>
                                            <div class="product-name-text">{{ $product->name }}</div>
                                            <div class="product-unit-text">Satuan: {{ $product->unit }}</div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Nama kategori produk (dari relasi) --}}
                                <td>
                                    @if($product->category)
                                        {{-- Tampilkan nama kategori jika ada --}}
                                        <span style="
                                            display:inline-block;
                                            padding:3px 10px;
                                            border-radius:6px;
                                            font-size:0.72rem;
                                            font-weight:600;
                                            background:rgba(var(--primary-rgb),.08);
                                            color:var(--primary);
                                        ">{{ $product->category->name }}</span>
                                    @else
                                        {{-- Tampilkan tanda strip jika tidak ada kategori --}}
                                        <span style="color:var(--text-muted)">—</span>
                                    @endif
                                </td>

                                {{-- Harga beli dalam format Rupiah --}}
                                <td>Rp {{ number_format($product->buy_price, 0, ',', '.') }}</td>

                                {{-- Harga jual dalam format Rupiah --}}
                                <td>Rp {{ number_format($product->sell_price, 0, ',', '.') }}</td>

                                {{-- Badge stok dengan warna berbeda berdasarkan kondisi --}}
                                <td>
                                    @if($product->stock == 0)
                                        {{-- Stok habis: tampilkan badge abu --}}
                                        <span class="stock-badge stock-empty status-color" data-status-color="empty">
                                            <i class="fas fa-circle-xmark" style="font-size:.65rem;"></i>
                                            Habis
                                        </span>
                                    @elseif($product->stock <= 10)
                                        {{-- Stok rendah: tampilkan badge merah dengan jumlah --}}
                                        <span class="stock-badge stock-low status-color" data-status-color="low">
                                            <i class="fas fa-triangle-exclamation" style="font-size:.65rem;"></i>
                                            {{ $product->stock }} {{ $product->unit }}
                                        </span>
                                    @else
                                        {{-- Stok normal: tampilkan badge hijau --}}
                                        <span class="stock-badge stock-ok status-color" data-status-color="normal">
                                            <i class="fas fa-circle-check" style="font-size:.65rem;"></i>
                                            {{ $product->stock }} {{ $product->unit }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Kolom aksi: edit, sesuaikan stok, hapus --}}
                                <td>
                                    <div style="display:flex;gap:5px;align-items:center;">

                                        {{-- Tombol Edit membuka drawer dengan data produk saat ini --}}
                                        @if(Auth::user()->hasPermission('products.update'))<button type="button"
                                           class="btn-action edit"
                                           title="Edit produk {{ $product->name }}" aria-label="Edit produk {{ $product->name }}"
                                           data-product-edit-trigger
                                           data-product-id="{{ $product->id }}"
                                           data-product-name="{{ $product->name }}"
                                           data-product-category="{{ $product->category_id }}"
                                           data-product-buy-price="{{ $product->buy_price }}"
                                           data-product-sell-price="{{ $product->sell_price }}"
                                           data-product-tax-rate="{{ $product->tax_rate }}"
                                           data-product-discount-rate="{{ $product->discount_rate }}"
                                           data-product-stock="{{ $product->stock }}"
                                           data-product-unit="{{ $product->unit }}"
                                           data-product-image="{{ $product->image ? asset('storage/' . $product->image) : '' }}"
                                           aria-haspopup="dialog" aria-controls="productEditModal">
                                            <i class="fas fa-pencil"></i>
                                        </button>@endif

                                        {{-- Tombol Sesuaikan Stok: buka modal --}}
                                        @if($canAddStock || ($canReduceStock && $product->stock > 0))<button type="button"
                                            class="btn-action stock"
                                            title="Sesuaikan stok {{ $product->name }}"
                                            aria-label="Sesuaikan stok {{ $product->name }}"
                                            aria-haspopup="dialog" aria-controls="stockModal"
                                            data-stock-adjust-trigger
                                            data-product-id="{{ $product->id }}"
                                            data-product-name="{{ e($product->name) }}"
                                            data-product-stock="{{ $product->stock }}"
                                            data-product-unit="{{ e($product->unit) }}"
                                        >
                                            <i class="fas fa-sliders"></i>
                                        </button>@endif

                                        {{-- Tombol Hapus: kirim form DELETE dengan konfirmasi --}}
                                        @if(Auth::user()->hasPermission('products.delete'))<form method="POST"
                                              action="{{ route('products.destroy', $product->id) }}"
                                              id="delete-form-{{ $product->id }}"
                                              style="display:inline;">
                                            @csrf       {{-- Token CSRF untuk keamanan --}}
                                            @method('DELETE') {{-- Override method menjadi DELETE --}}
                                            <button
                                                type="button"
                                                class="btn-action delete"
                                                title="Hapus Produk"
                                                data-delete-form-id="delete-form-{{ $product->id }}"
                                                data-product-name="{{ e($product->name) }}"
                                                data-product-id="{{ $product->id }}"
                                            >
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        </form>@endif

                                    </div>
                                </td>
                            </tr>

                        {{-- Tampilkan pesan jika hasil kosong --}}
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center; padding:40px; color:var(--text-muted);">
                                    <i class="fas fa-box-open" style="font-size:2rem; margin-bottom:12px; display:block; opacity:.4;"></i>
                                    @if($search || $categoryFilter)
                                        Tidak ada produk yang cocok dengan filter yang dipilih.
                                    @else
                                        Belum ada produk.@if(Auth::user()->hasPermission('products.create')) <button type="button" class="empty-add-product" data-bs-toggle="modal" data-bs-target="#productCreateModal" aria-haspopup="dialog" aria-controls="productCreateModal">Tambah produk pertama</button>.@endif
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>

        {{-- ============================================================
             PAGINASI — Navigasi halaman
        ============================================================ --}}
        @if($products->hasPages())
            <div class="pagination-wrapper">
                {{-- Info rentang data yang ditampilkan --}}
                <span class="pagination-info">
                    Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }}
                    dari {{ $products->total() }} produk
                </span>
                {{-- Link paginasi Laravel Bootstrap --}}
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif

    </div>{{-- /.content-card --}}

    {{-- ============================================================
         MODAL PENYESUAIAN STOK
         Ditampilkan saat admin mengklik ikon penyesuaian stok
    ============================================================ --}}
    @php($isEditFormPost = $productFormContext === 'edit')
    @php($isCreateFormPost = $productFormContext === 'create')
    @php($noProductErrors = new \Illuminate\Support\MessageBag())
    @php($isStockAdjustmentPost = $stockFormProduct !== null && session()->getOldInput('stock_adjustment_form') === '1')
    @php($stockFormErrors = $isStockAdjustmentPost ? $errors : $noProductErrors)
    @php($stockHint = $canAddStock && $canReduceStock
        ? 'Angka positif menambah stok, angka negatif mengurangi stok.'
        : ($canAddStock ? 'Masukkan angka positif untuk menambah stok.' : 'Masukkan angka negatif untuk mengurangi stok.'))
    @if($canAddStock || $canReduceStock)
    <div class="modal fade product-side-sheet product-stock-sheet" id="stockModal" tabindex="-1" aria-labelledby="stock-adjust-title" aria-hidden="true"
        data-auto-open="{{ $isStockAdjustmentPost ? 'true' : 'false' }}">
        <div class="modal-dialog product-side-sheet-panel product-stock-sheet-panel">
            <div class="modal-content">
                <section class="product-create-page">
                    <header class="pc-drawer-header">
                        <div>
                            <h2 id="stock-adjust-title">Sesuaikan stok</h2>
                            <p data-stock-product-info>{{ $stockFormProduct ? $stockFormProduct->name . '. Stok saat ini ' . $stockFormProduct->stock . ' ' . $stockFormProduct->unit . '.' : 'Perbarui jumlah stok produk.' }}</p>
                        </div>
                        <button type="button" class="pc-modal-close" data-bs-dismiss="modal" aria-label="Tutup form penyesuaian stok"><i class="fas fa-xmark" aria-hidden="true"></i></button>
                    </header>
                    <form id="adjustStockForm" class="pc-form" data-adjust-stock-form data-update-url="{{ url('/products') }}"
                        method="POST" action="{{ $stockFormProduct ? route('products.adjust-stock', $stockFormProduct) : '' }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="stock_adjustment_form" value="1">
                        <input type="hidden" name="stock_product_id" value="{{ $stockFormProduct?->id }}">
                        <div class="product-stock-body">
                            @if($stockFormErrors->any())
                                <div class="pc-form-errors" role="alert" aria-labelledby="stock-adjust-error-title" tabindex="-1">
                                    <h2 id="stock-adjust-error-title">Periksa jumlah penyesuaian</h2>
                                    <ul>@foreach($stockFormErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                                </div>
                            @endif
                            <section class="pc-card" aria-labelledby="stock-adjust-fields-title">
                                <div class="pc-card-header">
                                    <span class="pc-section-icon" aria-hidden="true"><i class="fas fa-sliders"></i></span>
                                    <div>
                                        <h2 class="pc-section-heading" id="stock-adjust-fields-title">Perubahan stok</h2>
                                        <p class="pc-section-description">Masukkan selisih stok dalam satuan produk.</p>
                                    </div>
                                </div>
                                <div class="pc-card-body">
                                    <div class="pc-field">
                                        <label for="stockAdjustInput" class="pc-field-label">Jumlah penyesuaian <span class="pc-required">*</span></label>
                                        <input type="number" name="adjustment" id="stockAdjustInput"
                                            class="pc-input {{ $stockFormErrors->has('adjustment') ? 'is-invalid' : '' }}"
                                            placeholder="{{ $canAddStock && $canReduceStock ? 'Contoh: 25 atau -5' : ($canAddStock ? 'Contoh: 25' : 'Contoh: -5') }}"
                                            step="1" required data-stock-adjustment-input
                                            value="{{ $isStockAdjustmentPost ? old('adjustment') : '' }}"
                                            aria-describedby="stock-adjustment-hint{{ $stockFormErrors->has('adjustment') ? ' stock-adjustment-error' : '' }}"
                                            @if($stockFormErrors->has('adjustment')) aria-invalid="true" @endif
                                            @if($canAddStock && !$canReduceStock) min="1" @elseif(!$canAddStock && $canReduceStock) max="-1" @endif>
                                        <p class="pc-field-help" id="stock-adjustment-hint"><i class="fas fa-circle-info" aria-hidden="true"></i> {{ $stockHint }} Stok tidak dapat kurang dari nol.</p>
                                        @if($stockFormErrors->has('adjustment'))
                                            <p class="pc-field-error" id="stock-adjustment-error" data-stock-adjustment-error><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $stockFormErrors->first('adjustment') }}</p>
                                        @endif
                                    </div>
                                </div>
                            </section>
                        </div>
                        <div class="pc-form-actions">
                            <button type="button" class="pc-action-button pc-action-button--secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="pc-action-button pc-action-button--primary"><i class="fas fa-check" aria-hidden="true"></i> Simpan penyesuaian</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
    @endif

    @if(Auth::user()->hasPermission('products.create'))
        <div class="modal fade product-side-sheet" id="productCreateModal" tabindex="-1" aria-labelledby="product-create-title" aria-hidden="true"
            data-inline-modal data-auto-open="{{ $isCreateFormPost || request()->query('create') === '1' ? 'true' : 'false' }}">
            <div class="modal-dialog product-side-sheet-panel">
                <div class="modal-content">
                    <section class="product-create-page">
                        <header class="pc-drawer-header">
                            <div>
                                <h2 id="product-create-title">Tambah produk</h2>
                                <p>Masukkan informasi produk, harga, dan stok awal.</p>
                            </div>
                            <button type="button" class="pc-modal-close" data-bs-dismiss="modal" aria-label="Tutup form tambah produk"><i class="fas fa-xmark" aria-hidden="true"></i></button>
                        </header>
                        @include('products._form', [
                            'isEditing' => false,
                            'formPrefix' => 'product-create',
                            'formAction' => route('products.store'),
                            'formErrors' => $isCreateFormPost ? $errors : $noProductErrors,
                            'useOldInput' => $isCreateFormPost,
                            'dismissOnCancel' => true,
                        ])
                    </section>
                </div>
            </div>
        </div>
    @endif

    @if(Auth::user()->hasPermission('products.update'))
        <div class="modal fade product-side-sheet" id="productEditModal" tabindex="-1" aria-labelledby="product-edit-title" aria-hidden="true"
            data-inline-modal data-auto-open="{{ $editProduct && ($isEditFormPost || request()->query('edit')) ? 'true' : 'false' }}">
            <div class="modal-dialog product-side-sheet-panel">
                <div class="modal-content">
                    <section class="product-create-page">
                        <header class="pc-drawer-header">
                            <div>
                                <h2 id="product-edit-title">Edit produk</h2>
                                <p data-product-edit-subtitle>{{ $editProduct?->name ?? 'Perbarui informasi produk.' }}</p>
                            </div>
                            <button type="button" class="pc-modal-close" data-bs-dismiss="modal" aria-label="Tutup form edit produk"><i class="fas fa-xmark" aria-hidden="true"></i></button>
                        </header>
                        @include('products._form', [
                            'product' => $editProduct,
                            'isEditing' => true,
                            'formPrefix' => 'product-edit',
                            'formAction' => $editProduct ? route('products.update', $editProduct) : route('products.index'),
                            'formErrors' => $isEditFormPost ? $errors : $noProductErrors,
                            'useOldInput' => $isEditFormPost,
                            'dismissOnCancel' => true,
                        ])
                    </section>
                </div>
            </div>
        </div>
    @endif

    @else
        @include('categories._panel')
    @endif

@endsection

{{-- =====================================================
     JavaScript Halaman Produk
===================================================== --}}
@section('js')
    {{-- Script eksternal halaman produk (defer agar DOM tersedia) --}}
    <script src="{{ asset('js/products/index.js') }}?v=2" defer></script>
    @if($activeTab === 'produk')
        <script src="{{ asset('js/products/form.js') }}?v=2" defer></script>
    @endif
@endsection
