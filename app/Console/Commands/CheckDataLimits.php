<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Package;
use App\Models\CustomerDataUsage;
use App\Models\SmsAlert;
use App\Helpers\CustomHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class CheckDataLimits extends Command
{
    protected $signature = 'customer:checkdata';
    protected $description = 'Check and update customer data usage limits';

    public function handle()
    {
        Log::info('Processing customer data limits...');

        $customers = Customer::where('status', 'on')
            ->where('is_active', 1)
            ->where(function ($query) {
                $query->where('data_exhausted', false)
                      ->orWhereNull('data_exhausted');
            })
            ->whereHas('packageRelation', function ($q) {
                $q->where('typebp', 'Limited')
                  ->whereNotNull('data_limit')
                  ->where('data_limit', '>', 0);
            })
            ->get();

        Log::info("Found {$customers->count()} customers with limited data packages");

        foreach ($customers as $customer) {
            $this->processCustomer($customer);
        }

        Log::info('Finished processing customer data limits');

        return 0;
    }

    private function processCustomer(Customer $customer): void
    {
        $package = Package::where(function ($q) use ($customer) {
                if ($customer->package_id) {
                    $q->where('id', $customer->package_id);
                } else {
                    $q->where('name_plan', $customer->package);
                }
            })
            ->where('created_by', $customer->created_by)
            ->first();

        if (!$package || $package->typebp !== 'Limited' || !$package->data_limit) {
            return;
        }

        $limitBytes = $this->convertToBytes($package->data_limit, $package->data_unit);
        $cycleStart = $this->getCycleStartDate($customer, $package);
        $cycleEnd = $customer->expiry ? Carbon::parse($customer->expiry) : Carbon::now()->addMonth();

        // Get total usage from ALL sessions in radacct for this billing cycle
        $usage = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('acctstarttime', '>=', $cycleStart)
            ->selectRaw('
                COALESCE(SUM(acctinputoctets), 0) as total_upload,
                COALESCE(SUM(acctoutputoctets), 0) as total_download
            ')
            ->first();

        $uploadBytes = (int) ($usage->total_upload ?? 0);
        $downloadBytes = (int) ($usage->total_download ?? 0);
        $totalBytes = $uploadBytes + $downloadBytes;

        // Update usage tracking record
        CustomerDataUsage::updateOrCreate(
            [
                'customer_id' => $customer->id,
                'cycle_start' => $cycleStart,
            ],
            [
                'package_id' => $package->id,
                'upload_bytes' => $uploadBytes,
                'download_bytes' => $downloadBytes,
                'total_bytes' => $totalBytes,
                'limit_bytes' => $limitBytes,
                'cycle_end' => $cycleEnd,
                'last_updated' => Carbon::now(),
                'created_by' => $customer->created_by,
            ]
        );

        // Check if data limit exceeded
        if ($totalBytes >= $limitBytes) {
            Log::info("Data limit exceeded for {$customer->username} - Used: {$this->formatBytes($totalBytes)}, Limit: {$this->formatBytes($limitBytes)}");
            
            // Use the new comprehensive method
            CustomHelper::handleDataExpiry($customer);
            
            // Send SMS
            $this->sendExhaustedSms($customer, $totalBytes, $limitBytes);
            
            return;
        }

        // Check for warnings
        $this->checkWarnings($customer, $totalBytes, $limitBytes);
    }

    private function checkWarnings(Customer $customer, int $usedBytes, int $limitBytes): void
    {
        if ($limitBytes <= 0) return;

        $percentage = ($usedBytes / $limitBytes) * 100;
        $thresholds = [95, 90, 80];

        foreach ($thresholds as $threshold) {
            if ($percentage >= $threshold) {
                $cacheKey = "data_warning_{$customer->id}_{$threshold}";

                if (!Cache::has($cacheKey)) {
                    $this->sendWarningSms($customer, $usedBytes, $limitBytes, $threshold);
                    Cache::put($cacheKey, true, 86400);
                    Log::info("Sent {$threshold}% data warning to {$customer->username}");
                }
                break;
            }
        }
    }

    private function sendExhaustedSms(Customer $customer, int $usedBytes, int $limitBytes): void
    {
        $smsTemplate = SmsAlert::where('type', 'Data-Exhausted')
            ->where('created_by', $customer->created_by)
            ->first();

        $templateText = $smsTemplate->template
            ?? 'Dear {fullname}, your data bundle of {data_limit} has been exhausted. You used {data_used}. Please renew to continue. Account: {account}';

        $txt = str_replace(
            ['{fullname}', '{username}', '{account}', '{data_limit}', '{data_used}'],
            [
                $customer->fullname,
                $customer->username,
                $customer->account,
                $this->formatBytes($limitBytes),
                $this->formatBytes($usedBytes),
            ],
            $templateText
        );

        try {
            CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
        } catch (\Exception $e) {
            Log::error("Failed to send exhausted SMS: " . $e->getMessage());
        }
    }

    private function sendWarningSms(Customer $customer, int $usedBytes, int $limitBytes, int $percentage): void
    {
        $smsTemplate = SmsAlert::where('type', 'Data-Warning')
            ->where('created_by', $customer->created_by)
            ->first();

        $remaining = max(0, $limitBytes - $usedBytes);

        $templateText = $smsTemplate->template
            ?? 'Dear {fullname}, you have used {percentage}% of your data bundle. Remaining: {remaining}. Account: {account}';

        $txt = str_replace(
            ['{fullname}', '{username}', '{account}', '{percentage}', '{data_limit}', '{data_used}', '{remaining}'],
            [
                $customer->fullname,
                $customer->username,
                $customer->account,
                $percentage,
                $this->formatBytes($limitBytes),
                $this->formatBytes($usedBytes),
                $this->formatBytes($remaining),
            ],
            $templateText
        );

        try {
            CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
        } catch (\Exception $e) {
            Log::error("Failed to send warning SMS: " . $e->getMessage());
        }
    }

    private function getCycleStartDate(Customer $customer, Package $package): Carbon
    {
        if (!$customer->expiry) {
            return Carbon::now()->subMonth();
        }

        $expiry = Carbon::parse($customer->expiry);

        return match ($package->validity_unit) {
            'Minutes' => $expiry->copy()->subMinutes($package->validity),
            'Hours' => $expiry->copy()->subHours($package->validity),
            'Days' => $expiry->copy()->subDays($package->validity),
            'Months' => $expiry->copy()->subMonths($package->validity),
            default => Carbon::now()->subMonth(),
        };
    }

    private function convertToBytes($value, $unit): int
    {
        return match ($unit) {
            'KB' => (int)($value * 1024),
            'MB' => (int)($value * 1048576),
            'GB' => (int)($value * 1073741824),
            'TB' => (int)($value * 1099511627776),
            default => (int)$value,
        };
    }

    private function formatBytes($bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(log($bytes) / log(1024));
        $pow = min($pow, count($units) - 1);
        return round($bytes / pow(1024, $pow), 2) . ' ' . $units[$pow];
    }
}