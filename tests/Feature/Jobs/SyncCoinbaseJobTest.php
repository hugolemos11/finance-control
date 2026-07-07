<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SyncCoinbaseJob;
use App\Models\Investment;
use App\Models\InvestmentTransaction;
use App\Models\User;
use App\Services\CoinbaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SyncCoinbaseJobTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_sync_coinbase_job_creates_new_crypto_asset(): void
    {
        $coinbaseMock = Mockery::mock(CoinbaseService::class);
        
        $coinbaseMock->shouldReceive('getAccounts')
            ->once()
            ->andReturn([
                [
                    'balance' => ['amount' => '0.250000', 'currency' => 'BTC'],
                    'type' => 'wallet',
                ]
            ]);

        $coinbaseMock->shouldReceive('getSpotPrice')
            ->once()
            ->with('BTC')
            ->andReturn(60000.00);

        $this->app->instance(CoinbaseService::class, $coinbaseMock);

        $job = new SyncCoinbaseJob($this->user->id);
        $job->handle($coinbaseMock);

        $investment = Investment::where('user_id', $this->user->id)->where('ticker', 'BTC')->first();
        $this->assertNotNull($investment);
        $this->assertEquals(0.250000, (float)$investment->units);
        $this->assertEquals(60000.0000, (float)$investment->avg_buy_price);
        $this->assertEquals(60000.0000, (float)$investment->current_price);
    }

    public function test_sync_coinbase_job_creates_transaction_on_balance_diff(): void
    {
        // 1. Create an existing BTC crypto asset with 0.1 BTC at avg price 50k
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Coinbase Wallet (BTC)',
            'ticker' => 'BTC',
            'type' => 'crypto',
            'units' => '0.100000',
            'avg_buy_price' => '50000.0000',
            'currency' => 'EUR',
            'current_price' => '50000.0000',
        ]);

        $coinbaseMock = Mockery::mock(CoinbaseService::class);
        
        // Balance increases to 0.3 BTC (diff = +0.2 BTC)
        $coinbaseMock->shouldReceive('getAccounts')
            ->once()
            ->andReturn([
                [
                    'balance' => ['amount' => '0.300000', 'currency' => 'BTC'],
                    'type' => 'wallet',
                ]
            ]);

        // Spot price is 60k
        $coinbaseMock->shouldReceive('getSpotPrice')
            ->once()
            ->with('BTC')
            ->andReturn(60000.00);

        $this->app->instance(CoinbaseService::class, $coinbaseMock);

        $job = new SyncCoinbaseJob($this->user->id);
        $job->handle($coinbaseMock);

        $investment->refresh();
        $this->assertEquals(0.300000, (float)$investment->units);

        // Cost recalculation:
        // Old cost = 0.1 * 50k = 5,000
        // Additional cost = 0.2 * 60k = 12,000
        // Total cost = 17,000
        // New avg buy price = 17,000 / 0.3 = 56666.6667
        $this->assertEquals(56666.6667, (float)$investment->avg_buy_price);

        // Check that a buy transaction was logged for the diff
        $tx = InvestmentTransaction::where('investment_id', $investment->id)->first();
        $this->assertNotNull($tx);
        $this->assertEquals('buy', $tx->type);
        $this->assertEquals(0.200000, (float)$tx->units);
        $this->assertEquals(60000.0000, (float)$tx->price);
    }
}
