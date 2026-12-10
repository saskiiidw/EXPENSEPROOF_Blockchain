<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BlockchainService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(BlockchainService $blockchainService): View
    {
        $totalTransactions = Transaction::count();
        $registeredCount = Transaction::where('registration_status', Transaction::STATUS_REGISTERED)->count();
        $failedCount = Transaction::where('registration_status', Transaction::STATUS_FAILED)->count();

        $totalIncome = (float) Transaction::where('type', 'income')->sum('amount');
        $totalExpense = (float) Transaction::where('type', 'expense')->sum('amount');

        $recentTransactions = Transaction::latest('id')->take(6)->get();
        $latestRegistered = Transaction::where('registration_status', Transaction::STATUS_REGISTERED)
            ->latest('registered_at')
            ->latest('id')
            ->first();

        $networkHealth = $blockchainService->health();

        return view('dashboard.index', compact(
            'totalTransactions',
            'registeredCount',
            'failedCount',
            'totalIncome',
            'totalExpense',
            'recentTransactions',
            'latestRegistered',
            'networkHealth'
        ));
    }
}
