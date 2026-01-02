<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Models\Package;
use App\Services\FupService;
use Illuminate\Support\Facades\Log;

class ProcessFup extends Command
{
    protected $signature = 'fup:process {--user= : Process only customers for specific ISP}';
    protected $description = 'Process FUP (Fair Usage Policy) for all customers';

    protected FupService $fupService;

    public function __construct(FupService $fupService)
    {
        parent::__construct();
        $this->fupService = $fupService;
    }

    public function handle()
    {
        $this->info('Starting FUP processing at ' . now()->format('Y-m-d H:i:s'));

        // Get packages with FUP enabled
        $fupPackageIds = Package::where('fup_limit_status', 1)
            ->where('fup_limit', '>', 0)
            ->pluck('id')
            ->toArray();

        if (empty($fupPackageIds)) {
            $this->info('No packages with FUP enabled found.');
            return Command::SUCCESS;
        }

        $this->info('Found ' . count($fupPackageIds) . ' packages with FUP enabled.');

        // Get active customers on FUP packages
        $query = Customer::where('status', 'on')
            ->where('is_active', 1)
            ->where(function ($q) {
                $q->whereNull('is_suspended')->orWhere('is_suspended', 0);
            })
            ->whereIn('package_id', $fupPackageIds);

        if ($userId = $this->option('user')) {
            $query->where('created_by', $userId);
        }

        $customers = $query->get();
        $this->info("Processing {$customers->count()} customers...");

        $stats = [
            'throttled' => 0,
            'restored' => 0,
            'already_throttled' => 0,
            'none' => 0,  // Changed from 'no_action' to 'none' to match FupService
            'errors' => 0,
        ];

        $bar = $this->output->createProgressBar($customers->count());
        $bar->start();

        foreach ($customers as $customer) {
            try {
                $result = $this->fupService->processCustomerFup($customer);
                
                // Handle the action result
                $action = $result['action'] ?? 'none';
                
                if (isset($stats[$action])) {
                    $stats[$action]++;
                } else {
                    $stats['none']++;
                }

                if ($action === 'throttled') {
                    $this->newLine();
                    $this->line("  <fg=yellow>Throttled:</> {$customer->username} ({$result['status']['usage_percentage']}% used)");
                }
            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error("FUP processing error for {$customer->username}: " . $e->getMessage());
                $this->newLine();
                $this->error("  Error: {$customer->username} - " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("FUP Processing Complete:");
        $this->table(
            ['Action', 'Count'],
            [
                ['Throttled', $stats['throttled']],
                ['Restored', $stats['restored']],
                ['Already Throttled', $stats['already_throttled']],
                ['No Action', $stats['none']],
                ['Errors', $stats['errors']],
            ]
        );

        return Command::SUCCESS;
    }
}