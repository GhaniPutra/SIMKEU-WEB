{{-- ============================================================
     resources/views/pengeluaran/create.blade.php
     Halaman input pengeluaran baru untuk SIMKEU
============================================================ --}}
@extends('layouts.app')

@section('title', 'Tambah Pengeluaran - SIMKEU')
@section('page-title', 'Tambah Pengeluaran')
@section('breadcrumb', 'Keuangan / Pengeluaran / Baru')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/pengeluaran/create.css') }}?v=1">
@endsection

@section('content')
    <div class="expense-create-page">
        <div class="expense-create-toolbar">
            <a href="{{ Auth::user()->hasPermission('expenses.view') ? route('pengeluaran.index') : route('home') }}" class="expense-create-back">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                {{ Auth::user()->hasPermission('expenses.view') ? 'Kembali ke daftar pengeluaran' : 'Kembali ke beranda' }}
            </a>
        </div>

        <header class="expense-create-heading">
            <h1>Tambah Pengeluaran Baru</h1>
            <p>Catat biaya operasional dengan tanggal transaksi dan kategori yang sesuai.</p>
        </header>

        @if ($errors->any())
            <section class="expense-create-error" role="alert" tabindex="-1" aria-labelledby="expense-create-error-title">
                <h2 id="expense-create-error-title"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> Periksa kembali isian berikut</h2>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <form action="{{ route('pengeluaran.store') }}" method="POST" class="expense-create-form">
            @csrf

            <section class="expense-create-card" aria-labelledby="expense-create-details-title">
                <header class="expense-create-card-heading">
                    <span class="expense-create-card-icon" aria-hidden="true"><i class="fas fa-arrow-trend-down"></i></span>
                    <div>
                        <h2 id="expense-create-details-title">Rincian transaksi</h2>
                        <p>Lengkapi tanggal, kategori, dan nilai pengeluaran.</p>
                    </div>
                </header>

                <div class="expense-create-fields">
                    <div class="expense-create-field">
                        <label for="expense_date">Tanggal transaksi <span aria-hidden="true">*</span></label>
                        <input class="expense-control{{ $errors->has('expense_date') ? ' is-invalid' : '' }}" type="date" id="expense_date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required @if($errors->has('expense_date')) aria-invalid="true" aria-describedby="expense-date-error" @endif>
                        @error('expense_date')<p class="expense-field-error" id="expense-date-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="expense-create-field">
                        <label for="category">Kategori <span aria-hidden="true">*</span></label>
                        <select class="expense-control{{ $errors->has('category') ? ' is-invalid' : '' }}" id="category" name="category" required aria-describedby="expense-category-help{{ $errors->has('category') ? ' expense-category-error' : '' }}" @if($errors->has('category')) aria-invalid="true" @endif>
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
                        @error('category')<p class="expense-field-error" id="expense-category-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="expense-create-field expense-create-field-wide">
                        <label for="amount">Nominal pengeluaran <span aria-hidden="true">*</span></label>
                        <div class="expense-amount-control">
                            <span aria-hidden="true">Rp</span>
                            <input class="expense-control{{ $errors->has('amount') ? ' is-invalid' : '' }}" type="number" id="amount" name="amount" value="{{ old('amount') }}" min="0" step="0.01" required @if($errors->has('amount')) aria-invalid="true" aria-describedby="expense-amount-error" @endif>
                        </div>
                        @error('amount')<p class="expense-field-error" id="expense-amount-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="expense-create-field expense-create-field-wide">
                        <label for="description">Keterangan <span class="expense-optional">Opsional</span></label>
                        <textarea class="expense-control{{ $errors->has('description') ? ' is-invalid' : '' }}" id="description" name="description" rows="4" maxlength="500" placeholder="Contoh: Biaya kirim pembelian stok" aria-describedby="expense-description-help{{ $errors->has('description') ? ' expense-description-error' : '' }}" @if($errors->has('description')) aria-invalid="true" @endif>{{ old('description') }}</textarea>
                        <small id="expense-description-help">Maksimal 500 karakter.</small>
                        @error('description')<p class="expense-field-error" id="expense-description-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <footer class="expense-create-actions">
                    <button type="submit" class="expense-create-submit btn-qa-primary">
                        <i class="fas fa-check" aria-hidden="true"></i> Simpan pengeluaran
                    </button>
                </footer>
            </section>
        </form>
    </div>
@endsection

