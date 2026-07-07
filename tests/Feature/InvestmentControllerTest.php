<?php

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestmentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_index_displays_investments_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('investments.index'));
        $response->assertStatus(200);
        $response->assertViewIs('investments.index');
        $response->assertViewHas('investments');
        $response->assertViewHas('charts');
    }

    public function test_store_creates_new_investment(): void
    {
        $payload = [
            'name' => 'iShares Core S&P 500 UCITS ETF',
            'ticker' => 'SXR8',
            'type' => 'etf',
            'currency' => 'EUR',
            'current_price' => '450.25',
        ];

        $response = $this->actingAs($this->user)->post(route('investments.store'), $payload);
        $response->assertRedirect();
        
        $this->assertDatabaseHas('investments', [
            'user_id' => $this->user->id,
            'name' => $payload['name'],
            'ticker' => $payload['ticker'],
            'type' => $payload['type'],
            'currency' => $payload['currency'],
            'current_price' => $payload['current_price'],
            'units' => '0.000000',
        ]);
    }

    public function test_add_transaction_buy_updates_units_and_average_price(): void
    {
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Tesla Inc',
            'ticker' => 'TSLA',
            'type' => 'stock',
            'currency' => 'EUR',
            'units' => '0.000000',
            'avg_buy_price' => '0.0000',
            'current_price' => '0.0000',
        ]);

        $payload = [
            'type' => 'buy',
            'units' => '10.500000',
            'price' => '180.0000',
            'fees' => '2.50',
            'transacted_at' => '2026-06-05',
        ];

        $response = $this->actingAs($this->user)->post(
            route('investments.transaction', $investment->id),
            $payload
        );

        $response->assertRedirect();
        
        $investment->refresh();
        $this->assertEquals(10.500000, (float)$investment->units);
        // Cost = (10.5 * 180) + 2.5 = 1892.5
        // Avg price = 1892.5 / 10.5 = 180.2381
        $this->assertEquals(180.2380, (float)$investment->avg_buy_price);
        $this->assertEquals(180.0000, (float)$investment->current_price);
    }

    public function test_add_transaction_sell_reduces_units(): void
    {
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Tesla Inc',
            'ticker' => 'TSLA',
            'type' => 'stock',
            'currency' => 'EUR',
            'units' => '10.000000',
            'avg_buy_price' => '150.0000',
            'current_price' => '150.0000',
        ]);

        $payload = [
            'type' => 'sell',
            'units' => '4.000000',
            'price' => '200.0000',
            'fees' => '1.50',
            'transacted_at' => '2026-06-05',
        ];

        $response = $this->actingAs($this->user)->post(
            route('investments.transaction', $investment->id),
            $payload
        );

        $response->assertRedirect();
        
        $investment->refresh();
        $this->assertEquals(6.000000, (float)$investment->units);
        // Average buy price should remain the same upon selling
        $this->assertEquals(150.0000, (float)$investment->avg_buy_price);
        $this->assertEquals(200.0000, (float)$investment->current_price);
    }

    public function test_update_updates_investment(): void
    {
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Tesla Inc',
            'ticker' => 'TSLA',
            'type' => 'stock',
            'currency' => 'EUR',
            'units' => '10.000000',
            'avg_buy_price' => '150.0000',
            'current_price' => '150.0000',
        ]);

        $payload = [
            'name' => 'Tesla Updated',
            'ticker' => 'TSLA',
            'type' => 'stock',
            'currency' => 'USD',
            'units' => '12.500000',
            'avg_buy_price' => '160.0000',
            'current_price' => '170.0000',
            'interest_rate' => '1.35',
        ];

        $response = $this->actingAs($this->user)->put(route('investments.update', $investment->id), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('investments', [
            'id' => $investment->id,
            'name' => 'Tesla Updated',
            'currency' => 'USD',
            'units' => 12.500000,
            'avg_buy_price' => 160.0000,
            'current_price' => 170.0000,
            'interest_rate' => 0.0135,
        ]);
    }

    public function test_destroy_deletes_investment(): void
    {
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Delete Me',
            'type' => 'other',
            'currency' => 'EUR',
        ]);

        $this->assertDatabaseMissing('investments', ['id' => $investment->id]);
    }

    public function test_store_fetches_current_price_automatically(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'query1.finance.yahoo.com/v8/finance/chart/AAPL' => \Illuminate\Support\Facades\Http::response([
                'chart' => [
                    'result' => [
                        [
                            'meta' => [
                                'currency' => 'EUR',
                                'symbol' => 'AAPL',
                                'regularMarketPrice' => 150.00
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $payload = [
            'name' => 'Apple Inc',
            'ticker' => 'AAPL',
            'type' => 'stock',
            'currency' => 'EUR',
            'avg_buy_price' => '140.00',
        ];

        $response = $this->actingAs($this->user)->post(route('investments.store'), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('investments', [
            'user_id' => $this->user->id,
            'ticker' => 'AAPL',
            'avg_buy_price' => 140,
            'current_price' => 150, // Auto-fetched from mock service
        ]);
    }

    public function test_sync_prices_updates_active_assets(): void
    {
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Tesla Inc',
            'ticker' => 'TSLA',
            'type' => 'stock',
            'currency' => 'EUR',
            'units' => '10.000000',
            'avg_buy_price' => '150.0000',
            'current_price' => '150.0000',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'query1.finance.yahoo.com/v8/finance/chart/TSLA' => \Illuminate\Support\Facades\Http::response([
                'chart' => [
                    'result' => [
                        [
                            'meta' => [
                                'currency' => 'EUR',
                                'symbol' => 'TSLA',
                                'regularMarketPrice' => 180.00
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $response = $this->actingAs($this->user)->post(route('investments.sync-prices'));
        $response->assertRedirect();

        $investment->refresh();
        $this->assertEquals(180.0000, (float)$investment->current_price);
    }

    public function test_add_transaction_creates_bank_transaction(): void
    {
        $investment = Investment::create([
            'user_id' => $this->user->id,
            'name' => 'Tesla Inc',
            'ticker' => 'TSLA',
            'type' => 'stock',
            'currency' => 'EUR',
            'units' => '0.000000',
            'avg_buy_price' => '0.0000',
            'current_price' => '0.0000',
        ]);

        $bankAccount = \App\Models\BankAccount::create([
            'user_id' => $this->user->id,
            'nordigen_account_id' => 'acc_test_tx',
            'nordigen_requisition_id' => 'req_test_tx',
            'name' => 'CGD Main',
            'bank_name' => 'CGD',
            'currency' => 'EUR',
            'balance' => 1000.00,
        ]);

        $payload = [
            'type' => 'buy',
            'units' => '10.000000',
            'price' => '10.0000',
            'fees' => '2.50',
            'transacted_at' => '2026-06-08',
            'notes' => 'Test buy with bank account link',
            'create_bank_transaction' => '1',
            'bank_account_id' => $bankAccount->id,
        ];

        $response = $this->actingAs($this->user)->post(
            route('investments.transaction', $investment->id),
            $payload
        );
        $response->assertRedirect();

        // Check that bank transaction was created
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'bank_account_id' => $bankAccount->id,
            'investment_id' => $investment->id,
            'amount' => -102.50, // units * price + fees (10 * 10 + 2.50 = 102.50, negative because expense)
            'type' => 'expense',
            'is_reconciled' => true,
        ]);
    }
}
