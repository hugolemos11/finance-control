<?php

namespace Tests\Feature\Services;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CsvImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsvImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected BankAccount $account;
    protected Category $supermarket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        
        $this->account = BankAccount::create([
            'user_id' => $this->user->id,
            'nordigen_account_id' => 'acc_test_csv',
            'nordigen_requisition_id' => 'req_test_csv',
            'name' => 'Conta Teste',
            'bank_name' => 'Banco Csv',
            'currency' => 'EUR',
            'balance' => 100.00
        ]);

        $this->supermarket = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Supermercado',
            'icon' => '🛒',
            'color' => '#10B981',
            'type' => 'expense'
        ]);
    }

    public function test_cgd_format_importer(): void
    {
        // Assemble dummy CGD CSV contents (semicolon separated)
        $csvContent = "Extrato de Conta\n" .
                      "Data Mov.;Data Valor;Descrição;Débito;Crédito;Saldo\n" .
                      "23-05-2026;23-05-2026;COMPRA CONTINENTE LISBOA;15,50;;84,50\n" .
                      "22-05-2026;22-05-2026;SALARIO; ;1200,00;1284,50\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'cgd_test_');
        file_put_contents($tempFile, $csvContent);

        // Pre-create auto-categorize rule
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->supermarket->id,
            'field' => 'description',
            'operator' => 'contains',
            'value' => 'Continente',
            'priority' => 10
        ]);

        $importer = new CsvImportService();
        $res = $importer->import($tempFile, $this->account->id, $this->user->id);

        @unlink($tempFile);

        $this->assertEquals('cgd', $res['format']);
        $this->assertEquals(2, $res['imported']);

        // Check transactions
        $txs = Transaction::where('bank_account_id', $this->account->id)->get();
        $this->assertCount(2, $txs);

        $expense = $txs->firstWhere('amount', '<', 0);
        $this->assertNotNull($expense);
        $this->assertEquals(-15.50, (float)$expense->amount);
        $this->assertEquals($this->supermarket->id, $expense->category_id); // Auto-categorized!

        $income = $txs->firstWhere('amount', '>', 0);
        $this->assertNotNull($income);
        $this->assertEquals(1200.00, (float)$income->amount);
    }

    public function test_bpi_format_importer(): void
    {
        // Assemble dummy BPI CSV contents (comma separated)
        $csvContent = "Data,Descrição,Valor,Saldo Contabilístico\n" .
                      "23-05-2026,COMPRA PINGO DOCE LISBOA,-25.10,74.90\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'bpi_test_');
        file_put_contents($tempFile, $csvContent);

        $importer = new CsvImportService();
        $res = $importer->import($tempFile, $this->account->id, $this->user->id);

        @unlink($tempFile);

        $this->assertEquals('bpi', $res['format']);
        $this->assertEquals(1, $res['imported']);

        $tx = Transaction::where('bank_account_id', $this->account->id)->first();
        $this->assertNotNull($tx);
        $this->assertEquals(-25.10, (float)$tx->amount);
    }

    public function test_millennium_format_importer(): void
    {
        // Assemble dummy Millennium CSV contents (semicolon separated)
        $csvContent = "Data de Movimento;Data Valor;Descrição do Movimento;Valor;Saldo\n" .
                      "23-05-2026;23-05-2026;LIDL LISBOA;-50,00;50,00\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'mil_test_');
        file_put_contents($tempFile, $csvContent);

        $importer = new CsvImportService();
        $res = $importer->import($tempFile, $this->account->id, $this->user->id);

        @unlink($tempFile);

        $this->assertEquals('millennium', $res['format']);
        $this->assertEquals(1, $res['imported']);

        $tx = Transaction::where('bank_account_id', $this->account->id)->first();
        $this->assertNotNull($tx);
        $this->assertEquals(-50.00, (float)$tx->amount);
    }

    public function test_import_deduplicates_duplicate_rows(): void
    {
        $csvContent = "Data,Descrição,Valor,Saldo Contabilístico\n" .
                      "23-05-2026,PINGO DOCE,-25.10,74.90\n" .
                      "23-05-2026,PINGO DOCE,-25.10,74.90\n"; // Exact same line twice in CSV

        $tempFile = tempnam(sys_get_temp_dir(), 'dedup_test_');
        file_put_contents($tempFile, $csvContent);

        $importer = new CsvImportService();
        $res = $importer->import($tempFile, $this->account->id, $this->user->id);

        @unlink($tempFile);

        $this->assertEquals(1, $res['imported']);
        $this->assertEquals(1, $res['skipped']); // Ignored the duplicate!
    }
}
