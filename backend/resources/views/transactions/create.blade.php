@extends('layouts.app')

@section('title', 'Input Transaksi')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1" style="color: var(--ep-navy);">Catat Transaksi Keuangan</h1>
    <p class="text-muted mb-0">Data transaksi disimpan di MySQL, di-hash menggunakan SHA-256, lalu dicatat ke smart contract <code>ExpenseProof.sol</code>.</p>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="ep-card p-4">
            @if($referenceTransaction)
                <div class="alert alert-info d-flex align-items-center gap-2">
                    <i class="bi bi-arrow-repeat"></i>
                    <div>
                        Membuat <strong>Catatan Koreksi</strong> yang mereferensikan transaksi asli
                        <span class="ep-mono fw-bold">{{ $referenceTransaction->transaction_code }}</span>
                        ({{ $referenceTransaction->name }} — {{ $referenceTransaction->formattedAmount() }}).
                    </div>
                </div>
            @endif

            <form action="{{ route('transactions.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="name" class="form-label fw-semibold">Nama Transaksi <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="Contoh: Pembelian Perlengkapan Kantor" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="type" class="form-label fw-semibold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
                            <option value="expense" {{ old('type', $referenceTransaction?->type ?? 'expense') === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                            <option value="income" {{ old('type', $referenceTransaction?->type) === 'income' ? 'selected' : '' }}>Pemasukan</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="amount" class="form-label fw-semibold">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount') }}"
                               class="form-control @error('amount') is-invalid @enderror"
                               placeholder="75000" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <input type="text" list="categoryOptions" id="category" name="category"
                               value="{{ old('category', $referenceTransaction?->category) }}"
                               class="form-control @error('category') is-invalid @enderror"
                               placeholder="Operasional" required>
                        <datalist id="categoryOptions">
                            <option value="Operasional">
                            <option value="Penjualan">
                            <option value="Utilitas">
                            <option value="Gaji">
                            <option value="Peralatan">
                            <option value="Koreksi">
                        </datalist>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="transaction_date" class="form-label fw-semibold">Tanggal Transaksi <span class="text-danger">*</span></label>
                        <input type="date" id="transaction_date" name="transaction_date"
                               value="{{ old('transaction_date', now()->format('Y-m-d')) }}"
                               class="form-control @error('transaction_date') is-invalid @enderror" required>
                        @error('transaction_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="reference_transaction_code" class="form-label fw-semibold">
                            Referensi ID Transaksi Asli <span class="text-muted fw-normal">(Opsional — khusus untuk catatan koreksi)</span>
                        </label>
                        <select id="reference_transaction_code" name="reference_transaction_code"
                                class="form-select @error('reference_transaction_code') is-invalid @enderror">
                            <option value="">-- Tidak Ada (Transaksi Baru Standar) --</option>
                            @foreach($registeredTransactions as $reg)
                                <option value="{{ $reg->transaction_code }}"
                                    {{ old('reference_transaction_code', $referenceTransaction?->transaction_code) === $reg->transaction_code ? 'selected' : '' }}>
                                    {{ $reg->transaction_code }} — {{ $reg->name }} ({{ $reg->formattedAmount() }})
                                </option>
                            @endforeach
                        </select>
                        @error('reference_transaction_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="description" name="description" rows="3"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Catatan tambahan atau penjelasan koreksi transaksi...">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-emerald px-4">
                        <i class="bi bi-shield-lock me-1"></i> Simpan &amp; Catat Hash ke Blockchain
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="ep-card p-4">
            <h2 class="h6 fw-bold mb-3">Alur Pendaftaran Transaksi</h2>
            <ol class="small text-muted ps-3 mb-0 d-grid gap-2">
                <li>Input divalidasi dan diberi ID unik <code>TXN-YYYYMMDD-XXXXXX</code>.</li>
                <li>Data disimpan ke MySQL dengan status awal <code>pending</code>.</li>
                <li>Payload JSON kanonis dibentuk dan di-hash dengan algoritma <strong>SHA-256</strong>.</li>
                <li>Hanya <code>transactionId</code> dan hash <code>bytes32</code> yang dikirim ke <code>ExpenseProof.sol</code>.</li>
                <li>Hash transaksi Ethereum &amp; nomor blok memperbarui status MySQL menjadi <code>registered</code> (atau <code>failed</code> jika node mati).</li>
            </ol>
        </div>
    </div>
</div>
@endsection
