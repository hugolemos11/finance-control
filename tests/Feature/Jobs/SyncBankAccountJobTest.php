<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SyncBankAccountJob;
use App\Models\BankAccount;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\NordigenConnection;
use App\Models\Transaction;
use App\Models\User;
use App\Services\EnableBankingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SyncBankAccountJobTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected BankAccount $account;
    protected NordigenConnection $connection;
    protected Category $supermarket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        
        $this->connection = NordigenConnection::create([
            'user_id' => $this->user->id,
            'requisition_id' => 'req_job_sync',
            'institution_id' => 'CGD_CGDIPTPL',
            'institution_name' => 'CGD',
            'status' => 'linked',
            'access_token' => 'access_mock',
            'token_expires_at' => Carbon::now()->addHours(2),
        ]);

        $this->account = BankAccount::create([
            'user_id' => $this->user->id,
            'nordigen_account_id' => 'acc_job_sync',
            'nordigen_requisition_id' => 'req_job_sync',
            'name' => 'CGD Principal',
            'bank_name' => 'CGD',
            'currency' => 'EUR',
            'balance' => 10.00
        ]);

        $this->supermarket = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Supermercado',
            'icon' => '🛒',
            'color' => '#10B981',
            'type' => 'expense'
        ]);
    }

    public function test_sync_bank_account_job_successfully_pulls_and_upserts(): void
    {
        // Define mock rules for auto-categorization
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->supermarket->id,
            'field' => 'description',
            'operator' => 'contains',
            'value' => 'Continente',
            'priority' => 10
        ]);

        // Mock Enable Banking Service API responses
        $ebMock = Mockery::mock(EnableBankingService::class);
        
        $ebMock->shouldReceive('setConnection')
            ->once()
            ->with(Mockery::on(fn($conn) => $conn->id === $this->connection->id))
            ->andReturnSelf();

        $ebMock->shouldReceive('getAccountBalances')
            ->once()
            ->with('acc_job_sync')
            ->andReturn([
                [
                    'balance_type' => 'interim_available',
                    'balance_amount' => ['amount' => '325.50', 'currency' => 'EUR']
                ]
            ]);

        $ebMock->shouldReceive('getAccountTransactions')
            ->once()
            ->with('acc_job_sync', Mockery::any(), Mockery::any())
            ->andReturn([
                [
                    'transaction_id' => 'tx_job_1',
                    'transaction_amount' => ['amount' => '-45.20', 'currency' => 'EUR'],
                    'booking_date' => '2026-05-23',
                    'remittance_information_unstructured' => 'Continente Bom Dia',
                ]
            ]);

        // Bind mock to service container
        $this->app->instance(EnableBankingService::class, $ebMock);

        // Run the Job in isolation
        $job = new SyncBankAccountJob($this->account);
        $job->handle($ebMock);

        // Assert 1: Account balance is updated to the API balances amount
        $this->account->refresh();
        $this->assertEquals(325.50, (float)$this->account->balance);

        // Assert 2: Transaction is created, mapped, and auto-categorized correctly
        $tx = Transaction::where('bank_account_id', $this->account->id)->first();
        $this->assertNotNull($tx);
        $this->assertEquals('tx_job_1', $tx->nordigen_transaction_id);
        $this->assertEquals(-45.20, (float)$tx->amount);
        $this->assertEquals('expense', $tx->type);
        $this->assertEquals($this->supermarket->id, $tx->category_id); // Categorized as Supermarket!
        $this->assertFalse($tx->is_reconciled); // Newly imported transaction is pending reconciliation/approval
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
