<?php

namespace Tests\Feature\Api;

use App\Models\BankAccount;
use App\Models\NordigenConnection;
use App\Models\User;
use App\Services\EnableBankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_own_accounts(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        BankAccount::create(['user_id' => $user->id, 'name' => 'Minha', 'currency' => 'EUR', 'balance' => 10, 'is_active' => true, 'is_manual' => true]);
        BankAccount::create(['user_id' => $other->id, 'name' => 'Alheia', 'currency' => 'EUR', 'balance' => 20, 'is_active' => true]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/accounts')
            ->assertOk()
            ->assertJsonCount(1, 'accounts')
            ->assertJsonPath('accounts.0.name', 'Minha')
            ->assertJsonPath('accounts.0.bank_name', 'Manual');
    }

    public function test_manual_account_lifecycle(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $id = $this->postJson('/api/v1/accounts', [
            'name' => 'Carteira', 'type' => 'wallet', 'balance' => 12.5, 'currency' => 'EUR',
        ])->assertCreated()->assertJsonPath('data.is_manual', true)->json('data.id');

        $this->putJson("/api/v1/accounts/{$id}", ['name' => 'Carteira 2', 'type' => 'wallet', 'balance' => 30])
            ->assertOk()->assertJsonPath('data.balance', 30);

        $this->deleteJson("/api/v1/accounts/{$id}")->assertOk();
        $this->assertDatabaseMissing('bank_accounts', ['id' => $id]);
    }

    public function test_bank_linked_accounts_cannot_be_edited_as_manual_ones(): void
    {
        $user = User::factory()->create();
        $account = BankAccount::create(['user_id' => $user->id, 'name' => 'Banco', 'currency' => 'EUR', 'balance' => 1, 'is_active' => true, 'is_manual' => false]);
        Sanctum::actingAs($user);

        $this->putJson("/api/v1/accounts/{$account->id}", ['name' => 'x', 'type' => 'checking', 'balance' => 5])->assertNotFound();
    }

    public function test_sync_refuses_manual_accounts(): void
    {
        $user = User::factory()->create();
        $account = BankAccount::create(['user_id' => $user->id, 'name' => 'Manual', 'currency' => 'EUR', 'balance' => 1, 'is_active' => true, 'is_manual' => true]);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/accounts/{$account->id}/sync")->assertStatus(422);
    }

    public function test_sync_reports_an_expired_bank_session_with_a_clear_code(): void
    {
        $user = User::factory()->create();
        $account = BankAccount::create([
            'user_id' => $user->id, 'nordigen_account_id' => 'acc_1', 'nordigen_requisition_id' => 'req_1',
            'name' => 'Banco', 'currency' => 'EUR', 'balance' => 1, 'is_active' => true,
        ]);
        NordigenConnection::create([
            'user_id' => $user->id, 'requisition_id' => 'req_1', 'institution_id' => 'b', 'institution_name' => 'Banco',
            'status' => 'linked', 'access_token' => 't', 'token_expires_at' => now()->addDays(90),
        ]);

        $eb = Mockery::mock(EnableBankingService::class);
        $eb->shouldReceive('setConnection')->andReturnSelf();
        $eb->shouldReceive('getAccountBalances')->andThrow(
            new \Exception('Enable Banking API request failed with status 401: {"error":"CLOSED_SESSION"}')
        );
        $this->app->instance(EnableBankingService::class, $eb);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/accounts/{$account->id}/sync")
            ->assertStatus(409)
            ->assertJsonPath('code', 'bank_session_closed');
    }
}
