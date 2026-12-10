<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Services\BlockchainService;
use App\Services\TransactionHashService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Transaction::with('referenceTransaction')->latest('id');

        if ($request->filled('status') && in_array($request->status, ['pending', 'registered', 'failed'], true)) {
            $query->where('registration_status', $request->status);
        }

        if ($request->filled('type') && in_array($request->type, ['income', 'expense'], true)) {
            $query->where('type', $request->type);
        }

        $transactions = $query->paginate(12)->withQueryString();

        return view('transactions.index', compact('transactions'));
    }

    public function create(Request $request): View
    {
        $referenceTransaction = null;
        if ($request->filled('reference')) {
            $referenceTransaction = Transaction::where('transaction_code', $request->string('reference')->toString())
                ->where('registration_status', Transaction::STATUS_REGISTERED)
                ->first();
        }

        $registeredTransactions = Transaction::where('registration_status', Transaction::STATUS_REGISTERED)
            ->latest('id')
            ->take(50)
            ->get(['id', 'transaction_code', 'name', 'amount']);

        return view('transactions.create', compact('referenceTransaction', 'registeredTransactions'));
    }

    public function store(
        StoreTransactionRequest $request,
        TransactionHashService $hashService,
        BlockchainService $blockchainService
    ): RedirectResponse {
        $reference = null;
        if ($request->filled('reference_transaction_code')) {
            $reference = Transaction::where('transaction_code', $request->input('reference_transaction_code'))->first();
        }

        $transactionCode = $this->generateUniqueCode();

        $canonicalInput = [
            'transaction_code' => $transactionCode,
            'reference_transaction_code' => $reference?->transaction_code ?? '',
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'amount' => $request->input('amount'),
            'category' => $request->input('category'),
            'transaction_date' => $request->input('transaction_date'),
            'description' => $request->input('description', ''),
        ];

        $normalizedPayload = $hashService->canonicalPayload($canonicalInput);
        $dataHash = $hashService->computeHash($normalizedPayload);

        $transaction = Transaction::create([
            'transaction_code' => $transactionCode,
            'reference_transaction_id' => $reference?->id,
            'name' => $normalizedPayload['name'],
            'type' => $normalizedPayload['type'],
            'amount' => $normalizedPayload['amount'],
            'category' => $normalizedPayload['category'],
            'transaction_date' => $normalizedPayload['transaction_date'],
            'description' => $normalizedPayload['description'] !== '' ? $normalizedPayload['description'] : null,
            'data_hash' => $dataHash,
            'registration_status' => Transaction::STATUS_PENDING,
        ]);

        $chainResult = $blockchainService->registerTransaction($transaction->transaction_code, $dataHash);

        if ($chainResult['ok']) {
            $data = $chainResult['data'];
            $transaction->update([
                'blockchain_tx_hash' => $data['blockchainTxHash'] ?? null,
                'block_number' => $data['blockNumber'] ?? null,
                'registered_at' => isset($data['timestamp']) ? Carbon::createFromTimestamp((int) $data['timestamp']) : now(),
                'registration_status' => Transaction::STATUS_REGISTERED,
                'registration_error' => null,
            ]);

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('success', "Transaksi {$transaction->transaction_code} berhasil disimpan di MySQL dan dicatat ke blockchain Ethereum.");
        }

        $transaction->update([
            'registration_status' => Transaction::STATUS_FAILED,
            'registration_error' => $chainResult['error'] ?? 'Terjadi kesalahan saat mencatat ke blockchain.',
        ]);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('error', "Transaksi {$transaction->transaction_code} tersimpan di MySQL dengan status GAGAL (failed): " . ($chainResult['error'] ?? 'Registrasi blockchain gagal.'));
    }

    public function show(Transaction $transaction, TransactionHashService $hashService): View
    {
        $transaction->load(['referenceTransaction', 'corrections']);
        $canonicalJson = $hashService->canonicalJson($transaction);

        return view('transactions.show', compact('transaction', 'canonicalJson'));
    }

    public function retry(
        Transaction $transaction,
        TransactionHashService $hashService,
        BlockchainService $blockchainService
    ): RedirectResponse {
        if ($transaction->isRegistered()) {
            return redirect()
                ->route('transactions.show', $transaction)
                ->with('error', 'Transaksi ini sudah terdaftar di blockchain dan tidak dapat dikirim ulang.');
        }

        $transaction->load('referenceTransaction');

        // Retry aman: periksa di smart contract terlebih dahulu untuk memulihkan kegagalan parsial.
        $existing = $blockchainService->getTransaction($transaction->transaction_code);
        if (!$existing['ok']) {
            $transaction->update([
                'registration_status' => Transaction::STATUS_FAILED,
                'registration_error' => $existing['error'] ?? 'Layanan blockchain tidak dapat dijangkau saat pemeriksaan retry.',
            ]);

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('error', 'Percobaan ulang gagal: ' . ($existing['error'] ?? 'Layanan blockchain tidak dapat dijangkau.'));
        }

        if ($existing['found'] && is_array($existing['data'])) {
            $onChain = $existing['data'];
            $transaction->update([
                'blockchain_tx_hash' => $onChain['blockchainTxHash'] ?? $transaction->blockchain_tx_hash,
                'block_number' => $onChain['blockNumber'] ?? $transaction->block_number,
                'registered_at' => isset($onChain['timestamp']) ? Carbon::createFromTimestamp((int) $onChain['timestamp']) : now(),
                'registration_status' => Transaction::STATUS_REGISTERED,
                'registration_error' => null,
            ]);

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('success', 'Bukti transaksi sudah ditemukan di blockchain dan berhasil disinkronkan ke MySQL.');
        }

        $recomputedHash = $hashService->computeHash($transaction);
        $transaction->update([
            'data_hash' => $recomputedHash,
            'registration_status' => Transaction::STATUS_PENDING,
        ]);

        $chainResult = $blockchainService->registerTransaction($transaction->transaction_code, $recomputedHash);
        if ($chainResult['ok']) {
            $data = $chainResult['data'];
            $transaction->update([
                'blockchain_tx_hash' => $data['blockchainTxHash'] ?? null,
                'block_number' => $data['blockNumber'] ?? null,
                'registered_at' => isset($data['timestamp']) ? Carbon::createFromTimestamp((int) $data['timestamp']) : now(),
                'registration_status' => Transaction::STATUS_REGISTERED,
                'registration_error' => null,
            ]);

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('success', "Percobaan ulang berhasil! Transaksi {$transaction->transaction_code} kini telah terdaftar di blockchain.");
        }

        $transaction->update([
            'registration_status' => Transaction::STATUS_FAILED,
            'registration_error' => $chainResult['error'] ?? 'Percobaan ulang registrasi blockchain gagal.',
        ]);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('error', 'Percobaan ulang gagal: ' . ($chainResult['error'] ?? 'Kesalahan blockchain tidak diketahui.'));
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Transaction::where('transaction_code', $code)->exists());

        return $code;
    }
}
