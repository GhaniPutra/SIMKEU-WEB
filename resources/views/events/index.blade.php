@extends('layouts.app')

@section('title', 'Manajemen Event | SIMKEU')
@section('page-title', 'Manajemen Event')
@section('breadcrumb', 'Event / Daftar Event')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/events/events.css') }}">
@endsection

@section('content')
<div class="event-page">
    <header class="event-page-heading">
        <div>
            <h1>Manajemen event</h1>
            <p>Atur masa berlaku, produk promo, dan status event toko.</p>
        </div>
        @if(Auth::user()->hasPermission('events.create'))
            <a class="event-primary-button" href="{{ route('events.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Buat event</a>
        @endif
    </header>

    @if(session('success'))
        <div class="event-alert event-alert--success" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="event-alert event-alert--error" role="alert">{{ session('error') }}</div>
    @endif

    <section class="event-panel" aria-labelledby="event-list-title">
        <div class="event-panel-heading">
            <div>
                <h2 id="event-list-title">Daftar event</h2>
                <p>Event berakhir dinonaktifkan otomatis. Riwayat peserta tetap tersimpan.</p>
            </div>
            <form class="event-filter" method="GET" action="{{ route('events.index') }}" data-loading-form data-loading-label="Memuat...">
                <label for="event-status-filter">Status event</label>
                <select id="event-status-filter" name="status">
                    <option value="">Semua status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
                <button class="event-secondary-button" type="submit" data-submit-label>Filter</button>
                @if(request()->filled('status'))
                    <a class="event-text-link" href="{{ route('events.index') }}">Hapus filter</a>
                @endif
            </form>
        </div>

        @if($events->isEmpty())
            <div class="event-empty-state">
                <span class="event-empty-icon" aria-hidden="true"><i class="fas fa-calendar-days"></i></span>
                <h3>Belum ada event</h3>
                <p>Buat event untuk mengatur periode promo dan menerima peserta.</p>
                @if(Auth::user()->hasPermission('events.create'))
                    <a class="event-primary-button" href="{{ route('events.create') }}">Buat event pertama</a>
                @endif
            </div>
        @else
            <table class="event-table">
                <thead>
                    <tr>
                        <th scope="col">Nama event</th>
                        <th scope="col">Periode</th>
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
                        @endphp
                        <tr>
                            <td data-label="Nama event">
                                <strong>{{ $event->name }}</strong>
                                @if($event->description)<span class="event-row-secondary">{{ $event->description }}</span>@endif
                            </td>
                            <td data-label="Periode">{{ $event->start_date->format('d/m/Y') }} sampai {{ $event->end_date->format('d/m/Y') }}</td>
                            <td data-label="Status">
                                <span class="event-status event-status--{{ $displayStatus }}">
                                    {{ ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'upcoming' => 'Belum dimulai', 'ended' => 'Berakhir'][$displayStatus] }}
                                </span>
                            </td>
                            <td data-label="Peserta">
                                @if(Auth::user()->hasPermission('customers.view'))
                                    <a class="event-text-link" href="{{ route('customers.index', ['event_id' => $event->id]) }}">{{ number_format($event->customers_count) }} peserta</a>
                                @else
                                    {{ number_format($event->customers_count) }} peserta
                                @endif
                            </td>
                            <td data-label="Tindakan">
                                <div class="event-row-actions">
                                    @if(Auth::user()->hasPermission('events.update'))
                                        <a class="event-action-link" href="{{ route('events.edit', $event) }}">Ubah</a>
                                        @if($displayStatus !== 'ended')
                                            <form method="POST" action="{{ route('events.status', $event) }}" data-loading-form data-loading-label="Menyimpan...">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $event->status === 'active' ? 'inactive' : 'active' }}">
                                                <button class="event-action-button" type="submit" data-submit-label>{{ $event->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                        @endif
                                    @endif
                                    @if(Auth::user()->hasPermission('events.delete') && $event->customers_count === 0)
                                        <form method="POST" action="{{ route('events.destroy', $event) }}" data-loading-form data-loading-label="Menghapus..." data-confirm="Hapus event ini beserta pengaturan promonya?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="event-action-button event-action-button--danger" type="submit" data-submit-label>Hapus</button>
                                        </form>
                                    @elseif(Auth::user()->hasPermission('events.delete') && $event->customers_count > 0)
                                        <span class="event-row-secondary">Riwayat peserta tersimpan</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="event-pagination">{{ $events->links() }}</div>
        @endif
    </section>
</div>
<script src="{{ asset('js/events/events.js') }}" defer></script>
@endsection
