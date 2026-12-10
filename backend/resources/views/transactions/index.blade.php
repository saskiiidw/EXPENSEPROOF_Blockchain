@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--ep-navy);">Riwayat Transaksi</h1>
        <p class="text-muted mb-0">Buku besar append-only yang bersifat permanen. Transaksi terdaftar tidak dapat diubah atau dihapus.</p>
    </div>
    <a href="{{ route('transactions.create') }}" class="btn btn-emerald">
        <i class="bi bi-plus-lg me-1"></i> Input Transaksi
    </a>
</div>

<div class="ep-card p-3 mb-3">
    <form method="GET" action="{{ route('transactions.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Status Registrasi</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="registered" {{ request('status') === 'registered' ? 'selected' : '' }}>Terdaftar (registered)</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu (pending)</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal (failed)</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Jenis Transaksi</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">Semua Jenis</option>
                <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Pemasukan</option>
                <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-navy">Filter</button>
            <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="ep-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Transaksi</th>
                    <th>Nama Transaksi</th>
                    <th>Jenis</th>
                    <th class="text-end">Nominal</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Hash Transaksi Blockchain</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td class="ep-mono fw-semibold">{{ $tx->transaction_code }}</td>
                        <td>
                            <div class="fw-medium">{{ $tx->name }}</div>
                            @if($tx->referenceTransaction)
                                <div class="small text-muted">
                                    Koreksi untuk <span class="ep-mono">{{ $tx->referenceTransaction->transaction_code }}</span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $tx->type === 'income' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                {{ $tx->type === 'income' ? 'PEMASUKAN' : 'PENGELUARAN' }}
                            </span>
                        </td>
                        <td class="text-end fw-semibold">{{ $tx->formattedAmount() }}</td>
                        <td>{{ $tx->transaction_date->format('Y-m-d') }}</td>
                        <td>
                            @if($tx->registration_status === 'registered')
                                <span class="badge bg-success">Terdaftar</span>
                            @elseif($tx->registration_status === 'failed')
                                <span class="badge bg-danger">Gagal</span>
                            @else
                                <span class="badge bg-warning text-dark">Menunggu</span>
                            @endif
                        </td>
                        <td class="ep-mono text-muted" style="max-width: 210px;">
                            @if($tx->blockchain_tx_hash)
                                {{ \Illuminate\Support\Str::limit($tx->blockchain_tx_hash, 22) }}
                            @else
                                <span>-</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            <a href="{{ route('verify.index', ['transaction_code' => $tx->transaction_code]) }}" class="btn btn-sm btn-outline-success">Verifikasi</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="p-3 border-top">
            {{ $transactions->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
