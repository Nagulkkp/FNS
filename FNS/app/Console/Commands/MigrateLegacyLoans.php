<?php

namespace App\Console\Commands;

use App\Services\LegacyLoanMigrationService;
use Illuminate\Console\Command;

/**
 * Backfill / sync: converts unmigrated customer ledgers (one ledger holding
 * mixed credit/payment/debit entries) into one loan-ledger per credit,
 * allocating reductions FIFO across open loans.
 *
 * Guarantees every customer's current_balance is unchanged (totals preserved).
 */
class MigrateLegacyLoans extends Command
{
    protected $signature = 'loans:migrate-legacy
                            {--dry-run : Report what would change without persisting}
                            {--customer= : Restrict to a single customer id}';

    protected $description = 'Split legacy/imported non-loan credit transactions into per-loan ledgers (FIFO collection allocation).';

    public function handle(LegacyLoanMigrationService $migrationService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $customerId = $this->option('customer');
        $onlyIds = $customerId !== null && $customerId !== '' ? [(int) $customerId] : null;

        $this->info(($dryRun ? '[DRY RUN] ' : '') . 'Migrating non-loan customer credits into daily loan ledgers...');

        $totals = $migrationService->migrate($onlyIds, $dryRun);

        $this->newLine();
        $this->info(sprintf(
            '%sDone. Migrated: %d customer(s), Skipped: %d, Failed: %d, Loans created: %d, Splits: %d',
            $dryRun ? '[DRY RUN] ' : '',
            $totals['migrated'],
            $totals['skipped'],
            $totals['failed'],
            $totals['loans'],
            $totals['splits']
        ));

        return $totals['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
