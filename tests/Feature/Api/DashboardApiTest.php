<?php

namespace Tests\Feature\Api;

use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_totals_for_the_authenticated_user_only(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = BankAccount::create(['user_id' => $user->id, 'name' => 'Minha', 'currency' => 'EUR', 'balance' => 100, 'is_active' => true]);
        BankAccount::create(['user_id' => $other->id, 'name' => 'Alheia', 'currency' => 'EUR', 'balance' => 999, 'is_active' => true]);

        Transaction::create([
            'user_id' => $user->id, 'bank_account_id' => $mine->id, 'amount' => -40, 'currency' => 'EUR',
            'description' => 'Café', 'booked_at' => Carbon::now()->format('Y-m-d'), 'type' => 'expense',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('balances.total_balance', 100)
            ->assertJsonPath('monthly_balance.expense', 40)
            ->assertJsonPath('pending_approvals_count', 1)
            ->assertJsonCount(1, 'accounts');
    }

    public function test_dashboard_rejects_an_invalid_month(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/dashboard?month=julho')->assertStatus(422);
    }
}
