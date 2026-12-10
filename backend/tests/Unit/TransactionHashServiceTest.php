<?php

namespace Tests\Unit;

use App\Services\TransactionHashService;
use PHPUnit\Framework\TestCase;

class TransactionHashServiceTest extends TestCase
{
    public function test_canonical_hash_is_deterministic_across_equivalent_formats(): void
    {
        $service = new TransactionHashService();

        $hashFromInt = $service->computeHash([
            'transaction_code' => 'TXN-20261208-ABC123',
            'reference_transaction_code' => '',
            'name' => '  Office Supplies  ',
            'type' => 'expense',
            'amount' => 75000,
            'category' => 'Operational',
            'transaction_date' => '2026-12-08',
            'description' => "Line 1\r\nLine 2",
        ]);

        $hashFromDecimalString = $service->computeHash([
            'transaction_code' => 'TXN-20261208-ABC123',
            'reference_transaction_code' => null,
            'name' => 'Office Supplies',
            'type' => 'EXPENSE',
            'amount' => '75000.00',
            'category' => 'Operational',
            'transaction_date' => '2026-12-08',
            'description' => "Line 1\nLine 2",
        ]);

        $this->assertSame($hashFromInt, $hashFromDecimalString);
        $this->assertSame(64, strlen($hashFromInt));
    }

    public function test_amount_manipulation_changes_sha256_hash(): void
    {
        $service = new TransactionHashService();

        $originalHash = $service->computeHash([
            'transaction_code' => 'TXN-20261208-ABC123',
            'reference_transaction_code' => '',
            'name' => 'Office Supplies',
            'type' => 'expense',
            'amount' => '75000.00',
            'category' => 'Operational',
            'transaction_date' => '2026-12-08',
            'description' => 'Printer paper',
        ]);

        $tamperedHash = $service->computeHash([
            'transaction_code' => 'TXN-20261208-ABC123',
            'reference_transaction_code' => '',
            'name' => 'Office Supplies',
            'type' => 'expense',
            'amount' => '150000.00',
            'category' => 'Operational',
            'transaction_date' => '2026-12-08',
            'description' => 'Printer paper',
        ]);

        $this->assertNotSame($originalHash, $tamperedHash);
    }
}
