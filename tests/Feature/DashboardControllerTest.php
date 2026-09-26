<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_correctly_sums_expenses_with_mixed_signs(): void
    {
        $user = User::factory()->create();

        $account = BankAccount::create([
            'user_id' => $user->id,
            'name' => 'Conta Principal',
            'currency' => 'EUR',
            'balance' => 1000.00,
            'is_active' => true,
        ]);

        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Alimentação',
            'icon' => '🍔',
            'color' => '#EF4444',
            'type' => 'expense',
        ]);

        $currentMonth = Carbon::now()->format('Y-m');

        // 1. Bank sync expense (stored as negative)
        Transaction::create([
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => -150.00,
            'currency' => 'EUR',
            'description' => 'Supermercado Continente',
            'booked_at' => Carbon::now()->format('Y-m-d'),
            'type' => 'expense',
        ]);

        // 2. Manual / imported expense (stored as positive)
        Transaction::create([
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 50.00,
            'currency' => 'EUR',
            'description' => 'Jantar Restaurante',
            'booked_at' => Carbon::now()->format('Y-m-d'),
            'type' => 'expense',
        ]);

        // 3. Income
        Transaction::create([
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'amount' => 1000.00,
            'currency' => 'EUR',
            'description' => 'Salário',
            'booked_at' => Carbon::now()->format('Y-m-d'),
            'type' => 'income',
        ]);

        // Budget for category
        Budget::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 300.00,
            'period' => 'monthly',
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('monthly_balance');
        $response->assertViewHas('budgets');
        $response->assertViewHas('expenses_by_category');

        $monthlyBalance = $response->viewData('monthly_balance');
        $this->assertEquals(1000.00, $monthlyBalance['income']);
        // Crucial test: 150 + 50 = 200, NOT -150 + 50 = -100
        $this->assertEquals(200.00, $monthlyBalance['expense']);
        $this->assertEquals(800.00, $monthlyBalance['balance']);

        // Check category breakdown
        $expensesByCategory = $response->viewData('expenses_by_category');
        $foodExpense = $expensesByCategory->firstWhere('category_name', 'Alimentação');
        $this->assertNotNull($foodExpense);
        $this->assertEquals(200.00, $foodExpense['total_amount']);

        // Check budget spent
        $budgets = $response->viewData('budgets');
        $foodBudget = $budgets->firstWhere('category_name', 'Alimentação');
        $this->assertNotNull($foodBudget);
        $this->assertEquals(200.00, $foodBudget['spent']);
    }

    public function test_dashboard_counts_transfers_in_totals_as_requested(): void
    {
        $user = User::factory()->create();

        $accountA = BankAccount::create([
            'user_id' => $user->id,
            'name' => 'Conta CGD',
            'currency' => 'EUR',
            'balance' => 500.00,
            'is_active' => true,
        ]);

        $accountB = BankAccount::create([
            'user_id' => $user->id,
            'name' => 'Conta Revolut',
            'currency' => 'EUR',
            'balance' => 500.00,
            'is_active' => true,
        ]);

        $categoryTransfers = Category::create([
            'user_id' => $user->id,
            'name' => 'Transferências',
            'icon' => '🔄',
            'color' => '#6B7280',
            'type' => 'expense',
        ]);

        // Transfer out from Account A
        Transaction::create([
            'user_id' => $user->id,
            'bank_account_id' => $accountA->id,
            'category_id' => $categoryTransfers->id,
            'amount' => -100.00,
            'currency' => 'EUR',
            'description' => 'Transferência para Revolut',
            'booked_at' => Carbon::now()->format('Y-m-d'),
            'type' => 'expense',
        ]);

        // Transfer in to Account B
        Transaction::create([
            'user_id' => $user->id,
            'bank_account_id' => $accountB->id,
            'category_id' => $categoryTransfers->id,
            'amount' => 100.00,
            'currency' => 'EUR',
            'description' => 'Transferência de CGD',
            'booked_at' => Carbon::now()->format('Y-m-d'),
            'type' => 'income',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $monthlyBalance = $response->viewData('monthly_balance');

        $this->assertEquals(100.00, $monthlyBalance['income']);
        $this->assertEquals(100.00, $monthlyBalance['expense']);
        $this->assertEquals(0.00, $monthlyBalance['balance']);
    }
}

