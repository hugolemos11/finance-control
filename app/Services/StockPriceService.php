<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StockPriceService
{
    /**
     * Get current price for a ticker in the target currency.
     */
    public function getPrice(string $ticker, string $type, string $targetCurrency = 'EUR'): float
    {
        $ticker = trim(strtoupper($ticker));
        if (empty($ticker)) {
            return 0.0;
        }

        if ($type === 'crypto') {
            return $this->getCryptoPrice($ticker, $targetCurrency);
        }

        return $this->getStockPrice($ticker, $targetCurrency);
    }

    /**
     * Get crypto price from Coinbase API.
     */
    protected function getCryptoPrice(string $ticker, string $targetCurrency): float
    {
        try {
            $response = Http::get("https://api.coinbase.com/v2/prices/{$ticker}-{$targetCurrency}/spot");
            if ($response->successful()) {
                return (float) ($response->json()['data']['amount'] ?? 0.0);
            }
        } catch (\Exception $e) {
            Log::warning("Crypto price fetch failed for {$ticker}: " . $e->getMessage());
        }

        // Fallback to USD and convert if target is EUR
        if ($targetCurrency !== 'USD') {
            try {
                $response = Http::get("https://api.coinbase.com/v2/prices/{$ticker}-USD/spot");
                if ($response->successful()) {
                    $usdPrice = (float) ($response->json()['data']['amount'] ?? 0.0);
                    $rate = $this->getExchangeRate('EUR', 'USD');
                    if ($rate > 0) {
                        return $usdPrice / $rate;
                    }
                    return $usdPrice;
                }
            } catch (\Exception $e) {
                Log::warning("Crypto price fallback failed for {$ticker}: " . $e->getMessage());
            }
        }

        return 0.0;
    }

    /**
     * Get stock price from Yahoo Finance.
     */
    protected function getStockPrice(string $ticker, string $targetCurrency): float
    {
        try {
            $queryTicker = $ticker;
            if (str_ends_with($queryTicker, '.US')) {
                $queryTicker = substr($queryTicker, 0, -3);
            }

            // Yahoo Finance chart API (public, no key required)
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.3'
            ])->get("https://query1.finance.yahoo.com/v8/finance/chart/{$queryTicker}");

            if ($response->successful()) {
                $result = $response->json()['chart']['result'][0] ?? null;
                if ($result) {
                    $price = (float) ($result['meta']['regularMarketPrice'] ?? 0.0);
                    $currency = strtoupper($result['meta']['currency'] ?? 'USD');

                    if ($currency === $targetCurrency) {
                        return $price;
                    }

                    // Convert currency
                    $rate = $this->getExchangeRate($targetCurrency, $currency);
                    if ($rate > 0) {
                        return $price / $rate;
                    }
                    return $price;
                }
            }
        } catch (\Exception $e) {
            Log::warning("Stock price fetch failed for {$ticker}: " . $e->getMessage());
        }

        return 0.0;
    }

    /**
     * Get exchange rate from Yahoo Finance (e.g. base = EUR, target = USD returns rate to multiply EUR to get USD).
     */
    public function getExchangeRate(string $base, string $target): float
    {
        $base = strtoupper($base);
        $target = strtoupper($target);

        if ($base === $target) {
            return 1.0;
        }

        // Common currency pairs mapping
        $pair = "{$base}{$target}=X";

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.3'
            ])->get("https://query1.finance.yahoo.com/v8/finance/chart/{$pair}");

            if ($response->successful()) {
                $price = $response->json()['chart']['result'][0]['meta']['regularMarketPrice'] ?? null;
                if ($price) {
                    return (float) $price;
                }
            }
        } catch (\Exception $e) {
            Log::warning("Exchange rate fetch failed for {$pair}: " . $e->getMessage());
        }

        // Static fallbacks for offline/failure cases
        $rates = [
            'EURUSD' => 1.08,
            'USDEUR' => 0.92,
            'EURGBP' => 0.85,
            'GBPEUR' => 1.18,
        ];

        return $rates["{$base}{$target}"] ?? 1.0;
    }
}
