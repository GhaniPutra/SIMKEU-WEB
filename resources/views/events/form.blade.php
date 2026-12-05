@extends('layouts.app')

@php
    $isEditing = $event->exists;
    $backUrl = Auth::user()->hasPermission('events.view') ? route('events.index') : route('home');
@endphp

@section('title', ($isEditing ? 'Ubah Event' : 'Buat Event').' | SIMKEU')
@section('page-title', $isEditing ? 'Ubah Event' : 'Buat Event')
@section('breadcrumb', 'Event / '.($isEditing ? 'Ubah Event' : 'Event Baru'))

@section('css')
    <link rel="stylesheet" href="{{ asset('css/events/events.css') }}">
@endsection

@section('content')
<div class="event-page">
    <header class="event-page-heading">
        <div>
            <h1>{{ $isEditing ? 'Ubah event' : 'Buat event' }}</h1>
            <p>Isi periode event dan pilih produk yang mendapat diskon.</p>
        </div>
        <a class="event-secondary-button" href="{{ $backUrl }}">{{ Auth::user()->hasPermission('events.view') ? 'Kembali ke daftar' : 'Kembali' }}</a>
    </header>

    @if($errors->any())
        <div class="event-error-summary" role="alert" tabindex="-1" aria-labelledby="event-error-title" data-error-summary>
            <h2 id="event-error-title">Periksa data yang ditandai</h2>
            <ul>
                @foreach($errors->keys() as $errorKey)
                    <li><a href="#{{ str_replace('.', '-', $errorKey) }}">{{ $errors->first($errorKey) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(session('error'))
        <div class="event-alert event-alert--error" role="alert">{{ session('error') }}</div>
    @endif

    <form class="event-form" method="POST" action="{{ $isEditing ? route('events.update', $event) : route('events.store') }}" data-loading-form data-loading-label="Menyimpan...">
        @csrf
        @if($isEditing) @method('PUT') @endif

        <section class="event-panel" aria-labelledby="event-details-title">
            <div class="event-panel-heading">
                <div>
                    <h2 id="event-details-title">Informasi event</h2>
                    <p>Periode berakhir harus sama atau setelah periode mulai.</p>
                </div>
            </div>
            <div class="event-form-grid">
                <div class="event-field event-field--wide">
                    <label for="name">Nama event <span aria-hidden="true">*</span></label>
                    <input id="name" name="name" type="text" maxlength="150" value="{{ old('name', $event->name) }}" required @class(['is-invalid' => $errors->has('name')]) aria-describedby="name-help{{ $errors->has('name') ? ' name-error' : '' }}">
                    <small id="name-help">Contoh: Promo Ulang Tahun Toko.</small>
                    @error('name')<span class="event-field-error" id="name-error">{{ $message }}</span>@enderror
                </div>
                <div class="event-field event-field--wide">
                    <label for="description">Deskripsi <span class="event-optional">Opsional</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="5000" aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}">{{ old('description', $event->description) }}</textarea>
                    <small id="description-help">Catatan singkat untuk menjelaskan event.</small>
                    @error('description')<span class="event-field-error" id="description-error">{{ $message }}</span>@enderror
                </div>
                <div class="event-field">
                    <label for="start_date">Tanggal mulai <span aria-hidden="true">*</span></label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $event->start_date?->format('Y-m-d')) }}" required @class(['is-invalid' => $errors->has('start_date')]) aria-describedby="start-date-help{{ $errors->has('start_date') ? ' start_date-error' : '' }}">
                    <small id="start-date-help">Tanggal mulai berlaku.</small>
                    @error('start_date')<span class="event-field-error" id="start_date-error">{{ $message }}</span>@enderror
                </div>
                <div class="event-field">
                    <label for="end_date">Tanggal berakhir <span aria-hidden="true">*</span></label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $event->end_date?->format('Y-m-d')) }}" required @class(['is-invalid' => $errors->has('end_date')]) aria-describedby="end-date-help{{ $errors->has('end_date') ? ' end_date-error' : '' }}">
                    <small id="end-date-help">Event dinonaktifkan setelah tanggal ini.</small>
                    @error('end_date')<span class="event-field-error" id="end_date-error">{{ $message }}</span>@enderror
                </div>
                <div class="event-field">
                    <label for="status">Status awal <span aria-hidden="true">*</span></label>
                    <select id="status" name="status" required @class(['is-invalid' => $errors->has('status')]) aria-describedby="status-help{{ $errors->has('status') ? ' status-error' : '' }}">
                        <option value="inactive" @selected(old('status', $event->status ?? 'inactive') === 'inactive')>Nonaktif</option>
                        <option value="active" @selected(old('status', $event->status ?? 'inactive') === 'active')>Aktif</option>
                    </select>
                    <small id="status-help">Mengaktifkan event akan menonaktifkan event aktif lain di toko ini.</small>
                    @error('status')<span class="event-field-error" id="status-error">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>

        <section class="event-panel" aria-labelledby="promotion-title">
            <div class="event-panel-heading">
                <div>
                    <h2 id="promotion-title">Produk promo</h2>
                    <p>Pilih produk dan masukkan persentase atau nominal diskon.</p>
                </div>
            </div>
            @if($products->isEmpty())
                <div class="event-inline-empty">
                    <p>Belum ada produk di toko ini. Tambahkan produk sebelum mengatur promo.</p>
                    @if(Auth::user()->hasPermission('products.view') && Auth::user()->hasPermission('dashboard.view'))
                        <a class="event-text-link" href="{{ route('products.index') }}">Buka daftar produk</a>
                    @endif
                </div>
            @else
                <table class="event-table event-promotion-table">
                    <thead>
                        <tr>
                            <th scope="col">Pilih</th>
                            <th scope="col">Produk</th>
                            <th scope="col">Jenis diskon</th>
                            <th scope="col">Nilai diskon</th>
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
                            <tr>
                                <td data-label="Pilih">
                                    <input type="hidden" name="promotions[{{ $index }}][product_id]" value="{{ $product->id }}">
                                    <input class="event-checkbox" id="promotions-{{ $index }}-selected" type="checkbox" name="promotions[{{ $index }}][selected]" value="1" @checked($isSelected) aria-label="Pilih {{ $product->name }} untuk promo">
                                </td>
                                <td data-label="Produk"><label class="event-product-name" for="promotions-{{ $index }}-selected">{{ $product->name }}</label></td>
                                <td data-label="Jenis diskon">
                                    <label class="visually-hidden" for="promotions-{{ $index }}-discount_type">Jenis diskon untuk {{ $product->name }}</label>
                                    <select id="promotions-{{ $index }}-discount_type" name="promotions[{{ $index }}][discount_type]" @class(['is-invalid' => $errors->has('promotions.'.$index.'.discount_type')]) aria-describedby="promotions-{{ $index }}-discount_type-error">
                                        <option value="percentage" @selected($discountType === 'percentage')>Persentase</option>
                                        <option value="fixed" @selected($discountType === 'fixed')>Nominal rupiah</option>
                                    </select>
                                    @error('promotions.'.$index.'.discount_type')<span class="event-field-error" id="promotions-{{ $index }}-discount_type-error">{{ $message }}</span>@enderror
                                </td>
                                <td data-label="Nilai diskon">
                                    <label class="visually-hidden" for="promotions-{{ $index }}-discount_value">Nilai diskon untuk {{ $product->name }}</label>
                                    <input id="promotions-{{ $index }}-discount_value" name="promotions[{{ $index }}][discount_value]" type="number" min="0.01" step="0.01" value="{{ $discountValue }}" @class(['is-invalid' => $errors->has('promotions.'.$index.'.discount_value')]) aria-describedby="promotions-{{ $index }}-discount_value-help{{ $errors->has('promotions.'.$index.'.discount_value') ? ' promotions-'.$index.'-discount_value-error' : '' }}">
                                    <small id="promotions-{{ $index }}-discount_value-help">Persentase maksimal 100.</small>
                                    @error('promotions.'.$index.'.discount_value')<span class="event-field-error" id="promotions-{{ $index }}-discount_value-error">{{ $message }}</span>@enderror
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <div class="event-form-actions">
            <a class="event-secondary-button" href="{{ $backUrl }}">Batal</a>
            <button class="event-primary-button" type="submit" data-submit-label>{{ $isEditing ? 'Simpan perubahan' : 'Simpan event' }}</button>
        </div>
    </form>
</div>
<script src="{{ asset('js/events/events.js') }}" defer></script>
@endsection
