<?php
// app/Helpers/NotificationHelper.php

namespace App\Helpers;

use App\Models\Customer;
use App\Models\SmsAlert;
use App\Models\NotificationSetting;
use App\Models\Utility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class NotificationHelper
{
    /**
     * Send notification to customer based on type and settings
     * 
     * @param Customer $customer
     * @param string $notificationType
     * @param array $replacements Custom placeholder replacements
     * @param string|null $customMessage Override template message
     * @return array Result of send operation
     */
    public static function sendNotification(
        Customer $customer, 
        string $notificationType, 
        array $replacements = [],
        ?string $customMessage = null
    ): array {
        $createdBy = $customer->created_by;
        
        // Check if notification should be sent
        $settings = NotificationSetting::shouldSend($createdBy, $notificationType, $customer);
        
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
        
        // Get default template if not found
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
        
        // Build replacements
        $defaultReplacements = [
            '{username}' => $customer->username,
            '{fullname}' => $customer->fullname,
            '{account}' => $customer->account,
            '{contact}' => $customer->contact,
            '{email}' => $customer->email,
            '{package}' => $customer->package,
            '{expiry}' => $customer->expiry,
            '{balance}' => number_format($customer->balance, 2),
            '{status}' => $customer->status === 'on' ? 'Active' : 'Expired',
            '{company}' => $companySettings['company_name'] ?? 'Our Company',
            '{support}' => $companySettings['company_telephone'] ?? '',
            '{date}' => now()->format('M d, Y'),
            '{time}' => now()->format('H:i'),
        ];
        
        // Merge custom replacements (they override defaults)
        $allReplacements = array_merge($defaultReplacements, $replacements);
        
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
                        $result = self::sendWhatsApp($phone, $message, $createdBy);
                        if ($result) $channelsSent[] = 'whatsapp';
                        break;
                        
                    case 'email':
                        $result = self::sendEmail($customer->email, $notificationType, $message, $createdBy);
                        if ($result) $channelsSent[] = 'email';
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
     * Send SMS
     */
    protected static function sendSMS($phone, $message, $createdBy): bool
    {
        if (empty($message) || empty($phone)) {
            return false;
        }

        $settings = DB::table('settings')
            ->where('created_by', $createdBy)
            ->pluck('value', 'name')
            ->toArray();

        $smsUrl = $settings['sms_url'] ?? null;
        $senderId = $settings['sms_senderid'] ?? null;
        $apiToken = $settings['sms_apitoken'] ?? null;
        $partnerId = $settings['sms_patnerid'] ?? null;

        if (empty($smsUrl)) {
            return false;
        }

        // Build URL with replacements
        $replacements = [
            '[number]' => urlencode($phone),
            '[text]' => urlencode($message),
            '[apikey]' => urlencode($apiToken ?? ''),
            '[senderid]' => urlencode($senderId ?? ''),
            '[patnerid]' => urlencode($partnerId ?? ''),
        ];

        $finalUrl = str_replace(array_keys($replacements), array_values($replacements), $smsUrl);

        try {
            $response = Http::timeout(30)->get($finalUrl);
            Log::info("SMS sent to {$phone}", ['response' => $response->body()]);
            return $response->successful();
        } catch (\Exception $e) {
            Log::error("SMS send failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send WhatsApp
     */
    protected static function sendWhatsApp($phone, $message, $createdBy): bool
    {
        if (empty($message) || empty($phone)) {
            return false;
        }

        $settings = DB::table('settings')
            ->where('created_by', $createdBy)
            ->pluck('value', 'name')
            ->toArray();

        $waUrl = $settings['whatsapp_url'] ?? null;

        if (empty($waUrl)) {
            return false;
        }

        $finalUrl = str_replace(
            ['[number]', '[text]'],
            [urlencode($phone), urlencode($message)],
            $waUrl
        );

        try {
            $response = Http::timeout(30)->get($finalUrl);
            Log::info("WhatsApp sent to {$phone}", ['response' => $response->body()]);
            return $response->successful();
        } catch (\Exception $e) {
            Log::error("WhatsApp send failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Email (placeholder - implement based on your email setup)
     */
    protected static function sendEmail($email, $type, $message, $createdBy): bool
    {
        // Implement email sending logic here
        // This is a placeholder
        return false;
    }

    /**
     * Log notification for tracking
     */
    protected static function logNotification($customerId, $type, $channels, $message): void
    {
        try {
            DB::table('notification_logs')->insert([
                'customer_id' => $customerId,
                'notification_type' => $type,
                'channels' => json_encode($channels),
                'message' => substr($message, 0, 500),
                'sent_at' => now(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning("Failed to log notification: " . $e->getMessage());
        }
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
     * Send bulk notification to multiple customers
     */
    public static function sendBulkNotification(
        array $customerIds,
        string $notificationType,
        array $replacements = [],
        ?string $customMessage = null,
        int $delayBetweenSeconds = 2
    ): array {
        $results = [
            'total' => count($customerIds),
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        foreach ($customerIds as $index => $customerId) {
            $customer = Customer::find($customerId);
            
            if (!$customer) {
                $results['failed']++;
                continue;
            }

            $result = self::sendNotification($customer, $notificationType, $replacements, $customMessage);
            
            if ($result['success']) {
                $results['sent']++;
            } elseif ($result['message'] === 'Notification disabled by settings') {
                $results['skipped']++;
            } else {
                $results['failed']++;
            }

            // Delay between messages to avoid rate limiting
            if ($index < count($customerIds) - 1 && $delayBetweenSeconds > 0) {
                sleep($delayBetweenSeconds);
            }
        }

        return $results;
    }
}