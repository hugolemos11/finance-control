<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_index_displays_debts_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('debts.index'));
        $response->assertStatus(200);
        $response->assertViewIs('debts.index');
        $response->assertViewHas('debts');
    }

    public function test_store_creates_manual_debt(): void
    {
        $payload = [
            'name' => 'Manual Loan',
            'type' => 'personal',
            'principal' => '1000.00',
            'current_balance' => '800.00',
            'interest_rate' => '0.05',
            'monthly_payment' => '100.00',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ];

        $response = $this->actingAs($this->user)->post(route('debts.store'), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('debts', [
            'user_id' => $this->user->id,
            'name' => $payload['name'],
            'principal' => 1000,
            'current_balance' => 800,
            'interest_rate' => 0.05,
            'monthly_payment' => 100,
            'start_date' => $payload['start_date'] . ' 00:00:00',
            'end_date' => $payload['end_date'] . ' 00:00:00',
        ]);
    }

    public function test_store_creates_manual_debt_without_current_balance(): void
    {
        $payload = [
            'name' => 'Manual Loan No Balance',
            'type' => 'personal',
            'principal' => '10000.00',
            'interest_rate' => '0.05',
            'monthly_payment' => '250.00',
            'start_date' => now()->subMonths(12)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)->post(route('debts.store'), $payload);
        $response->assertRedirect();

        $debt = Debt::where('name', $payload['name'])->first();
        $this->assertNotNull($debt);
        $this->assertLessThan(10000.00, (float) $debt->current_balance);
        $this->assertGreaterThan(7000.00, (float) $debt->current_balance);
    }

    public function test_store_creates_manual_debt_without_interest_rate_and_balance(): void
    {
        $payload = [
            'name' => 'Manual Loan No Rate No Balance',
            'type' => 'personal',
            'principal' => '10000.00',
            'monthly_payment' => '250.00',
            'start_date' => now()->subMonths(12)->format('Y-m-d'),
            'end_date' => now()->addMonths(36)->format('Y-m-d'), // 48 months total duration
        ];

        $response = $this->actingAs($this->user)->post(route('debts.store'), $payload);
        $response->assertRedirect();

        $debt = Debt::where('name', $payload['name'])->first();
        $this->assertNotNull($debt);

        // Interest rate should be auto-estimated (~9.15%)
        $this->assertGreaterThan(0.09, (float) $debt->interest_rate);
        $this->assertLessThan(0.095, (float) $debt->interest_rate);

        // Current balance should be auto-estimated using that estimated rate
        $this->assertLessThan(10000.00, (float) $debt->current_balance);
        $this->assertGreaterThan(7000.00, (float) $debt->current_balance);
    }

    public function test_store_with_simulator_calculates_implied_interest_rate(): void
    {
        // Loan of 10000, 250/month, 48 months
        // This should run the solver and result in an implied rate (~0.0915 / 9.15%)
        $payload = [
            'use_simulator' => '1',
            'name' => 'Simulator Credit (Implied Rate)',
            'type' => 'personal',
            'principal' => '10000.00',
            'duration_months' => '48',
            'monthly_payment' => '250.00',
            'start_date' => '2026-06-08',
        ];

        $response = $this->actingAs($this->user)->post(route('debts.store'), $payload);
        $response->assertRedirect();

        $debt = Debt::where('name', $payload['name'])->first();
        $this->assertNotNull($debt);
        $this->assertEquals(10000.00, (float) $debt->principal);
        $this->assertEquals(250.00, (float) $debt->monthly_payment);
        // Implied rate is roughly 0.0915 (9.15%)
        $this->assertGreaterThan(0.09, (float) $debt->interest_rate);
        $this->assertLessThan(0.095, (float) $debt->interest_rate);
        // End date should be start_date + 48 months
        $this->assertEquals('2030-06-08', $debt->end_date->format('Y-m-d'));
        // Since start date is today, current balance should equal principal
        $this->assertEquals(10000.00, (float) $debt->current_balance);
    }

    public function test_store_with_simulator_calculates_monthly_payment(): void
    {
        // Loan of 10000, 5% interest rate, 48 months
        $payload = [
            'use_simulator' => '1',
            'name' => 'Simulator Credit (Calculate Payment)',
            'type' => 'car',
            'principal' => '10000.00',
            'duration_months' => '48',
            'interest_rate' => '0.05',
            'start_date' => '2026-06-08',
        ];

        $response = $this->actingAs($this->user)->post(route('debts.store'), $payload);
        $response->assertRedirect();

        $debt = Debt::where('name', $payload['name'])->first();
        $this->assertNotNull($debt);
        $this->assertEquals(10000.00, (float) $debt->principal);
        $this->assertEquals(0.05, (float) $debt->interest_rate);
        // Monthly payment should be calculated: approx 230.29
        $this->assertGreaterThan(230.00, (float) $debt->monthly_payment);
        $this->assertLessThan(231.00, (float) $debt->monthly_payment);
        $this->assertEquals('2030-06-08', $debt->end_date->format('Y-m-d'));
    }

    public function test_store_estimates_current_balance_when_start_date_is_in_past(): void
    {
        // Loan of 10000, 250/month, 48 months
        // Start date is exactly 12 months in the past (based on today being 2026-06-08)
        $startDate = now()->subMonths(12)->format('Y-m-d');

        $payload = [
            'use_simulator' => '1',
            'name' => 'Past Loan',
            'type' => 'personal',
            'principal' => '10000.00',
            'duration_months' => '48',
            'monthly_payment' => '250.00',
            'start_date' => $startDate,
        ];

        $response = $this->actingAs($this->user)->post(route('debts.store'), $payload);
        $response->assertRedirect();

        $debt = Debt::where('name', $payload['name'])->first();
        $this->assertNotNull($debt);
        
        // Let's verify that the current balance is lower than the initial principal because some payments occurred.
        // It should be roughly 7820.00.
        $this->assertLessThan(10000.00, (float) $debt->current_balance);
        $this->assertGreaterThan(7000.00, (float) $debt->current_balance);
    }

    public function test_destroy_deletes_debt(): void
    {
        $debt = Debt::create([
            'user_id' => $this->user->id,
            'name' => 'Delete Me',
            'type' => 'other',
            'principal' => 1000,
            'current_balance' => 1000,
            'interest_rate' => 0.05,
            'monthly_payment' => 50,
            'start_date' => '2026-01-01',
        ]);

        $response = $this->actingAs($this->user)->delete(route('debts.destroy', $debt->id));
        $response->assertRedirect();
        
        $this->assertDatabaseMissing('debts', ['id' => $debt->id]);
    }

    public function test_pay_with_manual_payment(): void
    {
        $debt = Debt::create([
            'user_id' => $this->user->id,
            'name' => 'Pay Me',
            'type' => 'other',
            'principal' => 1000,
            'current_balance' => 1000,
            'interest_rate' => 0.05,
            'monthly_payment' => 50,
            'start_date' => '2026-01-01',
        ]);

        $bankAccount = \App\Models\BankAccount::create([
            'user_id' => $this->user->id,
            'nordigen_account_id' => 'acc_pay_manual',
            'nordigen_requisition_id' => 'req_pay_manual',
            'name' => 'CGD Principal',
            'bank_name' => 'CGD',
            'currency' => 'EUR',
            'balance' => 1000.00,
        ]);

        $payload = [
            'payment_type' => 'manual',
            'amount' => '50.00',
            'bank_account_id' => $bankAccount->id,
            'booked_at' => '2026-06-08',
        ];

        $response = $this->actingAs($this->user)->post(route('debts.pay', $debt->id), $payload);
        $response->assertRedirect();

        // Debt balance should be reduced
        $debt->refresh();
        $this->assertEquals(950.00, (float) $debt->current_balance);

        // A transaction should be created
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'debt_id' => $debt->id,
            'amount' => -50.00,
            'is_reconciled' => true,
        ]);
    }

    public function test_pay_with_link_payment(): void
    {
        $debt = Debt::create([
            'user_id' => $this->user->id,
            'name' => 'Pay Me Link',
            'type' => 'other',
            'principal' => 1000,
            'current_balance' => 1000,
            'interest_rate' => 0.05,
            'monthly_payment' => 50,
            'start_date' => '2026-01-01',
        ]);

        $bankAccount = \App\Models\BankAccount::create([
            'user_id' => $this->user->id,
            'nordigen_account_id' => 'acc_pay_link',
            'nordigen_requisition_id' => 'req_pay_link',
            'name' => 'CGD Principal',
            'bank_name' => 'CGD',
            'currency' => 'EUR',
            'balance' => 1000.00,
        ]);
        
        $transaction = \App\Models\Transaction::create([
            'user_id' => $this->user->id,
            'bank_account_id' => $bankAccount->id,
            'amount' => -52.50,
            'currency' => 'EUR',
            'description' => 'Bank payment transfer',
            'booked_at' => '2026-06-08',
            'type' => 'expense',
            'is_reconciled' => false,
        ]);

        $payload = [
            'payment_type' => 'link',
            'transaction_id' => $transaction->id,
        ];

        $response = $this->actingAs($this->user)->post(route('debts.pay', $debt->id), $payload);
        $response->assertRedirect();

        // Debt balance should be reduced by transaction amount
        $debt->refresh();
        $this->assertEquals(947.50, (float) $debt->current_balance);

        // Transaction should be updated
        $transaction->refresh();
        $this->assertTrue($transaction->is_reconciled);
        $this->assertEquals($debt->id, $transaction->debt_id);
    }

    public function test_update_updates_debt(): void
    {
        $debt = Debt::create([
            'user_id' => $this->user->id,
            'name' => 'Old Name',
            'type' => 'personal',
            'principal' => 1000.00,
            'current_balance' => 800.00,
            'interest_rate' => 0.05,
            'monthly_payment' => 100.00,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $payload = [
            'name' => 'Updated Name',
            'type' => 'car',
            'principal' => '1200.00',
            'current_balance' => '750.00',
            'interest_rate' => '0.04',
            'monthly_payment' => '120.00',
            'start_date' => '2026-02-01',
            'end_date' => '2027-01-31',
        ];

        $response = $this->actingAs($this->user)->put(route('debts.update', $debt->id), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('debts', [
            'id' => $debt->id,
            'name' => 'Updated Name',
            'type' => 'car',
            'principal' => 1200.00,
            'current_balance' => 750.00,
            'interest_rate' => 0.04,
            'monthly_payment' => 120.00,
            'start_date' => '2026-02-01 00:00:00',
            'end_date' => '2027-01-31 00:00:00',
        ]);
    }
}
