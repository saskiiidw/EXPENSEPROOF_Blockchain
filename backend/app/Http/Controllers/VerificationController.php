<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\TransactionVerificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(Request $request, TransactionVerificationService $verificationService): View
    {
        $transactionCode = trim((string) $request->input('transaction_code', ''));
        $result = null;

        if ($transactionCode !== '') {
            $result = $verificationService->verify($transactionCode);
        }

        $recentTransactions = Transaction::latest('id')
            ->take(10)
            ->get(['transaction_code', 'name', 'amount', 'registration_status']);

        return view('verify.index', compact('transactionCode', 'result', 'recentTransactions'));
    }
}
