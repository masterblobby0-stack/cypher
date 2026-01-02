<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Services\SpeedManagementService;
use Illuminate\Support\Facades\Log;

class ManageCustomerSpeeds extends Command
{
    protected $signature = 'customers:manage-speeds {--user= : Process only customers for specific ISP user ID}';

    protected $description = 'Manage customer speeds based on FUP and off-peak rules';

    protected SpeedManagementService $speedService;

    public function __construct(SpeedManagementService $speedService)
    {
        parent::__construct();
        $this->speedService = $speedService;
    }

    public function handle()
    {
        $this->info('Starting speed management check at ' . now()->format('Y-m-d H:i:s'));

        $query = Customer::where('status', 'on')
            ->where('is_active', 1)
            ->where(function ($q) {
                $q->whereNull('is_suspended')
                    ->orWhere('is_suspended', 0);
            });

        // Filter by specific ISP if provided
        if ($userId = $this->option('user')) {
            $query->where('created_by', $userId);
            $this->info("Processing customers for ISP ID: {$userId}");
        }

        $customers = $query->get();
        $this->info("Found {$customers->count()} active customers to check.");

        $updated = 0;
        $errors = 0;
        $unchanged = 0;

        $bar = $this->output->createProgressBar($customers->count());
        $bar->start();

        foreach ($customers as $customer) {
            try {
                $result = $this->speedService->checkAndUpdateSpeed($customer);

                if ($result) {
                    $updated++;
                    $this->line("\n  Updated {$customer->username}: -> {$result['mode']} ({$result['rate_limit']})");
                } else {
                    $unchanged++;
                }
            } catch (\Exception $e) {
                $errors++;
                Log::error("Speed management error for {$customer->username}: " . $e->getMessage());
                $this->error("\n  Error for {$customer->username}: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Speed management complete:");
        $this->info("  - Updated: {$updated}");
        $this->info("  - Unchanged: {$unchanged}");
        $this->info("  - Errors: {$errors}");

        return Command::SUCCESS;
    }
}