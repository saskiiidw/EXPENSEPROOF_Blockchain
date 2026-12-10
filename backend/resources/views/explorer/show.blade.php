@extends('layouts.app')

@section('title', 'Detail Bukti On-Chain')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <a href="{{ route('explorer.index') }}" class="text-decoration-none small text-muted">&larr; Kembali ke Blockchain Explorer</a>
        <h1 class="h3 fw-bold mt-1 mb-0" style="color: var(--ep-navy);">
            Bukti On-Chain <span class="ep-mono">{{ $transactionCode }}</span>
        </h1>
    </div>
    <a href="{{ route('verify.index', ['transaction_code' => $transactionCode]) }}" class="btn btn-emerald">
        <i class="bi bi-patch-check me-1"></i> Verifikasi Terhadap MySQL
    </a>
</div>

@if(!$chainOk)
    <div class="alert alert-warning">{{ $chainError }}</div>
@elseif(!$chainFound)
    <div class="alert alert-secondary">Transaksi <code>{{ $transactionCode }}</code> tidak ditemukan pada smart contract.</div>
@else
    <div class="ep-card p-4 mb-4">
        <h2 class="h6 fw-bold mb-3">Data Permanen Smart Contract</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="ep-kpi-label mb-1">ID Transaksi Terdaftar</div>
                <div class="ep-mono fw-semibold">{{ $chainRecord['transactionId'] }}</div>
            </div>
            <div class="col-md-3">
                <div class="ep-kpi-label mb-1">Status Registrasi</div>
                <span class="badge bg-success">TERDAFTAR</span>
            </div>
            <div class="col-md-3">
                <div class="ep-kpi-label mb-1">Nomor Blok</div>
                <div class="fw-semibold">#{{ $chainRecord['blockNumber'] ?? '-' }}</div>
            </div>
            <div class="col-12">
                <div class="ep-kpi-label mb-1">Hash SHA-256 On-Chain (bytes32)</div>
                <div class="p-2 bg-light border rounded ep-mono">{{ $chainRecord['dataHash'] }}</div>
            </div>
            <div class="col-12">
                <div class="ep-kpi-label mb-1">Hash Transaksi Ethereum</div>
                <div class="p-2 bg-light border rounded ep-mono">{{ $chainRecord['blockchainTxHash'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="ep-kpi-label mb-1">Alamat Dompet Registrar</div>
                <div class="ep-mono">{{ $chainRecord['registeredBy'] }}</div>
            </div>
            <div class="col-md-6">
                <div class="ep-kpi-label mb-1">Timestamp Blok On-Chain</div>
                <div>{{ $chainRecord['registeredAtIso'] }} (Unix: {{ $chainRecord['timestamp'] }})</div>
            </div>
        </div>
    </div>

    <div class="ep-card p-4">
        <h2 class="h6 fw-bold mb-2">Referensi Silang Database Off-Chain (MySQL)</h2>
        @if($offChainRecord)
            <p class="small text-muted mb-2">Catatan yang sesuai ditemukan di MySQL:</p>
            <a href="{{ route('transactions.show', $offChainRecord) }}" class="btn btn-sm btn-outline-dark">
                Buka Detail Transaksi MySQL ({{ $offChainRecord->name }} — {{ $offChainRecord->formattedAmount() }})
            </a>
        @else
            <p class="text-danger small mb-0">Tidak ditemukan baris data yang sesuai di MySQL untuk bukti on-chain ini.</p>
        @endif
    </div>
@endif
@endsection
