<?php

namespace App\Services\PaymentGateways;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentGatewayFactory
{
    /**
     * Get all payment settings for a user
     */
    public static function getAllSettings(int $createdBy): array
    {
        return DB::table('company_payment_settings')
            ->where('created_by', $createdBy)
            ->pluck('value', 'name')
            ->toArray();
    }
    
    /**
     * Get all enabled gateways for hotspot - MAIN METHOD
     */
    public static function getEnabledHotspotGateways(int $createdBy): array
    {
        $gateways = [];
        
        try {
            $settings = self::getAllSettings($createdBy);
            
            Log::info("PaymentGatewayFactory: Checking user {$createdBy}, settings count: " . count($settings));
            
            if (empty($settings)) {
                Log::warning("PaymentGatewayFactory: No settings found for user {$createdBy}");
                return [];
            }
            
            $hasMpesa = false;
            $mpesaDetails = [];
            
            // Check M-Pesa Till
            if (($settings['is_mpesa_till_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_till_mode'] ?? 'both');
                Log::info("PaymentGatewayFactory: Till enabled, mode: {$mode}");
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['till'] = true;
                    Log::info("PaymentGatewayFactory: M-Pesa TILL enabled for hotspot");
                }
            }
            
            // Check M-Pesa Bank
            if (($settings['is_mpesa_bank_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_bank_mode'] ?? 'both');
                Log::info("PaymentGatewayFactory: Bank enabled, mode: {$mode}");
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['bank'] = true;
                    Log::info("PaymentGatewayFactory: M-Pesa BANK enabled for hotspot");
                }
            }
            
