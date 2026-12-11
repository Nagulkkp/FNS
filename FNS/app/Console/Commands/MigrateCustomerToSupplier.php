<?php

namespace App\Console\Commands;

use App\Services\CustomerToSupplierService;
use Illuminate\Console\Command;

class MigrateCustomerToSupplier extends Command
{
    protected $signature = 'fns:customer-to-supplier {name=Muthu An : Exact party name (case-insensitive) to migrate from Customer to Supplier}';

    protected $description = 'Move a Customer (with all ledgers and transactions) to Supplier cleanly';

    public function handle(CustomerToSupplierService $service): int
    {
        $name   = (string) $this->argument('name');
        $result = $service->migrate($name);

        $this->info(json_encode($result, JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
