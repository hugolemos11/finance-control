<?php

namespace Tests\Feature\Services;

use App\Services\CoinbaseService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoinbaseServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.coinbase.api_key' => 'test-key']);
        config(['services.coinbase.api_secret' => 'test-secret']);
    }

    public function test_get_accounts_returns_filtered_non_zero_wallets(): void
    {
        Http::fake([
            '*/v2/accounts' => Http::response([
                'data' => [
                    [
                        'id' => 'wallet-btc',
                        'name' => 'BTC Wallet',
                        'type' => 'wallet',
                        'balance' => ['amount' => '0.50000000', 'currency' => 'BTC']
                    ],
                    [
                        'id' => 'wallet-eth',
                        'name' => 'ETH Wallet',
                        'type' => 'wallet',
                        'balance' => ['amount' => '0.00000000', 'currency' => 'ETH']
                    ],
                    [
                        'id' => 'vault-btc',
                        'name' => 'BTC Vault',
                        'type' => 'vault',
                        'balance' => ['amount' => '1.20000000', 'currency' => 'BTC']
                    ]
                ]
            ], 200)
        ]);

        $service = new CoinbaseService();
        $wallets = $service->getAccounts();

        // Should return only type='wallet' and balance > 0
        $this->assertCount(1, $wallets);
        $this->assertEquals('wallet-btc', array_values($wallets)[0]['id']);
    }

    public function test_get_spot_price_returns_float_value(): void
    {
        Http::fake([
            '*/v2/prices/BTC-EUR/spot' => Http::response([
                'data' => [
                    'base' => 'BTC',
                    'currency' => 'EUR',
                    'amount' => '65432.10'
                ]
            ], 200)
        ]);

        $service = new CoinbaseService();
        $price = $service->getSpotPrice('BTC');

        $this->assertEquals(65432.10, $price);
    }
}
