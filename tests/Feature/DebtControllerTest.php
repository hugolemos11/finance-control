<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_all_unlinked_expenses_beyond_30_limit(): void
    {
        $user = User::factory()->create();

        $account = BankAccount::create([
            'user_id' => $user->id,
            'nordigen_account_id' => 'acc_test',
            'nordigen_requisition_id' => 'req_test',
            'name' => 'Conta Principal',
            'iban' => 'PT50000000000000000000000',
            'bank_name' => 'Banco Exemplo',
            'currency' => 'EUR',
            'balance' => 1000.00,
            'is_active' => true,
        ]);

        $debt = Debt::create([
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'name' => 'Crédito Automóvel',
            'type' => 'car',
            'principal' => 15000.00,
            'current_balance' => 12000.00,
            'interest_rate' => 0.05,
            'monthly_payment' => 250.00,
            'start_date' => '2025-01-01',
        ]);

        // Create 40 expenses in current month
        for ($i = 1; $i <= 40; $i++) {
            Transaction::create([
                'user_id' => $user->id,
                'bank_account_id' => $account->id,
                'amount' => -$i * 10,
                'currency' => 'EUR',
                'description' => "Despesa {$i}",
                'booked_at' => Carbon::now()->startOfMonth()->addDays(min($i, 25))->format('Y-m-d'),
                'type' => 'expense',
            ]);
        }

        $response = $this->actingAs($user)->get(route('debts.index'));

        $response->assertStatus(200);
        $response->assertViewHas('unlinkedTransactions');

        $unlinked = $response->viewData('unlinkedTransactions');
        $this->assertCount(40, $unlinked);
        $this->assertArrayHasKey('month_label', $unlinked->first());
    }

    public function test_pay_with_link_mode_succeeds_even_when_bank_account_id_is_empty(): void
    {
        $user = User::factory()->create();

        $account = BankAccount::create([
            'user_id' => $user->id,
            'nordigen_account_id' => 'acc_test',
            'nordigen_requisition_id' => 'req_test',
            'name' => 'Conta Principal',
            'iban' => 'PT50000000000000000000000',
            'bank_name' => 'Banco Exemplo',
            'currency' => 'EUR',
            'balance' => 1000.00,
            'is_active' => true,
        ]);

        $debt = Debt::create([
            'user_id' => $user->id,
            'bank_account_id' => null, // Notice debt might not have a bank account
            'name' => 'SEAT',
            'type' => 'car',
            'principal' => 20000.00,
            'current_balance' => 18385.39,
            'interest_rate' => 0.058,
            'monthly_payment' => 223.99,
            'start_date' => '2025-01-01',
        ]);

        $tx = Transaction::create([
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'amount' => -223.99,
            'currency' => 'EUR',
            'description' => 'Prestação SEAT',
            'booked_at' => Carbon::now()->format('Y-m-d'),
            'type' => 'expense',
        ]);

        // Form submission from browser sends all fields, including empty bank_account_id
        $response = $this->actingAs($user)->post(route('debts.pay', $debt->id), [
            'payment_type' => 'link',
            'transaction_id' => $tx->id,
            'bank_account_id' => '',
            'amount' => '223.99',
            'booked_at' => Carbon::now()->format('Y-m-d'),
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $debt->refresh();
        $this->assertEquals(round(18385.39 - 223.99, 2), (float) $debt->current_balance);

        $tx->refresh();
        $this->assertEquals($debt->id, $tx->debt_id);
    }

    public function test_pay_with_manual_mode_succeeds_even_when_transaction_id_is_empty(): void
    {
        $user = User::factory()->create();

        $account = BankAccount::create([
            'user_id' => $user->id,
            'nordigen_account_id' => 'acc_test',
            'nordigen_requisition_id' => 'req_test',
            'name' => 'Conta Principal',
            'iban' => 'PT50000000000000000000000',
            'bank_name' => 'Banco Exemplo',
            'currency' => 'EUR',
            'balance' => 1000.00,
            'is_active' => true,
        ]);

        $debt = Debt::create([
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'name' => 'SEAT',
            'type' => 'car',
            'principal' => 20000.00,
            'current_balance' => 18385.39,
            'interest_rate' => 0.058,
            'monthly_payment' => 223.99,
            'start_date' => '2025-01-01',
        ]);

        $response = $this->actingAs($user)->post(route('debts.pay', $debt->id), [
            'payment_type' => 'manual',
            'transaction_id' => '',
            'bank_account_id' => $account->id,
            'amount' => '223.99',
            'booked_at' => Carbon::now()->format('Y-m-d'),
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $debt->refresh();
        $this->assertEquals(round(18385.39 - 223.99, 2), (float) $debt->current_balance);

        $createdTx = Transaction::where('debt_id', $debt->id)->first();
        $this->assertNotNull($createdTx);
        $this->assertEquals(-223.99, (float) $createdTx->amount);
    }
}
