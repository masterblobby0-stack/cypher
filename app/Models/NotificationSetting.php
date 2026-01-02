<?php
// app/Models/NotificationSetting.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class NotificationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'notification_type',
        'sms_enabled',
        'whatsapp_enabled',
        'email_enabled',
        'service_filter',
        'status_filter',
        'send_after',
        'send_before',
        'send_days',
        'is_enabled',
    ];

    protected $casts = [
        'sms_enabled' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'email_enabled' => 'boolean',
        'is_enabled' => 'boolean',
        'status_filter' => 'array',
        'send_days' => 'array',
    ];

    // Default notification types with descriptions
    public static $notificationTypes = [
        'New-User' => [
            'name' => 'Welcome Message',
            'description' => 'Sent when a new customer is created',
            'category' => 'account',
            'default_enabled' => true,
        ],
        'Deposit-Balance' => [
            'name' => 'Deposit Received',
            'description' => 'Sent when cash is deposited to customer account',
            'category' => 'payment',
            'default_enabled' => true,
        ],
        'Mpesa-Payment' => [
            'name' => 'M-Pesa Payment',
            'description' => 'Sent when M-Pesa payment is received',
            'category' => 'payment',
            'default_enabled' => true,
        ],
        'Package-Renewed' => [
            'name' => 'Package Renewed',
            'description' => 'Sent when subscription is renewed',
            'category' => 'subscription',
            'default_enabled' => true,
        ],
        'User-Expired' => [
            'name' => 'Subscription Expired',
            'description' => 'Sent when customer subscription expires',
            'category' => 'subscription',
            'default_enabled' => true,
        ],
        'Expiry-Notice' => [
            'name' => 'Expiry Reminder',
            'description' => 'Sent before subscription expires (reminder)',
            'category' => 'subscription',
            'default_enabled' => true,
        ],
        'Package-Changed' => [
            'name' => 'Package Changed',
            'description' => 'Sent when customer package is changed',
            'category' => 'subscription',
            'default_enabled' => false,
        ],
        'Account-Suspended' => [
            'name' => 'Account Suspended',
            'description' => 'Sent when customer account is suspended',
            'category' => 'account',
            'default_enabled' => true,
        ],
        'Account-Activated' => [
            'name' => 'Account Activated',
            'description' => 'Sent when customer account is activated/unsuspended',
            'category' => 'account',
            'default_enabled' => true,
        ],
        'Low-Balance' => [
            'name' => 'Low Balance Warning',
            'description' => 'Sent when customer balance is low',
            'category' => 'payment',
            'default_enabled' => false,
        ],
        'Invoice-Generated' => [
            'name' => 'Invoice Generated',
            'description' => 'Sent when a new invoice is created',
            'category' => 'billing',
            'default_enabled' => false,
        ],
        'Payment-Receipt' => [
            'name' => 'Payment Receipt',
            'description' => 'Detailed receipt after payment',
            'category' => 'payment',
            'default_enabled' => false,
        ],
        'FUP-Warning' => [
            'name' => 'FUP Warning',
            'description' => 'Sent when customer approaches data limit',
            'category' => 'usage',
            'default_enabled' => true,
        ],
        'FUP-Throttled' => [
            'name' => 'FUP Throttled',
            'description' => 'Sent when customer speed is reduced due to FUP',
            'category' => 'usage',
            'default_enabled' => true,
        ],
        'Data-Exhausted' => [
            'name' => 'Data Exhausted',
            'description' => 'Sent when customer data limit is exhausted',
            'category' => 'usage',
            'default_enabled' => true,
        ],
    ];

    /**
     * Get settings for a specific notification type
     */
    public static function getSettings($createdBy, $notificationType)
    {
        $cacheKey = "notification_settings_{$createdBy}_{$notificationType}";
        
        return Cache::remember($cacheKey, 300, function () use ($createdBy, $notificationType) {
            $setting = self::where('created_by', $createdBy)
                ->where('notification_type', $notificationType)
                ->first();
            
            if (!$setting) {
                // Return default settings
                $defaults = self::$notificationTypes[$notificationType] ?? [];
                return (object) [
                    'is_enabled' => $defaults['default_enabled'] ?? true,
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
            
            return $setting;
        });
    }

    /**
     * Check if notification should be sent
     */
    public static function shouldSend($createdBy, $notificationType, $customer = null)
    {
        $settings = self::getSettings($createdBy, $notificationType);
        
        // Check if globally enabled
        if (!$settings->is_enabled) {
            return ['send' => false, 'channels' => []];
        }
        
        // Check service filter
        if ($customer && $settings->service_filter !== 'all') {
            $customerService = strtolower($customer->service ?? '');
            if (stripos($customerService, $settings->service_filter) === false) {
                return ['send' => false, 'channels' => []];
            }
        }
        
        // Check status filter
        if ($customer && !empty($settings->status_filter)) {
            $customerStatus = $customer->status === 'on' ? 'active' : 'expired';
            if ($customer->is_suspended) $customerStatus = 'suspended';
            if (!$customer->is_active) $customerStatus = 'disabled';
            
            if (!in_array($customerStatus, $settings->status_filter)) {
                return ['send' => false, 'channels' => []];
            }
        }
        
        // Check time restrictions
        if ($settings->send_after || $settings->send_before) {
            $currentTime = now()->format('H:i:s');
            
            if ($settings->send_after && $currentTime < $settings->send_after) {
                return ['send' => false, 'channels' => []];
            }
            
            if ($settings->send_before && $currentTime > $settings->send_before) {
                return ['send' => false, 'channels' => []];
            }
        }
        
        // Check day restrictions
        if (!empty($settings->send_days)) {
            $currentDay = strtolower(now()->format('l'));
            if (!in_array($currentDay, $settings->send_days)) {
                return ['send' => false, 'channels' => []];
            }
        }
        
        // Build active channels
        $channels = [];
        if ($settings->sms_enabled) $channels[] = 'sms';
        if ($settings->whatsapp_enabled) $channels[] = 'whatsapp';
        if ($settings->email_enabled) $channels[] = 'email';
        
        return [
            'send' => count($channels) > 0,
            'channels' => $channels,
        ];
    }

    /**
     * Clear cache when settings are updated
     */
    protected static function boot()
    {
        parent::boot();
        
        static::saved(function ($model) {
            Cache::forget("notification_settings_{$model->created_by}_{$model->notification_type}");
        });
        
        static::deleted(function ($model) {
            Cache::forget("notification_settings_{$model->created_by}_{$model->notification_type}");
        });
    }

    /**
     * Initialize default settings for a new user
     */
    public static function initializeDefaults($userId)
    {
        foreach (self::$notificationTypes as $type => $config) {
            self::firstOrCreate(
                ['created_by' => $userId, 'notification_type' => $type],
                [
                    'is_enabled' => $config['default_enabled'] ?? true,
                    'sms_enabled' => true,
                    'whatsapp_enabled' => true,
                    'email_enabled' => false,
                    'service_filter' => 'all',
                ]
            );
        }
    }
}