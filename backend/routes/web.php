<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExplorerController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('transactions')->name('transactions.')->group(function () {
    Route::get('/', [TransactionController::class, 'index'])->name('index');
    Route::get('/create', [TransactionController::class, 'create'])->name('create');
    Route::post('/', [TransactionController::class, 'store'])->name('store');
    Route::get('/{transaction:transaction_code}', [TransactionController::class, 'show'])->name('show');
    Route::post('/{transaction:transaction_code}/retry', [TransactionController::class, 'retry'])->name('retry');
});

Route::match(['get', 'post'], '/verify', [VerificationController::class, 'index'])->name('verify.index');

Route::prefix('explorer')->name('explorer.')->group(function () {
    Route::get('/', [ExplorerController::class, 'index'])->name('index');
    Route::get('/{transactionCode}', [ExplorerController::class, 'show'])->name('show');
});
