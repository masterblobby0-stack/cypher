<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OtpHelper
{
    /**
     * OTP Types for different purposes
     */
    const TYPE_PAYMENT_SETTINGS = 'payment_settings';
    const TYPE_PASSWORD_RESET = 'password_reset';
    const TYPE_TWO_FACTOR = '2fa';
    const TYPE_ACCOUNT_VERIFICATION = 'account_verification';
    const TYPE_WITHDRAWAL = 'withdrawal';
    const TYPE_LOGIN = 'login';

    /**
     * Configuration for each OTP type
     */
    private static function getConfig(string $type): array
    {
        $appName = config('app.name', 'RadiAX ISP');
        
        $configs = [
            self::TYPE_PAYMENT_SETTINGS => [
                'expiry' => 600, // 10 minutes
                'max_attempts' => 3,
                'rate_limit' => 3,
                'rate_limit_window' => 600,
                'cooldown' => 60, // 1 minute between requests
                'verification_token_expiry' => 300, // 5 minutes
                'label' => 'Payment Settings',
            ],
            self::TYPE_PASSWORD_RESET => [
                'expiry' => 900, // 15 minutes
                'max_attempts' => 3,
                'rate_limit' => 5,
                'rate_limit_window' => 3600,
                'cooldown' => 60,
                'verification_token_expiry' => 900,
                'label' => 'Password Reset',
            ],
            self::TYPE_TWO_FACTOR => [
                'expiry' => 300, // 5 minutes
                'max_attempts' => 3,
                'rate_limit' => 5,
                'rate_limit_window' => 600,
                'cooldown' => 30,
                'verification_token_expiry' => 0, // No token needed for 2FA
                'label' => 'Login Verification',
            ],
            self::TYPE_ACCOUNT_VERIFICATION => [
                'expiry' => 1800, // 30 minutes
                'max_attempts' => 3,
                'rate_limit' => 3,
                'rate_limit_window' => 3600,
                'cooldown' => 60,
                'verification_token_expiry' => 1800,
                'label' => 'Account Verification',
            ],
            self::TYPE_WITHDRAWAL => [
                'expiry' => 300, // 5 minutes
                'max_attempts' => 3,
                'rate_limit' => 3,
                'rate_limit_window' => 600,
                'cooldown' => 60,
                'verification_token_expiry' => 300,
                'label' => 'Withdrawal Verification',
            ],
            self::TYPE_LOGIN => [
                'expiry' => 300, // 5 minutes
                'max_attempts' => 3,
                'rate_limit' => 5,
                'rate_limit_window' => 600,
                'cooldown' => 30,
                'verification_token_expiry' => 300,
                'label' => 'Login',
            ],
        ];

        return $configs[$type] ?? $configs[self::TYPE_PAYMENT_SETTINGS];
    }

    /**
     * Build message template (ASCII only to avoid UTF-8 issues)
     */
    private static function buildMessage(string $type, string $otp): string
    {
        $config = self::getConfig($type);
        $label = $config['label'];
        $expiryMinutes = ceil($config['expiry'] / 60);
        $appName = config('app.name', 'RadiAX ISP');
        
        // Use only ASCII characters - no emojis
        $messages = [
            self::TYPE_PAYMENT_SETTINGS => 
                "*{$label} Verification*\n\n" .
                "Your verification code is: *{$otp}*\n\n" .
                "This code is required to save changes to your payment gateway settings.\n\n" .
                "WARNING: If you did not request this, please secure your account immediately.\n\n" .
                "Code expires in {$expiryMinutes} minutes.\n\n" .
                "- {$appName}",
                
            self::TYPE_PASSWORD_RESET => 
                "*{$label}*\n\n" .
                "Your verification code is: *{$otp}*\n\n" .
                "Use this code to reset your password.\n\n" .
                "If you did not request this, ignore this message.\n\n" .
                "Code expires in {$expiryMinutes} minutes.\n\n" .
                "- {$appName}",
                
            self::TYPE_TWO_FACTOR => 
                "*{$label}*\n\n" .
                "Your 2FA code is: *{$otp}*\n\n" .
                "This code is required to complete your login.\n\n" .
                "Code expires in {$expiryMinutes} minutes.\n\n" .
                "- {$appName}",
                
            self::TYPE_ACCOUNT_VERIFICATION => 
                "*{$label}*\n\n" .
                "Your verification code is: *{$otp}*\n\n" .
                "Use this code to verify your account.\n\n" .
                "Code expires in {$expiryMinutes} minutes.\n\n" .
                "- {$appName}",
                
            self::TYPE_WITHDRAWAL => 
                "*{$label}*\n\n" .
                "Your verification code is: *{$otp}*\n\n" .
                "This code is required to confirm your withdrawal request.\n\n" .
                "IMPORTANT: Never share this code with anyone.\n\n" .
                "Code expires in {$expiryMinutes} minutes.\n\n" .
                "- {$appName}",
                
            self::TYPE_LOGIN => 
                "*{$label} Verification*\n\n" .
                "Your verification code is: *{$otp}*\n\n" .
                "Use this code to complete your login.\n\n" .
                "Code expires in {$expiryMinutes} minutes.\n\n" .
                "- {$appName}",
        ];

        $message = $messages[$type] ?? $messages[self::TYPE_PAYMENT_SETTINGS];
        
        // Ensure the message is valid UTF-8 and remove any problematic characters
        return self::sanitizeMessage($message);
    }

    /**
     * Sanitize message to ensure valid UTF-8
     */
    private static function sanitizeMessage(string $message): string
    {
        // Remove any non-UTF-8 characters
        $message = mb_convert_encoding($message, 'UTF-8', 'UTF-8');
        
        // Remove control characters except newlines and tabs
        $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $message);
        
        // Remove any remaining invalid UTF-8 sequences
        $message = iconv('UTF-8', 'UTF-8//IGNORE', $message);
        
        return $message ?: '';
    }

    /**
     * Generate cache keys
     */
    private static function getOtpCacheKey(string $type, int $userId): string
    {
        return "otp:{$type}:{$userId}";
    }

    private static function getRateLimitKey(string $type, int $userId): string
    {
        return "otp_rate:{$type}:{$userId}";
    }

    private static function getCooldownKey(string $type, int $userId): string
    {
        return "otp_cooldown:{$type}:{$userId}";
    }

    private static function getVerificationTokenKey(string $type, int $userId): string
    {
        return "otp_verified:{$type}:{$userId}";
    }

    /**
     * Normalize phone number to 254 format
     */
    public static function normalizePhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Handle various Kenyan formats
        // 07xxxxxxxx or 01xxxxxxxx -> 2547xxxxxxxx or 2541xxxxxxxx
        if (preg_match('/^0([17]\d{8})$/', $phone, $matches)) {
            return '254' . $matches[1];
        }

        // Already in 254 format (12 digits starting with 254)
        if (preg_match('/^254[17]\d{8}$/', $phone)) {
            return $phone;
        }

        // 7xxxxxxxx or 1xxxxxxxx (9 digits) -> 2547xxxxxxxx or 2541xxxxxxxx
        if (preg_match('/^([17]\d{8})$/', $phone, $matches)) {
            return '254' . $matches[1];
        }

        // Handle +254 format that may have been partially cleaned
        if (preg_match('/^254([17]\d{8})$/', $phone, $matches)) {
            return '254' . $matches[1];
        }

        Log::warning("Invalid phone number format", ['phone' => substr($phone, 0, 4) . '****']);
        return null;
    }

    /**
     * Mask phone number for display
     */
    public static function maskPhoneNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '****';
        }
        
        $normalized = self::normalizePhoneNumber($phone);
        if (!$normalized) {
            // Try to mask whatever we have
            $clean = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($clean) >= 6) {
                return substr($clean, 0, 4) . '****' . substr($clean, -2);
            }
            return '****';
        }
        
        return substr($normalized, 0, 6) . '****' . substr($normalized, -2);
    }

    /**
     * Generate OTP
     */
    private static function generateOtp(int $length = 6): string
    {
        return str_pad((string) random_int(0, (int) pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    /**
     * Generate secure verification token
     */
    private static function generateVerificationToken(): string
    {
        return hash('sha256', Str::random(40) . microtime(true) . random_bytes(16));
    }

    /**
     * Send OTP via WhatsApp
     */
    public static function sendOtp(int $userId, string $phone, string $type): array
    {
        $config = self::getConfig($type);
        $normalizedPhone = self::normalizePhoneNumber($phone);

        if (!$normalizedPhone) {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Please update your profile with a valid Kenyan phone number.',
                'error_code' => 'INVALID_PHONE'
            ];
        }

        // Cooldown check (prevent rapid requests)
        $cooldownKey = self::getCooldownKey($type, $userId);
        if (Cache::has($cooldownKey)) {
            $remainingSeconds = Cache::get($cooldownKey) - time();
            if ($remainingSeconds > 0) {
                return [
                    'success' => false,
                    'message' => "Please wait {$remainingSeconds} seconds before requesting another code.",
                    'error_code' => 'COOLDOWN',
                    'retry_after' => $remainingSeconds
                ];
            }
        }

        // Rate limiting check
        $rateLimitKey = self::getRateLimitKey($type, $userId);
        $attempts = (int) Cache::get($rateLimitKey, 0);

        if ($attempts >= $config['rate_limit']) {
            $waitMinutes = ceil($config['rate_limit_window'] / 60);
            return [
                'success' => false,
                'message' => "Too many OTP requests. Please wait {$waitMinutes} minutes before trying again.",
                'error_code' => 'RATE_LIMITED',
                'retry_after' => $config['rate_limit_window']
            ];
        }

        // Generate OTP
        $otp = self::generateOtp();

        // Build message
        $message = self::buildMessage($type, $otp);

        // Send OTP via WhatsApp
        $sendResult = self::sendWhatsAppMessage($normalizedPhone, $message, $userId, $type);

        if (!$sendResult['success']) {
            return [
                'success' => false,
                'message' => $sendResult['message'] ?? 'Failed to send verification code. Please try again.',
                'error_code' => $sendResult['error_code'] ?? 'SEND_FAILED'
            ];
        }

        // Store OTP in cache only after successful send
        $cacheKey = self::getOtpCacheKey($type, $userId);
        Cache::put($cacheKey, [
            'otp' => $otp,
            'attempts' => 0,
            'created_at' => now()->toISOString(),
            'phone' => $normalizedPhone,
        ], $config['expiry']);

        // Set cooldown
        Cache::put($cooldownKey, time() + $config['cooldown'], $config['cooldown']);

        // Increment rate limit counter
        Cache::put($rateLimitKey, $attempts + 1, $config['rate_limit_window']);

        Log::info("OTP sent successfully", [
            'type' => $type,
            'user_id' => $userId,
            'phone' => self::maskPhoneNumber($phone)
        ]);

        return [
            'success' => true,
            'message' => "Verification code sent to WhatsApp (+" . self::maskPhoneNumber($phone) . ")",
            'expires_in' => $config['expiry'],
            'masked_phone' => self::maskPhoneNumber($phone)
        ];
    }

    /**
     * Send WhatsApp message
     */
    private static function sendWhatsAppMessage(string $phone, string $message, int $userId, string $type): array
    {
        try {
            $apiUrl = config('services.whatsapp.url', env('WAPI_URL'));
            $apiToken = config('services.whatsapp.token', env('WAPI_TOKEN'));

            if (empty($apiUrl) || empty($apiToken)) {
                Log::error("WhatsApp API not configured", ['user_id' => $userId, 'type' => $type]);
                return [
                    'success' => false,
                    'message' => 'WhatsApp service not configured. Please contact support.',
                    'error_code' => 'NOT_CONFIGURED'
                ];
            }

            // Prepare payload - ensure clean data
            $payload = [
                'phoneNumber' => '+' . $phone,
                'message' => $message,
                'type' => 'text',
            ];

            // Log request (without sensitive data)
            Log::debug("Sending WhatsApp OTP", [
                'user_id' => $userId,
                'type' => $type,
                'phone' => self::maskPhoneNumber($phone),
                'message_length' => strlen($message)
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiToken,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->timeout(30)
            ->retry(2, 100)
            ->post($apiUrl, $payload);

            if ($response->successful()) {
                return ['success' => true];
            }

            // Log error response
            Log::error("WhatsApp API error", [
                'user_id' => $userId,
                'type' => $type,
                'status' => $response->status(),
                'response' => substr($response->body(), 0, 500)
            ]);

            // Handle specific error codes
            $statusCode = $response->status();
            if ($statusCode === 401) {
                return [
                    'success' => false,
                    'message' => 'WhatsApp service authentication failed. Please contact support.',
                    'error_code' => 'AUTH_FAILED'
                ];
            } elseif ($statusCode === 429) {
                return [
                    'success' => false,
                    'message' => 'Too many requests to WhatsApp service. Please try again later.',
                    'error_code' => 'API_RATE_LIMITED'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to send verification code. Please try again.',
                'error_code' => 'API_ERROR'
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error("WhatsApp connection error", [
                'user_id' => $userId,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            return [
                'success' => false,
                'message' => 'Unable to connect to WhatsApp service. Please try again.',
                'error_code' => 'CONNECTION_ERROR'
            ];
        } catch (\Exception $e) {
            Log::error("WhatsApp OTP Exception", [
                'user_id' => $userId,
                'type' => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'success' => false,
                'message' => 'An error occurred. Please try again.',
                'error_code' => 'EXCEPTION'
            ];
        }
    }

    /**
     * Verify OTP
     */
    public static function verifyOtp(int $userId, string $otp, string $type): array
    {
        $config = self::getConfig($type);
        $cacheKey = self::getOtpCacheKey($type, $userId);
        $otpData = Cache::get($cacheKey);

        // Clean the input OTP
        $otp = preg_replace('/[^0-9]/', '', trim($otp));

        if (!$otpData) {
            return [
                'success' => false,
                'message' => 'Verification code expired. Please request a new one.',
                'error_code' => 'EXPIRED',
                'expired' => true
            ];
        }

        // Check attempts
        if ($otpData['attempts'] >= $config['max_attempts']) {
            Cache::forget($cacheKey);
            return [
                'success' => false,
                'message' => 'Too many failed attempts. Please request a new code.',
                'error_code' => 'MAX_ATTEMPTS',
                'locked' => true
            ];
        }

        // Verify OTP (timing-safe comparison)
        if (!hash_equals($otpData['otp'], $otp)) {
            $otpData['attempts']++;
            Cache::put($cacheKey, $otpData, $config['expiry']);

            $remaining = $config['max_attempts'] - $otpData['attempts'];
            
            Log::warning("Invalid OTP attempt", [
                'user_id' => $userId,
                'type' => $type,
                'attempts' => $otpData['attempts']
            ]);
            
            return [
                'success' => false,
                'message' => "Invalid verification code. {$remaining} attempt" . ($remaining !== 1 ? 's' : '') . " remaining.",
                'error_code' => 'INVALID_OTP',
                'attempts_remaining' => $remaining
            ];
        }

        // OTP verified - clear it from cache
        Cache::forget($cacheKey);

        // Create verification token if needed
        $verificationToken = null;
        if ($config['verification_token_expiry'] > 0) {
            $verificationToken = self::generateVerificationToken();
            $tokenKey = self::getVerificationTokenKey($type, $userId);
            Cache::put($tokenKey, [
                'token' => $verificationToken,
                'created_at' => now()->toISOString(),
                'phone' => $otpData['phone'] ?? null,
            ], $config['verification_token_expiry']);
        }

        Log::info("OTP verified successfully", [
            'user_id' => $userId,
            'type' => $type
        ]);

        return [
            'success' => true,
            'message' => 'Verification successful!',
            'verification_token' => $verificationToken,
            'expires_in' => $config['verification_token_expiry']
        ];
    }

    /**
     * Validate verification token
     */
    public static function validateVerificationToken(int $userId, ?string $token, string $type): bool
    {
        if (empty($token)) {
            return false;
        }

        $tokenKey = self::getVerificationTokenKey($type, $userId);
        $storedData = Cache::get($tokenKey);

        if (!$storedData || empty($storedData['token'])) {
            return false;
        }

        // Timing-safe comparison
        return hash_equals($storedData['token'], $token);
    }

    /**
     * Clear verification token (after successful action)
     */
    public static function clearVerificationToken(int $userId, string $type): void
    {
        $tokenKey = self::getVerificationTokenKey($type, $userId);
        Cache::forget($tokenKey);
        
        Log::debug("Verification token cleared", [
            'user_id' => $userId,
            'type' => $type
        ]);
    }

    /**
     * Check if verification is required
     */
    public static function isVerificationRequired(int $userId, string $type): bool
    {
        if ($type === self::TYPE_PAYMENT_SETTINGS) {
            // Skip verification for first-time setup
            $existingSettings = \DB::table('company_payment_settings')
                ->where('created_by', $userId)
                ->whereIn('name', ['is_mpesa_enabled', 'is_mpesa_bank_enabled', 'is_mpesa_till_enabled', 'is_mpesa_paybill_enabled'])
                ->where('value', 'on')
                ->exists();
            
            return $existingSettings;
        }

        // For other types, always require verification
        return true;
    }

    /**
     * Get remaining time for verification token (in seconds)
     */
    public static function getVerificationTokenTTL(int $userId, string $type): ?int
    {
        $tokenKey = self::getVerificationTokenKey($type, $userId);
        
        // Try to get TTL from cache driver
        try {
            $store = Cache::getStore();
            
            // For Redis
            if (method_exists($store, 'getRedis')) {
                $ttl = $store->getRedis()->ttl(Cache::getPrefix() . $tokenKey);
                return $ttl > 0 ? $ttl : null;
            }
            
            // For other drivers, check if key exists and estimate
            if (Cache::has($tokenKey)) {
                $config = self::getConfig($type);
                return $config['verification_token_expiry'];
            }
        } catch (\Exception $e) {
            Log::debug("Could not get TTL", ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Check if OTP exists and is still valid
     */
    public static function hasValidOtp(int $userId, string $type): bool
    {
        $cacheKey = self::getOtpCacheKey($type, $userId);
        $otpData = Cache::get($cacheKey);
        
        if (!$otpData) {
            return false;
        }
        
        $config = self::getConfig($type);
        return $otpData['attempts'] < $config['max_attempts'];
    }

    /**
     * Invalidate any existing OTP
     */
    public static function invalidateOtp(int $userId, string $type): void
    {
        $cacheKey = self::getOtpCacheKey($type, $userId);
        Cache::forget($cacheKey);
        
        Log::debug("OTP invalidated", [
            'user_id' => $userId,
            'type' => $type 
        ]);
    }

    /**
     * Get OTP info (for debugging/admin purposes - never expose OTP itself)
     */
    public static function getOtpInfo(int $userId, string $type): ?array
    {
        $cacheKey = self::getOtpCacheKey($type, $userId);
        $otpData = Cache::get($cacheKey);
        
        if (!$otpData) {
            return null;
        }
        
        $config = self::getConfig($type);
        
        return [
            'exists' => true,
            'attempts' => $otpData['attempts'],
            'max_attempts' => $config['max_attempts'],
            'created_at' => $otpData['created_at'] ?? null,
            'phone_masked' => isset($otpData['phone']) ? self::maskPhoneNumber($otpData['phone']) : null,
        ];
    }
}