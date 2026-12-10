<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BlockchainService;
use Illuminate\View\View;

class ExplorerController extends Controller
{
    public function index(BlockchainService $blockchainService): View
    {
        $explorer = $blockchainService->getExplorer();
        $health = $blockchainService->health();

        return view('explorer.index', [
            'explorerOk' => $explorer['ok'],
            'explorerError' => $explorer['error'],
            'explorerData' => $explorer['data'],
            'health' => $health,
        ]);
    }

    public function show(string $transactionCode, BlockchainService $blockchainService): View
    {
        $chainResult = $blockchainService->getTransaction($transactionCode);
        $offChainRecord = Transaction::where('transaction_code', $transactionCode)->first();

        return view('explorer.show', [
            'transactionCode' => $transactionCode,
            'chainOk' => $chainResult['ok'],
            'chainFound' => $chainResult['found'],
            'chainRecord' => $chainResult['data'],
            'chainError' => $chainResult['error'],
            'offChainRecord' => $offChainRecord,
        ]);
    }
}
