<?php

use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\NordigenController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return view('welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Public Bank Callback Route (auth is handled dynamically inside the controller to prevent SameSite session loss issues)
Route::get('/accounts/callback', [NordigenController::class, 'callback'])->name('nordigen.callback');

// Guarded Personal Finance Monitor Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('/transactions/{id}/categorise', [TransactionController::class, 'categorise'])->name('transactions.categorise');
    Route::post('/transactions/{id}/approve', [TransactionController::class, 'approve'])->name('transactions.approve');
    Route::post('/transactions/approve-all', [TransactionController::class, 'approveAll'])->name('transactions.approve-all');

    // Bank Accounts & GoCardless Open Banking
    Route::get('/accounts', [BankAccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [BankAccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{id}', [BankAccountController::class, 'update'])->name('accounts.update');
    Route::delete('/accounts/{id}', [BankAccountController::class, 'destroy'])->name('accounts.destroy');
    Route::get('/accounts/banks', [NordigenController::class, 'getBanks'])->name('nordigen.banks');
    Route::post('/accounts/connect', [NordigenController::class, 'initiateLink'])->name('nordigen.connect');
    Route::post('/accounts/{id}/sync', [NordigenController::class, 'syncAccount'])->name('accounts.sync');
    Route::post('/accounts/{id}/import', [BankAccountController::class, 'importCsv'])->name('accounts.import');

    // Budgets
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::put('/budgets/{id}', [BudgetController::class, 'update'])->name('budgets.update');

    // Investments
    Route::get('/investments', [InvestmentController::class, 'index'])->name('investments.index');
    Route::post('/investments', [InvestmentController::class, 'store'])->name('investments.store');
    Route::post('/investments/{id}/transaction', [InvestmentController::class, 'addTransaction'])->name('investments.transaction');
    Route::post('/investments/import', [InvestmentController::class, 'importCsv'])->name('investments.import');
    Route::post('/investments/sync-coinbase', [InvestmentController::class, 'syncCoinbase'])->name('investments.sync-coinbase');
    Route::post('/investments/sync-prices', [InvestmentController::class, 'syncPrices'])->name('investments.sync-prices');
    Route::put('/investments/{investment}', [InvestmentController::class, 'update'])->name('investments.update');
    Route::delete('/investments/{investment}', [InvestmentController::class, 'destroy'])->name('investments.destroy');

    // Debts
    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::post('/debts', [DebtController::class, 'store'])->name('debts.store');
    Route::put('/debts/{debt}', [DebtController::class, 'update'])->name('debts.update');
    Route::delete('/debts/{debt}', [DebtController::class, 'destroy'])->name('debts.destroy');
    Route::post('/debts/{debt}/pay', [DebtController::class, 'pay'])->name('debts.pay');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/rules', [CategoryController::class, 'storeRule'])->name('categories.rules.store');
    Route::delete('/categories/rules/{id}', [CategoryController::class, 'destroyRule'])->name('categories.rules.destroy');
    Route::post('/categories/rules/defaults', [CategoryController::class, 'populateDefaults'])->name('categories.rules.defaults');

    // Reports APIs
    Route::get('/reports/cashflow', [ReportController::class, 'cashflow'])->name('reports.cashflow');
    Route::get('/reports/net-worth', [ReportController::class, 'netWorth'])->name('reports.net-worth');

    // Profile Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
