<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CoinbaseService
{
    protected ?string $apiKey;
    protected ?string $apiSecret;

    public function __construct()
    {
        $this->apiKey = config('services.coinbase.api_key') ?? env('COINBASE_API_KEY');
        $this->apiSecret = config('services.coinbase.api_secret') ?? env('COINBASE_API_SECRET');
    }

    /**
     * Generate Coinbase access headers.
     */
    protected function getHeaders(string $method, string $path, string $body = ''): array
    {
        if (!$this->apiKey || !$this->apiSecret) {
            throw new \Exception('Coinbase API credentials (COINBASE_API_KEY, COINBASE_API_SECRET) are not configured.');
        }

        $timestamp = time();
        $message = $timestamp . strtoupper($method) . $path . $body;
        
        // Coinbase API v2 expects HMAC-SHA256 signature, base64 encoded
        $signature = base64_encode(hash_hmac('sha256', $message, $this->apiSecret, true));

        return [
            'CB-ACCESS-KEY' => $this->apiKey,
            'CB-ACCESS-SIGN' => $signature,
            'CB-ACCESS-TIMESTAMP' => $timestamp,
            'CB-VERSION' => '2021-04-12',
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Fetch all active crypto accounts/wallets with balance > 0.
     */
    public function getAccounts(): array
    {
        $path = '/v2/accounts';
        try {
            $headers = $this->getHeaders('GET', $path);
            
            $response = Http::withHeaders($headers)
                ->get('https://api.coinbase.com' . $path);

            if (!$response->successful()) {
                throw new \Exception("Coinbase API request failed with status {$response->status()}: " . $response->body());
            }

            $accounts = $response->json()['data'] ?? [];
            
            // Return only accounts with non-zero balances
            return array_filter($accounts, function ($acc) {
                $amount = (float) ($acc['balance']['amount'] ?? 0.0);
                return $amount > 0 && ($acc['type'] ?? '') === 'wallet';
            });
        } catch (\Exception $e) {
            Log::error("Coinbase getAccounts failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get spot price for a crypto currency in EUR.
     */
    public function getSpotPrice(string $currency, string $fiat = 'EUR'): float
    {
        try {
            // Public endpoint, does not require authentication
            $response = Http::get("https://api.coinbase.com/v2/prices/{$currency}-{$fiat}/spot");
            
            if (!$response->successful()) {
                Log::warning("Could not fetch spot price for {$currency}-{$fiat} from Coinbase: " . $response->body());
                return 0.0;
            }

            return (float) ($response->json()['data']['amount'] ?? 0.0);
        } catch (\Exception $e) {
            Log::warning("Coinbase getSpotPrice error for {$currency}: " . $e->getMessage());
            return 0.0;
        }
    }
}
