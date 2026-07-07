<?php

namespace App\Console\Commands;

use App\Jobs\SyncBankAccountJob;
use App\Models\BankAccount;
use Illuminate\Console\Command;

class SyncAllAccountsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finance:sync-accounts {--account= : Specific bank account ID to sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync transactions and balances from connected GoCardless (Nordigen) bank accounts';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $accountId = $this->option('account');

        if ($accountId) {
            $account = BankAccount::where('is_active', true)->find($accountId);

            if (!$account) {
                $this->error("Active bank account with ID {$accountId} not found.");
                return Command::FAILURE;
            }

            $this->info("Dispatching sync job for bank account: {$account->name} (ID: {$account->id})...");
            SyncBankAccountJob::dispatch($account);
        } else {
            $accounts = BankAccount::where('is_active', true)->get();

            if ($accounts->isEmpty()) {
                $this->warn("No active bank accounts found to sync.");
                return Command::SUCCESS;
            }

            $this->info("Dispatching sync jobs for {$accounts->count()} active bank account(s)...");
            foreach ($accounts as $account) {
                $this->line("- Account: {$account->name} (ID: {$account->id})");
                SyncBankAccountJob::dispatch($account);
            }
        }

        $this->info("All jobs successfully dispatched to the queue!");
        return Command::SUCCESS;
    }
}
