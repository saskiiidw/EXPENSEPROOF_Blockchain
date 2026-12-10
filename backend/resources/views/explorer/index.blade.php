@extends('layouts.app')

@section('title', 'Blockchain Explorer')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--ep-navy);">Blockchain Explorer</h1>
        <p class="text-muted mb-0">Daftar bukti kriptografi yang dibaca langsung dari smart contract <code>ExpenseProof.sol</code> dan log event Ethereum.</p>
    </div>
    <span class="badge {{ $explorerOk ? 'bg-success' : 'bg-danger' }} fs-6">
        {{ $explorerOk ? 'Sinkronisasi On-Chain Aktif' : 'Blockchain Tidak Aktif' }}
    </span>
</div>

@if(!$explorerOk)
    <div class="alert alert-warning">
        <strong>Gagal memuat data on-chain:</strong> {{ $explorerError }}
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-md-5">
            <div class="ep-card p-3 h-100">
                <div class="ep-kpi-label mb-1">Alamat Smart Contract</div>
                <div class="ep-mono fw-semibold">{{ $explorerData['contractAddress'] ?? '-' }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ep-card p-3 h-100">
                <div class="ep-kpi-label mb-1">Chain ID Jaringan</div>
                <div class="h5 fw-bold mb-0">{{ $explorerData['chainId'] ?? '-' }}</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="ep-card p-3 h-100">
                <div class="ep-kpi-label mb-1">Blok Saat Ini</div>
                <div class="h5 fw-bold mb-0">#{{ $explorerData['currentBlock'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="ep-card p-3 h-100">
                <div class="ep-kpi-label mb-1">Total Bukti On-Chain</div>
                <div class="h5 fw-bold text-success mb-0">{{ $explorerData['total'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <div class="ep-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Hash Dokumen SHA-256</th>
                        <th>Hash Transaksi Blockchain</th>
                        <th>Blok</th>
                        <th>Waktu Pencatatan</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($explorerData['records'] ?? [] as $rec)
                        <tr>
                            <td class="ep-mono fw-semibold">{{ $rec['transactionId'] }}</td>
                            <td class="ep-mono text-muted" style="max-width: 220px;">{{ \Illuminate\Support\Str::limit($rec['dataHashHex'], 24) }}</td>
                            <td class="ep-mono text-muted" style="max-width: 220px;">{{ \Illuminate\Support\Str::limit($rec['blockchainTxHash'] ?? '-', 24) }}</td>
                            <td>#{{ $rec['blockNumber'] ?? '-' }}</td>
                            <td class="small">{{ \Carbon\Carbon::createFromTimestamp($rec['timestamp'])->format('Y-m-d H:i:s') }}</td>
                            <td><span class="badge bg-success">TERDAFTAR</span></td>
                            <td class="text-end">
                                <a href="{{ route('explorer.show', $rec['transactionId']) }}" class="btn btn-sm btn-outline-dark">Periksa</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada bukti transaksi yang tercatat di smart contract.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
