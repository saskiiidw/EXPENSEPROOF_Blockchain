@extends('layouts.app')

@section('title', 'Verifikasi Integritas Transaksi')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1" style="color: var(--ep-navy);">Verifikasi Integritas Transaksi</h1>
    <p class="text-muted mb-0">Menghitung ulang hash SHA-256 dari data MySQL dan membandingkannya dengan bukti permanen pada <code>ExpenseProof.sol</code>.</p>
</div>

<div class="ep-card p-4 mb-4">
    <form method="GET" action="{{ route('verify.index') }}" class="row g-3 align-items-end">
        <div class="col-md-9">
            <label for="transaction_code" class="form-label fw-semibold">ID Transaksi</label>
            <input type="text" id="transaction_code" name="transaction_code" value="{{ $transactionCode }}"
                   class="form-control ep-mono" placeholder="Contoh: TXN-20261208-XXXXXX" required>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-emerald w-100">
                <i class="bi bi-search me-1"></i> Verifikasi Sekarang
            </button>
        </div>
    </form>

    @if($recentTransactions->isNotEmpty())
        <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
            <span class="small text-muted">Pilih cepat:</span>
            @foreach($recentTransactions as $recent)
                <a href="{{ route('verify.index', ['transaction_code' => $recent->transaction_code]) }}"
                   class="badge rounded-pill text-decoration-none {{ $transactionCode === $recent->transaction_code ? 'bg-dark' : 'bg-light text-dark border' }}">
                    {{ $recent->transaction_code }} ({{ $recent->formattedAmount() }})
                </a>
            @endforeach
        </div>
    @endif
</div>

@if($result)
    <div class="ep-card overflow-hidden mb-4 border-{{ $result['badge_class'] }}">
        <div class="p-4 bg-{{ $result['badge_class'] }} text-white d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small text-uppercase opacity-75">Hasil Verifikasi</div>
                <div class="h2 fw-bold mb-1">{{ $result['label'] }}</div>
                <div>{{ $result['message'] }}</div>
            </div>
            <div class="text-end">
                <div class="small opacity-75">ID Target</div>
                <div class="ep-mono fw-bold fs-5">{{ $result['transaction_code'] }}</div>
            </div>
        </div>

        <div class="p-4">
            <div class="row g-4">
                <div class="col-md-6">
                    <h3 class="h6 fw-bold mb-2">1. Perhitungan Off-Chain (MySQL)</h3>
                    @if($result['db_record'])
                        <div class="small text-muted mb-2">
                            Data: <strong>{{ $result['db_record']->name }}</strong> —
                            <span class="fw-bold text-dark">{{ $result['db_record']->formattedAmount() }}</span>
                            ({{ $result['db_record']->type === 'income' ? 'PEMASUKAN' : 'PENGELUARAN' }}, {{ $result['db_record']->transaction_date->format('Y-m-d') }})
                        </div>
                        <div class="ep-kpi-label mb-1">Hash SHA-256 Hasil Hitung Ulang</div>
                        <div class="p-2 rounded border ep-mono mb-3 {{ $result['verdict'] === 'TAMPERED' ? 'bg-danger-subtle border-danger' : 'bg-light' }}">
                            {{ $result['recomputed_hash'] }}
                        </div>
                        <div class="ep-kpi-label mb-1">Payload Kanonis yang Dihitung</div>
                        <pre class="p-2 bg-dark text-light rounded small mb-0" style="white-space: pre-wrap;">{{ $result['canonical_json'] }}</pre>
                    @else
                        <div class="alert alert-secondary mb-0">Data transaksi tidak ditemukan di database MySQL.</div>
                    @endif
                </div>

                <div class="col-md-6">
                    <h3 class="h6 fw-bold mb-2">2. Bukti On-Chain (ExpenseProof.sol)</h3>
                    @if($result['on_chain_record'])
                        <div class="small text-muted mb-2">
                            Blok #{{ $result['on_chain_record']['blockNumber'] ?? '-' }} •
                            Tercatat pada {{ $result['on_chain_record']['registeredAtIso'] ?? '-' }}
                        </div>
                        <div class="ep-kpi-label mb-1">Hash SHA-256 Asli di Blockchain</div>
                        <div class="p-2 rounded border ep-mono mb-3 bg-success-subtle border-success">
                            {{ $result['on_chain_hash'] }}
                        </div>
                        <div class="ep-kpi-label mb-1">Hash Transaksi Blockchain</div>
                        <div class="p-2 bg-light border rounded ep-mono mb-3">
                            {{ $result['on_chain_record']['blockchainTxHash'] ?? '-' }}
                        </div>
                        <div class="ep-kpi-label mb-1">Didaftarkan Oleh (Alamat Registrar)</div>
                        <div class="p-2 bg-light border rounded ep-mono">
                            {{ $result['on_chain_record']['registeredBy'] ?? '-' }}
                        </div>
                    @else
                        <div class="alert alert-secondary mb-0">Belum ada bukti transaksi yang tercatat pada smart contract untuk ID ini.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
