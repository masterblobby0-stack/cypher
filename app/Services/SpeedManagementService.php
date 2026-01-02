<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\OffPeakSettings;
use App\Models\OffPeakPackageRule;
use App\Helpers\CustomHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class SpeedManagementService
{
    /**
     * Calculate the appropriate speed for a customer based on FUP and off-peak rules
     */
    public function calculateCustomerSpeed(Customer $customer): array
    {
        $package = $customer->package_id
            ? Package::with('bandwidth')->find($customer->package_id)
            : Package::with('bandwidth')->where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)->first();

        if (!$package || !$package->bandwidth) {
            return [
                'mode' => 'normal',
                'rate_limit' => null,
                'message' => 'Package or bandwidth not found'
            ];
        }

        $bandwidth = $package->bandwidth;
        $createdBy = $customer->created_by;

        // Base speeds
        $baseDown = $bandwidth->rate_down;
        $baseDownUnit = $bandwidth->rate_down_unit;
        $baseUp = $bandwidth->rate_up;
        $baseUpUnit = $bandwidth->rate_up_unit;

        // Check for customer override
        if ($customer->is_override) {
            $baseDown = $customer->override_download;
            $baseDownUnit = $customer->override_download_unit;
            $baseUp = $customer->override_upload;
            $baseUpUnit = $customer->override_upload_unit;
        }

        // Priority 1: Check FUP (Fair Usage Policy)
        if ($this->isFupTriggered($customer, $package)) {
            return $this->getFupSpeed($customer, $package);
        }

        // Priority 2: Check Off-Peak Hours
        $offPeakSettings = OffPeakSettings::getSettings($createdBy);
        if ($offPeakSettings && $offPeakSettings->isOffPeakNow()) {
            return $this->getOffPeakSpeed($customer, $package, $bandwidth, $offPeakSettings);
        }

        // Default: Normal speed
        return [
            'mode' => 'normal',
            'down_speed' => $baseDown,
            'down_unit' => $baseDownUnit,
            'up_speed' => $baseUp,
            'up_unit' => $baseUpUnit,
            'rate_limit' => "{$baseUp}{$baseUpUnit}/{$baseDown}{$baseDownUnit}",
            'message' => 'Normal speed'
        ];
    }

    /**
     * Check if FUP has been triggered for a customer
     */
    public function isFupTriggered(Customer $customer, Package $package): bool
    {
        // Check if FUP is enabled for this package
        if (!$package->fup_limit_status || !$package->fup_limit) {
            return false;
        }

        // If already triggered this cycle, return true
        if ($customer->fup_triggered) {
            return true;
        }

        // Get current billing cycle usage
        $usage = $this->getCurrentCycleUsage($customer);
        $fupLimitBytes = $this->convertToBytes($package->fup_limit, $package->fup_unit);

        return $usage >= $fupLimitBytes;
    }

    /**
     * Get FUP throttled speed
     */
    public function getFupSpeed(Customer $customer, Package $package): array
    {
        // Update customer FUP status if not already triggered
        if (!$customer->fup_triggered) {
            $customer->fup_triggered = true;
            $customer->fup_triggered_at = now();
            $customer->current_speed_mode = 'fup';
            $customer->save();

            // Send FUP notification
            $this->sendFupNotification($customer, $package);

            Log::info("FUP triggered for customer", [
                'customer' => $customer->username,
                'package' => $package->name_plan,
                'fup_limit' => "{$package->fup_limit}{$package->fup_unit}"
            ]);
        }

        return [
            'mode' => 'fup',
            'down_speed' => $package->fup_down_speed,
            'down_unit' => $package->fup_down_unit,
            'up_speed' => $package->fup_up_speed,
            'up_unit' => $package->fup_up_unit,
            'rate_limit' => "{$package->fup_up_speed}{$package->fup_up_unit}/{$package->fup_down_speed}{$package->fup_down_unit}",
            'message' => 'FUP limit reached - speed throttled'
        ];
    }

    /**
     * Get off-peak boosted speed
     */
    public function getOffPeakSpeed(Customer $customer, Package $package, Bandwidth $bandwidth, OffPeakSettings $settings): array
    {
        // Check for package-specific rule first
        $packageRule = null;
        if (!$settings->apply_to_all_packages) {
            $packageRule = OffPeakPackageRule::where('package_id', $package->id)
                ->where('created_by', $customer->created_by)
                ->where('is_enabled', true)
                ->first();

            // If no rule exists for this package, return normal speed
            if (!$packageRule) {
                $baseDown = $customer->is_override ? $customer->override_download : $bandwidth->rate_down;
                $baseDownUnit = $customer->is_override ? $customer->override_download_unit : $bandwidth->rate_down_unit;
                $baseUp = $customer->is_override ? $customer->override_upload : $bandwidth->rate_up;
                $baseUpUnit = $customer->is_override ? $customer->override_upload_unit : $bandwidth->rate_up_unit;

                return [
                    'mode' => 'normal',
                    'down_speed' => $baseDown,
                    'down_unit' => $baseDownUnit,
                    'up_speed' => $baseUp,
                    'up_unit' => $baseUpUnit,
                    'rate_limit' => "{$baseUp}{$baseUpUnit}/{$baseDown}{$baseDownUnit}",
                    'message' => 'Normal speed (no off-peak rule for this package)'
                ];
            }
        }

        // Base speeds
        $baseDown = $customer->is_override ? $customer->override_download : $bandwidth->rate_down;
        $baseDownUnit = $customer->is_override ? $customer->override_download_unit : $bandwidth->rate_down_unit;
        $baseUp = $customer->is_override ? $customer->override_upload : $bandwidth->rate_up;
        $baseUpUnit = $customer->is_override ? $customer->override_upload_unit : $bandwidth->rate_up_unit;

        // Determine boost type and multiplier
        $boostType = $packageRule ? $packageRule->boost_type : $settings->boost_type;
        $multiplier = $packageRule ? $packageRule->custom_multiplier : $settings->custom_multiplier;

        switch ($boostType) {
            case 'unlimited':
                return [
                    'mode' => 'off_peak',
                    'down_speed' => 1000,
                    'down_unit' => 'M',
                    'up_speed' => 1000,
                    'up_unit' => 'M',
                    'rate_limit' => '1000M/1000M',
                    'message' => 'Off-peak unlimited speed'
                ];

            case 'double':
                $newDown = $baseDown * 2;
                $newUp = $baseUp * 2;
                return [
                    'mode' => 'off_peak',
                    'down_speed' => $newDown,
                    'down_unit' => $baseDownUnit,
                    'up_speed' => $newUp,
                    'up_unit' => $baseUpUnit,
                    'rate_limit' => "{$newUp}{$baseUpUnit}/{$newDown}{$baseDownUnit}",
                    'message' => 'Off-peak double speed (2x)'
                ];

            case 'custom':
                $mult = $multiplier ?: 2;
                $newDown = $baseDown * $mult;
                $newUp = $baseUp * $mult;
                return [
                    'mode' => 'off_peak',
                    'down_speed' => $newDown,
                    'down_unit' => $baseDownUnit,
                    'up_speed' => $newUp,
                    'up_unit' => $baseUpUnit,
                    'rate_limit' => "{$newUp}{$baseUpUnit}/{$newDown}{$baseDownUnit}",
                    'message' => "Off-peak {$mult}x speed"
                ];

            case 'specific':
                if ($packageRule && $packageRule->off_peak_down_speed) {
                    return [
                        'mode' => 'off_peak',
                        'down_speed' => $packageRule->off_peak_down_speed,
                        'down_unit' => $packageRule->off_peak_down_unit,
                        'up_speed' => $packageRule->off_peak_up_speed,
                        'up_unit' => $packageRule->off_peak_up_unit,
                        'rate_limit' => "{$packageRule->off_peak_up_speed}{$packageRule->off_peak_up_unit}/{$packageRule->off_peak_down_speed}{$packageRule->off_peak_down_unit}",
                        'message' => 'Off-peak specific speed'
                    ];
                }
                // Fall through to default

            default:
                return [
                    'mode' => 'normal',
                    'down_speed' => $baseDown,
                    'down_unit' => $baseDownUnit,
                    'up_speed' => $baseUp,
                    'up_unit' => $baseUpUnit,
                    'rate_limit' => "{$baseUp}{$baseUpUnit}/{$baseDown}{$baseDownUnit}",
                    'message' => 'Normal speed (off-peak fallback)'
                ];
        }
    }

    /**
     * Get customer's data usage for current billing cycle
     */
    public function getCurrentCycleUsage(Customer $customer): int
    {
        // Try to get from monthly_usages table first
        $currentMonth = now()->month;
        $currentYear = now()->year;

        $usage = DB::table('monthly_usages')
            ->where('customer_id', $customer->id)
            ->where('month', $currentMonth)
            ->where('year', $currentYear)
            ->first();

        if ($usage) {
            return (int)(($usage->upload + $usage->download) * 1024 * 1024); // Convert MB to bytes
        }

        // Fallback: Calculate from radacct based on expiry cycle
        $cycleStart = $customer->expiry
            ? Carbon::parse($customer->expiry)->subMonth()
            : now()->startOfMonth();

        $totalUsage = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('acctstarttime', '>=', $cycleStart)
            ->selectRaw('COALESCE(SUM(acctinputoctets), 0) + COALESCE(SUM(acctoutputoctets), 0) as total')
            ->value('total');

        return (int)$totalUsage;
    }

    /**
     * Convert data limit to bytes
     */
    public function convertToBytes($value, $unit): int
    {
        $multipliers = [
            'MB' => 1048576,
            'GB' => 1073741824,
            'TB' => 1099511627776
        ];

        return (int)($value * ($multipliers[$unit] ?? 1));
    }

    /**
     * Send FUP notification to customer
     */
    protected function sendFupNotification(Customer $customer, Package $package): void
    {
        $phone = $customer->contact;
        $txt = "Dear {$customer->fullname}, you have reached your FUP limit of {$package->fup_limit}{$package->fup_unit}. "
            . "Your speed has been reduced to {$package->fup_down_speed}{$package->fup_down_unit}. "
            . "Speed will be restored on your next billing cycle.";

        try {
            CustomHelper::sendAutoSMS($phone, $txt, $customer->created_by);
        } catch (\Exception $e) {
            Log::error("Failed to send FUP notification", [
                'customer' => $customer->username,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Apply speed change to customer via RADIUS CoA
     */
    public function applySpeedChange(Customer $customer, array $speedConfig): bool
    {
        $createdBy = $customer->created_by;
        $rateLimit = $speedConfig['rate_limit'];

        if (!$rateLimit) {
            Log::warning("No rate limit provided for speed change", ['customer' => $customer->username]);
            return false;
        }

        // Update radreply with new rate limit
        $updated = DB::table('radreply')
            ->where('username', $customer->username)
            ->where('attribute', 'Mikrotik-Rate-Limit')
            ->where('created_by', $createdBy)
            ->update(['value' => $rateLimit]);

        // If no existing entry, insert one
        if ($updated === 0) {
            DB::table('radreply')->updateOrInsert(
                [
                    'username' => $customer->username,
                    'attribute' => 'Mikrotik-Rate-Limit',
                    'created_by' => $createdBy
                ],
                [
                    'op' => ':=',
                    'value' => $rateLimit
                ]
            );
        }

        // Update customer's current speed mode
        $customer->current_speed_mode = $speedConfig['mode'];
        $customer->save();

        // Send CoA to apply change immediately if online
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $createdBy)
            ->whereNull('acctstoptime')
            ->orderByDesc('acctstarttime')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')
                ->where('nasname', $activeSession->nasipaddress)
                ->first();

            if ($nasObj) {
                $attributes = [
                    'acctSessionID' => $activeSession->acctsessionid,
                    'framedIPAddress' => $activeSession->framedipaddress ?? '',
                ];

                try {
                    CustomHelper::sendCoA($nasObj, $customer, $attributes, $rateLimit);
                    Log::info("Speed change applied via CoA", [
                        'customer' => $customer->username,
                        'mode' => $speedConfig['mode'],
                        'rate_limit' => $rateLimit
                    ]);
                    return true;
                } catch (\Exception $e) {
                    Log::error("CoA failed for speed change", [
                        'customer' => $customer->username,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        Log::info("Speed change applied (customer offline)", [
            'customer' => $customer->username,
            'mode' => $speedConfig['mode'],
            'rate_limit' => $rateLimit
        ]);

        return true;
    }

    /**
     * Reset FUP status for customer (called on renewal)
     */
    public function resetFupStatus(Customer $customer): void
    {
        if ($customer->fup_triggered) {
            $customer->fup_triggered = false;
            $customer->fup_triggered_at = null;
            $customer->current_speed_mode = 'normal';
            $customer->save();

            Log::info("FUP status reset for customer", ['customer' => $customer->username]);
        }
    }

    /**
     * Check and update speed for a single customer
     */
    public function checkAndUpdateSpeed(Customer $customer): ?array
    {
        $speedConfig = $this->calculateCustomerSpeed($customer);

        // Check if speed mode has changed
        if ($customer->current_speed_mode !== $speedConfig['mode']) {
            $this->applySpeedChange($customer, $speedConfig);
            return $speedConfig;
        }

        return null;
    }
}