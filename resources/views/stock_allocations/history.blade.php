@extends('layouts.app')

@section('title', 'Riwayat Pergerakan Stok - SIMKEU')
@section('page-title', 'Riwayat Pergerakan Stok')
@section('breadcrumb', 'Beranda / Distribusi Stok / Riwayat Pergerakan Stok')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/dashboard/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/stock_allocations/history.css') }}?v=10">
@endsection

@section('content')
    @php $hasMovementFilters = collect($filters)->filter()->isNotEmpty(); @endphp

    <section class="distribution-history content-card" aria-labelledby="distribution-history-table-title">
        <header class="distribution-history__header">
            <h2 id="distribution-history-table-title">Catatan pergerakan</h2>
            <span class="distribution-history__count">{{ number_format($allocations->total()) }} catatan</span>
        </header>

        <form
            id="distribution-history-filters"
            method="GET"
            action="{{ route('stock-allocations.history') }}"
            class="distribution-history__filters"
            aria-label="Filter riwayat pergerakan stok"
        >
            <label class="distribution-history__field">
                <span>Pegawai</span>
                <select name="employee_id">
                    <option value="">Semua pegawai</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) ($filters['employee_id'] ?? '') === (string) $employee->id)>{{ $employee->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="distribution-history__field">
                <span>Jenis pergerakan</span>
                <select name="type">
                    <option value="">Semua jenis</option>
                    <option value="allocation" @selected(($filters['type'] ?? '') === 'allocation')>Alokasi</option>
                    <option value="manual_withdrawal" @selected(($filters['type'] ?? '') === 'manual_withdrawal')>Penarikan manual</option>
                    <option value="auto_return" @selected(($filters['type'] ?? '') === 'auto_return')>Pengembalian otomatis</option>
                </select>
            </label>

            <label class="distribution-history__field">
                <span>Status</span>
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach([
                        'pending' => 'Menunggu konfirmasi',
                        'accepted' => 'Diterima',
                        'needs_review' => 'Perlu tindak lanjut',
                        'declined' => 'Dilaporkan pegawai',
                        'cancelled' => 'Dibatalkan',
                        'completed' => 'Selesai',
                    ] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <div class="distribution-history__actions {{ $hasMovementFilters ? 'has-reset' : '' }}">
                <button type="submit" class="distribution-history__apply">
                    <i class="fas fa-filter" aria-hidden="true"></i>
                    <span data-filter-label>Terapkan filter</span>
                    <span data-filter-loading hidden>Memuat...</span>
                </button>

                @if($hasMovementFilters)
                    <a
                        class="distribution-history__reset"
                        href="{{ route('stock-allocations.history') }}"
                        aria-label="Hapus filter pegawai, jenis, dan status"
                    >Reset filter</a>
                @endif

                <span class="visually-hidden" data-filter-status role="status" aria-live="polite"></span>
            </div>
        </form>

        <div class="distribution-history__table-wrap" role="region" aria-labelledby="distribution-history-table-title" tabindex="0">
            <table class="distribution-history__table {{ $allocations->isEmpty() ? 'distribution-history__table--empty' : '' }}">
                <caption class="visually-hidden">Daftar catatan pergerakan stok</caption>
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Pegawai</th>
                        <th scope="col">Produk</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Status</th>
                        <th scope="col">Pelaku</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $allocation)
                        @php
                            $occurredAt = $allocation->occurred_at
                                ? \Illuminate\Support\Carbon::parse($allocation->occurred_at, 'UTC')->timezone(config('app.timezone'))
                                : null;
                            $status = match ($allocation->status) {
                                'pending' => 'Menunggu konfirmasi',
                                'accepted' => 'Diterima',
                                'needs_review' => 'Perlu tindak lanjut',
                                'declined' => 'Dilaporkan pegawai',
                                'cancelled' => 'Dibatalkan',
                                'completed' => 'Selesai',
                                default => $allocation->status,
                            };
                            $typeLabel = match ($allocation->movement_type) {
                                'manual_withdrawal' => 'Penarikan manual',
                                'auto_return' => 'Pengembalian otomatis',
                                default => 'Alokasi',
                            };
                        @endphp
                        <tr>
                            <td>
                                <time @if($occurredAt) datetime="{{ $occurredAt->toIso8601String() }}" @endif>
                                    {{ $occurredAt?->format('d M Y, H:i') ?? 'Waktu tidak tercatat' }}
                                </time>
                            </td>
                            <td>{{ $allocation->employee_name ?? 'Pegawai tidak tersedia' }}</td>
                            <td>{{ $allocation->product_name ?? 'Produk tidak tersedia' }}</td>
                            <td>{{ $typeLabel }}</td>
                            <td>{{ number_format((int) $allocation->quantity) }} {{ $allocation->product_unit }}</td>
                            <td><span class="distribution-history__badge status-color" data-status-color="{{ $allocation->status }}">{{ $status }}</span></td>
                            <td>{{ $allocation->actor_name ?? ($allocation->movement_type === 'auto_return' ? 'Sistem' : 'Tidak tercatat') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="distribution-history__empty">
                                <strong>{{ $hasMovementFilters ? 'Tidak ada pergerakan yang cocok' : 'Belum ada pergerakan untuk periode ini' }}</strong>
                                <span>{{ $hasMovementFilters ? 'Ubah atau hapus filter pegawai, jenis, dan status.' : 'Catatan pergerakan stok akan tampil di sini saat tersedia.' }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($allocations->hasPages())
            <div class="distribution-history__pagination">{{ $allocations->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    <script>
        document.getElementById('distribution-history-filters')?.addEventListener('submit', (event) => {
            const form = event.currentTarget;
            const button = form.querySelector('button[type="submit"]');
            if (!button) return;

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.querySelector('[data-filter-label]').hidden = true;
            button.querySelector('[data-filter-loading]').hidden = false;
            form.querySelector('[data-filter-status]').textContent = 'Memuat riwayat pergerakan stok.';
        });
    </script>
@endsection
