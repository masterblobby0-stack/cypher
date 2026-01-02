<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Services\SpeedManagementService;
use Illuminate\Support\Facades\Log;

class ProcessOffPeakSpeeds extends Command 
{
    protected $signature = 'speeds:process-offpeak';
    protected $description = 'Check and apply off-peak speed boosts for all active customers';

    public function handle(SpeedManagementService $speedService)
    {
        $customers = Customer::where('status', 'on')
            ->whereNotNull('expiry')
            ->where('expiry', '>', now())
            ->get();

        $updated = 0;

        foreach ($customers as $customer) {
            $result = $speedService->checkAndUpdateSpeed($customer);
            if ($result) {
                $updated++;
                Log::info("Speed updated for {$customer->username}: {$result['mode']}");
            }
        }

        $this->info("Processed {$customers->count()} customers, updated {$updated} speeds.");
    }
}