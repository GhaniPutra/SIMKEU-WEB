@extends('layouts.app')

@section('title', 'Peserta Event | SIMKEU')
@section('page-title', 'Peserta Event')
@section('breadcrumb', 'Event / Peserta')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/events/events.css') }}">
@endsection

@section('content')
<div class="event-page">
    <header class="event-page-heading">
        <div>
            <h1>Peserta event</h1>
            <p>Daftarkan peserta ke event yang sedang berlangsung dan lihat riwayat per event.</p>
        </div>
    </header>

    @if(session('success'))
        <div class="event-alert event-alert--success" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="event-alert event-alert--error" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="event-error-summary" role="alert" tabindex="-1" aria-labelledby="customer-error-title" data-error-summary>
            <h2 id="customer-error-title">Periksa data yang ditandai</h2>
            <ul>
                @foreach($errors->keys() as $errorKey)
                    <li><a href="#{{ ['name' => 'customer-name', 'phone' => 'customer-phone'][$errorKey] ?? str_replace('.', '-', $errorKey) }}">{{ $errors->first($errorKey) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($editing || Auth::user()->hasPermission('customers.create'))
        @if($editing || $activeEvent)
            <section class="event-panel customer-registration" aria-labelledby="customer-form-title">
                <div class="event-panel-heading">
                    <div>
                        <h2 id="customer-form-title">{{ $editing ? 'Ubah data peserta' : 'Daftarkan peserta' }}</h2>
                        <p>Event: <strong>{{ $editing?->event?->name ?? $activeEvent?->name }}</strong></p>
                    </div>
                    @if($editing)<a class="event-text-link" href="{{ route('customers.index', ['event_id' => $editing->event_id]) }}">Tutup form</a>@endif
                </div>
                <form class="event-form" method="POST" action="{{ $editing ? route('customers.update', $editing) : route('customers.store') }}" data-loading-form data-loading-label="Menyimpan...">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    <div class="customer-form-grid">
                        <div class="event-field">
                            <label for="customer-name">Nama peserta <span aria-hidden="true">*</span></label>
                            <input id="customer-name" name="name" type="text" maxlength="100" value="{{ old('name', $editing?->name) }}" required @class(['is-invalid' => $errors->has('name')]) aria-describedby="customer-name-help{{ $errors->has('name') ? ' customer-name-error' : '' }}">
                            <small id="customer-name-help">Nama yang dicatat untuk event ini.</small>
                            @error('name')<span class="event-field-error" id="customer-name-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="event-field">
                            <label for="customer-phone">Nomor telepon <span class="event-optional">Opsional</span></label>
                            <input id="customer-phone" name="phone" type="tel" maxlength="20" value="{{ old('phone', $editing?->phone) }}" @class(['is-invalid' => $errors->has('phone')]) aria-describedby="customer-phone-help{{ $errors->has('phone') ? ' customer-phone-error' : '' }}">
                            <small id="customer-phone-help">Maksimal 20 karakter.</small>
                            @error('phone')<span class="event-field-error" id="customer-phone-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="customer-form-actions">
                            <button class="event-primary-button" type="submit" data-submit-label>{{ $editing ? 'Simpan perubahan' : 'Daftarkan peserta' }}</button>
                        </div>
                    </div>
                </form>
            </section>
        @elseif(Auth::user()->hasPermission('customers.create'))
            <section class="event-empty-state event-empty-state--compact">
                <span class="event-empty-icon" aria-hidden="true"><i class="fas fa-calendar-xmark"></i></span>
                <h2>Belum ada event yang sedang berlangsung</h2>
                <p>Peserta dapat didaftarkan setelah event diaktifkan dan tanggal mulai tercapai.</p>
                @if(Auth::user()->hasPermission('events.view'))
                    <a class="event-secondary-button" href="{{ route('events.index') }}">Lihat daftar event</a>
                @endif
            </section>
        @endif
    @endif

    @if($canView)
        <section class="event-panel" aria-labelledby="customer-list-title">
            <div class="event-panel-heading">
                <div>
                    <h2 id="customer-list-title">Daftar peserta</h2>
                    <p>{{ $selectedEvent ? 'Peserta pada event '.$selectedEvent->name : 'Semua peserta dari event toko ini.' }}</p>
                </div>
                <form class="event-filter" method="GET" action="{{ route('customers.index') }}" data-loading-form data-loading-label="Memuat...">
                    <label for="customer-event-filter">Filter event</label>
                    <select id="customer-event-filter" name="event_id">
                        <option value="">Semua event</option>
                        @foreach($events as $eventOption)
                            <option value="{{ $eventOption->id }}" @selected((string) ($selectedEvent?->id ?? '') === (string) $eventOption->id)>{{ $eventOption->name }}</option>
                        @endforeach
                    </select>
                    <button class="event-secondary-button" type="submit" data-submit-label>Filter</button>
                    @if($selectedEvent)<a class="event-text-link" href="{{ route('customers.index') }}">Hapus filter</a>@endif
                </form>
            </div>

            @if($customers->isEmpty())
                <div class="event-empty-state">
                    <span class="event-empty-icon" aria-hidden="true"><i class="fas fa-users" aria-hidden="true"></i></span>
                    <h3>{{ $selectedEvent ? 'Belum ada peserta pada event ini' : 'Belum ada peserta' }}</h3>
                    <p>{{ $activeEvent ? 'Pendaftaran event aktif akan tercatat di sini.' : 'Peserta akan tampil setelah didaftarkan pada event yang berlangsung.' }}</p>
                </div>
            @else
                <table class="event-table customer-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama peserta</th>
                            <th scope="col">Nomor telepon</th>
                            <th scope="col">Event</th>
                            <th scope="col">Terdaftar</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customers as $customer)
                            <tr>
                                <td data-label="Nama peserta"><strong>{{ $customer->name }}</strong></td>
                                <td data-label="Nomor telepon">{{ $customer->phone ?: 'Tidak diisi' }}</td>
                                <td data-label="Event">{{ $customer->event->name }}</td>
                                <td data-label="Terdaftar">{{ $customer->created_at->format('d/m/Y H:i') }}</td>
                                <td data-label="Tindakan">
                                    <div class="event-row-actions">
                                        @if(Auth::user()->hasPermission('customers.update'))
                                            <a class="event-action-link" href="{{ route('customers.edit', $customer) }}">Ubah</a>
                                        @endif
                                        @if(Auth::user()->hasPermission('customers.delete'))
                                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-loading-form data-loading-label="Menghapus..." data-confirm="Hapus data peserta ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="event-action-button event-action-button--danger" type="submit" data-submit-label>Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="event-pagination">{{ $customers->links() }}</div>
            @endif
        </section>
    @endif
</div>
<script src="{{ asset('js/events/events.js') }}" defer></script>
@endsection
