<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\KhatabookPdfImporter;
use Illuminate\Console\Command;

class ImportKhatabook extends Command
{
    protected $signature = 'import:khatabook {file : Path to the Khatabook PDF file} {--user= : Admin user ID (defaults to first admin)}';

    protected $description = 'Import customers and transactions from a Khatabook PDF export';

    public function handle(KhatabookPdfImporter $importer): int
    {
        $file = $this->argument('file');

        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return self::FAILURE;
        }

        $userId = $this->option('user')
            ? (int) $this->option('user')
            : (User::where('role', 'admin')->value('id') ?? 1);

        $this->info("Importing from: {$file}");
        $this->info("Using user ID: {$userId}");

        try {
            $results = $importer->import($file, $userId);
        } catch (\Exception $e) {
            $this->error('Import failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->newLine();
        $this->table(['Metric', 'Count'], [
            ['Customers created',     $results['customers_created'] ?? 0],
            ['Transactions imported', $results['transactions_imported'] ?? 0],
            ['Duplicates skipped',    $results['duplicates_skipped'] ?? 0],
            ['Parse errors',          $results['parse_errors'] ?? 0],
        ]);

        if (!empty($results['errors'])) {
            $this->newLine();
            $this->warn('Parse issues (first 20):');
            foreach (array_slice($results['errors'], 0, 20) as $err) {
                $this->line("  - {$err}");
            }
        }

        $this->newLine();
        $this->info('Import complete.');
        return self::SUCCESS;
    }
}
