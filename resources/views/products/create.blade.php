@extends('layouts.app')

@section('title', 'Tambah Produk - SIMKEU')
@section('page-title', 'Tambah Produk')
@section('breadcrumb', 'Manajemen / Produk & Stok / Tambah')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/products/create.css') }}?v=6">
@endsection

@section('content')
    <div class="modal fade product-side-sheet" id="productCreateModal" tabindex="-1" aria-labelledby="product-create-title" aria-hidden="true" data-auto-open="true">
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
                        'formPrefix' => 'product-create-page',
                        'formAction' => route('products.store'),
                        'formErrors' => $errors,
                        'dismissOnCancel' => true,
                    ])
                </section>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('js/products/form.js') }}?v=2" defer></script>
@endsection
