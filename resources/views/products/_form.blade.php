@php($product = $product ?? null)
@php($isEditing = $isEditing ?? $product !== null)
@php($formPrefix = $formPrefix ?? 'product')
@php($formErrors = $formErrors ?? $errors)
@php($useOldInput = $useOldInput ?? true)
@php($formAction = $formAction ?? route('products.store'))
@php($dismissOnCancel = $dismissOnCancel ?? false)
@php($cancelUrl = $cancelUrl ?? route('products.index'))

<form class="pc-form" data-product-form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" @if($isEditing)data-update-url="{{ url('/products') }}"@endif>
    @csrf
    @if($isEditing)
        @method('PUT')
        <input type="hidden" name="edit_product_id" value="{{ old('edit_product_id', $product?->id) }}">
    @endif
    <input type="hidden" name="product_form" value="{{ $isEditing ? 'edit' : 'create' }}">

    <div class="pc-form-layout">
        <div class="pc-main-column">
            @if($formErrors->any())
                <div class="pc-form-errors" role="alert" aria-labelledby="{{ $formPrefix }}-error-title" tabindex="-1">
                    <h2 id="{{ $formPrefix }}-error-title">Periksa kembali isian produk</h2>
                    <ul>@foreach($formErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <section class="pc-card" aria-labelledby="{{ $formPrefix }}-identity-heading">
                <div class="pc-card-header">
                    <span class="pc-section-icon" aria-hidden="true"><i class="fas fa-tag"></i></span>
                    <div>
                        <h2 class="pc-section-heading" id="{{ $formPrefix }}-identity-heading">Identitas produk</h2>
                        <p class="pc-section-description">Nama dan kategori produk.</p>
                    </div>
                </div>
                <div class="pc-card-body">
                    <div class="pc-field-grid pc-identity-grid">
                        <div class="pc-field">
                            <label for="{{ $formPrefix }}-name" class="pc-field-label">Nama produk <span class="pc-required">*</span></label>
                            <input type="text" id="{{ $formPrefix }}-name" name="name"
                                class="pc-input {{ $formErrors->has('name') ? 'is-invalid' : '' }}"
                                placeholder="Contoh: Beras Premium 5 kg"
                                value="{{ $useOldInput ? old('name', $product?->name ?? '') : ($product?->name ?? '') }}"
                                required maxlength="200" data-product-field="name"
                                @if($formErrors->has('name')) aria-invalid="true" aria-describedby="{{ $formPrefix }}-name-error" @endif>
                            @if($formErrors->has('name'))<p class="pc-field-error" id="{{ $formPrefix }}-name-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first('name') }}</p>@endif
                        </div>

                        <div class="pc-field">
                            <label for="{{ $formPrefix }}-category" class="pc-field-label">Kategori <span class="pc-optional">Opsional</span></label>
                            <select id="{{ $formPrefix }}-category" name="category_id" class="pc-select {{ $formErrors->has('category_id') ? 'is-invalid' : '' }}"
                                data-product-field="category_id"
                                @if($formErrors->has('category_id')) aria-invalid="true" aria-describedby="{{ $formPrefix }}-category-error" @endif>
                                <option value="">Tanpa kategori</option>
                                @forelse($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) ($useOldInput ? old('category_id', $product?->category_id ?? '') : ($product?->category_id ?? '')) === (string) $category->id)>{{ $category->name }}</option>
                                @empty
                                    <option disabled>Belum ada kategori</option>
                                @endforelse
                            </select>
                            @if($formErrors->has('category_id'))<p class="pc-field-error" id="{{ $formPrefix }}-category-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first('category_id') }}</p>@endif
                            @if((Auth::user()->hasPermission('categories.view') || Auth::user()->hasPermission('categories.create')) && Auth::user()->hasPermission('dashboard.view'))
                                <p class="pc-category-shortcut">Kategori belum tersedia? <a href="{{ route('categories.index') }}" target="_blank" rel="noopener">Tambah kategori <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="pc-card" aria-labelledby="{{ $formPrefix }}-pricing-heading">
                <div class="pc-card-header">
                    <span class="pc-section-icon" aria-hidden="true"><i class="fas fa-tags"></i></span>
                    <div>
                        <h2 class="pc-section-heading" id="{{ $formPrefix }}-pricing-heading">Harga dan tarif</h2>
                        <p class="pc-section-description">Harga beli, harga jual, pajak, dan diskon.</p>
                    </div>
                </div>
                <div class="pc-card-body">
                    <div class="pc-field-grid">
                        @foreach(['buy_price' => 'Harga beli', 'sell_price' => 'Harga jual'] as $field => $label)
                            <div class="pc-field">
                                <label for="{{ $formPrefix }}-{{ $field }}" class="pc-field-label">{{ $label }} <span class="pc-required">*</span></label>
                                <div class="pc-input-group">
                                    <input type="number" id="{{ $formPrefix }}-{{ $field }}" name="{{ $field }}"
                                        class="pc-input {{ $formErrors->has($field) ? 'is-invalid' : '' }}"
                                        placeholder="0" value="{{ $useOldInput ? old($field, $product?->{$field} ?? 0) : ($product?->{$field} ?? 0) }}"
                                        min="0" step="100" required data-product-field="{{ $field }}"
                                        @if($formErrors->has($field)) aria-invalid="true" aria-describedby="{{ $formPrefix }}-{{ $field }}-error" @endif>
                                    <span class="pc-input-suffix" aria-hidden="true">Rp</span>
                                </div>
                                @if($formErrors->has($field))<p class="pc-field-error" id="{{ $formPrefix }}-{{ $field }}-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first($field) }}</p>@endif
                            </div>
                        @endforeach

                        @foreach(['tax_rate' => 'Pajak', 'discount_rate' => 'Diskon'] as $field => $label)
                            <div class="pc-field">
                                <label for="{{ $formPrefix }}-{{ $field }}" class="pc-field-label">{{ $label }} <span class="pc-optional">Opsional</span></label>
                                <div class="pc-input-group">
                                    <input type="number" id="{{ $formPrefix }}-{{ $field }}" name="{{ $field }}"
                                        class="pc-input {{ $formErrors->has($field) ? 'is-invalid' : '' }}"
                                        placeholder="0" value="{{ $useOldInput ? old($field, $product?->{$field} ?? 0) : ($product?->{$field} ?? 0) }}"
                                        min="0" max="100" step="0.01" data-product-field="{{ $field }}"
                                        @if($formErrors->has($field)) aria-invalid="true" aria-describedby="{{ $formPrefix }}-{{ $field }}-error" @endif>
                                    <span class="pc-input-suffix" aria-hidden="true">%</span>
                                </div>
                                @if($formErrors->has($field))<p class="pc-field-error" id="{{ $formPrefix }}-{{ $field }}-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first($field) }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <aside class="pc-side-column" aria-label="Stok dan gambar produk">
            <section class="pc-card" aria-labelledby="{{ $formPrefix }}-stock-heading">
                <div class="pc-card-header">
                    <span class="pc-section-icon" aria-hidden="true"><i class="fas fa-boxes-stacked"></i></span>
                    <div>
                        <h2 class="pc-section-heading" id="{{ $formPrefix }}-stock-heading">{{ $isEditing ? 'Stok produk' : 'Stok awal' }}</h2>
                        <p class="pc-section-description">Jumlah dan satuan inventori.</p>
                    </div>
                </div>
                <div class="pc-card-body">
                    @if($isEditing)
                        <p class="stock-info-banner" data-product-stock-note @if(!$product) hidden @endif>
                            Stok saat ini: <strong>{{ $product?->stock }} {{ $product?->unit }}</strong>. Untuk penyesuaian bertahap, gunakan tombol Sesuaikan Stok.
                        </p>
                    @endif
                    <div class="pc-field-grid pc-stock-grid">
                        <div class="pc-field">
                            <label for="{{ $formPrefix }}-stock" class="pc-field-label">Jumlah <span class="pc-required">*</span></label>
                            <input type="number" id="{{ $formPrefix }}-stock" name="stock"
                                class="pc-input {{ $formErrors->has('stock') ? 'is-invalid' : '' }}"
                                placeholder="0" value="{{ $useOldInput ? old('stock', $product?->stock ?? 0) : ($product?->stock ?? 0) }}"
                                min="0" required data-product-field="stock"
                                @if($formErrors->has('stock')) aria-invalid="true" aria-describedby="{{ $formPrefix }}-stock-error" @endif>
                            @if($formErrors->has('stock'))<p class="pc-field-error" id="{{ $formPrefix }}-stock-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first('stock') }}</p>@endif
                        </div>
                        <div class="pc-field">
                            <label for="{{ $formPrefix }}-unit" class="pc-field-label">Satuan <span class="pc-required">*</span></label>
                            <select id="{{ $formPrefix }}-unit" name="unit" class="pc-select {{ $formErrors->has('unit') ? 'is-invalid' : '' }}"
                                required data-product-field="unit"
                                @if($formErrors->has('unit')) aria-invalid="true" aria-describedby="{{ $formPrefix }}-unit-error" @endif>
                                @foreach(['pcs' => 'pcs (unit)', 'kg' => 'kg (kilogram)', 'gram' => 'gram', 'liter' => 'liter', 'ml' => 'ml (mililiter)', 'dus' => 'dus (kotak)', 'lusin' => 'lusin', 'pack' => 'pack', 'botol' => 'botol', 'porsi' => 'porsi'] as $value => $label)
                                    <option value="{{ $value }}" @selected((string) ($useOldInput ? old('unit', $product?->unit ?? 'pcs') : ($product?->unit ?? 'pcs')) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($formErrors->has('unit'))<p class="pc-field-error" id="{{ $formPrefix }}-unit-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first('unit') }}</p>@endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="pc-card" aria-labelledby="{{ $formPrefix }}-image-heading">
                <div class="pc-card-header">
                    <span class="pc-section-icon" aria-hidden="true"><i class="fas fa-image"></i></span>
                    <div>
                        <h2 class="pc-section-heading" id="{{ $formPrefix }}-image-heading">Gambar produk</h2>
                        <p class="pc-section-description">JPEG, PNG, atau WEBP, maksimal 2 MB.</p>
                    </div>
                </div>
                <div class="pc-card-body">
                    <label class="pc-upload-zone" for="{{ $formPrefix }}-image" data-product-image-zone>
                        <span class="pc-upload-content" data-product-image-preview>
                            @if($product?->image)
                                <img class="pc-upload-preview" src="{{ asset('storage/' . $product->image) }}" alt="Gambar {{ $product->name }}">
                            @else
                                <span class="pc-upload-icon" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></span>
                                <span class="pc-upload-title">Pilih gambar produk</span>
                                <span class="pc-upload-description">JPEG, PNG, atau WEBP<br>Maksimal 2 MB</span>
                            @endif
                        </span>
                        <input class="pc-file-input" type="file" id="{{ $formPrefix }}-image" name="image"
                            accept="image/jpeg,image/png,image/jpg,image/webp" data-product-image-input
                            @if($formErrors->has('image')) aria-invalid="true" aria-describedby="{{ $formPrefix }}-image-error" @endif>
                    </label>
                    @if($formErrors->has('image'))<p class="pc-field-error" id="{{ $formPrefix }}-image-error"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $formErrors->first('image') }}</p>@endif
                </div>
            </section>
        </aside>
    </div>

    <div class="pc-form-actions">
        @if($dismissOnCancel)
            <button type="button" class="pc-action-button pc-action-button--secondary" data-bs-dismiss="modal">Batal</button>
        @else
            <a href="{{ $cancelUrl }}" class="pc-action-button pc-action-button--secondary">Batal</a>
        @endif
        <button type="submit" class="pc-action-button pc-action-button--primary">
            <i class="fas fa-floppy-disk" aria-hidden="true"></i>
            {{ $isEditing ? 'Simpan perubahan' : 'Simpan produk' }}
        </button>
    </div>
</form>
