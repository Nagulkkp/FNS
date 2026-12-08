<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Reminder;
use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearDemoData extends Command
{
    protected $signature = 'demo:clear {--force : Skip confirmation prompt}';

    protected $description = 'Delete all customer data (customers, ledgers, transactions, reminders)';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('This will delete ALL customers, ledgers, transactions and reminders. Continue?')) {
            $this->info('Aborted.');
            return self::SUCCESS;
        }

        DB::transaction(function () {
            $this->line('Deleting reminders…');
            Reminder::query()->delete();

            $this->line('Deleting transactions…');
            Transaction::query()->delete();

            $this->line('Deleting ledgers…');
            Ledger::query()->delete();

            $this->line('Deleting customers…');
            Customer::query()->delete();
        });

        $this->info('All customer data cleared.');
        return self::SUCCESS;
    }
}
