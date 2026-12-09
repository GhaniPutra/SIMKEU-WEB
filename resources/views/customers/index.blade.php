@extends('layouts.app')

@section('title', 'Peserta Event | SIMKEU')
@section('page-title', 'Peserta Event')
@section('breadcrumb', 'Event / Peserta')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/events/events.css') }}?v=7">
@endsection

@section('content')
@php
    $canUpdateCustomer = Auth::user()->hasPermission('customers.update');
    $canDeleteCustomer = Auth::user()->hasPermission('customers.delete');
    $dockEvent = $editing?->event;
    $hasFilter = (bool) $selectedEvent || ($search ?? '') !== '';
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
    @if($errors->any())
        <div class="ev-error-summary" role="alert" tabindex="-1" aria-labelledby="customer-error-title" data-error-summary>
            <h2 id="customer-error-title">Periksa data yang ditandai</h2>
            <ul>
                @foreach($errors->keys() as $errorKey)
                    <li><a href="#{{ ['name' => 'customer-name', 'phone' => 'customer-phone'][$errorKey] ?? str_replace('.', '-', $errorKey) }}">{{ $errors->first($errorKey) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kartu KPI selaras dengan dashboard menggunakan data real database --}}
    <div class="ev-kpi-grid">
        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-bolt" aria-hidden="true"></i></span>
                <span class="kpi-label">Event Berjalan</span>
            </div>
            <div class="kpi-value ev-kpi-value--text">
                {{ $activeEvent ? $activeEvent->name : 'Tidak ada' }}
            </div>
            <div class="kpi-sub ev-tabular">
                @if($activeEvent)
                    {{ $activeEvent->start_date->format('d M Y') }} - {{ $activeEvent->end_date->format('d M Y') }}
                @else
                    Pendaftaran tersedia melalui SIMKEU-APPS saat event aktif
                @endif
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-user-plus" aria-hidden="true"></i></span>
                <span class="kpi-label">Peserta Event Aktif</span>
            </div>
            <div class="kpi-value ev-tabular">{{ number_format($summary['active_event_customers']) }}</div>
            <div class="kpi-sub">
                {{ $activeEvent ? 'Terdaftar pada event berjalan' : 'Menunggu event aktif' }}
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-users" aria-hidden="true"></i></span>
                <span class="kpi-label">Total Riwayat Peserta</span>
            </div>
            <div class="kpi-value ev-tabular">{{ number_format($summary['total_customers']) }}</div>
            <div class="kpi-sub ev-tabular">Dari {{ number_format($summary['total_events']) }} event toko</div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
                <span class="kpi-label">Promo Berjalan</span>
            </div>
            <div class="kpi-value ev-tabular">{{ number_format($summary['active_promos_count']) }}</div>
            <div class="kpi-sub">
                {{ $activeEvent ? 'Produk promo aktif saat ini' : 'Belum ada promo berlaku' }}
            </div>
        </article>
    </div>

    <p class="section-title">
        <i class="fas fa-address-book dashboard-section-icon" aria-hidden="true"></i>
        Direktori Peserta
    </p>

    <div class="ev-split-workspace {{ !$editing ? 'ev-split-workspace--single' : '' }}">
        @if($editing)
            <aside class="ev-dock" aria-label="Formulir ubah data peserta">
                    <section class="content-card ev-dock-card is-editing" aria-labelledby="customer-form-title">
                        <div class="ev-dock-header">
                            <div class="ev-dock-heading">
                                <span class="ev-status-chip status-color" data-status-color="warning">
                                    <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                                    Mode Ubah
                                </span>
                                <h2 id="customer-form-title">Ubah data peserta</h2>
                            </div>
                            <a class="ev-btn ev-btn--sm ev-btn--ghost" href="{{ route('customers.index', ['event_id' => $editing->event_id]) }}">Batal</a>
                        </div>

                        <div class="ev-dock-context">
                            <span class="ev-dock-context-label">Event tujuan</span>
                            <strong>{{ $dockEvent?->name }}</strong>
                            @if($dockEvent)
                                <small class="ev-tabular">{{ $dockEvent->start_date->format('d M Y') }} - {{ $dockEvent->end_date->format('d M Y') }}</small>
                            @endif
                        </div>

                        <form class="ev-dock-form" method="POST" action="{{ route('customers.update', $editing) }}" data-loading-form data-loading-label="Menyimpan...">
                            @csrf
                            @method('PUT')

                            <div class="ev-field">
                                <label for="customer-name">Nama peserta <span aria-hidden="true">*</span></label>
                                <input
                                    id="customer-name"
                                    name="name"
                                    type="text"
                                    maxlength="100"
                                    value="{{ old('name', $editing->name) }}"
                                    required
                                    placeholder="Masukkan nama lengkap peserta"
                                    @class(['is-invalid' => $errors->has('name')])
                                    aria-describedby="customer-name-help{{ $errors->has('name') ? ' customer-name-error' : '' }}"
                                >
                                <small id="customer-name-help">Nama yang dicatat pada daftar event ini.</small>
                                @error('name')<span class="ev-field-error" id="customer-name-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="ev-field">
                                <label for="customer-phone">Nomor telepon <span class="ev-optional">Opsional</span></label>
                                <input
                                    id="customer-phone"
                                    name="phone"
                                    type="tel"
                                    maxlength="20"
                                    value="{{ old('phone', $editing->phone) }}"
                                    placeholder="Contoh: 081234567890"
                                    @class(['is-invalid' => $errors->has('phone')])
                                    aria-describedby="customer-phone-help{{ $errors->has('phone') ? ' customer-phone-error' : '' }}"
                                >
                                <small id="customer-phone-help">Maksimal 20 karakter untuk kontak peserta.</small>
                                @error('phone')<span class="ev-field-error" id="customer-phone-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="ev-dock-actions">
                                <button class="ev-btn ev-btn--primary ev-btn--full" type="submit" data-submit-label>
                                    <i class="fas fa-check" aria-hidden="true"></i>
                                    <span>Simpan perubahan</span>
                                </button>
                            </div>
                        </form>

                        @if($dockEvent && $dockEvent->promotions->isNotEmpty())
                            <div class="ev-dock-promos">
                                <span class="ev-dock-promos-title">Promo berlaku pada event ini</span>
                                <ul>
                                    @foreach($dockEvent->promotions->take(5) as $promo)
                                        <li>
                                            <span>{{ $promo->product?->name ?? 'Produk' }}</span>
                                            <strong class="ev-tabular">
                                                @if($promo->discount_type === 'percentage')
                                                    -{{ rtrim(rtrim(number_format((float) $promo->discount_value, 2, ',', '.'), '0'), ',') }}%
                                                @else
                                                    -Rp {{ number_format((float) $promo->discount_value, 0, ',', '.') }}
                                                @endif
                                            </strong>
                                        </li>
                                    @endforeach
                                </ul>
                                @if($dockEvent->promotions->count() > 5)
                                    <small class="ev-tabular">+{{ $dockEvent->promotions->count() - 5 }} produk promo lainnya</small>
                                @endif
                            </div>
                        @endif
                    </section>
            </aside>
        @endif

        @if($canView)
            <section class="content-card ev-panel ev-directory" aria-labelledby="customer-list-title">
                <div class="ev-panel-toolbar">
                    <div class="ev-panel-title-group">
                        <h2 id="customer-list-title">Daftar peserta</h2>
                        @if($selectedEvent)
                            <p>
                                Menampilkan peserta pada event <strong>{{ $selectedEvent->name }}</strong>.
                            </p>
                        @endif
                    </div>

                    <form class="ev-directory-filter" method="GET" action="{{ route('customers.index') }}" data-loading-form data-loading-label="Memuat...">
                        <div class="ev-search-input-wrap">
                            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                            <label class="visually-hidden" for="customer-search-input">Cari nama atau telepon peserta</label>
                            <input
                                id="customer-search-input"
                                name="q"
                                type="search"
                                value="{{ $search }}"
                                placeholder="Cari nama atau nomor HP..."
                            >
                        </div>

                        <div class="ev-select-wrap">
                            <label class="visually-hidden" for="customer-event-filter">Filter event</label>
                            <select id="customer-event-filter" name="event_id">
                                <option value="">Semua event</option>
                                @foreach($events as $eventOption)
                                    <option value="{{ $eventOption->id }}" @selected((string) ($selectedEvent?->id ?? '') === (string) $eventOption->id)>
                                        {{ $eventOption->name }} ({{ number_format($eventOption->customers_count) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button class="ev-btn ev-btn--secondary" type="submit" data-submit-label>Filter</button>
                        @if($hasFilter)
                            <a class="btn-reset" href="{{ route('customers.index') }}">Reset</a>
                        @endif
                    </form>
                </div>

                @if($customers->isEmpty())
                    <div class="ev-empty-state">
                        <span class="ev-empty-icon" aria-hidden="true">
                            <i class="fas {{ $hasFilter ? 'fa-user-slash' : 'fa-users' }}"></i>
                        </span>
                        @if($hasFilter)
                            <h3>Tidak ada peserta yang cocok</h3>
                            <p>Tidak ditemukan peserta dengan filter event atau kata kunci tersebut.</p>
                            <a class="ev-btn ev-btn--secondary" href="{{ route('customers.index') }}">Hapus semua filter</a>
                        @else
                            <h3>{{ $selectedEvent ? 'Belum ada peserta pada event ini' : 'Belum ada peserta' }}</h3>
                            <p>{{ $activeEvent ? 'Daftarkan peserta melalui aplikasi SIMKEU-APPS.' : 'Peserta akan tampil setelah didaftarkan melalui SIMKEU-APPS saat event aktif.' }}</p>
                        @endif
                    </div>
                @else
                    <div class="ev-table-wrap">
                        <table class="ev-table customer-table">
                            <thead>
                                <tr>
                                    <th scope="col">Peserta</th>
                                    <th scope="col">Nomor telepon</th>
                                    <th scope="col">Event</th>
                                    <th scope="col">Terdaftar</th>
                                    <th scope="col">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($customers as $customer)
                                    @php
                                        $words = preg_split('/\s+/', trim($customer->name)) ?: [];
                                        $initials = mb_strtoupper(
                                            mb_substr($words[0] ?? 'P', 0, 1) .
                                            (isset($words[1]) ? mb_substr($words[1], 0, 1) : '')
                                        );
                                    @endphp
                                    <tr @class(['is-editing-row' => $editing?->id === $customer->id])>
                                        <td data-label="Peserta">
                                            <div class="ev-person-cell">
                                                <span class="ev-initials" aria-hidden="true">{{ $initials }}</span>
                                                <div class="ev-person-copy">
                                                    <strong>{{ $customer->name }}</strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Nomor telepon" class="ev-tabular">
                                            @if($customer->phone)
                                                <span>{{ $customer->phone }}</span>
                                            @else
                                                <span class="ev-muted-note">Tidak diisi</span>
                                            @endif
                                        </td>
                                        <td data-label="Event">
                                            <a class="ev-event-badge" href="{{ route('customers.index', ['event_id' => $customer->event_id]) }}">
                                                {{ $customer->event->name }}
                                            </a>
                                        </td>
                                        <td data-label="Terdaftar" class="ev-tabular">
                                            <div class="ev-date-range">
                                                <span>{{ $customer->created_at->format('d M Y') }}</span>
                                                <small>{{ $customer->created_at->format('H:i') }}</small>
                                            </div>
                                        </td>
                                        <td data-label="Tindakan">
                                            <div class="ev-row-actions">
                                                @if($canUpdateCustomer)
                                                    <a class="ev-btn ev-btn--sm ev-btn--secondary" href="{{ route('customers.edit', $customer) }}">Ubah</a>
                                                @endif
                                                @if($canDeleteCustomer)
                                                    <form id="delete-customer-{{ $customer->id }}" method="POST" action="{{ route('customers.destroy', $customer) }}" data-loading-form data-loading-label="Menghapus...">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            class="ev-btn ev-btn--sm ev-btn--danger-outline"
                                                            type="button"
                                                            data-confirm-dialog
                                                            data-confirm-form="delete-customer-{{ $customer->id }}"
                                                            data-confirm-title="Hapus data peserta?"
                                                            data-confirm-message="Data peserta &quot;{{ $customer->name }}&quot; dari event {{ $customer->event->name }} akan dihapus permanen."
                                                            data-confirm-action="Hapus peserta"
                                                        >Hapus</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="ev-pagination">{{ $customers->links() }}</div>
                @endif
            </section>
        @endif
    </div>
</div>

@include('events._confirm-dialog')
<script src="{{ asset('js/events/events.js') }}?v=2" defer></script>
@endsection
