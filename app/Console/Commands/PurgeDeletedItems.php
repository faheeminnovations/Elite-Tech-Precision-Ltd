<?php

namespace App\Console\Commands;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Door;
use Illuminate\Console\Command;

class PurgeDeletedItems extends Command
{
    protected $signature = 'deleted-items:purge';

    protected $description = 'Permanently delete soft-deleted customers, sites, doors/assets, and contracts older than 6 months.';

    public function handle(): int
    {
        $cutoff = now()->subMonths(6);

        $doors = Door::onlyTrashed()->where('deleted_at', '<=', $cutoff)->forceDelete();
        $contracts = Contract::onlyTrashed()->where('deleted_at', '<=', $cutoff)->forceDelete();
        $sites = CustomerSite::onlyTrashed()->where('deleted_at', '<=', $cutoff)->forceDelete();
        $customers = Customer::onlyTrashed()->where('deleted_at', '<=', $cutoff)->forceDelete();

        $total = $doors + $contracts + $sites + $customers;
        $this->info("Purged {$total} record(s) older than 6 months (Customers: {$customers}, Sites: {$sites}, Doors: {$doors}, Contracts: {$contracts}).");

        return self::SUCCESS;
    }
}
