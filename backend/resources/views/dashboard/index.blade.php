@extends('layouts.app')

@section('title', 'Dasbor')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--ep-navy);">Dasbor Integritas Keuangan</h1>
        <p class="text-muted mb-0">Ringkasan catatan transaksi keuangan dan status pencatatan bukti pada blockchain Ethereum.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('verify.index') }}" class="btn btn-outline-dark">
            <i class="bi bi-patch-check me-1"></i> Verifikasi Data
        </a>
        <a href="{{ route('transactions.create') }}" class="btn btn-emerald">
            <i class="bi bi-plus-lg me-1"></i> Tambah Transaksi
        </a>
    </div>
</div>

@if(!$networkHealth['rpcConnected'] || !$networkHealth['contractDeployed'])
    <div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
        <i class="bi bi-exclamation-diamond-fill mt-1"></i>
        <div>
            <strong>Peringatan Jaringan Blockchain:</strong>
            @if(!$networkHealth['serviceReachable'])
                Layanan integrasi Node.js blockchain sedang tidak aktif (<code>{{ config('blockchain.url') }}</code>).
            @elseif(!$networkHealth['rpcConnected'])
                Node blockchain lokal Hardhat tidak terjangkau. Jalankan <code>npx hardhat node</code> lalu deploy smart contract.
            @else
                Bytecode smart contract tidak ditemukan pada node Hardhat yang aktif. Jalankan <code>npm run deploy:local</code>.
            @endif
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="ep-card p-3 h-100">
            <div class="ep-kpi-label mb-2">Total Transaksi</div>
            <div class="h3 fw-bold mb-1" style="color: var(--ep-navy);">{{ $totalTransactions }}</div>
            <div class="small text-muted">
                <span class="text-success fw-semibold">{{ $registeredCount }} terdaftar</span>
                @if($failedCount > 0)
                    • <span class="text-danger fw-semibold">{{ $failedCount }} gagal</span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="ep-card p-3 h-100">
            <div class="ep-kpi-label mb-2">Total Pemasukan</div>
            <div class="h3 fw-bold text-success mb-1">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
            <div class="small text-muted">Akumulasi pemasukan di MySQL</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="ep-card p-3 h-100">
            <div class="ep-kpi-label mb-2">Total Pengeluaran</div>
            <div class="h3 fw-bold text-danger mb-1">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
            <div class="small text-muted">Akumulasi pengeluaran di MySQL</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="ep-card p-3 h-100">
            <div class="ep-kpi-label mb-2">Status Jaringan Blockchain</div>
            @if($networkHealth['rpcConnected'] && $networkHealth['contractDeployed'])
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-success fs-6">TERHUBUNG</span>
                    <span class="small text-muted">Chain #{{ $networkHealth['chainId'] }}</span>
                </div>
                <div class="small text-muted">Blok #{{ $networkHealth['blockNumber'] }} • {{ $networkHealth['totalOnChainTransactions'] }} bukti on-chain</div>
            @else
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-danger fs-6">TERPUTUS / BELUM DEPLOY</span>
                </div>
                <div class="small text-muted">{{ $networkHealth['status'] }}</div>
            @endif
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="ep-card overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Transaksi Terbaru</h2>
                <a href="{{ route('transactions.index') }}" class="small text-decoration-none fw-semibold">Lihat Semua &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Nama Transaksi</th>
                            <th>Jenis</th>
                            <th class="text-end">Nominal</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $tx)
                            <tr>
                                <td class="ep-mono fw-semibold">{{ $tx->transaction_code }}</td>
                                <td>
                                    {{ $tx->name }}
                                    @if($tx->reference_transaction_id)
                                        <span class="badge bg-info-subtle text-info-emphasis ms-1">Koreksi</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $tx->type === 'income' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                        {{ $tx->type === 'income' ? 'PEMASUKAN' : 'PENGELUARAN' }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">{{ $tx->formattedAmount() }}</td>
                                <td>
                                    @if($tx->registration_status === 'registered')
                                        <span class="badge bg-success">Terdaftar</span>
                                    @elseif($tx->registration_status === 'failed')
                                        <span class="badge bg-danger">Gagal</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada transaksi yang dicatat. <a href="{{ route('transactions.create') }}">Catat transaksi pertama Anda</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="ep-card p-3 mb-3">
            <h2 class="h6 fw-bold mb-3">Informasi Smart Contract</h2>
            <div class="mb-2">
                <div class="ep-kpi-label">Alamat Kontrak</div>
                <div class="ep-mono">{{ $networkHealth['contractAddress'] ?? 'Belum dideploy' }}</div>
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <div class="ep-kpi-label">Chain ID</div>
                    <div class="fw-semibold">{{ $networkHealth['chainId'] ?? '-' }}</div>
                </div>
                <div class="col-6">
                    <div class="ep-kpi-label">Blok Terbaru</div>
                    <div class="fw-semibold">{{ $networkHealth['blockNumber'] ?? '-' }}</div>
                </div>
            </div>
        </div>

        <div class="ep-card p-3">
            <h2 class="h6 fw-bold mb-3">Registrasi Blockchain Terakhir</h2>
            @if($latestRegistered)
                <div class="mb-2">
                    <div class="ep-kpi-label">ID Transaksi</div>
                    <div class="ep-mono fw-semibold">{{ $latestRegistered->transaction_code }}</div>
                </div>
                <div class="mb-2">
                    <div class="ep-kpi-label">Hash Data SHA-256</div>
                    <div class="ep-mono text-muted">{{ $latestRegistered->data_hash }}</div>
                </div>
                <div class="mb-2">
                    <div class="ep-kpi-label">Hash Transaksi Blockchain</div>
                    <div class="ep-mono text-muted">{{ $latestRegistered->blockchain_tx_hash }}</div>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-3">
                    <span>Blok #{{ $latestRegistered->block_number }}</span>
                    <span>{{ $latestRegistered->registered_at?->format('Y-m-d H:i:s') }}</span>
                </div>
                <a href="{{ route('verify.index', ['transaction_code' => $latestRegistered->transaction_code]) }}" class="btn btn-sm btn-navy w-100">
                    Verifikasi Transaksi Ini
                </a>
            @else
                <p class="text-muted small mb-0">Belum ada transaksi yang tercatat di blockchain.</p>
            @endif
        </div>
    </div>
</div>
@endsection
