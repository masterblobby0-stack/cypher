<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Helpers\CustomHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class FupService
{
    /**
     * Check if customer has exceeded FUP limit
     */
    public function checkFupStatus(Customer $customer): array
    {
        $package = $this->getCustomerPackage($customer);
        
        if (!$package || !$package->fup_limit_status) {
            return [
                'exceeded' => false,
                'enabled' => false,
                'message' => 'FUP not enabled for this package',
                'current_usage' => 0,
                'current_usage_formatted' => '0 B',
                'fup_limit' => 0,
                'fup_limit_formatted' => 'N/A',
                'usage_percentage' => 0,
                'remaining' => 0,
                'remaining_formatted' => 'N/A',
            ];
        }

        $currentUsage = $this->getCurrentCycleUsage($customer);
        $fupLimitBytes = $this->convertToBytes($package->fup_limit, $package->fup_unit);
        $usagePercentage = $fupLimitBytes > 0 ? ($currentUsage / $fupLimitBytes) * 100 : 0;

        return [
            'exceeded' => $currentUsage >= $fupLimitBytes,
            'enabled' => true,
            'current_usage' => $currentUsage,
            'current_usage_formatted' => $this->formatBytes($currentUsage),
            'fup_limit' => $fupLimitBytes,
            'fup_limit_formatted' => "{$package->fup_limit} {$package->fup_unit}",
            'usage_percentage' => round($usagePercentage, 2),
            'remaining' => max(0, $fupLimitBytes - $currentUsage),
            'remaining_formatted' => $this->formatBytes(max(0, $fupLimitBytes - $currentUsage)),
        ];
    }

    /**
     * Apply FUP throttling to customer
     */
    public function applyFupThrottle(Customer $customer): bool
    {
        $package = $this->getCustomerPackage($customer);
        
        if (!$package || !$package->fup_limit_status) {
            Log::warning("Cannot apply FUP throttle - FUP not enabled", ['customer' => $customer->username]);
            return false;
        }

        // Check if FUP speeds are configured
        if (!$package->fup_down_speed || !$package->fup_up_speed) {
            Log::warning("Cannot apply FUP throttle - FUP speeds not configured", [
                'customer' => $customer->username,
                'package' => $package->name_plan
            ]);
            return false;
        }

        $fupRateLimit = "{$package->fup_up_speed}{$package->fup_up_unit}/{$package->fup_down_speed}{$package->fup_down_unit}";
        
        Log::info("Applying FUP throttle to customer", [
            'customer' => $customer->username,
            'fup_rate_limit' => $fupRateLimit
        ]);

        // Update customer status
        $customer->fup_triggered = true;
        $customer->fup_triggered_at = now();
        $customer->current_speed_mode = 'fup';
        $customer->save();

        // Update RADIUS
        $this->updateRadiusRateLimit($customer, $fupRateLimit);

        // Send CoA if online
        $this->sendCoAIfOnline($customer, $fupRateLimit);

        // Send notification
        $this->sendFupNotification($customer, $package);

        return true;
    }

    /**
     * Remove FUP throttling (restore normal speed)
     */
    public function removeFupThrottle(Customer $customer): bool
    {
        $package = $this->getCustomerPackage($customer);
        $bandwidth = $package ? Bandwidth::where('package_id', $package->id)->first() : null;
        
        if (!$bandwidth) {
            Log::warning("Cannot remove FUP throttle - bandwidth not found", ['customer' => $customer->username]);
            return false;
        }

        // Get normal rate limit
        if ($customer->is_override) {
            $normalRateLimit = "{$customer->override_upload}{$customer->override_upload_unit}/{$customer->override_download}{$customer->override_download_unit}";
        } else {
            $normalRateLimit = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
        }

        Log::info("Removing FUP throttle from customer", [
            'customer' => $customer->username,
            'normal_rate_limit' => $normalRateLimit
        ]);

        // Update customer status
        $customer->fup_triggered = false;
        $customer->fup_triggered_at = null;
        $customer->current_speed_mode = 'normal';
        $customer->save();

        // Update RADIUS
        $this->updateRadiusRateLimit($customer, $normalRateLimit);

        // Send CoA if online
        $this->sendCoAIfOnline($customer, $normalRateLimit);

        return true;
    }

    /**
     * Reset FUP for customer (called on renewal)
     */
    public function resetFup(Customer $customer): void
    {
        if ($customer->fup_triggered) {
            Log::info("Resetting FUP for customer", ['customer' => $customer->username]);
            $this->removeFupThrottle($customer);
        } else {
            // Just reset the status fields without sending CoA
            $customer->fup_triggered = false;
            $customer->fup_triggered_at = null;
            $customer->current_speed_mode = 'normal';
            $customer->save();
        }

        // Clear any cached warnings
        Cache::forget("fup_warning_{$customer->id}_80");
        Cache::forget("fup_warning_{$customer->id}_90");
        Cache::forget("fup_warning_{$customer->id}_95");
    }

    /**
     * Check and apply FUP for a single customer
     */
    public function processCustomerFup(Customer $customer): array
    {
        $status = $this->checkFupStatus($customer);

        // If FUP is not enabled for this package
        if (!$status['enabled']) {
            return ['action' => 'none', 'status' => $status];
        }

        if (!$status['exceeded']) {
            // Check for warning thresholds
            $this->checkAndSendWarnings($customer, $status);
            
            // If was throttled but now under limit (shouldn't happen normally, but handle it)
            if ($customer->fup_triggered) {
                $this->removeFupThrottle($customer);
                return ['action' => 'restored', 'status' => $status];
            }
            
            return ['action' => 'none', 'status' => $status];
        }

        // FUP exceeded
        if (!$customer->fup_triggered) {
            $success = $this->applyFupThrottle($customer);
            if ($success) {
                return ['action' => 'throttled', 'status' => $status];
            } else {
                return ['action' => 'none', 'status' => $status];
            }
        }

        return ['action' => 'already_throttled', 'status' => $status];
    }

    /**
     * Get customer's current billing cycle usage
     */
    public function getCurrentCycleUsage(Customer $customer): int
    {
        // Try monthly_usages table first
        $currentMonth = now()->month;
        $currentYear = now()->year;

        $usage = DB::table('monthly_usages')
            ->where('customer_id', $customer->id)
            ->where('month', $currentMonth)
            ->where('year', $currentYear)
            ->first();

        if ($usage) {
            // Assuming upload and download are stored in MB
            return (int)(($usage->upload + $usage->download) * 1024 * 1024);
        }

        // Fallback to radacct
        $cycleStart = $customer->expiry 
            ? Carbon::parse($customer->expiry)->subMonth() 
            : now()->startOfMonth();

        $totalUsage = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('acctstarttime', '>=', $cycleStart)
            ->selectRaw('COALESCE(SUM(acctinputoctets), 0) + COALESCE(SUM(acctoutputoctets), 0) as total')
            ->value('total');

        return (int)($totalUsage ?? 0);
    }

    /**
     * Get customer's package
     */
    protected function getCustomerPackage(Customer $customer): ?Package
    {
        if ($customer->package_id) {
            return Package::find($customer->package_id);
        }
        
        return Package::where('name_plan', $customer->package)
            ->where('created_by', $customer->created_by)
            ->first();
    }

    /**
     * Update RADIUS rate limit
     */
    protected function updateRadiusRateLimit(Customer $customer, string $rateLimit): void
    {
        $createdBy = $customer->created_by;

        // Delete existing rate limit entry
        DB::table('radreply')
            ->where('username', $customer->username)
            ->where('attribute', 'Mikrotik-Rate-Limit')
            ->where('created_by', $createdBy)
            ->delete();

        // Insert new rate limit
        DB::table('radreply')->insert([
            'username' => $customer->username,
            'attribute' => 'Mikrotik-Rate-Limit',
            'op' => ':=',
            'value' => $rateLimit,
            'created_by' => $createdBy,
        ]);

        Log::debug("Updated RADIUS rate limit", [
            'username' => $customer->username,
            'rate_limit' => $rateLimit
        ]);
    }

    /**
     * Send CoA if customer is online
     */
    protected function sendCoAIfOnline(Customer $customer, string $rateLimit): void
    {
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderByDesc('acctstarttime')
            ->first();

        if (!$activeSession) {
            Log::debug("Customer not online, skipping CoA", ['username' => $customer->username]);
            return;
        }

        $nasObj = DB::table('nas')
            ->where('nasname', $activeSession->nasipaddress)
            ->first();

        if (!$nasObj) {
            Log::warning("NAS not found for CoA", [
                'username' => $customer->username,
                'nas_ip' => $activeSession->nasipaddress
            ]);
            return;
        }

        $attributes = [
            'acctSessionID' => $activeSession->acctsessionid,
            'framedIPAddress' => $activeSession->framedipaddress ?? '',
        ];

        try {
            CustomHelper::sendCoA($nasObj, $customer, $attributes, $rateLimit);
            Log::info("FUP CoA sent successfully", ['customer' => $customer->username]);
        } catch (\Exception $e) {
            Log::error("FUP CoA failed", [
                'customer' => $customer->username,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send FUP notification to customer
     */
    protected function sendFupNotification(Customer $customer, Package $package): void
    {
        $txt = "Dear {$customer->fullname}, you have reached your Fair Usage Policy (FUP) limit of {$package->fup_limit}{$package->fup_unit}. "
             . "Your speed has been reduced to {$package->fup_down_speed}{$package->fup_down_unit}/{$package->fup_up_speed}{$package->fup_up_unit}. "
             . "Normal speed will be restored when you renew your subscription.";

        try {
            CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
            Log::info("FUP notification sent", ['customer' => $customer->username]);
        } catch (\Exception $e) {
            Log::error("Failed to send FUP notification", [
                'customer' => $customer->username,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Check and send usage warnings
     */
    protected function checkAndSendWarnings(Customer $customer, array $status): void
    {
        $percentage = $status['usage_percentage'] ?? 0;
        $thresholds = [80, 90, 95];

        foreach ($thresholds as $threshold) {
            $cacheKey = "fup_warning_{$customer->id}_{$threshold}";
            
            if ($percentage >= $threshold && !Cache::has($cacheKey)) {
                $remaining = $status['remaining_formatted'] ?? 'N/A';
                $txt = "Dear {$customer->fullname}, you have used {$percentage}% of your data allocation. "
                     . "Remaining: {$remaining}. After reaching 100%, your speed will be reduced.";
                
                try {
                    CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
                    // Cache for 30 days to prevent repeated warnings
                    Cache::put($cacheKey, true, now()->addDays(30));
                    Log::info("FUP warning sent", [
                        'customer' => $customer->username,
                        'threshold' => $threshold
                    ]);
                } catch (\Exception $e) {
                    Log::error("Failed to send FUP warning", [
                        'customer' => $customer->username,
                        'threshold' => $threshold,
                        'error' => $e->getMessage()
                    ]);
                }
                
                // Only send one warning at a time
                break;
            }
        }
    }

    /**
     * Convert data to bytes
     */
    protected function convertToBytes($value, $unit): int
    {
        if (!$value || !$unit) {
            return 0;
        }

        $multipliers = [
            'B' => 1,
            'KB' => 1024,
            'MB' => 1048576,
            'GB' => 1073741824,
            'TB' => 1099511627776
        ];
        
        return (int)($value * ($multipliers[strtoupper($unit)] ?? 1));
    }

    /**
     * Format bytes to human readable
     */
    protected function formatBytes($bytes, $precision = 2): string
    {
        if ($bytes == 0) {
            return '0 B';
        }
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(log($bytes) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
    }
}