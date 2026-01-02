<?php

namespace App\Helpers;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Transaction;
use App\Models\Customer;
use App\Models\Utility;
use App\Models\User;
use App\Models\Bandwidth;
use App\Models\Package;
use App\Models\NotificationSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Auth;
use App\Models\SmsAlert;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use App\Models\Device;
use RouterOS\Client;
use RouterOS\Query;
use App\Services\NetPointsService;
use Illuminate\Support\Facades\Schema;

class CustomHelper
{
    // ============================================
    // NOTIFICATION METHODS (NEW SYSTEM)
    // ============================================

    /**
     * Send notification to customer using the new notification settings system
     * This is the main entry point for all customer notifications
     * 
     * @param Customer $customer
     * @param string $notificationType Type from NotificationSetting::$notificationTypes
     * @param array $extraReplacements Additional placeholders to replace
     * @param string|null $customMessage Override the template message
     * @return array Result with success status and details
     */
    public static function sendCustomerNotification(
        Customer $customer,
        string $notificationType,
        array $extraReplacements = [],
        ?string $customMessage = null
    ): array {
        $createdBy = $customer->created_by;

        // Check if notification should be sent based on settings
        $settings = self::shouldSendNotification($createdBy, $notificationType, $customer);

        if (!$settings['send']) {
            Log::info("Notification [{$notificationType}] skipped for customer {$customer->username}", [
                'reason' => 'disabled_by_settings'
            ]);
            return [
                'success' => false,
                'message' => 'Notification disabled by settings',
                'channels_sent' => []
            ];
        }

        // Get template
        $template = SmsAlert::where('type', $notificationType)
            ->where('created_by', $createdBy)
            ->first();

        // Get message text
        $templateText = $customMessage ?? ($template->template ?? self::getDefaultTemplate($notificationType));

        if (empty($templateText)) {
            Log::warning("No template found for notification type: {$notificationType}");
            return [
                'success' => false,
                'message' => 'No template found',
                'channels_sent' => []
            ];
        }

        // Get company settings for placeholders
        $companySettings = Utility::settings($createdBy);

        // Build default replacements
        $defaultReplacements = [
            '{username}' => $customer->username ?? '',
            '{fullname}' => $customer->fullname ?? '',
            '{account}' => $customer->account ?? '',
            '{contact}' => $customer->contact ?? '',
            '{email}' => $customer->email ?? '',
            '{package}' => $customer->package ?? '',
            '{expiry}' => $customer->expiry ?? '',
            '{balance}' => number_format((float)($customer->balance ?? 0), 2),
            '{status}' => ($customer->status ?? '') === 'on' ? 'Active' : 'Expired',
            '{company}' => $companySettings['company_name'] ?? 'Our Company',
            '{support}' => $companySettings['company_telephone'] ?? '',
            '{date}' => now()->format('M d, Y'),
            '{time}' => now()->format('H:i'),
        ];

        // Merge custom replacements (they override defaults)
        $allReplacements = array_merge($defaultReplacements, $extraReplacements);

        // Replace placeholders
        $message = str_replace(
            array_keys($allReplacements),
            array_values($allReplacements),
            $templateText
        );

        $phone = $customer->contact;
        $channelsSent = [];
        $errors = [];

        // Send via enabled channels
        foreach ($settings['channels'] as $channel) {
            try {
                switch ($channel) {
                    case 'sms':
                        $result = self::sendSMS($phone, $message, $createdBy);
                        if ($result) $channelsSent[] = 'sms';
                        break;

                    case 'whatsapp':
                        $result = self::sendWhatsapp($phone, $message, $createdBy);
                        if ($result) $channelsSent[] = 'whatsapp';
                        break;

                    case 'email':
                        // Email implementation placeholder
                        // $result = self::sendEmail($customer->email, $notificationType, $message, $createdBy);
                        // if ($result) $channelsSent[] = 'email';
                        break;
                }
            } catch (\Exception $e) {
                $errors[] = "{$channel}: {$e->getMessage()}";
                Log::error("Notification channel [{$channel}] failed", [
                    'customer' => $customer->username,
                    'type' => $notificationType,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Log the notification
        self::logNotification($customer->id, $notificationType, $channelsSent, $message);

        return [
            'success' => count($channelsSent) > 0,
            'message' => count($channelsSent) > 0
                ? 'Notification sent via: ' . implode(', ', $channelsSent)
                : 'Failed to send notification',
            'channels_sent' => $channelsSent,
            'errors' => $errors
        ];
    }

    /**
     * Check if notification should be sent based on settings
     */
    protected static function shouldSendNotification($createdBy, $notificationType, $customer = null): array
    {
        // Try to get settings from notification_settings table
        $setting = null;
        
        try {
            if (Schema::hasTable('notification_settings')) {
                $setting = DB::table('notification_settings')
                    ->where('created_by', $createdBy)
                    ->where('notification_type', $notificationType)
                    ->first();
            }
        } catch (\Exception $e) {
            Log::warning("Could not check notification_settings table: " . $e->getMessage());
        }

        // If no setting found, check smsalerts table for backward compatibility
        if (!$setting) {
            $smsAlert = SmsAlert::where('type', $notificationType)
                ->where('created_by', $createdBy)
                ->first();

            if ($smsAlert) {
                // Use smsalerts settings if available
                $setting = (object) [
                    'is_enabled' => $smsAlert->status ?? true,
                    'sms_enabled' => $smsAlert->sms_enabled ?? true,
                    'whatsapp_enabled' => $smsAlert->whatsapp_enabled ?? true,
                    'email_enabled' => $smsAlert->email_enabled ?? false,
                    'service_filter' => $smsAlert->service_filter ?? 'all',
                    'status_filter' => null,
                    'send_after' => null,
                    'send_before' => null,
                    'send_days' => null,
                ];
            } else {
                // Default settings - send via both SMS and WhatsApp
                $setting = (object) [
                    'is_enabled' => true,
                    'sms_enabled' => true,
                    'whatsapp_enabled' => true,
                    'email_enabled' => false,
                    'service_filter' => 'all',
                    'status_filter' => null,
                    'send_after' => null,
                    'send_before' => null,
                    'send_days' => null,
                ];
            }
        }

        // Check if globally enabled
        if (!($setting->is_enabled ?? true)) {
            return ['send' => false, 'channels' => []];
        }

        // Check service filter
        if ($customer && ($setting->service_filter ?? 'all') !== 'all') {
            $customerService = strtolower($customer->service ?? '');
            $filterService = strtolower($setting->service_filter);
            if (stripos($customerService, $filterService) === false) {
                return ['send' => false, 'channels' => []];
            }
        }

        // Check status filter (if implemented)
        if ($customer && !empty($setting->status_filter)) {
            $statusFilter = is_string($setting->status_filter) 
                ? json_decode($setting->status_filter, true) 
                : $setting->status_filter;
            
            if (is_array($statusFilter) && count($statusFilter) > 0) {
                $customerStatus = ($customer->status ?? '') === 'on' ? 'active' : 'expired';
                if ($customer->is_suspended ?? false) $customerStatus = 'suspended';
                if (!($customer->is_active ?? true)) $customerStatus = 'disabled';

                if (!in_array($customerStatus, $statusFilter)) {
                    return ['send' => false, 'channels' => []];
                }
            }
        }

        // Check time restrictions
        if (!empty($setting->send_after) || !empty($setting->send_before)) {
            $currentTime = now()->format('H:i:s');

            if (!empty($setting->send_after) && $currentTime < $setting->send_after) {
                return ['send' => false, 'channels' => []];
            }

            if (!empty($setting->send_before) && $currentTime > $setting->send_before) {
                return ['send' => false, 'channels' => []];
            }
        }

        // Check day restrictions
        if (!empty($setting->send_days)) {
            $sendDays = is_string($setting->send_days) 
                ? json_decode($setting->send_days, true) 
                : $setting->send_days;
            
            if (is_array($sendDays) && count($sendDays) > 0) {
                $currentDay = strtolower(now()->format('l'));
                if (!in_array($currentDay, $sendDays)) {
                    return ['send' => false, 'channels' => []];
                }
            }
        }

        // Build active channels
        $channels = [];
        if ($setting->sms_enabled ?? true) $channels[] = 'sms';
        if ($setting->whatsapp_enabled ?? true) $channels[] = 'whatsapp';
        if ($setting->email_enabled ?? false) $channels[] = 'email';

        return [
            'send' => count($channels) > 0,
            'channels' => $channels,
        ];
    }

    /**
     * Get default template for notification type
     */
    protected static function getDefaultTemplate(string $type): string
    {
        $defaults = [
            'New-User' => 'Welcome {fullname}! Your account {account} is ready. Username: {username}. Contact {support} for help.',
            'Deposit-Balance' => 'Dear {username}, Ksh {amount} deposited. Balance: Ksh {balance}.',
            'Mpesa-Payment' => 'Dear {username}, payment of Ksh {amount} received. Ref: {ref}. Balance: Ksh {balance}.',
            'Package-Renewed' => 'Dear {fullname}, your {package} renewed. Expires: {expiry}. Balance: Ksh {balance}.',
            'User-Expired' => 'Dear {username}, your subscription expired on {expiry}. Renew to continue.',
            'Expiry-Notice' => 'Dear {username}, your subscription expires on {expiry}. Renew soon!',
            'Package-Changed' => 'Dear {username}, your package changed to {package}.',
            'Account-Suspended' => 'Dear {username}, your account has been suspended. Contact {support}.',
            'Account-Activated' => 'Dear {username}, your account is now active!',
            'Low-Balance' => 'Dear {username}, your balance is low (Ksh {balance}). Top up soon.',
            'FUP-Warning' => 'Dear {username}, you have used {usage_percent}% of your data limit.',
            'FUP-Throttled' => 'Dear {username}, speed reduced due to FUP. Normal speed resumes on renewal.',
            'Data-Exhausted' => 'Dear {username}, your data limit exhausted. Renew to continue.',
        ];

        return $defaults[$type] ?? '';
    }

    /**
     * Log notification for tracking
     */
    protected static function logNotification($customerId, $type, $channels, $message): void
    {
        try {
            if (Schema::hasTable('notification_logs')) {
                DB::table('notification_logs')->insert([
                    'customer_id' => $customerId,
                    'notification_type' => $type,
                    'channels' => json_encode($channels),
                    'message' => substr($message, 0, 500),
                    'sent_at' => now(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            Log::warning("Failed to log notification: " . $e->getMessage());
        }
    }

    // ============================================
    // MAC ADDRESS METHODS
    // ============================================

    public static function lockMac(Customer $customer)
    {
        if (empty($customer->mac_address)) {
            $mac = DB::table('radacct')
                ->whereNull('acctstoptime')
                ->where('username', $customer->username)
                ->where('created_by', $customer->created_by)
                ->value('callingstationid');

            if (!empty($mac)) {
                $customer->mac_address = $mac;
                $customer->save();

                DB::table('radcheck')->updateOrInsert(
                    ['username' => $customer->username, 'attribute' => 'Calling-Station-Id', 'created_by' => $customer->created_by],
                    ['op' => '==', 'value' => $customer->mac_address]
                );
            }
        }
    }

    public static function unlockMac(Customer $customer)
    {
        DB::table('radcheck')
            ->where('username', $customer->username)
            ->where('attribute', 'Calling-Station-Id')
            ->where('created_by', $customer->created_by)
            ->delete();

        $customer->mac_address = null;
        $customer->save();
    }

    /**
     * Normalize MAC address format
     */
    public static function normalizeMac($mac)
    {
        // Remove all non-hex characters
        $mac = preg_replace('/[^A-Fa-f0-9]/', '', $mac);

        // Ensure 12 characters
        if (strlen($mac) !== 12) {
            return strtoupper($mac);
        }

        // Format as XX:XX:XX:XX:XX:XX
        return strtoupper(implode(':', str_split($mac, 2)));
    }

    public static function getMacVendor($mac)
    {
        $mac = strtoupper($mac);
        $apiUrl = "https://api.macvendors.com/{$mac}";

        try {
            $response = Http::timeout(5)->get($apiUrl);

            if ($response->successful()) {
                $vendor = $response->body();
                $words = explode(' ', $vendor);
                $trimmed = implode(' ', array_slice($words, 0, 2));
                return $trimmed;
            }

            return "Unknown Device";
        } catch (\Exception $e) {
            return "Unknown Device";
        }
    }

    // ============================================
    // NETPOINTS METHODS
    // ============================================

    public static function awardNetPoints($customer, $package, $amountPaid, $referenceType = 'package_purchase', $referenceId = null)
    {
        try {
            $netPointsService = app(NetPointsService::class);
            return $netPointsService->awardPointsForPurchase(
                $customer,
                $package,
                $amountPaid,
                $referenceType,
                $referenceId
            );
        } catch (\Exception $e) {
            Log::error('NetPoints award failed: ' . $e->getMessage());
            return null;
        }
    }

    // ============================================
    // RADIUS/PLAN MANAGEMENT METHODS
    // ============================================

    public static function updatePlan($customer)
    {
        $package = $customer->package_id ?
            Package::find($customer->package_id) :
            Package::where('name_plan', $customer->package)->first();

        if (!$package) {
            Log::error("Package not found for customer ID {$customer->id}");
            return false;
        }

        $group_name = 'package_' . $package->id;
        $createdBy = $customer->created_by;
        $radiusUsername = $customer->username;
        $radiusPassword = $customer->password;
        $bandwidth = Bandwidth::where('package_id', $package->id)->first();

        if (!$bandwidth) {
            Log::error("Bandwidth not found for package ID: " . $package->id);
            return;
        }

        if ($customer->is_override) {
            $MikroRate = "{$customer->override_download}{$customer->override_download_unit}/{$customer->override_upload}{$customer->override_upload_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
        }

        if (!empty($group_name)) {
            DB::transaction(function () use ($customer, $group_name, $createdBy, $radiusUsername) {
                DB::table('radusergroup')
                    ->where('username', $radiusUsername)
                    ->where('created_by', $createdBy)
                    ->delete();

                DB::table('radusergroup')->insert([
                    'username' => $customer->username,
                    'groupname' => $group_name,
                    'priority' => 1,
                    'created_by' => $customer->created_by,
                ]);
            });

            $active = DB::table('radacct')
                ->where('username', $radiusUsername)
                ->where('created_by', $createdBy)
                ->whereNull('acctstoptime')
                ->orderBy('acctstarttime', 'desc')
                ->first();

            if (!empty($active)) {
                $nasObj = DB::table('nas')->where('nasname', $active->nasipaddress)->first();

                if ($nasObj) {
                    $attributes = [
                        'acctSessionID' => $active->acctsessionid,
                        'framedIPAddress' => $active->framedipaddress,
                    ];

                    $downm = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
                    $upm = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
                    $CoAData = "{$downm}/{$upm}";

                    self::sendCoA($nasObj, $customer, $attributes, $CoAData);
                    self::kickOutUsersByRadius($nasObj, $customer, $attributes);
                } else {
                    Log::error("NAS not found for active session: " . json_encode($active));
                }
            }

            DB::table('radcheck')->where('username', $radiusUsername)->where('created_by', $createdBy)->delete();
            DB::table('radreply')->where('username', $radiusUsername)->where('created_by', $createdBy)->delete();

            DB::table('radcheck')->insert([
                [
                    'username' => $radiusUsername,
                    'attribute' => 'Cleartext-Password',
                    'op' => ':=',
                    'value' => $radiusPassword,
                    'created_by' => $createdBy,
                ],
            ]);

            DB::table('radreply')->insert([
                [
                    'username' => $radiusUsername,
                    'attribute' => 'Mikrotik-Rate-Limit',
                    'op' => ':=',
                    'value' => $MikroRate,
                    'created_by' => $createdBy,
                ],
            ]);
        }
    }

    public static function refreshCustomerInRadius($customer)
    {
        $createdBy = $customer->created_by;
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $createdBy)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if (!$activeSession) {
            return ['status' => 'error', 'message' => 'User is not online'];
        }

        $nasObj = DB::table('nas')
            ->where('nasname', $activeSession->nasipaddress)
            ->first();

        if (!$nasObj) {
            return ['status' => 'error', 'message' => 'NAS not found'];
        }

        $attributes = [
            'acctSessionID' => $activeSession->acctsessionid,
            'framedIPAddress' => $activeSession->framedipaddress,
        ];

        $package = $customer->package_id ?
            Package::with('bandwidth')->find($customer->package_id) :
            Package::with('bandwidth')->where('name_plan', $customer->package)->where('created_by', $createdBy)->first();

        if (!$package) {
            return ['status' => 'error', 'message' => 'Package not found'];
        }

        if ($customer->is_override) {
            $upm = $customer->override_upload . $customer->override_upload_unit;
            $downm = $customer->override_download . $customer->override_download_unit;
        } else {
            $downm = $package->bandwidth->rate_down . $package->bandwidth->rate_down_unit;
            $upm = $package->bandwidth->rate_up . $package->bandwidth->rate_up_unit;
        }
        $CoAData = $downm . "/" . $upm;

        self::sendCoA($nasObj, $customer, $attributes, $CoAData);

        return ['status' => 'success', 'message' => 'CoA sent successfully'];
    }

    public static function sendCoA($nasObj, $userData, array $attributes, $CoAData)
    {
        if (!isset($attributes['acctSessionID'], $attributes['framedIPAddress'])) {
            Log::error("Missing required attributes for CoA: " . json_encode($attributes));
            return false;
        }

        $username = $userData->username;
        $nasname = $nasObj->nasname;
        $nasport = $nasObj->incoming_port ?? 3799;
        $nassecret = $nasObj->secret;

        $acctSessionID = escapeshellarg($attributes['acctSessionID']);
        $framedIPAddress = escapeshellarg($attributes['framedIPAddress']);
        $rateLimit = escapeshellarg($CoAData);

        $command = "echo \"User-Name=$username, Acct-Session-Id=$acctSessionID, Framed-IP-Address=$framedIPAddress, Mikrotik-Rate-Limit=$rateLimit\" | radclient -x $nasname:$nasport coa $nassecret";

        $response = shell_exec($command);

        return strpos($response, 'Received CoA-ACK') !== false;
    }

    public static function kickOutUsersByRadius($nasObj, $userData, array $attributes)
    {
        $username = $userData->username;
        $nasport = $nasObj->incoming_port ?? 3799;
        $nassecret = $nasObj->secret;
        $nasname = $nasObj->nasname;
        $command = 'disconnect';

        if (!isset($attributes['acctSessionID'], $attributes['framedIPAddress'])) {
            Log::error("Missing required attributes for Disconnect: " . json_encode($attributes));
            return false;
        }

        $args = escapeshellarg("$nasname:$nasport") . ' ' . escapeshellarg($command) . ' ' . escapeshellarg($nassecret);
        $query = 'User-Name=' . escapeshellarg($username) .
            ',Acct-Session-Id=' . escapeshellarg($attributes['acctSessionID']) .
            ',Framed-IP-Address=' . escapeshellarg($attributes['framedIPAddress']);

        $cmd = 'echo ' . escapeshellarg($query) . ' | radclient -xr 1 ' . $args . ' 2>&1';

        $res = shell_exec($cmd);
        Log::info("Disconnect response for $username: " . $res);

        return (strpos($res, 'Received Disconnect-ACK') !== false);
    }

    // ============================================
    // CUSTOMER ACTIVATION/DEACTIVATION METHODS
    // ============================================

    public static function handleDeactivation($customer)
    {
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')->where('nasname', $activeSession->nasipaddress)->first();
            $attributes = [
                'acctSessionID' => $activeSession->acctsessionid,
                'framedIPAddress' => $activeSession->framedipaddress,
            ];

            self::kickOutUsersByRadius($nasObj, $customer, $attributes);
        }

        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $customer->created_by)->delete();
        DB::table('radusergroup')->insert([
            'username' => $customer->username,
            'groupname' => 'Disabled_Plan',
            'priority' => 1,
            'created_by' => $customer->created_by,
        ]);

        // Send notification
        self::sendCustomerNotification($customer, 'Account-Suspended');
    }

    public static function activateCustomer($customer)
    {
        $package = $customer->package_id ?
            Package::find($customer->package_id) :
            Package::where('name_plan', $customer->package)->firstOrFail();

        $group_name = 'package_' . $package->id;

        if (!empty($group_name)) {
            if ($customer->status === 'off' && Carbon::parse($customer->expiry)->isFuture()) {
                DB::transaction(function () use ($customer, $group_name) {
                    DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $customer->created_by)->delete();
                    DB::table('radusergroup')->insert([
                        'username' => $customer->username,
                        'groupname' => $group_name,
                        'priority' => 1,
                        'created_by' => $customer->created_by,
                    ]);
                });
            } elseif ($customer->status == "off") {
                DB::transaction(function () use ($customer, $group_name) {
                    DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $customer->created_by)->delete();
                    DB::table('radusergroup')->insert([
                        'username' => $customer->username,
                        'groupname' => 'Expired_Plan',
                        'priority' => 1,
                        'created_by' => $customer->created_by,
                    ]);
                });
            } else {
                DB::transaction(function () use ($customer, $group_name) {
                    DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $customer->created_by)->delete();
                    DB::table('radusergroup')->insert([
                        'username' => $customer->username,
                        'groupname' => $group_name,
                        'priority' => 1,
                        'created_by' => $customer->created_by,
                    ]);
                });
            }

            $activeSession = DB::table('radacct')
                ->where('username', $customer->username)
                ->where('created_by', $customer->created_by)
                ->whereNull('acctstoptime')
                ->orderBy('acctstarttime', 'desc')
                ->first();

            if ($activeSession) {
                $nasObj = DB::table('nas')->where('nasname', $activeSession->nasipaddress)->first();
                $attributes = [
                    'acctSessionID' => $activeSession->acctsessionid,
                    'framedIPAddress' => $activeSession->framedipaddress,
                ];

                self::kickOutUsersByRadius($nasObj, $customer, $attributes);
            }
        }

        // Send notification
        self::sendCustomerNotification($customer, 'Account-Activated');
    }

    public static function activateWithDeposit($customer_id)
    {
        $customer = Customer::findOrFail($customer_id);
        $package = $customer->package_id ?
            Package::find($customer->package_id) :
            Package::where('name_plan', $customer->package)->firstOrFail();

        $group_name = 'package_' . $package->id;
        $createdBy = $customer->created_by;
        
        // Reset FUP status on renewal
        $customer->fup_triggered = false;
        $customer->fup_triggered_at = null;
        $customer->current_speed_mode = 'normal';
        $customer->data_exhausted = false;
        $customer->data_exhausted_at = null;

        $radiusUsername = $customer->username;
        $radiusPassword = $customer->password;
        $bandwidth = Bandwidth::where('package_id', $package->id)->first();

        if ($customer->is_override) {
            $MikroRate = "{$customer->override_upload}{$customer->override_upload_unit}/{$customer->override_download}{$customer->override_download_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
        }

        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')->where('nasname', $activeSession->nasipaddress)->first();
            $attributes = [
                'acctSessionID' => $activeSession->acctsessionid,
                'framedIPAddress' => $activeSession->framedipaddress,
            ];

            self::kickOutUsersByRadius($nasObj, $customer, $attributes);
        }

        DB::table('radcheck')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radcheck')->insert([
            ['username' => $radiusUsername, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $radiusPassword, 'created_by' => $createdBy],
        ]);
        DB::table('radreply')->insert([
            ['username' => $radiusUsername, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
        ]);

        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radusergroup')->insert([
            'username' => $customer->username,
            'groupname' => $group_name,
            'priority' => 1,
            'created_by' => $createdBy,
        ]);

        $baseTime = Carbon::now();

        // Handle package validity
        if ($package->validity_unit === 'Months') {
            $newExpiry = $baseTime->copy()->addMonths($package->validity);
        } else {
            $timelimit = match ($package->validity_unit) {
                'Minutes' => $package->validity * 60,
                'Hours' => $package->validity * 3600,
                'Days' => $package->validity * 86400,
            };

            $newExpiry = $baseTime->copy()->addSeconds($timelimit);
        }

        // Check if customer has extension Days and apply extension logic
        if (
            $customer->is_extended === 1 &&
            $customer->extension_start &&
            $customer->extension_expiry
        ) {
            $start = Carbon::parse($customer->extension_start);
            $end = Carbon::parse($customer->extension_expiry);

            if ($baseTime->gte($start)) {
                $usedSeconds = $baseTime->diffInSeconds($start);
                $totalExtensionSeconds = $start->diffInSeconds($end);

                $usedSeconds = min($usedSeconds, $totalExtensionSeconds);
                $newExpiry = $newExpiry->subSeconds($usedSeconds);
            }
        }

        $newExpiry = $newExpiry->toDateTimeString();
        $customer->expiry = $newExpiry;
        $customer->status = 'on';
        $customer->is_extended = 0;
        $customer->extension_start = null;
        $customer->extension_expiry = null;
        $customer->save();
    }

    public static function activateWithDepositm($customer_id, $packagePrice = null)
    {
        $customer = Customer::findOrFail($customer_id);

        Log::info("activateWithDepositm START", [
            'customer_id' => $customer_id,
            'packagePrice_param' => $packagePrice,
            'current_balance' => $customer->balance
        ]);

        $package = $customer->package_id ?
            Package::find($customer->package_id) :
            Package::where('name_plan', $customer->package)->firstOrFail();

        $group_name = 'package_' . $package->id;
        $createdBy = $customer->created_by;

        // Reset FUP status on renewal
        $customer->fup_triggered = false;
        $customer->fup_triggered_at = null;
        $customer->current_speed_mode = 'normal';
        $customer->data_exhausted = false;
        $customer->data_exhausted_at = null;

        $radiusUsername = $customer->username;
        $radiusPassword = $customer->password;
        $bandwidth = Bandwidth::where('package_id', $package->id)->first();

        if ($customer->is_override) {
            $MikroRate = "{$customer->override_upload}{$customer->override_upload_unit}/{$customer->override_download}{$customer->override_download_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
        }

        // Kick out active session
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderByDesc('acctstarttime')
            ->first();

        if ($activeSession && $activeSession->acctsessionid) {
            $nasObj = DB::table('nas')
                ->where('nasname', $activeSession->nasipaddress)
                ->first();

            if ($nasObj) {
                $attributes = [
                    'acctSessionID' => $activeSession->acctsessionid,
                    'framedIPAddress' => $activeSession->framedipaddress ?? '',
                ];
                self::kickOutUsersByRadius($nasObj, $customer, $attributes);
            }
        }

        // Update RADIUS tables
        DB::table('radcheck')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();

        DB::table('radcheck')->insert([
            ['username' => $radiusUsername, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $radiusPassword, 'created_by' => $createdBy],
        ]);
        DB::table('radreply')->insert([
            ['username' => $radiusUsername, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
        ]);

        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radusergroup')->insert([
            'username' => $customer->username,
            'groupname' => $group_name,
            'priority' => 1,
            'created_by' => $createdBy,
        ]);

        // Calculate new expiry
        $baseTime = Carbon::now();
        $newExpiry = $package->validity_unit === 'Months'
            ? $baseTime->copy()->addMonths($package->validity)
            : $baseTime->copy()->addSeconds(match ($package->validity_unit) {
                'Minutes' => $package->validity * 60,
                'Hours' => $package->validity * 3600,
                'Days' => $package->validity * 86400,
            });

        // Handle extension time deduction
        if (
            $customer->is_extended === 1 &&
            $customer->extension_start &&
            $customer->extension_expiry
        ) {
            $start = Carbon::parse($customer->extension_start);
            $end = Carbon::parse($customer->extension_expiry);
            $now = Carbon::now();

            $usedSeconds = $start->diffInSeconds(min($now, $end));
            Log::info('Deducted extension time: ' . $usedSeconds);
            $newExpiry = $newExpiry->subSeconds($usedSeconds);
        }

        // Update customer status
        $customer->expiry = $newExpiry->toDateTimeString();
        $customer->status = 'on';
        $customer->is_extended = 0;
        $customer->extension_start = null;
        $customer->extension_expiry = null;

        // ONLY deduct if packagePrice is explicitly provided
        if ($packagePrice !== null && $packagePrice > 0) {
            Log::info("Deducting package price in activateWithDepositm", [
                'balance_before' => $customer->balance,
                'packagePrice' => $packagePrice
            ]);
            $customer->balance -= $packagePrice;
        }

        $customer->save();

        Log::info("activateWithDepositm END", [
            'final_balance' => $customer->balance,
            'status' => $customer->status,
            'expiry' => $customer->expiry
        ]);

        self::updateChildrenExpiry($customer);

        // Send notification
        self::sendCustomerNotification($customer, 'Package-Renewed', [
            '{expiry}' => $newExpiry->format('M d, Y H:i'),
        ]);
    }

    public static function editExpiry($customer_id)
    {
        $customer = Customer::findOrFail($customer_id);
        $package = $customer->package_id ?
            Package::find($customer->package_id) :
            Package::where('name_plan', $customer->package)->firstOrFail();
        $group_name = 'package_' . $package->id;
        $isp = $customer->created_by;

        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')->where('nasname', $activeSession->nasipaddress)->first();
            $attributes = [
                'acctSessionID' => $activeSession->acctsessionid,
                'framedIPAddress' => $activeSession->framedipaddress,
            ];

            self::kickOutUsersByRadius($nasObj, $customer, $attributes);
        }

        $bandwidth = Bandwidth::where('package_id', $package->id)->first();
        if ($customer->is_override) {
            $MikroRate = "{$customer->override_upload}{$customer->override_upload_unit}/{$customer->override_download}{$customer->override_download_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
        }

        DB::table('radcheck')->where('username', $customer->username)->where('created_by', $isp)->delete();
        DB::table('radreply')->where('username', $customer->username)->where('created_by', $isp)->delete();
        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $isp)->delete();

        DB::table('radcheck')->insert([
            'username' => $customer->username, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $customer->password, 'created_by' => $isp,
        ]);

        DB::table('radreply')->insert([
            ['username' => $customer->username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $isp],
        ]);

        DB::table('radusergroup')->insert([
            'username' => $customer->username, 'groupname' => $group_name, 'priority' => 1, 'created_by' => $isp,
        ]);

        $customer->status = 'on';
        $customer->save();
    }

    // ============================================
    // EXPIRY HANDLING METHODS
    // ============================================

    public static function handleExpiry($customer)
    {
        $createdBy = $customer->created_by;
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')->where('nasname', $activeSession->nasipaddress)->first();

            if ($nasObj) {
                $attributes = [
                    'acctSessionID' => $activeSession->acctsessionid,
                    'framedIPAddress' => $activeSession->framedipaddress,
                ];
                self::kickOutUsersByRadius($nasObj, $customer, $attributes);
            } else {
                Log::warning("NAS not found for IP: {$activeSession->nasipaddress}");
            }
        }

        Log::info("Service for {$customer->username} is: {$customer->service}");
        
        try {
            DB::transaction(function () use ($customer, $createdBy) {
                DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $customer->created_by)->delete();

                $service = trim(strtolower($customer->service));

                if (stripos($service, 'hotspot') !== false) {
                    // Remove IP binding for TV/devices
                    if ($customer->mac_address) {
                        self::removeBindingFromAllRouters($customer->mac_address, $createdBy);
                        Log::info("Removed IP binding for expired customer: {$customer->username}");
                    }

                    // Remove from RADIUS
                    DB::table('radcheck')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
                    DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
                    DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $createdBy)->delete();

                    Log::info("Customer {$customer->username} removed from RADIUS (Hotspot expired).");

                    DB::table('radacct')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
                    Log::info("Customer {$customer->username} removed from radius (Hotspot) - NAS not found for redirect.");
                    
                } elseif ($service === 'pppoe') {
                    // For PPPoE: move to expired pool
                    DB::table('radusergroup')->insert([
                        'username' => $customer->username,
                        'groupname' => 'Expired_Plan',
                        'priority' => 1,
                        'created_by' => $customer->created_by,
                    ]);

                    Log::info("Customer {$customer->username} moved to expired pool (PPPoE).");

                    // Send notification using new system
                    self::sendCustomerNotification($customer, 'User-Expired');

                } else {
                    Log::warning("Service type for {$customer->username} did not match known types. No action taken.");
                }
            });
        } catch (\Exception $e) {
            Log::error('Failed to clean customer records: ' . $e->getMessage());
        }
    }

    public static function handleReminder($customer)
    {
        $service = trim(strtolower($customer->service));

        if (stripos($service, 'hotspot') !== false) {
            // For Hotspot: could send reminder too
            self::sendCustomerNotification($customer, 'Expiry-Notice');
        } elseif ($service === 'pppoe') {
            // Send notification using new system
            self::sendCustomerNotification($customer, 'Expiry-Notice');
        } else {
            Log::warning("Service type for {$customer->username} did not match known types. No action taken.");
        }
    }

    // ============================================
    // DATA LIMIT / FUP METHODS
    // ============================================

    /**
     * Expire customer due to data limit exhaustion
     */
    public static function handleDataExpiry(Customer $customer): void
    {
        $createdBy = $customer->created_by;
        $service = strtolower(trim($customer->service ?? ''));

        Log::info("Handling data expiry for {$customer->username}, service: {$service}");

        // 1. Mark customer as expired
        $customer->data_exhausted = true;
        $customer->data_exhausted_at = Carbon::now();
        $customer->status = 'off';
        $customer->save();

        // 2. Remove from ALL RADIUS tables
        DB::table('radcheck')->where('username', $customer->username)->delete();
        DB::table('radreply')->where('username', $customer->username)->delete();
        DB::table('radusergroup')->where('username', $customer->username)->delete();

        Log::info("Removed {$customer->username} from RADIUS tables");

        // 3. Kick from router via RADIUS CoA/Disconnect
        self::disconnectUser($customer);

        // 4. For Hotspot - also kick via MikroTik API
        if (stripos($service, 'hotspot') !== false) {
            self::kickHotspotUserFromAllRouters($customer);
        }

        // 5. For PPPoE - kick via MikroTik API
        if ($service === 'pppoe') {
            self::kickPPPoEUserFromAllRouters($customer);
        }

        Log::info("Customer {$customer->username} fully disconnected and blocked");

        // Send notification
        self::sendCustomerNotification($customer, 'Data-Exhausted');
    }

    /**
     * Disconnect user via RADIUS
     */
    public static function disconnectUser(Customer $customer): void
    {
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if (!$activeSession) {
            Log::info("No active RADIUS session for {$customer->username}");
            return;
        }

        $nasObj = DB::table('nas')
            ->where('nasname', $activeSession->nasipaddress)
            ->first();

        if (!$nasObj) {
            Log::warning("NAS not found for {$activeSession->nasipaddress}");
            return;
        }

        try {
            self::kickOutUsersByRadius($nasObj, $customer, [
                'acctSessionID' => $activeSession->acctsessionid,
                'framedIPAddress' => $activeSession->framedipaddress ?? '',
            ]);
            Log::info("RADIUS disconnect sent for {$customer->username}");
        } catch (\Exception $e) {
            Log::error("RADIUS disconnect failed: " . $e->getMessage());
        }
    }

    /**
     * Reset data limit when customer renews subscription
     */
    public static function resetDataLimit(Customer $customer): void
    {
        $wasExhausted = $customer->data_exhausted;

        // Reset the exhausted flag
        $customer->data_exhausted = false;
        $customer->data_exhausted_at = null;
        $customer->save();

        // Delete usage tracking records
        try {
            \App\Models\CustomerDataUsage::where('customer_id', $customer->id)->delete();
        } catch (\Exception $e) {
            Log::warning("Could not delete CustomerDataUsage: " . $e->getMessage());
        }

        // Clear warning caches
        Cache::forget("data_warning_{$customer->id}_80");
        Cache::forget("data_warning_{$customer->id}_90");
        Cache::forget("data_warning_{$customer->id}_95");

        if ($wasExhausted) {
            Log::info("Data limit reset for {$customer->username}");
        }
    }

    // ============================================
    // HOTSPOT BINDING METHODS
    // ============================================

    public static function addHotspotBinding($routerIp, $mac, $customer)
    {
        $router = \App\Models\Router::where('ip_address', $routerIp)->first();
        if (!$router) {
            Log::error("Router not found for IP binding: $routerIp");
            return ['success' => false, 'message' => 'Router not found'];
        }

        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username,
                'pass' => $router->password,
                'port' => (int)($router->api_port ?? 8728),
                'timeout' => 10,
            ]);

            $mac = self::normalizeMac($mac);

            $query = new Query('/ip/hotspot/ip-binding/print');
            $query->where('mac-address', $mac);
            $existing = $client->query($query)->read();

            $comment = 'TV/Device: ' . ($customer->contact ?? $customer->account) . ' | ' . date('Y-m-d H:i');

            if (!empty($existing)) {
                $updateQuery = new Query('/ip/hotspot/ip-binding/set');
                $updateQuery->equal('.id', $existing[0]['.id']);
                $updateQuery->equal('type', 'bypassed');
                $updateQuery->equal('comment', $comment);
                $client->query($updateQuery)->read();

                Log::info("IP Binding updated for MAC: $mac");
            } else {
                $addQuery = new Query('/ip/hotspot/ip-binding/add');
                $addQuery->equal('mac-address', $mac);
                $addQuery->equal('type', 'bypassed');
                $addQuery->equal('comment', $comment);
                $client->query($addQuery)->read();

                Log::info("IP Binding added for MAC: $mac on router: $routerIp");
            }

            self::kickHotspotHost($client, $mac);

            return ['success' => true, 'message' => 'Binding added'];

        } catch (\Exception $e) {
            Log::error("Failed to add IP binding: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function removeHotspotBinding($routerIp, $mac)
    {
        $router = \App\Models\Router::where('ip_address', $routerIp)->first();
        if (!$router) {
            return ['success' => false, 'message' => 'Router not found'];
        }

        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username,
                'pass' => $router->password,
                'port' => (int)($router->api_port ?? 8728),
                'timeout' => 10,
            ]);

            $mac = self::normalizeMac($mac);

            $query = new Query('/ip/hotspot/ip-binding/print');
            $query->where('mac-address', $mac);
            $existing = $client->query($query)->read();

            if (!empty($existing)) {
                $removeQuery = new Query('/ip/hotspot/ip-binding/remove');
                $removeQuery->equal('.id', $existing[0]['.id']);
                $client->query($removeQuery)->read();

                Log::info("IP Binding removed for MAC: $mac");
            }

            self::kickHotspotHost($client, $mac);

            return ['success' => true, 'message' => 'Binding removed'];

        } catch (\Exception $e) {
            Log::error("Failed to remove IP binding: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private static function kickHotspotHost($client, $mac)
    {
        try {
            $mac = self::normalizeMac($mac);

            $query = new Query('/ip/hotspot/host/print');
            $query->where('mac-address', $mac);
            $hosts = $client->query($query)->read();

            foreach ($hosts as $host) {
                if (isset($host['.id'])) {
                    $removeQuery = new Query('/ip/hotspot/host/remove');
                    $removeQuery->equal('.id', $host['.id']);
                    $client->query($removeQuery)->read();
                }
            }

            $activeQuery = new Query('/ip/hotspot/active/print');
            $activeQuery->where('mac-address', $mac);
            $activeUsers = $client->query($activeQuery)->read();

            foreach ($activeUsers as $user) {
                if (isset($user['.id'])) {
                    $removeQuery = new Query('/ip/hotspot/active/remove');
                    $removeQuery->equal('.id', $user['.id']);
                    $client->query($removeQuery)->read();
                }
            }

            Log::info("Kicked hotspot host: $mac");
            return true;

        } catch (\Exception $e) {
            Log::error("Failed to kick host: " . $e->getMessage());
            return false;
        }
    }

    public static function addBindingToAllRouters($mac, $customer)
    {
        $routers = \App\Models\Router::where('created_by', $customer->created_by)->get();
        $results = [];

        foreach ($routers as $router) {
            $result = self::addHotspotBinding($router->ip_address, $mac, $customer);
            $results[$router->ip_address] = $result;
        }

        return $results;
    }

    public static function removeBindingFromAllRouters($mac, $createdBy)
    {
        $routers = \App\Models\Router::where('created_by', $createdBy)->get();

        foreach ($routers as $router) {
            self::removeHotspotBinding($router->ip_address, $mac);
        }
    }

    // ============================================
    // MIKROTIK USER KICK METHODS
    // ============================================

    public static function kickHotspotUserFromAllRouters(Customer $customer): void
    {
        $routers = \App\Models\Router::where('created_by', $customer->created_by)->get();

        foreach ($routers as $router) {
            try {
                $client = new Client([
                    'host' => $router->ip_address,
                    'user' => $router->username,
                    'pass' => $router->password ?? $router->secret,
                    'port' => (int)($router->api_port ?? 8728),
                    'timeout' => 10,
                ]);

                // Remove from active hotspot users by username
                $query = new Query('/ip/hotspot/active/print');
                $query->where('user', $customer->username);
                $activeUsers = $client->query($query)->read();

                foreach ($activeUsers as $user) {
                    if (isset($user['.id'])) {
                        $removeQuery = new Query('/ip/hotspot/active/remove');
                        $removeQuery->equal('.id', $user['.id']);
                        $client->query($removeQuery)->read();
                        Log::info("Removed active hotspot session for {$customer->username} on {$router->ip_address}");
                    }
                }

                // Also remove by MAC address if available
                if ($customer->mac_address) {
                    $mac = self::normalizeMac($customer->mac_address);

                    $query = new Query('/ip/hotspot/active/print');
                    $query->where('mac-address', $mac);
                    $activeByMac = $client->query($query)->read();

                    foreach ($activeByMac as $user) {
                        if (isset($user['.id'])) {
                            $removeQuery = new Query('/ip/hotspot/active/remove');
                            $removeQuery->equal('.id', $user['.id']);
                            $client->query($removeQuery)->read();
                            Log::info("Removed active hotspot by MAC {$mac} on {$router->ip_address}");
                        }
                    }

                    $query = new Query('/ip/hotspot/host/print');
                    $query->where('mac-address', $mac);
                    $hosts = $client->query($query)->read();

                    foreach ($hosts as $host) {
                        if (isset($host['.id'])) {
                            $removeQuery = new Query('/ip/hotspot/host/remove');
                            $removeQuery->equal('.id', $host['.id']);
                            $client->query($removeQuery)->read();
                            Log::info("Removed hotspot host {$mac} on {$router->ip_address}");
                        }
                    }

                    $query = new Query('/ip/hotspot/ip-binding/print');
                    $query->where('mac-address', $mac);
                    $bindings = $client->query($query)->read();

                    foreach ($bindings as $binding) {
                        if (isset($binding['.id'])) {
                            $removeQuery = new Query('/ip/hotspot/ip-binding/remove');
                            $removeQuery->equal('.id', $binding['.id']);
                            $client->query($removeQuery)->read();
                            Log::info("Removed IP binding for {$mac} on {$router->ip_address}");
                        }
                    }
                }

                $query = new Query('/ip/hotspot/user/print');
                $query->where('name', $customer->username);
                $users = $client->query($query)->read();

                foreach ($users as $user) {
                    if (isset($user['.id'])) {
                        $removeQuery = new Query('/ip/hotspot/user/remove');
                        $removeQuery->equal('.id', $user['.id']);
                        $client->query($removeQuery)->read();
                        Log::info("Removed hotspot user {$customer->username} on {$router->ip_address}");
                    }
                }

            } catch (\Exception $e) {
                Log::error("Failed to kick hotspot user on {$router->ip_address}: " . $e->getMessage());
            }
        }
    }

    public static function kickPPPoEUserFromAllRouters(Customer $customer): void
    {
        $routers = \App\Models\Router::where('created_by', $customer->created_by)->get();

        foreach ($routers as $router) {
            try {
                $client = new Client([
                    'host' => $router->ip_address,
                    'user' => $router->username,
                    'pass' => $router->password ?? $router->secret,
                    'port' => (int)($router->api_port ?? 8728),
                    'timeout' => 10,
                ]);

                $query = new Query('/ppp/active/print');
                $query->where('name', $customer->username);
                $activePPP = $client->query($query)->read();

                foreach ($activePPP as $session) {
                    if (isset($session['.id'])) {
                        $removeQuery = new Query('/ppp/active/remove');
                        $removeQuery->equal('.id', $session['.id']);
                        $client->query($removeQuery)->read();
                        Log::info("Removed PPPoE session for {$customer->username} on {$router->ip_address}");
                    }
                }

            } catch (\Exception $e) {
                Log::error("Failed to kick PPPoE user on {$router->ip_address}: " . $e->getMessage());
            }
        }
    }

    // ============================================
    // SMS/WHATSAPP METHODS
    // ============================================

    public static function sendTelegram($txt)
    {
        $bot = config('services.telegram.bot');
        $chatId = config('services.telegram.target_id');

        if (!empty($bot) && !empty($chatId)) {
            return Http::get("https://api.telegram.org/bot{$bot}/sendMessage", [
                'query' => [
                    'chat_id' => $chatId,
                    'text' => $txt
                ]
            ]);
        }
    }

    public static function sendWhatsapp($phone, $txt, $createdBy)
    {
        if (empty($txt) || empty($phone)) {
            return false;
        }

        Log::info("sendWhatsapp called for: {$phone}");

        $settings = DB::table('settings')
            ->where('created_by', $createdBy)
            ->pluck('value', 'name')
            ->toArray();

        $waUrl = $settings['whatsapp_url'] ?? null;

        if (!empty($waUrl)) {
            $waUrl = str_replace(['[number]', '[text]'], [urlencode($phone), urlencode($txt)], $waUrl);
            Log::info("Whatsapp Url: " . $waUrl);
            
            try {
                $response = Http::timeout(30)->get($waUrl);
                return $response->successful();
            } catch (\Exception $e) {
                Log::error("WhatsApp send failed: " . $e->getMessage());
                return false;
            }
        }

        return false;
    }

    public static function sendSMS($phone, $txt, $createdBy)
    {
        if (empty($txt) || empty($phone)) {
            return false;
        }

        $settings = DB::table('settings')
            ->where('created_by', $createdBy)
            ->pluck('value', 'name')
            ->toArray();

        $smsUrl = $settings['sms_url'] ?? null;
        $senderId = $settings['sms_senderid'] ?? null;
        $apiToken = $settings['sms_apitoken'] ?? null;
        $patnerId = $settings['sms_patnerid'] ?? null;

        if (!empty($smsUrl)) {
            if (!empty($patnerId)) {
                $smsUrl = str_replace(
                    ['[number]', '[text]', '[apikey]', '[patnerid]', '[senderid]'],
                    [urlencode($phone), urlencode($txt), urlencode($apiToken), urlencode($patnerId), urlencode($senderId)],
                    $smsUrl
                );
            } else {
                $smsUrl = str_replace(
                    ['[number]', '[text]', '[apikey]', '[senderid]'],
                    [urlencode($phone), urlencode($txt), urlencode($apiToken), urlencode($senderId)],
                    $smsUrl
                );
            }

            try {
                $response = Http::timeout(30)->get($smsUrl);
                return $response->successful();
            } catch (\Exception $e) {
                Log::error("SMS send failed: " . $e->getMessage());
                return false;
            }
        }

        return false;
    }

    /**
     * Legacy method - kept for backward compatibility
     * Use sendCustomerNotification() for new code
     */
    public static function sendAutoSMS($phone, $txt, $createdBy)
    {
        if (empty($txt) || empty($phone)) {
            return false;
        }

        // Try to send via both SMS and WhatsApp
        $smsResult = self::sendSMS($phone, $txt, $createdBy);
        $waResult = self::sendWhatsapp($phone, $txt, $createdBy);

        return $smsResult || $waResult;
    }

    // ============================================
    // INVOICE METHODS
    // ============================================

    public static function generateInvoice($customer, $type, $amount)
    {
        return Invoice::create([
            'invoice_id' => self::invoiceNumber(),
            'customer_id' => $customer->id,
            'issue_date' => now(),
            'due_date' => now(),
            'send_date' => now(),
            'ref_number' => Auth::user()->invoiceNumberFormat(self::invoiceNumber()),
            'status' => 'Unpaid',
            'category' => $type,
            'created_by' => auth()->id(),
        ]);
    }

    public static function recordInvoicePayment($customer, $invoice, $amount)
    {
        return InvoicePayment::create([
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'payment_method' => 'Balance',
            'date' => now(),
            'created_by' => auth()->id(),
        ]);
    }

    public static function updateInvoiceStatus($invoice)
    {
        if ($invoice->getDue() <= 0) {
            $invoice->status = 'Paid';
            $invoice->save();
        }
    }

    public static function processTransaction($invoicePayment, $user_id)
    {
        $invoicePayment->user_id = $user_id;
        $invoicePayment->user_type = 'Customer';
        $invoicePayment->type = 'Partial';
        $invoicePayment->created_by = auth()->id();
        $invoicePayment->payment_id = $invoicePayment->id;
        $invoicePayment->category = 'Invoice';

        Transaction::addTransaction($invoicePayment);
    }

    public static function sendInvoiceNotification($customer, $invoice, $amount)
    {
        $settings = Utility::settings();
        if (($settings['new_invoice_payment'] ?? 0) == 1) {
            $invoicePaymentArr = [
                'invoice_payment_name' => $customer->name,
                'invoice_payment_amount' => $amount,
                'invoice_payment_date' => now()->format('Y-m-d'),
                'payment_dueAmount' => $invoice->getDue(),
                'invoice_number' => Auth::user()->invoiceNumberFormat($invoice->invoice_id),
                'invoice_payment_method' => 'Balance',
            ];
        }
    }

    public static function invoiceNumber()
    {
        $latest = Invoice::where('created_by', '=', \Auth::user()->creatorId())->latest()->first();
        if (!$latest) {
            return 1;
        }

        return $latest->invoice_id + 1;
    }

    public static function processTransactionH($amount, $user_id, $isp, $ref)
    {
        $transaction = Transaction::where('checkout_id', $ref)->first();

        if (!$transaction) {
            $transaction = new Transaction();
            $transaction->checkout_id = $ref;
        }

        $transaction->user_id = $user_id;
        $transaction->user_type = 'Customer';
        $transaction->type = 'Fully';
        $transaction->created_by = $isp;
        $transaction->payment_id = $ref;
        $transaction->amount = $amount;
        $transaction->category = 'Hotspot';
        $transaction->status = 1;
        $transaction->save();
    }

    public static function sendInvoiceNotificationH($customer, $invoice, $amount)
    {
        $settings = Utility::settings();
        $user = User::find($customer->created_by);
        if (($settings['new_invoice_payment'] ?? 0) == 1) {
            $invoicePaymentArr = [
                'invoice_payment_name' => $customer->name,
                'invoice_payment_amount' => $amount,
                'invoice_payment_date' => now()->format('Y-m-d'),
                'payment_dueAmount' => $invoice->getDue(),
                'invoice_number' => $user->invoiceNumberFormat($invoice->invoice_id),
                'invoice_payment_method' => 'Balance',
            ];
            Utility::sendEmailTemplate('new_invoice_payment', [$customer->id => $customer->email], $invoicePaymentArr);
        }
    }

    public static function invoiceNumberH($user)
    {
        $latest = Invoice::where('created_by', '=', $user->creatorId())->latest()->first();
        if (!$latest) {
            return 1;
        }

        return $latest->invoice_id + 1;
    }

    public static function generateInvoiceP($customer, $type, $amount)
    {
        $user = User::find($customer->created_by);

        if (!$user) {
            Log::error('User not found for invoice generation', ['created_by' => $customer->created_by]);
            throw new \Exception('User not found for invoice generation');
        }

        $nextInvoiceNum = self::invoiceNumberP($user);
        $invoiceNumber = $user->invoiceNumberFormat($nextInvoiceNum);

        Log::info('Generating invoice', [
            'customer_id' => $customer->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount
        ]);

        $invoiceId = DB::table('invoices')->insertGetId([
            'created_by' => $customer->created_by,
            'customer_id' => $customer->id,
            'invoice_number' => $invoiceNumber,
            'status' => 'unpaid',
            'total_amount' => $amount,
            'amount_paid' => 0,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'paid_at' => null,
            'notes' => $type . ' payment',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            DB::table('invoice_packages')->insert([
                'invoice_id' => $invoiceId,
                'type' => $type,
                'description' => $type . ' - ' . ($customer->package ?? 'Package'),
                'quantity' => 1,
                'unit_price' => $amount,
                'total' => $amount,
                'package_id' => $customer->package_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Could not add invoice package: ' . $e->getMessage());
        }

        return (object)[
            'id' => $invoiceId,
            'invoice_number' => $invoiceNumber,
            'customer_id' => $customer->id,
            'total_amount' => $amount,
            'status' => 'unpaid',
        ];
    }

    public static function recordInvoicePaymentP($customer, $invoice, $amount)
    {
        $user = User::find($customer->created_by);

        try {
            $paymentId = DB::table('payments')->insertGetId([
                'customer_id' => $customer->id,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'payment_method' => 'Mpesa',
                'status' => 'completed',
                'date' => now(),
                'created_by' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('invoice_payment')->insert([
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'amount_applied' => $amount,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (object)[
                'id' => $paymentId,
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'amount' => $amount,
                'date' => now(),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to record payment: ' . $e->getMessage());

            return (object)[
                'id' => null,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'date' => now(),
            ];
        }
    }

    public static function updateInvoiceStatusP($invoice)
    {
        DB::table('invoices')
            ->where('id', $invoice->id)
            ->update([
                'status' => 'paid',
                'amount_paid' => $invoice->total_amount,
                'paid_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public static function sendInvoiceNotificationP($customer, $invoice, $amount)
    {
        $settings = Utility::settings();
        $user = User::find($customer->created_by);
        if (($settings['new_invoice_payment'] ?? 0) == 1) {
            $invoicePaymentArr = [
                'invoice_payment_name' => $customer->name,
                'invoice_payment_amount' => $amount,
                'invoice_payment_date' => now()->format('Y-m-d'),
                'payment_dueAmount' => $invoice->getDue(),
                'invoice_number' => $user->invoiceNumberFormat($invoice->invoice_id),
                'invoice_payment_method' => 'MPESA',
            ];

            Utility::sendEmailTemplate('new_invoice_payment', [$customer->id => $customer->email], $invoicePaymentArr);
        }
    }

    public static function invoiceNumberP($user)
    {
        $latest = DB::table('invoices')
            ->where('created_by', $user->creatorId())
            ->orderBy('id', 'desc')
            ->first();

        if (!$latest) {
            return 1;
        }

        if (!empty($latest->invoice_number)) {
            preg_match('/(\d+)/', $latest->invoice_number, $matches);
            if (!empty($matches[1])) {
                return (int)$matches[1] + 1;
            }
        }

        return $latest->id + 1;
    }

    public static function processTransactionP($invoicePayment, $customer_id, $isp, $refNumber, $TransID, $transactionDate, $customer, $package)
    {
        $existingTransaction = Transaction::where('checkout_id', $TransID)
            ->orWhere('mpesa_code', $TransID)
            ->orWhere('payment_id', $TransID)
            ->first();

        if ($existingTransaction) {
            Log::info('Transaction already exists', ['TransID' => $TransID]);
            $existingTransaction->status = 1;
            $existingTransaction->save();
            return $existingTransaction;
        }

        $transaction = new Transaction();
        $transaction->user_id = $customer_id;
        $transaction->user_type = 'Customer';
        $transaction->type = 'Fully';
        $transaction->created_by = $isp;
        $transaction->checkout_id = $TransID;
        $transaction->payment_id = $TransID;
        $transaction->mpesa_code = $TransID;
        $transaction->amount = $invoicePayment->amount ?? $package->price;
        $transaction->category = 'PPPoE';
        $transaction->package_id = $package->id ?? null;
        $transaction->status = 1;
        $transaction->date = $transactionDate;
        $transaction->phone = $customer->contact;
        $transaction->gateway = 'MPesa';
        $transaction->save();

        Log::info('Transaction created', [
            'transaction_id' => $transaction->id,
            'TransID' => $TransID,
            'amount' => $transaction->amount
        ]);

        return $transaction;
    }

    // ============================================
    // HOTSPOT RECHARGE METHOD
    // ============================================

    public static function rechargeUser($customer, $package_id, $isp, $ref)
    {
        DB::transaction(function () use ($customer, $package_id, $isp, $ref) {
            $package = Package::with('bandwidth')->where('id', $package_id)->where('created_by', $isp)->first();
            $radiusGroup = 'package_' . $package->id;
            
            // Reset FUP status on renewal
            $customer->fup_triggered = false;
            $customer->fup_triggered_at = null;
            $customer->current_speed_mode = 'normal';
            $customer->data_exhausted = false;
            $customer->data_exhausted_at = null;
            
            try {
                \App\Models\CustomerDataUsage::where('customer_id', $customer->id)->delete();
            } catch (\Exception $e) {
                // Ignore if table doesn't exist
            }

            if (!$package) {
                Log::error('Package not found for package_id ' . $package_id);
                return;
            }

            $bandwidth = Bandwidth::where('package_id', $package->id)->first();
            if ($customer->is_override) {
                $MikroRate = "{$customer->override_upload}{$customer->override_upload_unit}/{$customer->override_download}{$customer->override_download_unit}";
            } else {
                $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
            }

            DB::table('radcheck')->where('username', $customer->username)->where('created_by', $isp)->delete();
            DB::table('radreply')->where('username', $customer->username)->where('created_by', $isp)->delete();
            DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $isp)->delete();

            DB::table('radcheck')->insert([
                'username' => $customer->username, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $customer->password, 'created_by' => $isp,
            ]);

            DB::table('radreply')->insert([
                ['username' => $customer->username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $isp],
            ]);

            DB::table('radusergroup')->insert([
                'username' => $customer->username, 'groupname' => $radiusGroup, 'priority' => 1, 'created_by' => $isp,
            ]);

            $baseTime = Carbon::now();
            if ($package->validity_unit === 'Months') {
                if ($customer->status === 'off' || Carbon::now()->gt($baseTime)) {
                    $newExpiry = Carbon::now()->addMonths($package->validity);
                } else {
                    $newExpiry = $baseTime->addMonths($package->validity);
                }
            } else {
                $timelimit = match ($package->validity_unit) {
                    'Minutes' => $package->validity * 60,
                    'Hours' => $package->validity * 3600,
                    'Days' => $package->validity * 86400,
                    default => 0,
                };

                if ($customer->status === 'off' || Carbon::now()->gt($baseTime)) {
                    $newExpiry = Carbon::now()->addSeconds($timelimit);
                } else {
                    $newExpiry = $baseTime->addSeconds($timelimit);
                }
            }

            $customer->expiry = $newExpiry->toDateTimeString();
            $customer->status = 'on';
            $customer->save();

            $type = 'Hotspot';
            $amount = $package->price;
            self::processTransactionH($amount, $customer->id, $isp, $ref);

            // Award NetPoints for the purchase
            self::awardNetPoints($customer, $package, $amount, 'hotspot_purchase', $ref);

            // Send notification
            self::sendCustomerNotification($customer, 'Package-Renewed', [
                '{amount}' => number_format($amount, 2),
                '{expiry}' => $newExpiry->format('M d, Y H:i'),
            ]);
        });
    }

    // ============================================
    // PAYMENT HANDLING METHODS
    // ============================================

    public static function handlePayments($amount, $package, $customer, $transactionDate, $TransID, $isp, $type)
    {
        $amount = (int)$amount;
        $refNumber = $customer->account;

        if ($amount <= 0) return;

        // Determine notification type based on payment type
        $notificationType = $type === "MPESA" ? 'Mpesa-Payment' : 'Deposit-Balance';

        // Process the payment
        $result = self::applyPaymentAndRenew($customer, $amount, $package, $transactionDate, $TransID, $refNumber, $isp);

        // Send notification using new system
        self::sendCustomerNotification($customer, $notificationType, [
            '{amount}' => number_format($amount, 2),
            '{ref}' => $TransID,
            '{new_balance}' => number_format($customer->balance, 2),
            '{message}' => $result['message'] ?? '',
        ]);
    }

    public static function applyPaymentAndRenew($customer, $amount, $package, $transactionDate, $TransID, $refNumber, $isp)
    {
        $prevBalance = (int)$customer->balance;
        $charges = (int)$customer->charges;
        $packagePrice = (int)$package->price;

        Log::info("applyPaymentAndRenew START", [
            'customer_id' => $customer->id,
            'amount' => $amount,
            'packagePrice' => $packagePrice,
            'prevBalance' => $prevBalance,
            'charges' => $charges,
            'status' => $customer->status,
            'is_extended' => $customer->is_extended
        ]);

        // Step 1: Deduct charges first
        if ($charges > 0) {
            if ($amount >= $charges) {
                $amount -= $charges;
                $customer->charges = 0;
                $customer->save();
                Log::info("Charges deducted", ['remaining_amount' => $amount]);
            } else {
                $customer->charges -= $amount;
                $customer->save();
                Log::info("Partial charges paid", ['remaining_charges' => $customer->charges]);
                return ['message' => 'Partial charges payment received.'];
            }
        }

        // Step 2: Clear any debt
        if ($prevBalance < 0) {
            $owed = abs($prevBalance);
            if ($amount >= $owed) {
                $amount -= $owed;
                $customer->balance = 0;
                $customer->save();
                Log::info("Debt cleared", ['remaining_amount' => $amount]);
            } else {
                $customer->balance += $amount;
                $customer->save();
                Log::info("Partial debt paid", ['new_balance' => $customer->balance]);
                return ['message' => 'Partial debt payment received.'];
            }
        }

        // Step 3: Check if customer needs activation (OFF or EXTENDED)
        if (($customer->is_extended == 1 || $customer->status === 'off') && $amount >= $packagePrice) {

            // Calculate final balance: current + deposit - package price
            $newBalance = (int)$customer->balance + $amount - $packagePrice;

            Log::info("Activating customer", [
                'current_balance' => $customer->balance,
                'deposit' => $amount,
                'package_price' => $packagePrice,
                'new_balance' => $newBalance
            ]);

            // Set the new balance BEFORE activation
            $customer->balance = $newBalance;
            $customer->save();

            // Refresh to make sure we have latest
            $customer->refresh();

            Log::info("Balance after save", ['balance' => $customer->balance]);

            // Activate WITHOUT deducting again (pass null for packagePrice)
            self::activateWithDepositm($customer->id, null);

            // Process invoice and transaction
            try {
                $invoice = self::generateInvoiceP($customer, 'PPPoE', $packagePrice);
                $invoicePayment = self::recordInvoicePaymentP($customer, $invoice, $packagePrice);
                self::updateInvoiceStatusP($invoice);

                self::processTransactionP(
                    $invoicePayment,
                    $customer->id,
                    $isp,
                    $refNumber,
                    $TransID,
                    $transactionDate,
                    $customer,
                    $package
                );

                // Award NetPoints
                self::awardNetPoints($customer, $package, $packagePrice, 'pppoe_purchase', $TransID);

            } catch (\Exception $e) {
                Log::error('Failed to process transaction records', [
                    'customer_id' => $customer->id,
                    'error' => $e->getMessage()
                ]);
            }

            return ['message' => 'Package renewed successfully.'];
        }

        // Step 4: Customer is already ON - just top up balance
        $customer->balance += $amount;
        $customer->save();

        Log::info("Balance topped up", ['new_balance' => $customer->balance]);

        return ['message' => 'Balance topped up.'];
    }

    // ============================================
    // PAYMENT GATEWAY METHODS
    // ============================================

    public static function getOptimizedPaymentGateway($user_id, $paymentType)
    {
        $cacheKey = "payment_gateway_fast_{$user_id}_{$paymentType}";

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $user = DB::table('users')
            ->select(['id', 'hotspot_pay', 'pppoe_pay', 'payment_settings'])
            ->where('id', $user_id)
            ->first();

        if (!$user) {
            Log::error("User not found for payment gateway", ['user_id' => $user_id]);
            return ['success' => false, 'message' => 'User not found'];
        }

        $gateway = '';
        switch ($paymentType) {
            case 'Hotspot':
                $gateway = $user->hotspot_pay;
                break;
            case 'PPPoE':
                $gateway = $user->pppoe_pay;
                break;
        }

        $companySettings = json_decode($user->payment_settings, true) ?: [];

        $adminSettings = [];
        $adminId = 1;

        $needsAdminSettings = false;

        if (($gateway === 'bank' && ($companySettings['bank']['is_system_api_enabled'] ?? 'off') === 'on') ||
            ($gateway === 'paybill' && ($companySettings['paybill']['is_system_api_enabled'] ?? 'off') === 'on') ||
            ($gateway === 'till' && ($companySettings['till']['is_system_api_enabled'] ?? 'off') === 'on')) {
            $needsAdminSettings = true;
        }

        if ($needsAdminSettings) {
            $admin = DB::table('users')
                ->select(['payment_settings'])
                ->where('id', $adminId)
                ->first();

            if ($admin) {
                $adminSettings = json_decode($admin->payment_settings, true) ?: [];
            }
        }

        $paymentDetails = [];

        switch ($gateway) {
            case 'mpesa':
                $paymentDetails = [
                    'key' => $companySettings['mpesa']['key'] ?? '',
                    'secret' => $companySettings['mpesa']['secret'] ?? '',
                    'shortcode' => $companySettings['mpesa']['shortcode'] ?? '',
                    'passkey' => $companySettings['mpesa']['passkey'] ?? '',
                    'partyB' => $companySettings['mpesa']['shortcode'] ?? '',
                    'mode' => 'mpesa',
                    'TransType' => ($companySettings['mpesa']['shortcode_type'] ?? '') === 'paybill'
                        ? 'CustomerPayBillOnline'
                        : 'CustomerBuyGoodsOnline',
                ];
                break;

            case 'bank':
                $api = $companySettings['bank']['is_system_api_enabled'] ?? 'off';
                if ($api === 'on' && !empty($adminSettings)) {
                    $paymentDetails = [
                        'key' => $adminSettings['paybill_bank']['key'] ?? '',
                        'secret' => $adminSettings['paybill_bank']['secret'] ?? '',
                        'shortcode' => $adminSettings['paybill_bank']['shortcode'] ?? '',
                        'passkey' => $adminSettings['paybill_bank']['passkey'] ?? '',
                        'partyB' => $companySettings['bank']['paybill'] ?? '',
                        'ref' => $companySettings['bank']['account'] ?? '',
                        'TransType' => 'CustomerPayBillOnline',
                    ];
                } else {
                    $paymentDetails = [
                        'key' => $companySettings['mpesa']['key'] ?? '',
                        'secret' => $companySettings['mpesa']['secret'] ?? '',
                        'shortcode' => $companySettings['mpesa']['shortcode'] ?? '',
                        'passkey' => $companySettings['mpesa']['passkey'] ?? '',
                        'partyB' => $companySettings['bank']['paybill'] ?? '',
                        'ref' => $companySettings['bank']['account'] ?? '',
                        'TransType' => 'CustomerPayBillOnline',
                    ];
                }
                break;

            case 'paybill':
                $api = $companySettings['paybill']['is_system_api_enabled'] ?? 'off';
                if ($api === 'on' && !empty($adminSettings)) {
                    $paymentDetails = [
                        'key' => $adminSettings['paybill_bank']['key'] ?? '',
                        'secret' => $adminSettings['paybill_bank']['secret'] ?? '',
                        'shortcode' => $adminSettings['paybill_bank']['shortcode'] ?? '',
                        'passkey' => $adminSettings['paybill_bank']['passkey'] ?? '',
                        'partyB' => $companySettings['paybill']['paybill'] ?? '',
                        'ref' => $companySettings['paybill']['account'] ?? '',
                        'TransType' => 'CustomerPayBillOnline',
                    ];
                } else {
                    $paymentDetails = [
                        'key' => $companySettings['mpesa']['key'] ?? '',
                        'secret' => $companySettings['mpesa']['secret'] ?? '',
                        'shortcode' => $companySettings['mpesa']['shortcode'] ?? '',
                        'passkey' => $companySettings['mpesa']['passkey'] ?? '',
                        'partyB' => $companySettings['paybill']['paybill'] ?? '',
                        'ref' => $companySettings['paybill']['account'] ?? '',
                        'TransType' => 'CustomerPayBillOnline',
                    ];
                }
                break;

            case 'till':
                $api = $companySettings['till']['is_system_api_enabled'] ?? 'off';
                if ($api === 'on' && !empty($adminSettings)) {
                    $paymentDetails = [
                        'key' => $adminSettings['till']['key'] ?? '',
                        'secret' => $adminSettings['till']['secret'] ?? '',
                        'shortcode' => $adminSettings['till']['shortcode'] ?? '',
                        'passkey' => $adminSettings['till']['passkey'] ?? '',
                        'partyB' => $companySettings['till']['till'] ?? '',
                        'ref' => $companySettings['till']['account'] ?? '',
                        'TransType' => 'CustomerBuyGoodsOnline',
                    ];
                } else {
                    $paymentDetails = [
                        'key' => $companySettings['mpesa']['key'] ?? '',
                        'secret' => $companySettings['mpesa']['secret'] ?? '',
                        'shortcode' => $companySettings['mpesa']['shortcode'] ?? '',
                        'passkey' => $companySettings['mpesa']['passkey'] ?? '',
                        'partyB' => $companySettings['till']['till'] ?? '',
                        'ref' => $companySettings['till']['account'] ?? '',
                        'TransType' => 'CustomerBuyGoodsOnline',
                    ];
                }
                break;
        }

        Cache::put($cacheKey, $paymentDetails, 300);

        return $paymentDetails;
    }

    public static function fastInitiateSTKPush($account, $phone, $amount, $user_id, $paymentType)
    {
        Log::info("User ID: " . $user_id);
        try {
            $settings = self::getOptimizedPaymentGateway($user_id, $paymentType);
            Log::info($settings);
            if (!isset($settings['key'], $settings['secret'], $settings['shortcode'], $settings['passkey'])) {
                Log::error("Incomplete payment settings", [
                    'user_id' => $user_id,
                    'payment_type' => $paymentType,
                    'settings' => $settings
                ]);
                return ['success' => false, 'message' => 'Incomplete payment settings.'];
            }

            $ref = $settings['ref'] ?? null;
            if (($settings['mode'] ?? '') === 'mpesa') {
                $ref = $account;
            }

            $consumerKey = $settings['key'];
            $consumerSecret = $settings['secret'];

            $tokenUrl = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, $tokenUrl);
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf8']);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_HEADER, false);
            curl_setopt($curl, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_TIMEOUT, 30);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            curl_close($curl);

            if ($error || $httpCode != 200) {
                Log::error("Failed to get access token", [
                    'error' => $error,
                    'http_code' => $httpCode,
                    'response' => $response
                ]);
                return ['success' => false, 'message' => 'Failed to get access token.'];
            }

            $tokenData = json_decode($response, true);
            $access_token = $tokenData['access_token'] ?? null;

            if (!$access_token) {
                Log::error("Invalid access token response", ['response' => $response]);
                return ['success' => false, 'message' => 'Invalid access token response.'];
            }

            $stk_url = 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
            $PartyA = $phone;
            $PartyB = $settings['partyB'];
            $AccountReference = $ref ?? $account;
            $TransactionDesc = 'Payment';
            $Amount = (int)$amount;
            $BusinessShortCode = $settings['shortcode'];
            $Passkey = $settings['passkey'];
            $Timestamp = date("YmdHis", time());
            $Password = base64_encode($BusinessShortCode . $Passkey . $Timestamp);
            $CallBackURL = 'https://app.radiaxisp.com/api/hs/mpesa-callback';

            $curl_post_data = [
                'BusinessShortCode' => $BusinessShortCode,
                'Password' => $Password,
                'Timestamp' => $Timestamp,
                'TransactionType' => $settings['TransType'] ?? 'CustomerPayBillOnline',
                'Amount' => $Amount,
                'PartyA' => $PartyA,
                'PartyB' => $PartyB,
                'PhoneNumber' => $PartyA,
                'CallBackURL' => $CallBackURL,
                'AccountReference' => $AccountReference,
                'TransactionDesc' => $TransactionDesc
            ];

            $data_string = json_encode($curl_post_data);

            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, $stk_url);
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token
            ]);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_TIMEOUT, 30);

            $curl_response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            curl_close($curl);

            if ($error || $httpCode >= 400) {
                Log::error("STK push failed", [
                    'error' => $error,
                    'http_code' => $httpCode,
                    'response' => $curl_response
                ]);
                return ['success' => false, 'message' => 'STK push request failed.'];
            }

            $mpesaResponse = json_decode($curl_response);

            Log::info('Optimized STK Push', [
                'user_id' => $user_id,
                'payment_type' => $paymentType,
                'checkout_request_id' => $mpesaResponse->CheckoutRequestID ?? null
            ]);

            return $mpesaResponse;
        } catch (\Exception $e) {
            Log::error('Exception in fastInitiateSTKPush', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => $user_id,
                'payment_type' => $paymentType
            ]);

            return ['success' => false, 'message' => 'Payment processing failed.'];
        }
    }

    public static function fastMpesaQuery($ref, $user_id, $paymentType)
    {
        $settings = self::getOptimizedPaymentGateway($user_id, $paymentType);
        if (!isset($settings['key'], $settings['secret'], $settings['shortcode'], $settings['passkey'])) {
            return ['success' => false, 'message' => 'Incomplete payment settings.'];
        }

        $timestamp = Carbon::rawParse('now')->format('YmdHis');
        $password = base64_encode($settings['shortcode'] . $settings['passkey'] . $timestamp);
        $consumerKey = $settings['key'];
        $consumerSecret = $settings['secret'];

        $tokenUrl = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $tokenUrl);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf8']);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error || $httpCode != 200) {
            Log::error("Failed to get access token", [
                'error' => $error,
                'http_code' => $httpCode,
                'response' => $response
            ]);
            return ['success' => false, 'message' => 'Failed to get access token.'];
        }

        $tokenData = json_decode($response, true);
        $access_token = $tokenData['access_token'] ?? null;

        if (!$access_token) {
            Log::error("Invalid access token response", ['response' => $response]);
            return ['success' => false, 'message' => 'Invalid access token response.'];
        }

        $stkQueryData = [
            "BusinessShortCode" => $settings['shortcode'],
            "Password" => $password,
            "Timestamp" => $timestamp,
            "CheckoutRequestID" => $ref
        ];
        $url = "https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($stkQueryData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        return $data;
    }

    public static function prewarmPaymentGatewayCache()
    {
        $users = DB::table('users')
            ->whereNotNull('payment_settings')
            ->select(['id'])
            ->get();

        $count = 0;

        foreach ($users as $user) {
            self::getOptimizedPaymentGateway($user->id, 'Hotspot');
            self::getOptimizedPaymentGateway($user->id, 'PPPoE');
            $count++;
        }

        return [
            'success' => true,
            'message' => "Pre-warmed cache for {$count} users"
        ];
    }

    // ============================================
    // CHILDREN EXPIRY UPDATE
    // ============================================

    public static function updateChildrenExpiry($parent)
    {
        $children = Customer::where('parent_id', $parent->id)
            ->where('inherit_expiry', true)
            ->get();

        foreach ($children as $child) {
            $child->expiry = $parent->expiry;
            $child->extension_start = $parent->extension_start;
            $child->extension_expiry = $parent->extension_expiry;
            $child->is_extended = $parent->is_extended;
            $child->status = $parent->status;
            $child->save();

            self::editExpiry($child->id);
        }
    }
}