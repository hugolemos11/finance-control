<?php

namespace Tests\Unit;

use App\Jobs\SyncBankAccountJob;
use App\Models\BankAccount;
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

    public function test_sync_creates_new_transaction_and_preserves_user_edits_on_subsequent_sync(): void
    {
        $user = User::factory()->create();
        $account = BankAccount::create([
            'user_id' => $user->id,
            'nordigen_account_id' => 'acc_123',
            'nordigen_requisition_id' => 'req_123',
            'name' => 'Conta Teste',
            'iban' => 'PT50000000000000000000000',
            'bank_name' => 'Banco Teste',
            'currency' => 'EUR',
            'balance' => 100.00,
            'is_active' => true,
        ]);

        NordigenConnection::create([
            'user_id' => $user->id,
            'requisition_id' => 'req_123',
            'institution_id' => 'bank_test',
            'institution_name' => 'Banco Teste',
            'status' => 'linked',
            'access_token' => 'token_123',
            'token_expires_at' => now()->addDays(90),
        ]);

        $mockEB = Mockery::mock(EnableBankingService::class);
        $mockEB->shouldReceive('setConnection')->andReturnNull();
        $mockEB->shouldReceive('getAccountBalances')->andReturn([
            ['balance_type' => 'CLBD', 'balance_amount' => ['amount' => 500.00]]
        ]);
        $mockEB->shouldReceive('getAccountTransactions')->andReturn([
            [
                'transaction_id' => 'tx_999',
                'transaction_amount' => ['amount' => 50.00],
                'credit_debit_indicator' => 'DBIT',
                'booking_date' => '2026-08-01',
                'description' => 'Supermercado Original',
            ]
        ]);

        // 1. Initial Sync
        $job = new SyncBankAccountJob($account);
        $job->handle($mockEB);

        $tx = Transaction::where('nordigen_transaction_id', 'tx_999')->first();
        $this->assertNotNull($tx);
        $this->assertEquals(-50.00, (float) $tx->amount);
        $this->assertEquals('Supermercado Original', $tx->description);
        $this->assertEquals('2026-08-01', $tx->booked_at->format('Y-m-d'));

        // 2. User edits the transaction manually in the UI (changing amount, date, description)
        $tx->update([
            'amount' => -60.00,
            'booked_at' => '2026-08-02',
            'description' => 'Supermercado Editado pelo Utilizador',
        ]);

        // 3. Subsequent Sync with same transaction ID from bank
        $job->handle($mockEB);

        $tx->refresh();
        // Verify user edits were NOT overwritten by sync
        $this->assertEquals(-60.00, (float) $tx->amount);
        $this->assertEquals('Supermercado Editado pelo Utilizador', $tx->description);
        $this->assertEquals('2026-08-02', $tx->booked_at->format('Y-m-d'));
    }
}
