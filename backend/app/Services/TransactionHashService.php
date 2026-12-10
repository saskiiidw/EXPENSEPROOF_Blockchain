<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\CarbonInterface;

class TransactionHashService
{
    /**
     * Build a deterministic canonical array with fixed key ordering and normalized formats.
     * Both registration and verification MUST pass through this exact routine.
     */
    public function canonicalPayload(Transaction|array $source): array
    {
        if ($source instanceof Transaction) {
            $referenceCode = $source->referenceTransaction?->transaction_code ?? '';
            $txDate = $source->transaction_date instanceof CarbonInterface
                ? $source->transaction_date->format('Y-m-d')
                : substr((string) $source->transaction_date, 0, 10);

            $raw = [
                'transaction_code' => $source->transaction_code,
                'reference_transaction_code' => $referenceCode,
                'name' => $source->name,
                'type' => $source->type,
                'amount' => $source->amount,
                'category' => $source->category,
                'transaction_date' => $txDate,
                'description' => $source->description ?? '',
            ];
        } else {
            $raw = $source;
        }

        return [
            'transaction_code' => $this->normalizeText($raw['transaction_code'] ?? ''),
            'reference_transaction_code' => $this->normalizeText($raw['reference_transaction_code'] ?? ''),
            'name' => $this->normalizeText($raw['name'] ?? ''),
            'type' => strtolower($this->normalizeText($raw['type'] ?? '')),
            'amount' => $this->normalizeAmount($raw['amount'] ?? '0'),
            'category' => $this->normalizeText($raw['category'] ?? ''),
            'transaction_date' => substr($this->normalizeText($raw['transaction_date'] ?? ''), 0, 10),
            'description' => $this->normalizeText($raw['description'] ?? ''),
        ];
    }

    public function canonicalJson(Transaction|array $source): string
    {
        return json_encode(
            $this->canonicalPayload($source),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    public function computeHash(Transaction|array $source): string
    {
        return hash('sha256', $this->canonicalJson($source));
    }

    public function normalizeAmount(string|int|float $amount): string
    {
        $raw = trim((string) $amount);
        if (preg_match('/^(\d+)(?:\.(\d+))?$/', $raw, $matches)) {
            $whole = ltrim($matches[1], '0');
            if ($whole === '') {
                $whole = '0';
            }
            $fraction = substr(($matches[2] ?? '') . '00', 0, 2);
            return $whole . '.' . $fraction;
        }

        return number_format((float) $raw, 2, '.', '');
    }

    private function normalizeText(?string $value): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", (string) $value);
        return trim($normalized);
    }
}
