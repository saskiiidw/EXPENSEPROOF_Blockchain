@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <a href="{{ route('transactions.index') }}" class="text-decoration-none small text-muted">&larr; Kembali ke Riwayat Transaksi</a>
        <h1 class="h3 fw-bold mt-1 mb-0" style="color: var(--ep-navy);">
            Transaksi <span class="ep-mono">{{ $transaction->transaction_code }}</span>
        </h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('verify.index', ['transaction_code' => $transaction->transaction_code]) }}" class="btn btn-emerald">
            <i class="bi bi-patch-check me-1"></i> Verifikasi Integritas
        </a>
        @if($transaction->isRegistered())
            <a href="{{ route('explorer.show', $transaction->transaction_code) }}" class="btn btn-navy">
                <i class="bi bi-boxes me-1"></i> Lihat di Blockchain
            </a>
            <a href="{{ route('transactions.create', ['reference' => $transaction->transaction_code]) }}" class="btn btn-outline-dark">
                <i class="bi bi-arrow-repeat me-1"></i> Buat Catatan Koreksi
            </a>
        @endif
    </div>
</div>

@if($transaction->canRetry())
    <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <strong>Status Registrasi: {{ strtoupper($transaction->registration_status) }}</strong>
            @if($transaction->registration_error)
                <div class="small mt-1">{{ $transaction->registration_error }}</div>
            @endif
        </div>
        <form action="{{ route('transactions.retry', $transaction) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-danger btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i> Coba Ulang Registrasi Blockchain
            </button>
        </form>
    </div>
@else
    <div class="alert alert-light border d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-lock-fill text-success"></i>
        <div class="small">
            <strong>Catatan Permanen (Immutable):</strong> Fitur ubah dan hapus biasa dinonaktifkan setelah transaksi tercatat di blockchain.
            Untuk memperbaiki kesalahan, buat catatan koreksi baru yang mereferensikan ID Transaksi ini.
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-6">
        <div class="ep-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Data Off-Chain (MySQL)</h2>
            <table class="table table-sm mb-0">
                <tbody>
                    <tr>
                        <th class="text-muted" style="width: 38%;">ID Transaksi</th>
                        <td class="ep-mono fw-semibold">{{ $transaction->transaction_code }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Nama Transaksi</th>
                        <td class="fw-semibold">{{ $transaction->name }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Jenis</th>
                        <td>
                            <span class="badge {{ $transaction->type === 'income' ? 'bg-success' : 'bg-danger' }}">
                                {{ $transaction->type === 'income' ? 'PEMASUKAN' : 'PENGELUARAN' }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Nominal</th>
                        <td class="fw-bold">{{ $transaction->formattedAmount() }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Kategori</th>
                        <td>{{ $transaction->category }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Tanggal Transaksi</th>
                        <td>{{ $transaction->transaction_date->format('Y-m-d') }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Deskripsi</th>
                        <td>{{ $transaction->description ?? '-' }}</td>
                    </tr>
                    @if($transaction->referenceTransaction)
                        <tr>
                            <th class="text-muted">Mengoreksi Transaksi</th>
                            <td>
                                <a href="{{ route('transactions.show', $transaction->referenceTransaction) }}" class="ep-mono">
                                    {{ $transaction->referenceTransaction->transaction_code }}
                                </a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="ep-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Bukti Kriptografi &amp; Blockchain</h2>
            <div class="mb-3">
                <div class="ep-kpi-label mb-1">Status Registrasi</div>
                @if($transaction->registration_status === 'registered')
                    <span class="badge bg-success">TERDAFTAR ON-CHAIN (REGISTERED)</span>
                @elseif($transaction->registration_status === 'failed')
                    <span class="badge bg-danger">GAGAL (FAILED)</span>
                @else
                    <span class="badge bg-warning text-dark">MENUNGGU (PENDING)</span>
                @endif
            </div>
            <div class="mb-3">
                <div class="ep-kpi-label mb-1">Hash SHA-256 Tersimpan</div>
                <div class="p-2 bg-light border rounded ep-mono">{{ $transaction->data_hash }}</div>
            </div>
            <div class="mb-3">
                <div class="ep-kpi-label mb-1">Hash Transaksi Blockchain</div>
                <div class="p-2 bg-light border rounded ep-mono">{{ $transaction->blockchain_tx_hash ?? '-' }}</div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="ep-kpi-label mb-1">Nomor Blok</div>
                    <div class="fw-semibold">{{ $transaction->block_number ?? '-' }}</div>
                </div>
                <div class="col-6">
                    <div class="ep-kpi-label mb-1">Waktu Registrasi</div>
                    <div class="fw-semibold">{{ $transaction->registered_at?->format('Y-m-d H:i:s') ?? '-' }}</div>
                </div>
            </div>
            <div>
                <div class="ep-kpi-label mb-1">Input JSON Kanonis (Data MySQL Saat Ini)</div>
                <pre class="p-2 bg-dark text-light rounded small mb-0" style="white-space: pre-wrap;">{{ $canonicalJson }}</pre>
            </div>
        </div>
    </div>
</div>

@if($transaction->corrections->isNotEmpty())
    <div class="ep-card p-4 mt-4">
        <h2 class="h6 fw-bold mb-3">Catatan Koreksi yang Mereferensikan Transaksi Ini</h2>
        <ul class="list-group list-group-flush">
            @foreach($transaction->corrections as $corr)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <div>
                        <a href="{{ route('transactions.show', $corr) }}" class="ep-mono fw-semibold">{{ $corr->transaction_code }}</a>
                        <span class="ms-2">{{ $corr->name }} ({{ $corr->formattedAmount() }})</span>
                    </div>
                    <span class="badge {{ $corr->registration_status === 'registered' ? 'bg-success' : 'bg-secondary' }}">
                        {{ strtoupper($corr->registration_status) }}
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
