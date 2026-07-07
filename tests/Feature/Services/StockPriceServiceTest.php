<?php

namespace Tests\Feature\Services;

use App\Services\StockPriceService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StockPriceServiceTest extends TestCase
{
    public function test_get_crypto_price_success(): void
    {
        Http::fake([
            'api.coinbase.com/v2/prices/ADA-EUR/spot' => Http::response([
                'data' => [
                    'base' => 'ADA',
                    'currency' => 'EUR',
                    'amount' => '0.45'
                ]
            ], 200)
        ]);

        $service = new StockPriceService();
        $price = $service->getPrice('ADA', 'crypto', 'EUR');

        $this->assertEquals(0.45, $price);
    }

    public function test_get_stock_price_success(): void
    {
        Http::fake([
            'query1.finance.yahoo.com/v8/finance/chart/AAPL' => Http::response([
                'chart' => [
                    'result' => [
                        [
                            'meta' => [
                                'currency' => 'USD',
                                'symbol' => 'AAPL',
                                'regularMarketPrice' => 175.50
                            ]
                        ]
                    ]
                ]
            ], 200),
            'query1.finance.yahoo.com/v8/finance/chart/EURUSD=X' => Http::response([
                'chart' => [
                    'result' => [
                        [
                            'meta' => [
                                'currency' => 'USD',
                                'symbol' => 'EURUSD=X',
                                'regularMarketPrice' => 1.08
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $service = new StockPriceService();
        $price = $service->getPrice('AAPL', 'stock', 'EUR');

        // 175.50 / 1.08 = 162.5
        $this->assertEquals(162.5, $price);
    }
}
