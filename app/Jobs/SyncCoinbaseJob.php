<?php

namespace App\Jobs;

use App\Models\Investment;
use App\Models\InvestmentTransaction;
use App\Services\CoinbaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncCoinbaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(protected int $userId)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(CoinbaseService $coinbase): void
    {
        Log::info("Starting Coinbase sync for user ID: {$this->userId}");

        try {
            $accounts = $coinbase->getAccounts();
        } catch (\Exception $e) {
            Log::error("Coinbase sync aborted: " . $e->getMessage());
            return;
        }

        DB::beginTransaction();
        try {
            foreach ($accounts as $acc) {
                $currency = $acc['balance']['currency'] ?? null;
                $balanceAmount = (float) ($acc['balance']['amount'] ?? 0.0);

                if (!$currency || $balanceAmount <= 0) {
                    continue;
                }

                // Get current spot price of the asset
                $spotPrice = $coinbase->getSpotPrice($currency);

                // Find or create the investment model
                $investment = Investment::where('user_id', $this->userId)
                    ->where('ticker', $currency)
                    ->where('type', 'crypto')
                    ->first();

                if (!$investment) {
                    $investment = Investment::create([
                        'user_id' => $this->userId,
                        'name' => "Coinbase Wallet ({$currency})",
                        'ticker' => $currency,
                        'type' => 'crypto',
                        'units' => 0.000000,
                        'avg_buy_price' => $spotPrice, // Initial cost basis
                        'currency' => 'EUR',
                        'current_price' => $spotPrice,
                        'price_updated_at' => now(),
                    ]);
                }

                $oldUnits = (float) $investment->units;
                $diff = $balanceAmount - $oldUnits;

                if (abs($diff) > 0.000001) {
                    $type = $diff > 0 ? 'buy' : 'sell';
                    $txUnits = abs($diff);

                    // Create log transaction for the balance diff
                    InvestmentTransaction::create([
                        'user_id' => $this->userId,
                        'investment_id' => $investment->id,
                        'type' => $type,
                        'units' => $txUnits,
                        'price' => $spotPrice,
                        'fees' => 0.00,
                        'transacted_at' => now(),
                        'notes' => 'Sincronização automática Coinbase',
                    ]);

                    // Recalculate average buy price if buy, or keep if sell
                    $currentAvg = (float) $investment->avg_buy_price;
                    if ($type === 'buy') {
                        $currentCost = bcmul($oldUnits, $currentAvg, 6);
                        $additionalCost = bcmul($txUnits, $spotPrice, 6);
                        $newCost = bcadd($currentCost, $additionalCost, 6);
                        $newAvg = $balanceAmount > 0 ? bcdiv($newCost, $balanceAmount, 4) : 0.0000;
                    } else {
                        $newAvg = $balanceAmount > 0 ? $currentAvg : 0.0000;
                    }

                    $investment->update([
                        'units' => $balanceAmount,
                        'avg_buy_price' => $newAvg,
                        'current_price' => $spotPrice,
                        'price_updated_at' => now(),
                    ]);
                } else {
                    // Update only spot price
                    $investment->update([
                        'current_price' => $spotPrice,
                        'price_updated_at' => now(),
                    ]);
                }
            }

            DB::commit();
            Log::info("Coinbase sync completed successfully for user ID: {$this->userId}");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Coinbase sync database operations failed: " . $e->getMessage());
            throw $e;
        }
    }
}
