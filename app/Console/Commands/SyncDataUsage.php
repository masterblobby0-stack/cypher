<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Package;
use App\Services\DataUsageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncDataUsage extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'data:sync-usage 
                            {--customer= : Specific customer ID to sync}
                            {--isp= : Specific ISP/created_by ID to sync}
                            {--force : Force sync even for exhausted customers}';

    /**
     * The console command description.
     */
    protected $description = 'Sync customer data usage from radacct and check for data limits';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $customerId = $this->option('customer');
        $ispId = $this->option('isp');
        $force = $this->option('force');

        // Single customer sync
        if ($customerId) {
            $customer = Customer::find($customerId);
            if ($customer) {
                $this->syncSingleCustomer($customer);
            } else {
                $this->error("Customer not found: {$customerId}");
            }
            return 0;
        }

        // Get all limited packages
        $limitedPackageIds = Package::where('typebp', 'Limited')
            ->whereNotNull('data_limit')
            ->pluck('id')
            ->toArray();

        if (empty($limitedPackageIds)) {
            $this->info('No limited data packages found.');
            return 0;
        }

        // Build customer query
        $query = Customer::where('status', 'on')
            ->where('is_active', 1)
            ->whereIn('package_id', $limitedPackageIds);

        // Filter by ISP if specified
        if ($ispId) {
            $query->where('created_by', $ispId);
        }

        // Exclude already exhausted unless force flag is set
        if (!$force) {
            $query->where('data_exhausted', false);
        }

        $customers = $query->get();

        $this->info("Found {$customers->count()} customers with limited data packages");

        if ($customers->isEmpty()) {
            $this->info('No customers to process.');
            return 0;
        }

        $bar = $this->output->createProgressBar($customers->count());
        $bar->start();

        $stats = [
            'processed' => 0,
            'exhausted' => 0,
            'warnings' => 0,
            'errors' => 0,
        ];

        foreach ($customers as $customer) {
            try {
                $result = DataUsageService::syncUsageFromRadacct($customer);

                $stats['processed']++;

                if ($result && $result->isExhausted()) {
                    $stats['exhausted']++;
                    $this->newLine();
                    $this->warn("  Data exhausted: {$customer->username}");
                } elseif ($result && $result->getUsagePercentage() >= 80) {
                    $stats['warnings']++;
                }
            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error("Error syncing data usage for customer {$customer->username}: " . $e->getMessage());
                $this->newLine();
                $this->error("  Error for {$customer->username}: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // Display summary
        $this->table(
            ['Metric', 'Count'],
            [
                ['Processed', $stats['processed']],
                ['Data Exhausted', $stats['exhausted']],
                ['High Usage (>80%)', $stats['warnings']],
                ['Errors', $stats['errors']],
            ]
        );

        $this->info('Sync complete!');

        return 0;
    }

    /**
     * Sync single customer and display details
     */
    private function syncSingleCustomer(Customer $customer)
    {
        $this->info("Syncing customer: {$customer->username}");
        $this->newLine();

        // Check if customer has limited package
        $package = $customer->package_id
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();

        if (!$package) {
            $this->error('Package not found for this customer.');
            return;
        }

        if ($package->typebp !== 'Limited' || !$package->data_limit) {
            $this->info('This customer has an unlimited package. No data limit to track.');
            $this->table(
                ['Field', 'Value'],
                [
                    ['Package', $package->name_plan],
                    ['Type', $package->typebp ?? 'Unlimited'],
                    ['Data Limit', 'None'],
                ]
            );
            return;
        }

        $this->info("Package: {$package->name_plan}");
        $this->info("Data Limit: {$package->data_limit} {$package->data_unit}");
        $this->newLine();

        try {
            $result = DataUsageService::syncUsageFromRadacct($customer);

            if (!$result) {
                $this->warn('Could not create or find usage record.');
                return;
            }

            $this->table(
                ['Field', 'Value'],
                [
                    ['Upload', $result::formatBytes($result->upload_bytes)],
                    ['Download', $result::formatBytes($result->download_bytes)],
                    ['Total Used', $result::formatBytes($result->total_bytes)],
                    ['Data Limit', $result::formatBytes($result->data_limit_bytes)],
                    ['Remaining', $result::formatBytes($result->getRemainingBytes())],
                    ['Usage', $result->getUsagePercentage() . '%'],
                    ['Cycle Start', $result->cycle_start_date->format('Y-m-d')],
                    ['Cycle End', $result->cycle_end_date->format('Y-m-d')],
                    ['Status', strtoupper($result->status)],
                    ['Exhausted', $result->isExhausted() ? 'YES ??' : 'No'],
                ]
            );

            if ($result->isExhausted()) {
                $this->newLine();
                $this->error('??  DATA LIMIT EXHAUSTED - Customer has been moved to restricted plan');
            } elseif ($result->getUsagePercentage() >= 90) {
                $this->newLine();
                $this->warn('??  HIGH USAGE - Customer is at ' . $result->getUsagePercentage() . '% of data limit');
            }

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error("Error syncing customer {$customer->username}: " . $e->getMessage());
        }
    }
}