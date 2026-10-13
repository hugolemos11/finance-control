<?php

namespace Tests\Feature\Api;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->account = BankAccount::create([
            'user_id' => $this->user->id, 'name' => 'Conta', 'currency' => 'EUR', 'balance' => 0, 'is_active' => true,
        ]);

        Sanctum::actingAs($this->user);
    }

    private function makeTransaction(array $overrides = [], ?User $owner = null, ?BankAccount $account = null): Transaction
    {
        $owner ??= $this->user;
        $account ??= $this->account;

        return Transaction::create(array_merge([
            'user_id' => $owner->id, 'bank_account_id' => $account->id, 'amount' => -10, 'currency' => 'EUR',
            'description' => 'Compra', 'booked_at' => '2026-10-01', 'type' => 'expense', 'is_reconciled' => false,
        ], $overrides));
    }

    public function test_index_paginates_filters_and_hides_other_users_transactions(): void
    {
        $other = User::factory()->create();
        $otherAccount = BankAccount::create(['user_id' => $other->id, 'name' => 'X', 'currency' => 'EUR', 'balance' => 0, 'is_active' => true]);
        $this->makeTransaction(['description' => 'Alheia'], $other, $otherAccount);

        $this->makeTransaction(['description' => 'Supermercado', 'type' => 'expense']);
        $this->makeTransaction(['description' => 'Salário', 'type' => 'income', 'amount' => 1000, 'is_reconciled' => true]);

        $this->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/transactions?type=income')->assertJsonCount(1, 'data')->assertJsonPath('data.0.description', 'Salário');
        $this->getJson('/api/v1/transactions?approval_status=pending')->assertJsonCount(1, 'data')->assertJsonPath('data.0.description', 'Supermercado');
        $this->getJson('/api/v1/transactions?search=Super')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/transactions?per_page=1')->assertJsonCount(1, 'data')->assertJsonPath('meta.last_page', 2);
    }

    public function test_store_signs_the_amount_and_uses_the_account_currency(): void
    {
        $category = Category::create(['user_id' => $this->user->id, 'name' => 'Comida', 'icon' => '🍔', 'color' => '#EF4444', 'type' => 'expense']);

        $this->postJson('/api/v1/transactions', [
            'bank_account_id' => $this->account->id,
            'category_id' => $category->id,
            'amount' => 25.5,
            'description' => 'Almoço',
            'booked_at' => '2026-10-02',
            'type' => 'expense',
        ])->assertCreated()
            ->assertJsonPath('data.amount', -25.5)
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.category.name', 'Comida')
            ->assertJsonPath('data.is_reconciled', false);
    }

    public function test_store_rejects_an_account_or_category_of_another_user(): void
    {
        $other = User::factory()->create();
        $otherAccount = BankAccount::create(['user_id' => $other->id, 'name' => 'X', 'currency' => 'EUR', 'balance' => 0, 'is_active' => true]);
        $otherCategory = Category::create(['user_id' => $other->id, 'name' => 'Y', 'icon' => 'x', 'color' => '#000000', 'type' => 'expense']);

        $payload = ['amount' => 5, 'description' => 'x', 'booked_at' => '2026-10-02', 'type' => 'expense'];

        $this->postJson('/api/v1/transactions', $payload + ['bank_account_id' => $otherAccount->id])
            ->assertStatus(422)->assertJsonValidationErrors('bank_account_id');

        $this->postJson('/api/v1/transactions', $payload + ['bank_account_id' => $this->account->id, 'category_id' => $otherCategory->id])
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_update_categorise_approve_and_destroy(): void
    {
        $category = Category::create(['user_id' => $this->user->id, 'name' => 'Comida', 'icon' => '🍔', 'color' => '#EF4444', 'type' => 'expense']);
        $tx = $this->makeTransaction();

        $this->putJson("/api/v1/transactions/{$tx->id}", [
            'amount' => 99, 'description' => 'Editada', 'booked_at' => '2026-10-03', 'type' => 'income',
        ])->assertOk()->assertJsonPath('data.amount', 99)->assertJsonPath('data.description', 'Editada');

        $this->postJson("/api/v1/transactions/{$tx->id}/categorise", ['category_id' => $category->id])
            ->assertOk()->assertJsonPath('data.category.id', $category->id);

        $this->postJson("/api/v1/transactions/{$tx->id}/approve")
            ->assertOk()->assertJsonPath('data.is_reconciled', true);

        $this->deleteJson("/api/v1/transactions/{$tx->id}")->assertOk();
        $this->assertDatabaseMissing('transactions', ['id' => $tx->id]);
    }

    public function test_other_users_transactions_are_not_found(): void
    {
        $other = User::factory()->create();
        $otherAccount = BankAccount::create(['user_id' => $other->id, 'name' => 'X', 'currency' => 'EUR', 'balance' => 0, 'is_active' => true]);
        $tx = $this->makeTransaction([], $other, $otherAccount);

        $this->postJson("/api/v1/transactions/{$tx->id}/approve")->assertNotFound();
        $this->deleteJson("/api/v1/transactions/{$tx->id}")->assertNotFound();
        $this->assertDatabaseHas('transactions', ['id' => $tx->id, 'is_reconciled' => false]);
    }

    public function test_approve_all_only_touches_pending_transactions_of_the_user(): void
    {
        $this->makeTransaction();
        $this->makeTransaction();
        $this->makeTransaction(['is_reconciled' => true]);

        $this->postJson('/api/v1/transactions/approve-all')->assertOk()->assertJsonPath('approved', 2);
    }
}
