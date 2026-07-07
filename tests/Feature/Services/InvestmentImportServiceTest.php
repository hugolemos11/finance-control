<?php

namespace Tests\Feature\Services;

use App\Models\Investment;
use App\Models\InvestmentTransaction;
use App\Models\User;
use App\Services\InvestmentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InvestmentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected InvestmentImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->service = new InvestmentImportService();
    }

    public function test_detect_format_identifies_degiro_and_xtb(): void
    {
        $degiroHeaders = ['Data', 'Hora', 'Produto', 'ISIN', 'Bolsa', 'Quantidade', 'Preço', 'Valor', 'Total'];
        $xtbHeaders = ['Instrument', 'Type', 'Volume', 'Open Price', 'Open Time', 'Close Price', 'Comment'];

        $this->assertEquals('degiro', $this->service->detectFormat($degiroHeaders));
        $this->assertEquals('xtb', $this->service->detectFormat($xtbHeaders));
        $this->assertNull($this->service->detectFormat(['Random', 'Headers']));
    }

    public function test_import_degiro_csv_creates_assets_and_transactions(): void
    {
        // DEGIRO CSV Mock content (using semicolon separator as common in DEGIRO exports)
        $csvContent = "Data;Hora;Produto;ISIN;Bolsa;Quantidade;Preço;Valor local;Valor;Taxas;Total;ID\n" .
                      "01-06-2026;10:30;iShares S&P 500;IE00B5BMR087;EAM;10;400,00;-4000,00;-4000,00;-2,00;-4002,00;1\n" .
                      "02-06-2026;14:15;iShares S&P 500;IE00B5BMR087;EAM;-2;410,00;820,00;820,00;-1,00;819,00;2\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'degiro_test');
        file_put_contents($tempFile, $csvContent);

        $result = $this->service->import($tempFile, $this->user->id, 'degiro');
        unlink($tempFile);

        $this->assertEquals(2, $result['total']);
        $this->assertEquals(2, $result['imported']);
        $this->assertEquals(0, $result['skipped']);

        // Check if Investment asset was created
        $investment = Investment::where('user_id', $this->user->id)->first();
        $this->assertNotNull($investment);
        $this->assertEquals('IE00B5BMR087', $investment->ticker);
        $this->assertEquals('iShares S&P 500', $investment->name);
        $this->assertEquals('etf', $investment->type);
        
        // Assert units calculation: 10 bought - 2 sold = 8 units
        $this->assertEquals(8.000000, (float)$investment->units);

        // Assert average buy price:
        // Buy 10 at 400 with 2 fee = 4002 total cost
        // Average buy price is 400.20
        // Sell 2 at 410 (avg price remains 400.20)
        $this->assertEquals(400.2000, (float)$investment->avg_buy_price);

        // Assert transactions in DB
        $txs = InvestmentTransaction::where('investment_id', $investment->id)->get();
        $this->assertCount(2, $txs);
        $this->assertEquals('buy', $txs[0]->type);
        $this->assertEquals(10.0, (float)$txs[0]->units);
        $this->assertEquals(2.0, (float)$txs[0]->fees);

        $this->assertEquals('sell', $txs[1]->type);
        $this->assertEquals(2.0, (float)$txs[1]->units);
        $this->assertEquals(1.0, (float)$txs[1]->fees);
    }

    public function test_import_xtb_csv_creates_assets_and_transactions(): void
    {
        // XTB CSV Mock content (comma separator)
        $csvContent = "Instrument,Type,Volume,Open Price,Open Time,Close Price,Commission,Comment\n" .
                      "AAPL.US,Buy,5.0,170.00,2026-06-01 09:30:00,0.00,-1.50,Position 1\n" .
                      "AAPL.US,Sell,2.0,175.00,2026-06-02 16:00:00,175.00,-1.00,Position 1 close\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'xtb_test');
        file_put_contents($tempFile, $csvContent);

        $result = $this->service->import($tempFile, $this->user->id, 'xtb');
        unlink($tempFile);

        $this->assertEquals(2, $result['total']);
        $this->assertEquals(2, $result['imported']);

        $investment = Investment::where('user_id', $this->user->id)->first();
        $this->assertNotNull($investment);
        $this->assertEquals('AAPL.US', $investment->ticker);
        
        // Assert units: 5 - 2 = 3 units
        $this->assertEquals(3.000000, (float)$investment->units);

        // Cost: Buy 5 @ 170 + 1.5 fee = 851.5. Avg buy price = 851.5 / 5 = 170.30
        $this->assertEquals(170.3000, (float)$investment->avg_buy_price);
    }

    public function test_import_revolut_csv_creates_assets_and_transactions(): void
    {
        // Revolut CSV Mock content
        $csvContent = "Type,Product,Started Date,Completed Date,Description,Amount,Fee,Currency,State,Balance\n" .
                      "DEPOSIT,EUR Flexible Account,2026-06-01 10:00:00,2026-06-01 10:05:00,Top-up,150.00,0.00,EUR,COMPLETED,150.00\n" .
                      "INTEREST,EUR Flexible Account,2026-06-02 08:00:00,2026-06-02 08:00:00,Interest,0.05,0.00,EUR,COMPLETED,150.05\n" .
                      "WITHDRAW,EUR Flexible Account,2026-06-03 14:00:00,2026-06-03 14:02:00,Withdrawal,-50.00,0.00,EUR,COMPLETED,100.05\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'revolut_test');
        file_put_contents($tempFile, $csvContent);

        $result = $this->service->import($tempFile, $this->user->id, 'revolut');
        unlink($tempFile);

        $this->assertEquals(3, $result['total']);
        $this->assertEquals(3, $result['imported']);

        $investment = Investment::where('user_id', $this->user->id)->first();
        $this->assertNotNull($investment);
        $this->assertEquals('REV_FLEX_EUR', $investment->ticker);
        $this->assertEquals('EUR Flexible Account', $investment->name);
        $this->assertEquals('other', $investment->type);
        
        // Units: 150.00 + 0.05 (interest) - 50.00 = 100.05 units
        $this->assertEquals(100.050000, (float)$investment->units);

        // Price for flexible accounts is 1.00, so average price should be 1.00
        $this->assertEquals(1.0000, (float)$investment->avg_buy_price);
    }
}
