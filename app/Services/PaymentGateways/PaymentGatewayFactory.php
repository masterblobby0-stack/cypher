<?php

namespace App\Services\PaymentGateways;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentGatewayFactory
{
    public static function getAllSettings(int $createdBy): array
    {
        return DB::table('company_payment_settings')
            ->where('created_by', $createdBy)
            ->pluck('value', 'name')
            ->toArray();
    }
    
    public static function getEnabledHotspotGateways(int $createdBy): array
    {
        $gateways = [];
        
        try {
            $settings = self::getAllSettings($createdBy);
            
            if (empty($settings)) {
                return [];
            }
            
            $hasMpesa = false;
            $mpesaDetails = [];
            
            // Check M-Pesa Till
            if (($settings['is_mpesa_till_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_till_mode'] ?? 'both');
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['till'] = true;
                }
            }
            
            // Check M-Pesa Bank
            if (($settings['is_mpesa_bank_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_bank_mode'] ?? 'both');
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['bank'] = true;
                }
            }
            
            // Check M-Pesa Paybill
            if (($settings['is_mpesa_paybill_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_paybill_mode'] ?? 'both');
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['paybill'] = true;
                }
            }
            
            // Check M-Pesa Business (Own API)
            if (($settings['is_mpesa_enabled'] ?? 'off') === 'on') {
                $mode = strtolower($settings['mpesa_mode'] ?? 'both');
                if (in_array($mode, ['hotspot', 'both'])) {
                    $hasMpesa = true;
                    $mpesaDetails['business'] = true;
                }
            }
            
            if ($hasMpesa) {
                $gateways['mpesa'] = array_merge(['enabled' => true], $mpesaDetails);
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
                }
            }
            
        } catch (\Exception $e) {
            Log::error("PaymentGatewayFactory error: " . $e->getMessage());
        }
        
        return $gateways;
    }
    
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
                ];
                
            case 'bank':
                if (($settings['is_mpesa_bank_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_bank_mode'] ?? 'Both',
                    'paybill' => $settings['mpesa_bank_paybill'] ?? '',
                    'account' => $settings['mpesa_bank_account'] ?? '',
                ];
                
            case 'paybill':
                if (($settings['is_mpesa_paybill_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_paybill_mode'] ?? 'Both',
                    'paybill' => $settings['mpesa_paybill'] ?? '',
                    'account' => $settings['mpesa_paybill_account'] ?? '',
                ];
                
            case 'mpesa':
                if (($settings['is_mpesa_enabled'] ?? 'off') !== 'on') return [];
                return [
                    'enabled' => true,
                    'mode' => $settings['mpesa_mode'] ?? 'Both',
                    'key' => $settings['mpesa_key'] ?? '',
                    'secret' => $settings['mpesa_secret'] ?? '',
                    'shortcode' => $settings['mpesa_shortcode'] ?? '',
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
    
    public static function isGatewayEnabledForHotspot(string $gateway, int $createdBy): bool
    {
        $config = self::getGatewayConfig($gateway, $createdBy);
        if (empty($config)) return false;
        $mode = strtolower($config['mode'] ?? 'both');
        return in_array($mode, ['hotspot', 'both']);
    }
    
    public static function isGatewayEnabledForPPPoE(string $gateway, int $createdBy): bool
    {
        $config = self::getGatewayConfig($gateway, $createdBy);
        if (empty($config)) return false;
        $mode = strtolower($config['mode'] ?? 'both');
        return in_array($mode, ['pppoe', 'both']);
    }
    
    public static function getPaystack(int $createdBy): ?PaystackGateway
    {
        $config = self::getGatewayConfig('paystack', $createdBy);
        if (empty($config) || empty($config['secret_key'])) return null;
        return new PaystackGateway($config, $createdBy);
    }
    
    public static function clearCache(int $createdBy): void
    {
        // No caching
    }
}
