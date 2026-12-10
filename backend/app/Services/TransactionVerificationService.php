<?php

namespace App\Services;

use App\Models\Transaction;

class TransactionVerificationService
{
    public function __construct(
        private readonly TransactionHashService $hashService,
        private readonly BlockchainService $blockchainService
    ) {
    }

    /**
     * Memverifikasi ID transaksi dengan membandingkan ulang hash SHA-256 kanonis dari MySQL
     * terhadap bukti permanen yang tersimpan pada smart contract ExpenseProof.sol.
     *
     * Hasil yang mungkin: VALID, TAMPERED, NOT FOUND, SERVICE_ERROR
     */
    public function verify(string $transactionCode): array
    {
        $code = trim($transactionCode);
        $dbRecord = Transaction::with('referenceTransaction')
            ->where('transaction_code', $code)
            ->first();

        $chainResponse = $this->blockchainService->getTransaction($code);

        if (!$chainResponse['ok']) {
            return [
                'transaction_code' => $code,
                'verdict' => 'SERVICE_ERROR',
                'label' => 'BLOCKCHAIN TIDAK TERJANGKAU',
                'badge_class' => 'warning',
                'message' => $chainResponse['error'] ?? 'Tidak dapat menghubungi layanan blockchain.',
                'db_record' => $dbRecord,
                'recomputed_hash' => $dbRecord ? $this->hashService->computeHash($dbRecord) : null,
                'canonical_json' => $dbRecord ? $this->hashService->canonicalJson($dbRecord) : null,
                'stored_db_hash' => $dbRecord?->data_hash,
                'on_chain_record' => null,
                'on_chain_hash' => null,
            ];
        }

        $onChain = $chainResponse['found'] ? $chainResponse['data'] : null;
        $onChainHash = $onChain ? strtolower((string) ($onChain['dataHashHex'] ?? '')) : null;

        if (!$onChain && !$dbRecord) {
            return [
                'transaction_code' => $code,
                'verdict' => 'NOT_FOUND',
                'label' => 'NOT FOUND (TIDAK DITEMUKAN)',
                'badge_class' => 'secondary',
                'message' => 'ID Transaksi tidak ditemukan di database MySQL maupun di blockchain.',
                'db_record' => null,
                'recomputed_hash' => null,
                'canonical_json' => null,
                'stored_db_hash' => null,
                'on_chain_record' => null,
                'on_chain_hash' => null,
            ];
        }

        if (!$onChain && $dbRecord) {
            return [
                'transaction_code' => $code,
                'verdict' => 'NOT_FOUND',
                'label' => 'NOT FOUND (TIDAK DITEMUKAN)',
                'badge_class' => 'secondary',
                'message' => 'Transaksi ada di MySQL (status: ' . strtoupper($dbRecord->registration_status) . '), tetapi belum terdaftar di blockchain.',
                'db_record' => $dbRecord,
                'recomputed_hash' => $this->hashService->computeHash($dbRecord),
                'canonical_json' => $this->hashService->canonicalJson($dbRecord),
                'stored_db_hash' => $dbRecord->data_hash,
                'on_chain_record' => null,
                'on_chain_hash' => null,
            ];
        }

        if ($onChain && !$dbRecord) {
            return [
                'transaction_code' => $code,
                'verdict' => 'TAMPERED',
                'label' => 'TAMPERED (TERMANIPULASI)',
                'badge_class' => 'danger',
                'message' => 'Blockchain menyimpan bukti untuk ID ini, namun data pada MySQL hilang (kemungkinan penghapusan tidak sah).',
                'db_record' => null,
                'recomputed_hash' => null,
                'canonical_json' => null,
                'stored_db_hash' => null,
                'on_chain_record' => $onChain,
                'on_chain_hash' => $onChainHash,
            ];
        }

        $recomputedHash = $this->hashService->computeHash($dbRecord);
        $canonicalJson = $this->hashService->canonicalJson($dbRecord);
        $matches = hash_equals($onChainHash, strtolower($recomputedHash));

        if ($matches) {
            return [
                'transaction_code' => $code,
                'verdict' => 'VALID',
                'label' => 'VALID (ASLI)',
                'badge_class' => 'success',
                'message' => 'Terverifikasi: Hash SHA-256 yang dihitung ulang dari MySQL cocok dengan hash permanen di smart contract Ethereum.',
                'db_record' => $dbRecord,
                'recomputed_hash' => $recomputedHash,
                'canonical_json' => $canonicalJson,
                'stored_db_hash' => $dbRecord->data_hash,
                'on_chain_record' => $onChain,
                'on_chain_hash' => $onChainHash,
            ];
        }

        return [
            'transaction_code' => $code,
            'verdict' => 'TAMPERED',
            'label' => 'TAMPERED (TERMANIPULASI)',
            'badge_class' => 'danger',
            'message' => 'Pelanggaran integritas terdeteksi: Hash SHA-256 hasil perhitungan ulang dari MySQL berbeda dengan catatan asli di blockchain!',
            'db_record' => $dbRecord,
            'recomputed_hash' => $recomputedHash,
            'canonical_json' => $canonicalJson,
            'stored_db_hash' => $dbRecord->data_hash,
            'on_chain_record' => $onChain,
            'on_chain_hash' => $onChainHash,
        ];
    }
}
