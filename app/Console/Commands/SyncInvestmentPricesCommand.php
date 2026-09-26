<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Services\StockPriceService;
use Illuminate\Console\Command;

class SyncInvestmentPricesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finance:sync-investment-prices {--force : Force update all prices even if updated recently}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically fetch and update current market prices for all tracked stocks, ETFs, and crypto';

    /**
     * Execute the console command.
     */
    public function handle(StockPriceService $priceService): int
    {
        $force = $this->option('force');

        $query = Investment::whereNotNull('ticker')
            ->where('ticker', '!=', '')
            ->where('units', '>', 0);

        if (!$force) {
            $query->where(function ($q) {
                $q->whereNull('price_updated_at')
                  ->orWhere('price_updated_at', '<', now()->subHours(4));
            });
        }

        $investments = $query->get();

        if ($investments->isEmpty()) {
            $this->info('All investment prices are already up to date.');
            return Command::SUCCESS;
        }

        $this->info("Fetching updated prices for {$investments->count()} investment(s)...");

        $updated = 0;
        foreach ($investments as $inv) {
            if (str_starts_with($inv->ticker, 'REV_FLEX_')) {
                continue;
            }

            try {
                $price = $priceService->getPrice($inv->ticker, $inv->type, $inv->currency);
                if ($price > 0) {
                    $inv->update([
                        'current_price' => $price,
                        'price_updated_at' => now(),
                    ]);
                    $this->line("✓ {$inv->ticker} ({$inv->name}): € {$price}");
                    $updated++;
                } else {
                    $this->warn("⚠ Could not fetch price for {$inv->ticker}");
                }
            } catch (\Exception $e) {
                $this->error("✗ Failed to update {$inv->ticker}: {$e->getMessage()}");
            }
        }

        $this->info("Finished! Successfully updated {$updated} investment prices.");
        return Command::SUCCESS;
    }
}
