<?php

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\User;
use App\Services\StockPriceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class InvestmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_investments_chart_data_deduplicates_identical_tickers(): void
    {
        $user = User::factory()->create();

        // Lot 1 of NVDA
        Investment::create([
            'user_id' => $user->id,
            'name' => 'NVIDIA Corp Lot 1',
            'ticker' => 'NVDA',
            'type' => 'stock',
            'units' => 10,
            'avg_buy_price' => 100.00,
            'current_price' => 120.00,
            'currency' => 'EUR',
            'price_updated_at' => Carbon::now(),
        ]);

        // Lot 2 of NVDA
        Investment::create([
            'user_id' => $user->id,
            'name' => 'NVIDIA Corp Lot 2',
            'ticker' => 'NVDA',
            'type' => 'stock',
            'units' => 5,
            'avg_buy_price' => 110.00,
            'current_price' => 120.00,
            'currency' => 'EUR',
            'price_updated_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)->get(route('investments.index'));

        $response->assertStatus(200);
        $charts = $response->viewData('charts');
        $allocationByAsset = $charts['allocation_by_asset'];
        $costVsValue = $charts['cost_vs_value'];

        // Should be grouped into 1 entry for 'NVDA' in chart data
        $nvdaAllocations = array_filter($allocationByAsset, fn($i) => $i['label'] === 'NVDA');
        $this->assertCount(1, $nvdaAllocations);
        $this->assertEquals(1800.00, array_values($nvdaAllocations)[0]['value']);

        $nvdaCostVsValue = array_filter($costVsValue, fn($i) => $i['label'] === 'NVDA');
        $this->assertCount(1, $nvdaCostVsValue);
        // Cost: 10 * 100 + 5 * 110 = 1000 + 550 = 1550
        $this->assertEquals(1550.00, array_values($nvdaCostVsValue)[0]['cost']);
        $this->assertEquals(1800.00, array_values($nvdaCostVsValue)[0]['value']);
    }

    public function test_investments_auto_syncs_stale_prices_on_index(): void
    {
        $user = User::factory()->create();

        $inv = Investment::create([
            'user_id' => $user->id,
            'name' => 'NVIDIA Corp',
            'ticker' => 'NVDA',
            'type' => 'stock',
            'units' => 10,
            'avg_buy_price' => 100.00,
            'current_price' => 100.00,
            'currency' => 'EUR',
            'price_updated_at' => Carbon::now()->subDays(2),
        ]);

        $mockService = Mockery::mock(StockPriceService::class);
        $mockService->shouldReceive('getPrice')
            ->with('NVDA', 'stock', 'EUR')
            ->once()
            ->andReturn(135.50);

        $this->app->instance(StockPriceService::class, $mockService);

        $response = $this->actingAs($user)->get(route('investments.index'));
        $response->assertStatus(200);

        $inv->refresh();
        $this->assertEquals(135.50, (float) $inv->current_price);
        $this->assertTrue($inv->price_updated_at->isToday());
    }

    public function test_investments_suppresses_30_day_warning_for_ticker_assets(): void
    {
        $user = User::factory()->create();

        // Asset with ticker updated 40 days ago
        Investment::create([
            'user_id' => $user->id,
            'name' => 'Apple Inc',
            'ticker' => 'AAPL',
            'type' => 'stock',
            'units' => 5,
            'avg_buy_price' => 150.00,
            'current_price' => 180.00,
            'currency' => 'EUR',
            'price_updated_at' => Carbon::now()->subDays(40),
        ]);

        // Manual asset without ticker updated 40 days ago
        Investment::create([
            'user_id' => $user->id,
            'name' => 'Imóvel / Terreno',
            'ticker' => null,
            'type' => 'other',
            'units' => 1,
            'avg_buy_price' => 50000.00,
            'current_price' => 55000.00,
            'currency' => 'EUR',
            'price_updated_at' => Carbon::now()->subDays(40),
        ]);

        $response = $this->actingAs($user)->get(route('investments.index'));
        $response->assertStatus(200);

        $investments = $response->viewData('investments');
        $aapl = collect($investments)->firstWhere('name', 'Apple Inc');
        $manual = collect($investments)->firstWhere('name', 'Imóvel / Terreno');

        // AAPL has live price/ticker -> needs_update must be false
        $this->assertFalse($aapl['needs_update']);

        // Manual asset without live price -> needs_update must be true
        $this->assertTrue($manual['needs_update']);
    }

    public function test_import_xtb_csv_succeeds_with_english_headers(): void
    {
        $user = User::factory()->create();

        $csvContent = "Position;Symbol;Type;Volume;Open Time;Open Price;Close Time;Close Price;Commission\n" .
                      "12345;NVDA.US;Buy;10;2026-05-10 14:30:00;120.50;2026-05-15 16:00:00;130.00;0.00\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('xtb_history.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'xtb',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $inv = Investment::where('user_id', $user->id)->where('ticker', 'NVDA.US')->first();
        $this->assertNotNull($inv);
        $this->assertEquals(10, (float) $inv->units);
        $this->assertEquals(120.50, (float) $inv->avg_buy_price);
    }

    public function test_import_xtb_csv_succeeds_with_portuguese_headers(): void
    {
        $user = User::factory()->create();

        $csvContent = "Posição;Símbolo;Tipo;Volume;Hora de abertura;Preço de abertura;Comissão\n" .
                      "67890;VWCE.DE;Compra;5;2026-06-01 10:15:00;115.20;0.00\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('xtb_extrato.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'xtb',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $inv = Investment::where('user_id', $user->id)->where('ticker', 'VWCE.DE')->first();
        $this->assertNotNull($inv);
        $this->assertEquals(5, (float) $inv->units);
        $this->assertEquals(115.20, (float) $inv->avg_buy_price);
    }

    public function test_import_empty_file_flashes_warning(): void
    {
        $user = User::factory()->create();

        $csvContent = "Posição;Símbolo;Tipo;Volume;Hora de abertura;Preço de abertura;Comissão\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('xtb_vazio.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'xtb',
            'csv_file' => $file,
        ]);

        $response->assertSessionHas('warning');
        $response->assertRedirect();
    }

    public function test_import_degiro_carteira_portfolio_succeeds(): void
    {
        $user = User::factory()->create();

        $csvContent = "Produto,Ticker / ISIN,Quant.,Preço,Valor,,Valor em EUR\n" .
                      "CASH & CASH FUND & FTX CASH (EUR),,,,EUR,\"0,18\",\"0,18\"\n" .
                      "CASH & CASH FUND & FTX CASH (USD),,,,USD,\"-0,00\",\"-0,00\"\n" .
                      "NVIDIA CORPORATION,US67066G1040,1,\"225,07\",USD,\"225,07\",\"197,59\"\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('degiro_carteira.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'degiro',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify NVIDIA was imported properly with mapped ticker NVDA and EUR cost
        $inv = Investment::where('user_id', $user->id)->where('ticker', 'NVDA')->first();
        $this->assertNotNull($inv);
        $this->assertEquals('NVIDIA CORPORATION', $inv->name);
        $this->assertEquals(1.0, (float) $inv->units);
        $this->assertEquals(197.59, (float) $inv->avg_buy_price);
        $this->assertEquals('stock', $inv->type);

        // Verify cash funds were ignored
        $cashInv = Investment::where('user_id', $user->id)->where('name', 'like', '%CASH%')->first();
        $this->assertNull($cashInv);
    }

    public function test_import_xtb_open_positions_with_summary_and_utc_time_succeeds(): void
    {
        $user = User::factory()->create();

        $csvContent = "Account number;50905087\n" .
                      "Open Positions\n" .
                      "Data as of report generated: 2026-09-27 14:40:16\n" .
                      "Product;Metric;Amount;Currency\n" .
                      "My Trades;Open position value;182,46;EUR\n" .
                      "Note: Summary values and open positions are shown as of the report generation time\n" .
                      "Product;Instrument/Position;Ticker;Category;Type;Volume;Value;Current price;Open price;Open time (UTC);Stop Loss;Take Profit;Net Profit %;Net Profit;Gross Profit;Margin;Open Commission\n" .
                      "My Trades;Nvidia;NVDA.US;STOCK;;0,9283;182,46;;198,83;;;;;;;;0\n" .
                      "My Trades;2499420893;NVDA.US;;BUY;0,3266;64,19;225,08;184,56;2026-04-08 13:30:04;;;;;;;0\n" .
                      "My Trades;2133186890;NVDA.US;;BUY;0,2788;54,8;225,08;205,28;2025-10-30 13:30:03;;;;;;;0\n" .
                      "Investment Plan;Core S&P 500;SXR8.DE;ETF;;2,3954;1755,26;;627,38;;;;;;;;0\n" .
                      "Investment Plan;2732024744;SXR8.DE;;BUY;0,2814;206,2;732,76;703,84;2026-08-03 10:05:26;;;;;;;0\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('xtb_open_positions.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'xtb',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check Nvidia: 2 tranches (0.3266 + 0.2788 = 0.6054)
        $nvda = Investment::where('user_id', $user->id)->where('ticker', 'NVDA.US')->first();
        $this->assertNotNull($nvda);
        $this->assertEquals('Nvidia', $nvda->name);
        $this->assertEquals(0.6054, (float) $nvda->units);
        $this->assertEquals('stock', $nvda->type);

        // Check SXR8.DE: 1 tranche (0.2814)
        $sxr8 = Investment::where('user_id', $user->id)->where('ticker', 'SXR8.DE')->first();
        $this->assertNotNull($sxr8);
        $this->assertEquals('Core S&P 500', $sxr8->name);
        $this->assertEquals(0.2814, (float) $sxr8->units);
        $this->assertEquals(703.84, (float) $sxr8->avg_buy_price);
        $this->assertEquals('etf', $sxr8->type);
    }

    public function test_import_coinbase_csv_standard_headers_succeeds(): void
    {
        $user = User::factory()->create();

        $csvContent = "Timestamp,Transaction Type,Asset,Quantity Transacted,Spot Price Currency,Spot Price at Transaction,Subtotal,Total (inclusive of fees and/or spread),Fees and/or Spread,Notes\n" .
                      "2026-03-10T14:32:00Z,Buy,BTC,0.05,EUR,60000.00,3000.00,3015.00,15.00,Bought 0.05 BTC\n" .
                      "2026-03-12T16:20:00Z,Rewards Income,ETH,0.1,EUR,3000.00,300.00,300.00,0.00,Received 0.1 ETH rewards\n" .
                      "2026-03-15T11:00:00Z,Deposit,EUR,500.00,EUR,1.00,500.00,500.00,0.00,Deposited 500 EUR\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('Coinbase_Transactions.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'coinbase',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check BTC asset
        $btc = Investment::where('user_id', $user->id)->where('ticker', 'BTC')->first();
        $this->assertNotNull($btc);
        $this->assertEquals('Bitcoin', $btc->name);
        $this->assertEquals(0.05, (float) $btc->units);
        $this->assertEquals('crypto', $btc->type);

        // Check ETH asset
        $eth = Investment::where('user_id', $user->id)->where('ticker', 'ETH')->first();
        $this->assertNotNull($eth);
        $this->assertEquals('Ethereum', $eth->name);
        $this->assertEquals(0.1, (float) $eth->units);
        $this->assertEquals('crypto', $eth->type);

        // Ensure fiat cash EUR deposit was not created as an investment asset
        $eur = Investment::where('user_id', $user->id)->where('ticker', 'EUR')->first();
        $this->assertNull($eur);
    }

    public function test_import_coinbase_csv_with_portuguese_headers_succeeds(): void
    {
        $user = User::factory()->create();

        $csvContent = "Carimbo de data/hora,Tipo de transação,Ativo,Quantidade transacionada,Moeda do preço de mercado,Preço de mercado na transação,Subtotal,Total (inclusive taxas),Taxas,Notas\n" .
                      "2026-04-01T10:00:00Z,Compra,SOL,2.5,EUR,140.00,350.00,352.50,2.50,Compra de SOL\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('Coinbase_Relatorio.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'coinbase',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $sol = Investment::where('user_id', $user->id)->where('ticker', 'SOL')->first();
        $this->assertNotNull($sol);
        $this->assertEquals('Solana', $sol->name);
        $this->assertEquals(2.5, (float) $sol->units);
        $this->assertEquals('crypto', $sol->type);
    }

    public function test_import_coinbase_csv_with_introductory_metadata_rows(): void
    {
        $user = User::factory()->create();

        $csvContent = "Coinbase Transactions Report\n" .
                      "User: Hugo Lemos\n" .
                      "Generated at: 2026-09-27 12:00:00 UTC\n" .
                      "\n" .
                      "Timestamp,Transaction Type,Asset,Quantity Transacted,Spot Price Currency,Spot Price at Transaction,Subtotal,Total (inclusive of fees and/or spread),Fees and/or Spread,Notes\n" .
                      "2026-05-10T14:32:00Z,Buy,ADA,500,EUR,0.45,225.00,227.00,2.00,Bought 500 ADA\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('Coinbase_Full_Report.csv', $csvContent);

        $response = $this->actingAs($user)->post(route('investments.import'), [
            'broker' => 'coinbase',
            'csv_file' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $ada = Investment::where('user_id', $user->id)->where('ticker', 'ADA')->first();
        $this->assertNotNull($ada);
        $this->assertEquals('Cardano', $ada->name);
        $this->assertEquals(500, (float) $ada->units);
        $this->assertEquals('crypto', $ada->type);
    }
}

