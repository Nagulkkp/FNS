<?php

namespace App\Console\Commands;

use App\Services\CustomerCollectabilityService;
use Illuminate\Console\Command;

class SyncUnpaidNillCustomers extends Command
{
    protected $signature = 'customers:sync-unpaid-nill {--months=6 : Minimum unpaid months before marking as nill/missing} {--dry-run : Preview without saving changes}';

    protected $description = 'Append "nill" and mark customers unpaid for 6+ months as Missing / Won\'t Pay (not_payable).';

    public function handle(CustomerCollectabilityService $service): int
    {
        $months = max(1, (int) $this->option('months'));
        $dryRun = (bool) $this->option('dry-run');

        $result = $service->syncUnpaidAsNill($dryRun, $months);

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Matched {$result['matched_count']} unpaid customer(s) ({$months}+ months), balance total: " . money($result['total_amount']));
        $this->line("  Updated: {$result['updated_count']} · Appended 'nill': {$result['names_appended']} · Already named 'nill': {$result['already_named_nill']}");

        return self::SUCCESS;
    }
}
