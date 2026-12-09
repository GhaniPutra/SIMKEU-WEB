@extends('layouts.app')

@php
    $isEditing = $event->exists;
    $backUrl = Auth::user()->hasPermission('events.view') ? route('events.index') : route('home');
@endphp

@section('title', ($isEditing ? 'Ubah Event' : 'Buat Event').' | SIMKEU')
@section('page-title', $isEditing ? 'Ubah Event' : 'Buat Event')
@section('breadcrumb', 'Event / '.($isEditing ? 'Ubah Event' : 'Event Baru'))

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/events/events.css') }}?v=7">
@endsection

@section('content')
<div class="ev-page">
    <header class="ev-hero-header">
        <div class="ev-hero-copy">
            <h1>{{ $isEditing ? 'Ubah event' : 'Buat event' }}</h1>
            <p>Atur detail agenda, masa berlaku, dan produk yang mendapat harga promo selama event berlangsung.</p>
        </div>
        <div class="ev-hero-actions">
            <a class="ev-btn ev-btn--secondary" href="{{ $backUrl }}">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span>{{ Auth::user()->hasPermission('events.view') ? 'Kembali ke daftar' : 'Kembali' }}</span>
            </a>
        </div>
    </header>

    @if($errors->any())
        <div class="ev-error-summary" role="alert" tabindex="-1" aria-labelledby="event-error-title" data-error-summary>
            <h2 id="event-error-title">Periksa data yang ditandai</h2>
            <ul>
                @foreach($errors->keys() as $errorKey)
                    <li><a href="#{{ str_replace('.', '-', $errorKey) }}">{{ $errors->first($errorKey) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(session('error'))
        <div class="ev-alert ev-alert--error" role="alert">
            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <form class="ev-form" method="POST" action="{{ $isEditing ? route('events.update', $event) : route('events.store') }}" data-loading-form data-loading-label="Menyimpan..." data-event-form>
        @csrf
        @if($isEditing) @method('PUT') @endif

        <div class="ev-form-layout">
            <div class="ev-form-main">
                <section class="content-card ev-panel" aria-labelledby="event-details-title">
                    <div class="ev-panel-toolbar">
                        <div class="ev-panel-title-group">
                            <h2 id="event-details-title">Informasi event</h2>
                            <p>Periode berakhir harus sama atau setelah periode mulai.</p>
                        </div>
                    </div>

                    <div class="ev-form-grid">
                        <div class="ev-field ev-field--wide">
                            <label for="name">Nama event <span aria-hidden="true">*</span></label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                maxlength="150"
                                value="{{ old('name', $event->name) }}"
                                required
                                placeholder="Contoh: Promo Akhir Pekan Toko"
                                @class(['is-invalid' => $errors->has('name')])
                                aria-describedby="name-help{{ $errors->has('name') ? ' name-error' : '' }}"
                            >
                            <small id="name-help">Maksimal 150 karakter. Nama ini akan tampil di POS dan daftar peserta.</small>
                            @error('name')<span class="ev-field-error" id="name-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="ev-field ev-field--wide">
                            <label for="description">Deskripsi <span class="ev-optional">Opsional</span></label>
                            <textarea
                                id="description"
                                name="description"
                                rows="3"
                                maxlength="5000"
                                placeholder="Catatan singkat mengenai ketentuan atau tema event..."
                                aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}"
                            >{{ old('description', $event->description) }}</textarea>
                            <small id="description-help">Membantu kasir dan pemilik memahami tujuan promo.</small>
                            @error('description')<span class="ev-field-error" id="description-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="ev-field">
                            <label for="start_date">Tanggal mulai <span aria-hidden="true">*</span></label>
                            <input
                                id="start_date"
                                name="start_date"
                                type="date"
                                value="{{ old('start_date', $event->start_date?->format('Y-m-d')) }}"
                                required
                                @class(['is-invalid' => $errors->has('start_date')])
                                aria-describedby="start-date-help{{ $errors->has('start_date') ? ' start_date-error' : '' }}"
                            >
                            <small id="start-date-help">Tanggal mulai berlaku.</small>
                            @error('start_date')<span class="ev-field-error" id="start_date-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="ev-field">
                            <label for="end_date">Tanggal berakhir <span aria-hidden="true">*</span></label>
                            <input
                                id="end_date"
                                name="end_date"
                                type="date"
                                value="{{ old('end_date', $event->end_date?->format('Y-m-d')) }}"
                                required
                                @class(['is-invalid' => $errors->has('end_date')])
                                aria-describedby="end-date-help{{ $errors->has('end_date') ? ' end_date-error' : '' }}"
                            >
                            <small id="end-date-help">Event dinonaktifkan otomatis setelah tanggal ini lewat.</small>
                            @error('end_date')<span class="ev-field-error" id="end_date-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="ev-field ev-field--wide">
                            <label for="status">Status event <span aria-hidden="true">*</span></label>
                            <select
                                id="status"
                                name="status"
                                required
                                @class(['is-invalid' => $errors->has('status')])
                                aria-describedby="status-help{{ $errors->has('status') ? ' status-error' : '' }}"
                            >
                                <option value="inactive" @selected(old('status', $event->status ?? 'inactive') === 'inactive')>Nonaktif (simpan sebagai draf / arsip)</option>
                                <option value="active" @selected(old('status', $event->status ?? 'inactive') === 'active')>Aktif (terapkan di toko ini)</option>
                            </select>
                            <small id="status-help">Mengaktifkan event ini akan menonaktifkan event aktif lain di toko Anda secara otomatis.</small>
                            @error('status')<span class="ev-field-error" id="status-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </section>

                <section class="content-card ev-panel" aria-labelledby="promotion-title">
                    <div class="ev-panel-toolbar">
                        <div class="ev-panel-title-group">
                            <h2 id="promotion-title">Produk promo</h2>
                            <p>Centang produk yang didiskon lalu tentukan persentase atau nominal potongan dari harga jual.</p>
                        </div>

                        @if($products->isNotEmpty())
                            <div class="ev-promo-tools">
                                <div class="ev-search-input-wrap ev-search-input-wrap--compact">
                                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                                    <label class="visually-hidden" for="promo-product-search">Cari produk promo</label>
                                    <input id="promo-product-search" type="search" placeholder="Cari produk..." data-promo-search>
                                </div>
                                <label class="ev-toggle-check">
                                    <input type="checkbox" data-promo-only-selected>
                                    <span>Hanya dipilih</span>
                                </label>
                            </div>
                        @endif
                    </div>

                    @if($products->isEmpty())
                        <div class="ev-empty-state">
                            <span class="ev-empty-icon" aria-hidden="true"><i class="fas fa-box-open"></i></span>
                            <h3>Belum ada produk di toko ini</h3>
                            <p>Tambahkan produk terlebih dahulu sebelum menentukan diskon untuk event.</p>
                            @if(Auth::user()->hasPermission('products.view') && Auth::user()->hasPermission('dashboard.view'))
                                <a class="ev-btn ev-btn--secondary" href="{{ route('products.index') }}">Buka daftar produk</a>
                            @endif
                        </div>
                    @else
                        <div class="ev-table-wrap">
                            <table class="ev-table ev-promotion-table">
                                <thead>
                                    <tr>
                                        <th scope="col" class="ev-col-check">Pilih</th>
                                        <th scope="col">Produk &amp; Harga Normal</th>
                                        <th scope="col">Jenis diskon</th>
                                        <th scope="col">Nilai diskon</th>
                                        <th scope="col">Estimasi harga</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($products as $index => $product)
                                        @php
                                            $oldRow = old('promotions.'.$index);
                                            $existing = $selectedPromotions->get($product->id);
                                            $isSelected = is_array($oldRow)
                                                ? filter_var($oldRow['selected'] ?? false, FILTER_VALIDATE_BOOLEAN)
                                                : (bool) $existing;
                                            $discountType = $oldRow['discount_type'] ?? $existing?->discount_type ?? 'percentage';
                                            $discountValue = $oldRow['discount_value'] ?? $existing?->discount_value ?? '';
                                        @endphp
                                        <tr data-promo-row data-product-name="{{ mb_strtolower($product->name) }}" data-sell-price="{{ (float) $product->sell_price }}" @class(['is-selected' => $isSelected])>
                                            <td data-label="Pilih">
                                                <input type="hidden" name="promotions[{{ $index }}][product_id]" value="{{ $product->id }}">
                                                <input
                                                    class="ev-checkbox"
                                                    id="promotions-{{ $index }}-selected"
                                                    type="checkbox"
                                                    name="promotions[{{ $index }}][selected]"
                                                    value="1"
                                                    @checked($isSelected)
                                                    aria-label="Pilih {{ $product->name }} untuk promo"
                                                    data-promo-check
                                                >
                                            </td>
                                            <td data-label="Produk">
                                                <label class="ev-product-label" for="promotions-{{ $index }}-selected">{{ $product->name }}</label>
                                                <span class="ev-cell-secondary ev-tabular">Harga jual: Rp {{ number_format((float) $product->sell_price, 0, ',', '.') }}</span>
                                            </td>
                                            <td data-label="Jenis diskon">
                                                <label class="visually-hidden" for="promotions-{{ $index }}-discount_type">Jenis diskon untuk {{ $product->name }}</label>
                                                <select
                                                    id="promotions-{{ $index }}-discount_type"
                                                    name="promotions[{{ $index }}][discount_type]"
                                                    @class(['is-invalid' => $errors->has('promotions.'.$index.'.discount_type')])
                                                    aria-describedby="promotions-{{ $index }}-discount_type-error"
                                                    data-promo-type
                                                >
                                                    <option value="percentage" @selected($discountType === 'percentage')>Persentase (%)</option>
                                                    <option value="fixed" @selected($discountType === 'fixed')>Nominal (Rp)</option>
                                                </select>
                                                @error('promotions.'.$index.'.discount_type')<span class="ev-field-error" id="promotions-{{ $index }}-discount_type-error">{{ $message }}</span>@enderror
                                            </td>
                                            <td data-label="Nilai diskon">
                                                <label class="visually-hidden" for="promotions-{{ $index }}-discount_value">Nilai diskon untuk {{ $product->name }}</label>
                                                <input
                                                    id="promotions-{{ $index }}-discount_value"
                                                    name="promotions[{{ $index }}][discount_value]"
                                                    type="number"
                                                    min="0.01"
                                                    step="0.01"
                                                    value="{{ $discountValue }}"
                                                    placeholder="0"
                                                    @class(['is-invalid' => $errors->has('promotions.'.$index.'.discount_value')])
                                                    aria-describedby="promotions-{{ $index }}-discount_value-help{{ $errors->has('promotions.'.$index.'.discount_value') ? ' promotions-'.$index.'-discount_value-error' : '' }}"
                                                    data-promo-value
                                                >
                                                <small id="promotions-{{ $index }}-discount_value-help">Persentase maks. 100.</small>
                                                @error('promotions.'.$index.'.discount_value')<span class="ev-field-error" id="promotions-{{ $index }}-discount_value-error">{{ $message }}</span>@enderror
                                            </td>
                                            <td data-label="Estimasi harga" class="ev-tabular">
                                                <span class="ev-promo-preview" data-promo-preview>Normal</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="ev-empty-state ev-empty-state--inline" data-promo-empty hidden>
                            <h3>Produk tidak ditemukan</h3>
                            <p>Tidak ada produk yang cocok dengan filter pencarian promo Anda.</p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Sidebar ringkasan live agar pengguna tetap punya orientasi saat mengatur banyak produk --}}
            <aside class="ev-form-sidebar">
                <section class="content-card ev-summary-card" aria-labelledby="ev-summary-title">
                    <div class="ev-summary-header">
                        <h2 id="ev-summary-title">Ringkasan pengaturan</h2>
                    </div>
                    <div class="ev-summary-body">
                        <dl class="ev-summary-list">
                            <div>
                                <dt>Nama event</dt>
                                <dd data-summary-name>{{ old('name', $event->name) ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Status</dt>
                                <dd>
                                    <span class="ev-status-chip status-color" data-status-color="neutral" data-summary-status>
                                        {{ old('status', $event->status ?? 'inactive') === 'active' ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt>Durasi periode</dt>
                                <dd class="ev-tabular" data-summary-duration>Pilih tanggal mulai &amp; berakhir</dd>
                            </div>
                            <div>
                                <dt>Produk promo dipilih</dt>
                                <dd class="ev-tabular" data-summary-promos>0 produk</dd>
                            </div>
                        </dl>

                        <div class="ev-summary-actions">
                            <button class="ev-btn ev-btn--primary ev-btn--full" type="submit" data-submit-label>
                                {{ $isEditing ? 'Simpan perubahan' : 'Simpan event' }}
                            </button>
                            <a class="ev-btn ev-btn--secondary ev-btn--full" href="{{ $backUrl }}">Batal</a>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </form>
</div>
<script src="{{ asset('js/events/events.js') }}?v=2" defer></script>
@endsection
