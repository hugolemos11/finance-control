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
}

