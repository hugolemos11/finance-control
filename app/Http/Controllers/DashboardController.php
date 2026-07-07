<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Budget;
use App\Models\Debt;
use App\Models\Investment;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $userId = $user->id;

        // Get selected month or default to current month
        $selectedMonthStr = $request->input('month', Carbon::now()->format('Y-m'));
        try {
            $selectedDate = Carbon::createFromFormat('Y-m', $selectedMonthStr);
        } catch (\Exception $e) {
            $selectedDate = Carbon::now();
            $selectedMonthStr = $selectedDate->format('Y-m');
        }

        $startOfMonth = $selectedDate->copy()->startOfMonth()->format('Y-m-d');
        $endOfMonth = $selectedDate->copy()->endOfMonth()->format('Y-m-d');

        // Generate available months for filtering (last 12 months)
        $availableMonths = [];
        for ($i = 0; $i < 12; $i++) {
            $month = Carbon::now()->subMonths($i);
            $availableMonths[] = [
                'value' => $month->format('Y-m'),
                'label' => $month->translatedFormat('F Y'),
            ];
        }

        // 1. Bank Accounts & Total Balances
        $accounts = BankAccount::where('user_id', $userId)
            ->where('is_active', true)
            ->get();

        $totalBalance = (float) $accounts->sum('balance');

        // 2. Investments & Gain/Loss
        $investments = Investment::where('user_id', $userId)->get();
        $totalInvestmentCost = 0.0;
        $totalInvestmentValue = 0.0;

        foreach ($investments as $inv) {
            $cost = (float) bcmul($inv->units, $inv->avg_buy_price, 4);
            $currValue = (float) bcmul($inv->units, $inv->current_price ?? $inv->avg_buy_price, 4);
            $totalInvestmentCost += $cost;
            $totalInvestmentValue += $currValue;
        }

        $investmentGainLossPercent = $totalInvestmentCost > 0
            ? (($totalInvestmentValue - $totalInvestmentCost) / $totalInvestmentCost) * 100
            : 0.0;

        // 3. Debts & Liabilities
        $debts = Debt::where('user_id', $userId)->get();
        $totalDebt = (float) $debts->sum('current_balance');

        // Net Worth = Assets (accounts + investments) - Liabilities (debts)
        $netWorth = ($totalBalance + $totalInvestmentValue) - $totalDebt;

        // 4. Budgets and Spent Status for chosen month

        $budgets = Budget::where('user_id', $userId)
            ->with('category')
            ->get()
            ->map(function ($budget) use ($userId, $startOfMonth, $endOfMonth) {
                $spent = (float) Transaction::where('user_id', $userId)
                    ->where('category_id', $budget->category_id)
                    ->where('type', 'expense')
                    ->whereBetween('booked_at', [$startOfMonth, $endOfMonth])
                    ->sum('amount');

                $spent = abs($spent);
                $percent = $budget->amount > 0 ? min(round(($spent / $budget->amount) * 100), 200) : 0;

                return [
                    'id' => $budget->id,
                    'category_name' => $budget->category->name,
                    'category_color' => $budget->category->color,
                    'category_icon' => $budget->category->icon,
                    'limit' => (float) $budget->amount,
                    'spent' => $spent,
                    'percent' => $percent,
                ];
            });

        // 5. Recent Transactions
        $recentTransactions = Transaction::where('user_id', $userId)
            ->with(['bankAccount', 'category', 'debt', 'investment'])
            ->orderBy('booked_at', 'desc')
            ->orderBy('id', 'desc')
            ->take(10)
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'description' => $tx->description,
                    'merchant_name' => $tx->merchant_name,
                    'amount' => (float) $tx->amount,
                    'currency' => $tx->currency,
                    'booked_at' => $tx->booked_at->format('Y-m-d'),
                    'type' => $tx->type,
                    'account_name' => $tx->bankAccount->name,
                    'category_name' => $tx->category->name ?? 'Sem Categoria',
                    'category_icon' => $tx->category->icon ?? '❓',
                    'category_color' => $tx->category->color ?? '#9CA3AF',
                    'debt_name' => $tx->debt->name ?? null,
                    'investment_name' => $tx->investment->name ?? null,
                ];
            });

        // 6. Cashflow Chart Data (Last 6 Months)
        $cashflowData = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->subMonths($i)->startOfMonth();
            $monthEnd = Carbon::now()->subMonths($i)->endOfMonth();

            $income = (float) Transaction::where('user_id', $userId)
                ->where('type', 'income')
                ->whereBetween('booked_at', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
                ->sum('amount');

            $expense = (float) Transaction::where('user_id', $userId)
                ->where('type', 'expense')
                ->whereBetween('booked_at', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
                ->sum('amount');

            $cashflowData[] = [
                'label' => $monthStart->translatedFormat('M y'),
                'income' => abs($income),
                'expense' => abs($expense),
            ];
        }

        $pendingApprovalsCount = Transaction::where('user_id', $userId)
            ->where('is_reconciled', false)
            ->count();

        // 7. Group expenses by category for pie chart
        $expensesByCategory = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->whereBetween('booked_at', [$startOfMonth, $endOfMonth])
            ->select('category_id', DB::raw('SUM(amount) as total_amount'))
            ->groupBy('category_id')
            ->with('category')
            ->get()
            ->map(function ($item) {
                $category = $item->category;
                return [
                    'category_name' => $category ? $category->name : 'Sem Categoria',
                    'category_color' => $category ? $category->color : '#9CA3AF',
                    'category_icon' => $category ? $category->icon : '❓',
                    'total_amount' => abs((float) $item->total_amount),
                ];
            })
            ->values();

        // 8. Incomes of the selected month & monthly balance (income - expense)
        $selectedIncome = (float) Transaction::where('user_id', $userId)
            ->where('type', 'income')
            ->whereBetween('booked_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $selectedExpense = (float) Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->whereBetween('booked_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $selectedIncome = abs($selectedIncome);
        $selectedExpense = abs($selectedExpense);
        $monthBalance = $selectedIncome - $selectedExpense;

        $incomeTransactions = Transaction::where('user_id', $userId)
            ->where('type', 'income')
            ->whereBetween('booked_at', [$startOfMonth, $endOfMonth])
            ->orderBy('booked_at', 'desc')
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'description' => $tx->description,
                    'amount' => abs((float) $tx->amount),
                    'booked_at' => $tx->booked_at->format('d/m/Y'),
                ];
            });

        return view('dashboard', [
            'monthly_balance' => [
                'income' => $selectedIncome,
                'expense' => $selectedExpense,
                'balance' => $monthBalance,
                'incomes' => $incomeTransactions,
            ],
            'balances' => [
                'total_balance' => $totalBalance,
                'total_investments' => $totalInvestmentValue,
                'total_debt' => $totalDebt,
                'net_worth' => $netWorth,
                'investment_gain_loss_percent' => round($investmentGainLossPercent, 2),
            ],
            'accounts' => $accounts->map(fn($acc) => [
                'id' => $acc->id,
                'name' => $acc->name,
                'bank_name' => $acc->bank_name,
                'balance' => (float) $acc->balance,
                'currency' => $acc->currency,
            ]),
            'recent_transactions' => $recentTransactions,
            'budgets' => $budgets,
            'cashflow_chart' => $cashflowData,
            'pending_approvals_count' => $pendingApprovalsCount,
            'selected_month' => $selectedMonthStr,
            'available_months' => $availableMonths,
            'expenses_by_category' => $expensesByCategory,
        ]);
    }
}
