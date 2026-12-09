@extends('layouts.app')

@section('title', 'Manajemen Event | SIMKEU')
@section('page-title', 'Manajemen Event')
@section('breadcrumb', 'Event / Daftar Event')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/events/events.css') }}?v=7">
@endsection

@section('content')
@php
    $canCreateEvent = Auth::user()->hasPermission('events.create');
    $canUpdateEvent = Auth::user()->hasPermission('events.update');
    $canDeleteEvent = Auth::user()->hasPermission('events.delete');
    $canViewCustomers = Auth::user()->hasPermission('customers.view');
    $hasFilter = request()->filled('status') || ($search ?? '') !== '';
@endphp

<div class="ev-page">
    @if(session('success'))
        <div class="ev-alert ev-alert--success" role="status">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="ev-alert ev-alert--error" role="alert">
            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Ringkasan indikator event yang selaras dengan kartu KPI dashboard --}}
    <div class="ev-kpi-grid">
        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-bolt" aria-hidden="true"></i></span>
                <span class="kpi-label">Event Aktif</span>
            </div>
            <div class="kpi-value ev-kpi-value--text">
                {{ $activeEvent ? $activeEvent->name : 'Tidak ada' }}
            </div>
            <div class="kpi-sub ev-tabular">
                @if($activeEvent)
                    {{ $activeEvent->start_date->format('d M Y') }} - {{ $activeEvent->end_date->format('d M Y') }}
                @else
                    Aktifkan satu event untuk membuka pendaftaran
                @endif
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-calendar-days" aria-hidden="true"></i></span>
                <span class="kpi-label">Total Event</span>
            </div>
            <div class="kpi-value ev-tabular">{{ number_format($summary['total_events']) }}</div>
            <div class="kpi-sub ev-tabular">{{ number_format($summary['active_events']) }} aktif di toko ini</div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
                <span class="kpi-label">Produk Promo Aktif</span>
            </div>
            <div class="kpi-value ev-tabular">{{ number_format($summary['active_promos']) }}</div>
            <div class="kpi-sub">
                {{ $activeEvent ? 'Berlaku pada '.$activeEvent->name : 'Belum ada promo berjalan' }}
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
                <span class="kpi-label">Total Peserta</span>
            </div>
            <div class="kpi-value ev-tabular">{{ number_format($summary['total_participants']) }}</div>
            <div class="kpi-sub">
                @if($canViewCustomers)
                    <a class="ev-inline-link" href="{{ route('customers.index') }}">Buka direktori peserta</a>
                @else
                    Tercatat dari seluruh event toko
                @endif
            </div>
        </article>
    </div>

    <div class="ev-section-heading">
        <p class="section-title">
            <i class="fas fa-layer-group dashboard-section-icon" aria-hidden="true"></i>
            Daftar Event Toko
        </p>
        @if($canCreateEvent)
            <a class="ev-btn ev-btn--primary" href="{{ route('events.create') }}">
                <i class="fas fa-plus" aria-hidden="true"></i>
                <span>Buat event</span>
            </a>
        @endif
    </div>

    <section class="content-card ev-panel" aria-labelledby="event-list-title">
        <div class="ev-panel-toolbar">
            <div class="ev-panel-title-group">
                <h2 id="event-list-title">Semua agenda event</h2>
            </div>

            <div class="ev-toolbar-controls">
                <nav class="ev-segmented" aria-label="Filter status event">
                    <a class="ev-segmented-item {{ !in_array($statusFilter, ['active', 'inactive'], true) ? 'is-active' : '' }}"
                       href="{{ route('events.index', array_filter(['q' => $search ?: null])) }}">Semua</a>
                    <a class="ev-segmented-item {{ $statusFilter === 'active' ? 'is-active' : '' }}"
                       href="{{ route('events.index', array_filter(['status' => 'active', 'q' => $search ?: null])) }}">Aktif</a>
                    <a class="ev-segmented-item {{ $statusFilter === 'inactive' ? 'is-active' : '' }}"
                       href="{{ route('events.index', array_filter(['status' => 'inactive', 'q' => $search ?: null])) }}">Nonaktif</a>
                </nav>

                <form class="ev-search-form" method="GET" action="{{ route('events.index') }}" data-loading-form data-loading-label="Memuat...">
                    @if(in_array($statusFilter, ['active', 'inactive'], true))
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <div class="ev-search-input-wrap">
                        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                        <label class="visually-hidden" for="event-search-input">Cari event</label>
                        <input
                            id="event-search-input"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Cari nama atau deskripsi event..."
                        >
                    </div>
                    <button class="ev-btn ev-btn--secondary" type="submit" data-submit-label>Cari</button>
                    @if($hasFilter)
                        <a class="btn-reset" href="{{ route('events.index') }}">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        @if($events->isEmpty())
            <div class="ev-empty-state">
                <span class="ev-empty-icon" aria-hidden="true">
                    <i class="fas {{ $hasFilter ? 'fa-filter-circle-xmark' : 'fa-calendar-days' }}"></i>
                </span>
                @if($hasFilter)
                    <h3>Tidak ada event yang cocok</h3>
                    <p>Coba ubah kata kunci pencarian atau pilih status lain untuk melihat daftar event.</p>
                    <a class="ev-btn ev-btn--secondary" href="{{ route('events.index') }}">Tampilkan semua event</a>
                @else
                    <h3>Belum ada event</h3>
                    <p>Buat event pertama untuk mengatur periode diskon produk dan membuka pendaftaran peserta.</p>
                    @if($canCreateEvent)
                        <a class="ev-btn ev-btn--primary" href="{{ route('events.create') }}">
                            <i class="fas fa-plus" aria-hidden="true"></i>
                            <span>Buat event pertama</span>
                        </a>
                    @endif
                @endif
            </div>
        @else
            <div class="ev-table-wrap">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th scope="col">Event</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Promo</th>
                            <th scope="col">Status</th>
                            <th scope="col">Peserta</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($events as $event)
                            @php
                                $displayStatus = $event->status;
                                if ($event->status === 'active' && $event->start_date->gt(today())) {
                                    $displayStatus = 'upcoming';
                                } elseif ($event->end_date->lt(today())) {
                                    $displayStatus = 'ended';
                                }

                                $statusMeta = match ($displayStatus) {
                                    'active' => ['label' => 'Aktif', 'token' => 'success'],
                                    'upcoming' => ['label' => 'Belum dimulai', 'token' => 'warning'],
                                    'ended' => ['label' => 'Berakhir', 'token' => 'neutral'],
                                    default => ['label' => 'Nonaktif', 'token' => 'neutral'],
                                };

                                $durationDays = $event->start_date->diffInDays($event->end_date) + 1;
                            @endphp
                            <tr class="{{ $activeEvent?->id === $event->id ? 'is-active-row' : '' }}">
                                <td data-label="Event">
                                    <div class="ev-cell-primary">
                                        <strong>{{ $event->name }}</strong>
                                        @if($event->description)
                                            <span class="ev-cell-secondary">{{ $event->description }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Periode" class="ev-tabular">
                                    <div class="ev-date-range">
                                        <span>{{ $event->start_date->format('d M Y') }} - {{ $event->end_date->format('d M Y') }}</span>
                                        <small>{{ $durationDays }} hari</small>
                                    </div>
                                </td>
                                <td data-label="Promo">
                                    @if($event->promotions_count > 0)
                                        <span class="ev-promo-count ev-tabular">{{ number_format($event->promotions_count) }} produk</span>
                                        <small class="ev-cell-secondary">
                                            {{ $event->promotions->take(2)->map(fn ($p) => $p->product?->name)->filter()->implode(', ') }}{{ $event->promotions_count > 2 ? ' +' . ($event->promotions_count - 2) : '' }}
                                        </small>
                                    @else
                                        <span class="ev-muted-note">Tanpa promo</span>
                                    @endif
                                </td>
                                <td data-label="Status">
                                    <span class="ev-status-chip status-color" data-status-color="{{ $statusMeta['token'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td data-label="Peserta" class="ev-tabular">
                                    @if($canViewCustomers)
                                        <a class="ev-count-link" href="{{ route('customers.index', ['event_id' => $event->id]) }}">
                                            {{ number_format($event->customers_count) }} peserta
                                        </a>
                                    @else
                                        <span>{{ number_format($event->customers_count) }} peserta</span>
                                    @endif
                                </td>
                                <td data-label="Tindakan">
                                    <div class="ev-row-actions">
                                        @if($canUpdateEvent)
                                            <a class="ev-btn ev-btn--sm ev-btn--secondary" href="{{ route('events.edit', $event) }}">Ubah</a>
                                            @if($displayStatus !== 'ended')
                                                <form method="POST" action="{{ route('events.status', $event) }}" data-loading-form data-loading-label="Menyimpan...">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $event->status === 'active' ? 'inactive' : 'active' }}">
                                                    <button class="ev-btn ev-btn--sm {{ $event->status === 'active' ? 'ev-btn--ghost' : 'ev-btn--success-outline' }}" type="submit" data-submit-label>
                                                        {{ $event->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                        @if($canDeleteEvent && $event->customers_count === 0)
                                            <form id="delete-event-{{ $event->id }}" method="POST" action="{{ route('events.destroy', $event) }}" data-loading-form data-loading-label="Menghapus...">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    class="ev-btn ev-btn--sm ev-btn--danger-outline"
                                                    type="button"
                                                    data-confirm-dialog
                                                    data-confirm-form="delete-event-{{ $event->id }}"
                                                    data-confirm-title="Hapus event ini?"
                                                    data-confirm-message="Event &quot;{{ $event->name }}&quot; beserta pengaturan promonya akan dihapus permanen."
                                                    data-confirm-action="Hapus event"
                                                >Hapus</button>
                                            </form>
                                        @elseif($canDeleteEvent && $event->customers_count > 0)
                                            <span class="ev-lock-note" title="Event yang sudah memiliki peserta tidak dapat dihapus agar riwayat tetap tersimpan.">
                                                <i class="fas fa-lock" aria-hidden="true"></i> Riwayat tersimpan
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ev-pagination">{{ $events->links() }}</div>
        @endif
    </section>
</div>

@include('events._confirm-dialog')
<script src="{{ asset('js/events/events.js') }}?v=2" defer></script>
@endsection
