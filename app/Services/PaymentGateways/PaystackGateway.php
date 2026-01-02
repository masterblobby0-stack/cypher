<?php
// app/Services/PaymentGateways/PaystackGateway.php

namespace App\Services\PaymentGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class PaystackGateway
{
    private const BASE_URL = 'https://api.paystack.co';
    
    private array $config;
    private int $createdBy;
    
    public function __construct(array $config, int $createdBy)
    {
        $this->config = $config;
        $this->createdBy = $createdBy;
    }
    
    /**
     * Initialize a Paystack transaction
     */
    public function initializePayment(array $data): array
    {
        if (empty($this->config['secret_key'])) {
            return ['success' => false, 'message' => 'Paystack is not configured'];
        }
        
        $reference = $data['reference'] ?? $this->generateReference();
        $currency = strtoupper($data['currency'] ?? $this->config['currency'] ?? 'KES');
        
        $payload = [
            'email' => $data['email'],
            'amount' => (int) ($data['amount'] * 100), // Convert to lowest denomination
            'currency' => $currency,
            'reference' => $reference,
            'callback_url' => $data['callback_url'] ?? null,
            'metadata' => [
                'customer_id' => $data['customer_id'] ?? null,
                'package_id' => $data['package_id'] ?? null,
                'mac_address' => $data['mac_address'] ?? null,
                'nas_ip' => $data['nas_ip'] ?? null,
                'created_by' => $this->createdBy,
                'payment_type' => $data['payment_type'] ?? 'Hotspot',
            ]
        ];
        
        // Add phone for mobile money
        if (!empty($data['phone'])) {
            $payload['metadata']['phone'] = $data['phone'];
        }
        
        Log::info('Paystack: Initializing payment', ['reference' => $reference]);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->config['secret_key'],
                'Content-Type' => 'application/json',
            ])->post(self::BASE_URL . '/transaction/initialize', $payload);
            
            $result = $response->json();
            
            if ($response->successful() && ($result['status'] ?? false)) {
                Log::info('Paystack: Payment initialized', ['reference' => $reference]);
                
                return [
                    'success' => true,
                    'reference' => $reference,
                    'access_code' => $result['data']['access_code'],
                    'authorization_url' => $result['data']['authorization_url'],
                ];
            }
            
            Log::error('Paystack: Init failed', ['response' => $result]);
            return ['success' => false, 'message' => $result['message'] ?? 'Failed to initialize payment'];
            
        } catch (\Exception $e) {
            Log::error('Paystack: Exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Payment service unavailable'];
        }
    }
    
    /**
     * Verify a Paystack transaction
     */
    public function verifyPayment(string $reference): array
    {
        if (empty($this->config['secret_key'])) {
            return ['success' => false, 'message' => 'Paystack is not configured'];
        }
        
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->config['secret_key'],
            ])->get(self::BASE_URL . '/transaction/verify/' . $reference);
            
            $result = $response->json();
            
            if ($response->successful() && ($result['status'] ?? false)) {
                $data = $result['data'];
                
                if ($data['status'] === 'success') {
                    return [
                        'success' => true,
                        'status' => 'success',
                        'reference' => $reference,
                        'amount' => $data['amount'] / 100,
                        'currency' => $data['currency'],
                        'metadata' => $data['metadata'] ?? [],
                    ];
                }
                
                return [
                    'success' => false,
                    'status' => $data['status'],
                    'message' => $data['gateway_response'] ?? 'Payment not successful'
                ];
            }
            
            return ['success' => false, 'message' => $result['message'] ?? 'Could not verify payment'];
            
        } catch (\Exception $e) {
            Log::error('Paystack: Verify exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Could not verify payment'];
        }
    }
    
    /**
     * Generate unique reference
     */
    private function generateReference(): string
    {
        return 'TXN_' . strtoupper(bin2hex(random_bytes(8))) . '_' . time();
    }
    
    /**
     * Get public key for frontend
     */
    public function getPublicKey(): ?string
    {
        return $this->config['public_key'] ?? null;
    }
    
    /**
     * Get configured currency
     */
    public function getCurrency(): string
    {
        return $this->config['currency'] ?? 'KES';
    }
}