<?php

namespace App\Jobs;

use App\Models\BankAccount;
use App\Models\NordigenConnection;
use App\Models\Transaction;
use App\Services\CategoryRuleEngine;
use App\Services\EnableBankingService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncBankAccountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(protected BankAccount $account)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(EnableBankingService $eb): void
    {
        $account = $this->account;
        Log::info("Starting sync for bank account ID: {$account->id} ({$account->name})");

        // Find the active connection for this account
        $connection = NordigenConnection::where('user_id', $account->user_id)
            ->where('requisition_id', $account->nordigen_requisition_id)
            ->first();

        if (!$connection) {
            Log::error("Sync aborted: Active connection not found for account ID {$account->id}.");
            return;
        }

        $eb->setConnection($connection);

        DB::beginTransaction();
        try {
            // 1. Update balances from the API
            $balances = $eb->getAccountBalances($account->nordigen_account_id);
            $balanceAmount = null;

            // Preferred types in order of priority
            $preferredTypes = [
                'interim_available', 'interimAvailable',
                'ITAV',                                   // Enable Banking variant
                'closing_booked', 'closingBooked',
                'CLBD',                                   // Enable Banking variant
                'expected',
                'XPCD',                                   // Enable Banking variant
                'opening_booked', 'openingBooked',
            ];

            foreach ($preferredTypes as $preferred) {
                foreach ($balances as $bal) {
                    $type = $bal['balance_type'] ?? $bal['balanceType'] ?? '';
                    if ($type === $preferred) {
                        $amountData = $bal['balance_amount'] ?? $bal['balanceAmount'] ?? [];
                        $balanceAmount = (float) ($amountData['amount'] ?? 0.00);
                        break 2; // found preferred type, stop both loops
                    }
                }
            }

            // Fallback: use the first balance returned, whatever the type
            if ($balanceAmount === null && !empty($balances)) {
                $amountData = $balances[0]['balance_amount'] ?? $balances[0]['balanceAmount'] ?? [];
                $balanceAmount = (float) ($amountData['amount'] ?? 0.00);
                Log::info("Sync account {$account->id}: using fallback balance type '{$balances[0]['balance_type']}' = {$balanceAmount}");
            }

            $balanceAmount = $balanceAmount ?? 0.00;

            $account->update([
                'balance' => $balanceAmount,
                'balance_updated_at' => Carbon::now(),
            ]);

            // 2. Fetch transactions in range
            $latestTx = Transaction::where('bank_account_id', $account->id)
                ->whereNotNull('nordigen_transaction_id')
                ->where('booked_at', '<=', Carbon::now())
                ->orderBy('booked_at', 'desc')
                ->first();

            $dateFrom = $latestTx
                ? Carbon::parse($latestTx->booked_at)->subDays(7)
                : Carbon::now()->subDays(config('finance.sync_days_back', 90));
            $dateTo = Carbon::now();

            $bookedTxs = $eb->getAccountTransactions($account->nordigen_account_id, $dateFrom, $dateTo);

            $added = 0;
            $skipped = 0;

            foreach ($bookedTxs as $tx) {
                // Extract transaction details
                $txId = $tx['transaction_id'] ?? $tx['transactionId'] ?? $tx['entry_reference'] ?? $tx['entryReference'] ?? null;
                if (!$txId) {
                    $txId = 'fallback_hash_' . hash('sha256', json_encode($tx));
                }

                // 1. Check if transaction already exists by bank transaction ID
                $existing = Transaction::where('nordigen_transaction_id', $txId)->first();

                $amountData = $tx['transaction_amount'] ?? $tx['transactionAmount'] ?? [];
                $amount = (float) ($amountData['amount'] ?? 0.00);
                $currency = $amountData['currency'] ?? 'EUR';

                // Enable Banking (PSD2) sends positive amounts with a debit/credit indicator.
                // DBIT = expense (make negative), CRDT = income (keep positive).
                $indicator = $tx['credit_debit_indicator']
                    ?? $tx['creditDebitIndicator']
                    ?? $amountData['credit_debit_indicator']
                    ?? $amountData['creditDebitIndicator']
                    ?? null;

                if ($indicator === 'DBIT' && $amount > 0) {
                    $amount = -$amount;
                } elseif ($indicator === 'CRDT' && $amount < 0) {
                    $amount = abs($amount);
                }

                $dateStr = $tx['booking_date'] ?? $tx['bookingDate'] ?? $tx['value_date'] ?? $tx['valueDate'] ?? Carbon::now()->toDateString();
                $bookedAt = Carbon::parse($dateStr);

                // Description: Enable Banking returns remittance_information as an array
                $remittanceArr = $tx['remittance_information'] ?? $tx['remittanceInformation'] ?? null;
                $description = $tx['remittance_information_unstructured']
                    ?? $tx['remittanceInformationUnstructured']
                    ?? $tx['description']
                    ?? null;

                if (!$description && is_array($remittanceArr) && !empty($remittanceArr)) {
                    $description = implode(' ', array_filter($remittanceArr));
                } elseif (!$description && is_string($remittanceArr)) {
                    $description = $remittanceArr;
                }
                $description = $description ?: 'Transação Bancária';

                // 2. Fallback check for unlinked transactions (e.g. manually created before first sync)
                if (!$existing) {
                    $existing = Transaction::where('user_id', $account->user_id)
                        ->where('bank_account_id', $account->id)
                        ->whereDate('booked_at', $bookedAt->format('Y-m-d'))
                        ->where(function ($q) use ($amount) {
                            $q->where('amount', $amount)
                              ->orWhere('amount', sprintf('%.2f', $amount));
                        })
                        ->where('description', $description)
                        ->whereNull('nordigen_transaction_id')
                        ->first();

                    if ($existing) {
                        // Attach transaction ID to prevent future duplicates without modifying user data
                        $existing->update(['nordigen_transaction_id' => $txId]);
                    }
                }

                // 3. If transaction already exists, do NOT overwrite any user data (amount, date, category, description, etc.)
                if ($existing) {
                    $skipped++;
                    continue;
                }

                // Merchant: creditor name for debits, debtor name for credits
                $merchantName = $tx['creditor_name'] ?? $tx['creditorName']
                    ?? (is_array($tx['creditor'] ?? null) ? ($tx['creditor']['name'] ?? null) : null)
                    ?? $tx['debtor_name']  ?? $tx['debtorName']
                    ?? (is_array($tx['debtor']  ?? null) ? ($tx['debtor']['name']  ?? null) : null)
                    ?? null;

                $type = $amount < 0 ? 'expense' : 'income';

                // Evaluate auto-categorization for new transactions
                $categoryId = CategoryRuleEngine::classify([
                    'description' => $description,
                    'merchant_name' => $merchantName ?? $description,
                ], $account->user_id);

                Transaction::create([
                    'user_id' => $account->user_id,
                    'bank_account_id' => $account->id,
                    'category_id' => $categoryId,
                    'nordigen_transaction_id' => $txId,
                    'amount' => $amount,
                    'currency' => $currency,
                    'description' => $description,
                    'merchant_name' => $merchantName,
                    'booked_at' => $bookedAt,
                    'type' => $type,
                    'is_reconciled' => false,
                    'notes' => 'Sincronizado automaticamente via Enable Banking Open Banking',
                ]);
                $added++;
            }

            DB::commit();
            Log::info("Sync success for account ID: {$account->id}. Balance: {$balanceAmount}. Transactions added: {$added}, skipped: {$skipped}.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Sync failed for account ID: {$account->id}. Error: " . $e->getMessage());
            throw $e;
        }
    }
}
