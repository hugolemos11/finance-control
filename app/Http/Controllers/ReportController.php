<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Debt;
use App\Models\Investment;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Get cashflow reports for the last 12 months.
     */
    public function cashflow(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $monthsToFetch = $request->query('months', 12);

        $data = [];
        for ($i = $monthsToFetch - 1; $i >= 0; $i--) {
            $start = Carbon::now()->subMonths($i)->startOfMonth();
            $end = Carbon::now()->subMonths($i)->endOfMonth();

            $income = (float) Transaction::where('user_id', $userId)
                ->where('type', 'income')
                ->whereBetween('booked_at', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->sum('amount');

            $expense = (float) Transaction::where('user_id', $userId)
                ->where('type', 'expense')
                ->whereBetween('booked_at', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->sum('amount');

            $income = abs($income);
            $expense = abs($expense);
            $savings = $income - $expense;
            $savingsRate = $income > 0 ? round(($savings / $income) * 100, 2) : 0.0;

            $data[] = [
                'month' => $start->translatedFormat('M y'),
                'income' => $income,
                'expense' => $expense,
                'savings' => $savings,
                'savings_rate' => $savingsRate,
            ];
        }

        // Category breakdown for the last 30 days
        $categoryBreakdown = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->where('booked_at', '>=', Carbon::now()->subDays(30)->format('Y-m-d'))
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->select('categories.name', 'categories.color', 'categories.icon', DB::raw('SUM(ABS(transactions.amount)) as total'))
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->orderBy('total', 'desc')
            ->get();

        return response()->json([
            'history' => $data,
            'category_breakdown_30_days' => $categoryBreakdown,
        ]);
    }

    /**
     * Dynamic historical net worth calculation using a chronological rollback algorithm.
     */
    public function netWorth(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $monthsToFetch = $request->query('months', 12);

        // 1. Gather current asset & liability status
        $accounts = BankAccount::where('user_id', $userId)->where('is_active', true)->get();
        $investments = Investment::where('user_id', $userId)->get();
        $debts = Debt::where('user_id', $userId)->get();

        $currentAccountsBalance = (float) $accounts->sum('balance');
        
        $currentInvestmentsValue = 0.0;
        foreach ($investments as $inv) {
            $currentInvestmentsValue += (float) bcmul($inv->units, $inv->current_price ?? $inv->avg_buy_price, 4);
        }

        $currentDebtsBalance = (float) $debts->sum('current_balance');

        $history = [];

        // 2. Perform chronological rollback calculations
        for ($i = 0; $i < $monthsToFetch; $i++) {
            $targetDate = Carbon::now()->subMonths($i)->endOfMonth();

            // Total transaction amount registered AFTER the target date
            // Roll back bank accounts balance:
            // An expense after targetDate means the balance WAS higher, so we subtract expense (negative amount) -> i.e., adding back.
            // An income after targetDate means the balance WAS lower, so we subtract income (positive amount).
            $accountDiff = (float) Transaction::where('user_id', $userId)
                ->where('booked_at', '>', $targetDate->format('Y-m-d'))
                ->sum('amount');

            $rolledAccountsBalance = $currentAccountsBalance - $accountDiff;

            // Roll back investments:
            // Find all investment transactions made AFTER the target date, and subtract them from units
            $rolledInvestmentsValue = 0.0;
            foreach ($investments as $inv) {
                $txAfterUnits = (float) DB::table('investment_transactions')
                    ->where('investment_id', $inv->id)
                    ->where('transacted_at', '>', $targetDate->format('Y-m-d'))
                    ->sum(DB::raw("CASE WHEN type = 'buy' THEN units WHEN type = 'sell' THEN -units ELSE 0 END"));

                $rolledUnits = max((float)$inv->units - $txAfterUnits, 0.0);
                // Assume the price was approximately the same or the target avg price
                $rolledInvestmentsValue += (float) bcmul($rolledUnits, $inv->current_price ?? $inv->avg_buy_price, 4);
            }

            // Roll back debts:
            // For simple self-hosting, we assume debt payments were made, so debt was higher in the past.
            // Let's roll back debts by estimating that principal was higher by monthly_payment per month, up to principal amount
            $rolledDebtsBalance = 0.0;
            foreach ($debts as $d) {
                if ($targetDate->greaterThanOrEqualTo($d->start_date)) {
                    $monthsDiff = $targetDate->diffInMonths(Carbon::now());
                    $rolledBalance = min((float)$d->current_balance + ($monthsDiff * (float)$d->monthly_payment), (float)$d->principal);
                    $rolledDebtsBalance += $rolledBalance;
                }
            }

            $rolledNetWorth = ($rolledAccountsBalance + $rolledInvestmentsValue) - $rolledDebtsBalance;

            $history[] = [
                'month' => $targetDate->translatedFormat('M y'),
                'accounts' => round($rolledAccountsBalance, 2),
                'investments' => round($rolledInvestmentsValue, 2),
                'debts' => round($rolledDebtsBalance, 2),
                'net_worth' => round($rolledNetWorth, 2),
            ];
        }

        // Reverse history to show oldest first in visual charts
        return response()->json([
            'history' => array_reverse($history),
        ]);
    }
}
