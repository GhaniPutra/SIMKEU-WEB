@extends('layouts.app')

@section('title', 'Pengeluaran - SIMKEU')
@section('page-title', 'Pengeluaran')
@section('breadcrumb', 'Keuangan / Pengeluaran')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/pengeluaran/create-drawer.css') }}?v=1">
@endsection

@section('content')
    @include('pengeluaran._create-drawer', [
        'autoOpen' => true,
        'returnUrl' => Auth::user()->hasPermission('expenses.view') ? route('pengeluaran.index') : route('home'),
    ])
@endsection

@section('js')
    <script src="{{ asset('js/pengeluaran/create-drawer.js') }}?v=1"></script>
@endsection