            // Check M-Pesa Paybill
            if (($settings['is_mpesa_paybill_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_paybill_mode'] ?? 'both');
                Log::info("PaymentGatewayFactory: Paybill enabled, mode: {$mode}");
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['paybill'] = true;
                    Log::info("PaymentGatewayFactory: M-Pesa PAYBILL enabled for hotspot");
                }
            }
            
            // Check M-Pesa Business (Own API)
            if (($settings['is_mpesa_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_mode'] ?? 'both');
                Log::info("PaymentGatewayFactory: Business MPesa enabled, mode: {$mode}");
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['business'] = true;
                    Log::info("PaymentGatewayFactory: M-Pesa BUSINESS enabled for hotspot");
                }
            }
            
            if ($hasMpesa) {
                $gateways['mpesa'] = array_merge(['enabled' => true], $mpesaDetails);
                Log::info("PaymentGatewayFactory: M-Pesa gateway added", $gateways['mpesa']);
            }
            
            // Check Paystack
            if (($settings['is_paystack_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['paystack_mode'] ?? 'both');
                if (in_array($mode, ['hotspot', 'both'])) {
                    $gateways['paystack'] = [
                        'enabled' => true,
                        'public_key' => $settings['paystack_public_key'] ?? '',
                        'secret_key' => $settings['paystack_secret_key'] ?? '',
                        'currency' => $settings['paystack_currency'] ?? 'KES',
                    ];
                    Log::info("PaymentGatewayFactory: Paystack enabled for hotspot");
                }
            }
            
            // Check ZenoPay
            if (($settings['is_zenopay_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['zenopay_mode'] ?? 'both');
                if (in_array($mode, ['hotspot', 'both'])) {
                    $gateways['zenopay'] = [
                        'enabled' => true,
                        'api_key' => $settings['zenopay_api_key'] ?? '',
                        'account_id' => $settings['zenopay_account_id'] ?? '',
                    ];
                    Log::info("PaymentGatewayFactory: ZenoPay enabled for hotspot");
                }
            }
            
            Log::info("PaymentGatewayFactory: Final gateways for user {$createdBy}: " . json_encode(array_keys($gateways)));
            
        } catch (\Exception $e) {
            Log::error("PaymentGatewayFactory error: " . $e->getMessage());
        }
        
        return $gateways;
    }
    
    /**
     * Get gateway configuration
     */
    public static function getGatewayConfig(string $gateway, int $createdBy): array
    {
        $settings = self::getAllSettings($createdBy);
        
        if (empty($settings)) {
            return [];
        }
        
        switch ($gateway) {
            case 'till':
                if (($settings['is_mpesa_till_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_till_mode'] ?? 'Both',
                    'till' => $settings['mpesa_till'] ?? '',
                    'account' => $settings['mpesa_till_account'] ?? '',
                    'is_system_api' => ($settings['is_system_mpesa_till_api_enabled'] ?? 'on') === 'on',
                ];
                
            case 'bank':
                if (($settings['is_mpesa_bank_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_bank_mode'] ?? 'Both',
                    'paybill' => $settings['mpesa_bank_paybill'] ?? '',
                    'account' => $settings['mpesa_bank_account'] ?? '',
                    'is_system_api' => ($settings['is_system_mpesa_api_enabled'] ?? 'on') === 'on',
                ];
                
            case 'paybill':
                if (($settings['is_mpesa_paybill_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_paybill_mode'] ?? 'Both',
                    'paybill' => $settings['mpesa_paybill'] ?? '',
                    'account' => $settings['mpesa_paybill_account'] ?? '',
                    'is_system_api' => ($settings['is_system_mpesa_paybill_api_enabled'] ?? 'on') === 'on',
                ];
                
            case 'mpesa':
                if (($settings['is_mpesa_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_mode'] ?? 'Both',
                    'key' => $settings['mpesa_key'] ?? '',
                    'secret' => $settings['mpesa_secret'] ?? '',
                    'shortcode' => $settings['mpesa_shortcode'] ?? '',
                    'shortcode_type' => $settings['mpesa_shortcode_type'] ?? 'paybill',
                    'passkey' => $settings['mpesa_passkey'] ?? '',
                ];
                
            case 'paystack':
                if (($settings['is_paystack_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['paystack_mode'] ?? 'Both',
                    'public_key' => $settings['paystack_public_key'] ?? '',
                    'secret_key' => $settings['paystack_secret_key'] ?? '',
                    'currency' => $settings['paystack_currency'] ?? 'KES',
                ];
                
            case 'zenopay':
                if (($settings['is_zenopay_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['zenopay_mode'] ?? 'Both',
                    'api_key' => $settings['zenopay_api_key'] ?? '',
                    'account_id' => $settings['zenopay_account_id'] ?? '',
                ];
                
            default:
                return [];
        }
    }
    
    /**
     * Check if gateway is enabled for hotspot
     */
    public static function isGatewayEnabledForHotspot(string $gateway, int $createdBy): bool
    {
        $config = self::getGatewayConfig($gateway, $createdBy);
        
        if (empty($config) || !($config['enabled'] ?? false)) {
            return false;
        }
        
        $mode = strtolower($config['mode'] ?? 'both');
        return in_array($mode, ['hotspot', 'both']);
    }
    
    /**
     * Check if gateway is enabled for PPPoE
     */
    public static function isGatewayEnabledForPPPoE(string $gateway, int $createdBy): bool
    {
        $config = self::getGatewayConfig($gateway, $createdBy);
        
        if (empty($config) || !($config['enabled'] ?? false)) {
            return false;
        }
        
        $mode = strtolower($config['mode'] ?? 'both');
        return in_array($mode, ['pppoe', 'both']);
    }
    
    /**
     * Get Paystack gateway instance
     */
    public static function getPaystack(int $createdBy): ?PaystackGateway
    {
        $config = self::getGatewayConfig('paystack', $createdBy);
        
        if (empty($config) || empty($config['secret_key'])) {
            return null;
        }
        
        return new PaystackGateway($config, $createdBy);
    }
    
    /**
     * Get primary M-Pesa gateway type for a user
     */
    public static function getPrimaryMpesaGateway(int $createdBy): ?string
    {
        // Priority: business API > bank > paybill > till
        $priority = ['mpesa', 'bank', 'paybill', 'till'];
        
        foreach ($priority as $gateway) {
            if (self::isGatewayEnabledForHotspot($gateway, $createdBy)) {
                return $gateway;
            }
        }
        
        return null;
    }
    
    /**
     * Clear cache (not used currently)
     */
    public static function clearCache(int $createdBy): void
    {
        // No caching in this version
    }
}