<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class BankAccountLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_when_bank_account_is_updated(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($message) {
                return str_contains($message, 'Conta bancária atualizada: ID') &&
                       str_contains($message, 'Initial Name');
            });

        $user = User::factory()->create();

        $account = BankAccount::create([
            'user_id' => $user->id,
            'name' => 'Initial Name',
            'balance' => 1000.00,
            'currency' => 'EUR',
            'is_manual' => true,
            'is_active' => true,
        ]);

        $account->update([
            'balance' => 1500.00,
        ]);
    }
}
