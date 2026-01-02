<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerDataUsage;
use App\Models\Package;
use App\Models\SmsAlert;
use App\Helpers\CustomHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class DataUsageService
{
    /**
     * Convert data limit to bytes
     */
    public static function convertToBytes($value, $unit)
    {
        $multipliers = [
            'B' => 1,
            'KB' => 1024,
            'MB' => 1048576,
            'GB' => 1073741824,
            'TB' => 1099511627776,
        ];

        return isset($multipliers[$unit]) ? ($value * $multipliers[$unit]) : 0;
    }

    /**
     * Quick check if customer has exceeded data limit
     * Uses caching to avoid repeated DB queries
     */
    public static function quickCheck(Customer $customer): array
    {
        // Return immediately if already marked exhausted
        if ($customer->data_exhausted) {
            return [
                'allowed' => false,
                'reason' => 'Data limit exhausted',
                'exhausted' => true,
            ];
        }

        // Check cache first (cache for 60 seconds)
        $cacheKey = "data_check_{$customer->id}";
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        // Get package
        $package = $customer->package_id
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();

        // No limit for unlimited packages
        if (!$package || $package->typebp !== 'Limited' || !$package->data_limit) {
            $result = [
                'allowed' => true,
                'reason' => 'Unlimited package',
                'has_limit' => false,
            ];
            Cache::put($cacheKey, $result, 300); // Cache for 5 minutes
            return $result;
        }

        // Calculate data limit in bytes
        $dataLimitBytes = self::convertToBytes($package->data_limit, $package->data_unit);

        // Get cycle start date
        $cycleStart = self::getCycleStartDate($customer, $package);

        // Get current usage from radacct - simple query without gigawords
        $usage = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('acctstarttime', '>=', $cycleStart)
            ->selectRaw('
                COALESCE(SUM(acctinputoctets), 0) as upload_bytes,
                COALESCE(SUM(acctoutputoctets), 0) as download_bytes
            ')
            ->first();

        $uploadBytes = (int) ($usage->upload_bytes ?? 0);
        $downloadBytes = (int) ($usage->download_bytes ?? 0);
        $totalBytes = $uploadBytes + $downloadBytes;
        
        $isExhausted = $totalBytes >= $dataLimitBytes;

        $result = [
            'allowed' => !$isExhausted,
            'reason' => $isExhausted ? 'Data limit exhausted' : 'OK',
            'exhausted' => $isExhausted,
            'has_limit' => true,
            'used_bytes' => $totalBytes,
            'upload_bytes' => $uploadBytes,
            'download_bytes' => $downloadBytes,
            'limit_bytes' => $dataLimitBytes,
            'remaining_bytes' => max(0, $dataLimitBytes - $totalBytes),
            'percentage' => $dataLimitBytes > 0 ? min(100, round(($totalBytes / $dataLimitBytes) * 100, 2)) : 0,
        ];

        // If exhausted, mark customer and handle it
        if ($isExhausted && !$customer->data_exhausted) {
            self::handleDataExhausted($customer, $totalBytes, $dataLimitBytes);
            $result['just_exhausted'] = true;
        }

        // Cache result (shorter time if close to limit)
        $cacheDuration = $result['percentage'] > 90 ? 30 : 60;
        Cache::put($cacheKey, $result, $cacheDuration);

        return $result;
    }

    /**
     * Sync usage from radacct - simplified version
     */
    public static function syncUsageFromRadacct(Customer $customer)
    {
        $package = $customer->package_id
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();

        if (!$package || $package->typebp !== 'Limited' || !$package->data_limit) {
            return null;
        }

        $dataLimitBytes = self::convertToBytes($package->data_limit, $package->data_unit);
        $cycleStart = self::getCycleStartDate($customer, $package);

        // Simple query without gigawords columns
        $usage = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('acctstarttime', '>=', $cycleStart)
            ->selectRaw('
                COALESCE(SUM(acctinputoctets), 0) as upload_bytes,
                COALESCE(SUM(acctoutputoctets), 0) as download_bytes
            ')
            ->first();

        $uploadBytes = (int) ($usage->upload_bytes ?? 0);
        $downloadBytes = (int) ($usage->download_bytes ?? 0);
        $totalBytes = $uploadBytes + $downloadBytes;

        // Get or create usage record
        $usageRecord = CustomerDataUsage::updateOrCreate(
            [
                'customer_id' => $customer->id,
                'status' => 'active',
            ],
            [
                'package_id' => $package->id,
                'upload_bytes' => $uploadBytes,
                'download_bytes' => $downloadBytes,
                'total_bytes' => $totalBytes,
                'data_limit_bytes' => $dataLimitBytes,
                'cycle_start_date' => $cycleStart,
                'cycle_end_date' => $customer->expiry ?? Carbon::now()->addMonth(),
                'created_by' => $customer->created_by,
            ]
        );

        Log::info("Synced data usage for {$customer->username}", [
            'upload' => self::formatBytes($uploadBytes),
            'download' => self::formatBytes($downloadBytes),
            'total' => self::formatBytes($totalBytes),
            'limit' => self::formatBytes($dataLimitBytes),
            'percentage' => $usageRecord->getUsagePercentage() . '%',
        ]);

        // Check if exhausted
        if ($usageRecord->isExhausted() && !$customer->data_exhausted) {
            self::handleDataExhausted($customer, $totalBytes, $dataLimitBytes);
            $usageRecord->update(['status' => 'exhausted']);
        }

        return $usageRecord;
    }

    /**
     * Get cycle start date based on customer expiry
     */
    private static function getCycleStartDate(Customer $customer, Package $package)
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

    /**
     * Handle data exhausted
     */
    public static function handleDataExhausted(Customer $customer, $usedBytes, $limitBytes)
    {
        Log::warning("Data limit exhausted for customer {$customer->username}", [
            'used' => self::formatBytes($usedBytes),
            'limit' => self::formatBytes($limitBytes),
        ]);

        // Mark customer
        $customer->data_exhausted = true;
        $customer->data_exhausted_at = Carbon::now();
        $customer->save();

        // Clear cache
        Cache::forget("data_check_{$customer->id}");

        // Move to expired/exhausted plan
        self::moveToExpiredPlan($customer);

        // Send notification
        self::sendDataExhaustedNotification($customer, $usedBytes, $limitBytes);
    }

    /**
     * Move customer to expired plan in RADIUS
     */
    public static function moveToExpiredPlan(Customer $customer)
    {
        $createdBy = $customer->created_by;

        // Kick active session
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $createdBy)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')
                ->where('nasname', $activeSession->nasipaddress)
                ->first();

            if ($nasObj) {
                CustomHelper::kickOutUsersByRadius($nasObj, $customer, [
                    'acctSessionID' => $activeSession->acctsessionid,
                    'framedIPAddress' => $activeSession->framedipaddress ?? '',
                ]);
            }
        }

        // Update radusergroup
        DB::table('radusergroup')
            ->where('username', $customer->username)
            ->where('created_by', $createdBy)
            ->delete();

        DB::table('radusergroup')->insert([
            'username' => $customer->username,
            'groupname' => 'Data_Exhausted_Plan',
            'priority' => 1,
            'created_by' => $createdBy,
        ]);

        Log::info("Customer {$customer->username} moved to Data_Exhausted_Plan (data exhausted)");
    }

    /**
     * Send data exhausted notification
     */
    public static function sendDataExhaustedNotification(Customer $customer, $usedBytes, $limitBytes)
    {
        $smsTemplate = SmsAlert::where('type', 'Data-Exhausted')
            ->where('created_by', $customer->created_by)
            ->first();

        $templateText = $smsTemplate->template
            ?? 'Dear {fullname}, your data bundle of {data_limit} has been exhausted. Please renew to continue browsing. Account: {account}';

        $txt = str_replace(
            ['{fullname}', '{username}', '{account}', '{data_limit}', '{data_used}'],
            [
                $customer->fullname,
                $customer->username,
                $customer->account,
                self::formatBytes($limitBytes),
                self::formatBytes($usedBytes),
            ],
            $templateText
        );

        CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
    }

    /**
     * Reset data usage when customer renews
     */
    public static function resetDataUsage(Customer $customer)
    {
        // Mark old records as reset
        CustomerDataUsage::where('customer_id', $customer->id)
            ->whereIn('status', ['active', 'exhausted'])
            ->update(['status' => 'reset']);

        $customer->data_exhausted = false;
        $customer->data_exhausted_at = null;
        $customer->save();

        // Clear cache
        Cache::forget("data_check_{$customer->id}");

        Log::info("Reset data usage for customer {$customer->username}");
    }

    /**
     * Check if customer can connect
     */
    public static function canCustomerConnect(Customer $customer): array
    {
        return self::quickCheck($customer);
    }

    /**
     * Get detailed usage info for display
     */
    public static function getUsageInfo(Customer $customer): array
    {
        $check = self::quickCheck($customer);

        if (!isset($check['has_limit']) || !$check['has_limit']) {
            return [
                'has_limit' => false,
                'type' => 'Unlimited',
            ];
        }

        return [
            'has_limit' => true,
            'type' => 'Limited',
            'used_bytes' => $check['used_bytes'] ?? 0,
            'upload_bytes' => $check['upload_bytes'] ?? 0,
            'download_bytes' => $check['download_bytes'] ?? 0,
            'limit_bytes' => $check['limit_bytes'] ?? 0,
            'remaining_bytes' => $check['remaining_bytes'] ?? 0,
            'percentage' => $check['percentage'] ?? 0,
            'is_exhausted' => $check['exhausted'] ?? false,
            'used_formatted' => self::formatBytes($check['used_bytes'] ?? 0),
            'upload_formatted' => self::formatBytes($check['upload_bytes'] ?? 0),
            'download_formatted' => self::formatBytes($check['download_bytes'] ?? 0),
            'limit_formatted' => self::formatBytes($check['limit_bytes'] ?? 0),
            'remaining_formatted' => self::formatBytes($check['remaining_bytes'] ?? 0),
        ];
    }

    /**
     * Format bytes to human readable
     */
    public static function formatBytes($bytes, $precision = 2)
    {
        if ($bytes == 0) return '0 B';

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}