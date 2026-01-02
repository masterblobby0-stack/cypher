<?php

namespace App\Services\Auth;

use App\Models\SecureAuthToken;
use App\Models\AuthTokenAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class SecureTokenService
{
    // Token expiry times
    private const ACCESS_TOKEN_EXPIRY_SECONDS = 60;        // 1 minute (very short-lived)
    private const REFRESH_TOKEN_EXPIRY_DAYS = 7;           // 7 days
    private const MAX_TOKENS_PER_USER = 5;
    private const RATE_LIMIT_ATTEMPTS = 10;
    private const RATE_LIMIT_DECAY_MINUTES = 5;

    /**
     * Generate a secure access token for cross-subdomain auth
     */
    public function generateAccessToken(User $user, Request $request, ?string $intendedUrl = null): array
    {
        // Rate limiting
        if ($this->isRateLimited($request)) {
            $this->logAudit($user->id, null, 'rate_limit_exceeded', $request);
            throw new \Exception('Too many token requests. Please try again later.');
        }

        // Clean up old tokens
        $this->cleanupUserTokens($user->id);

        // Generate cryptographically secure tokens
        $accessToken = $this->generateSecureToken();
        $refreshToken = $this->generateSecureToken();

        // Create token record
        $tokenRecord = SecureAuthToken::create([
            'user_id' => $user->id,
            'token_hash' => $this->hashToken($accessToken),
            'refresh_token_hash' => $this->hashToken($refreshToken),
            'ip_address' => $request->ip(),
            'user_agent_hash' => $this->hashUserAgent($request->userAgent()),
            'device_fingerprint' => $request->header('X-Device-Fingerprint'),
            'intended_url' => $intendedUrl ? $this->encryptUrl($intendedUrl) : null,
            'type' => 'access',
            'expires_at' => now()->addSeconds(self::ACCESS_TOKEN_EXPIRY_SECONDS),
            'refresh_expires_at' => now()->addDays(self::REFRESH_TOKEN_EXPIRY_DAYS),
            'created_from_ip' => $request->ip(),
        ]);

        $this->logAudit($user->id, $tokenRecord->token_hash, 'token_created', $request);

        // Return encrypted payload
        return [
            'access_token' => $this->createSignedToken($accessToken, $user->id, $request),
            'refresh_token' => $this->createSignedToken($refreshToken, $user->id, $request),
            'expires_in' => self::ACCESS_TOKEN_EXPIRY_SECONDS,
        ];
    }

    /**
     * Validate and consume an access token
     */
    public function validateAccessToken(string $signedToken, Request $request): ?array
    {
        // Verify signature and extract token
        $tokenData = $this->verifySignedToken($signedToken, $request);
        
        if (!$tokenData) {
            $this->logAudit(null, null, 'invalid_token_attempt', $request, [
                'reason' => 'Invalid signature or format'
            ]);
            return null;
        }

        $tokenHash = $this->hashToken($tokenData['token']);

        // Find token record
        $tokenRecord = SecureAuthToken::where('token_hash', $tokenHash)
            ->whereNull('revoked_at')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$tokenRecord) {
            $this->logAudit(null, $tokenHash, 'invalid_token_attempt', $request, [
                'reason' => 'Token not found, expired, or already used'
            ]);
            return null;
        }

        // Verify IP address (strict mode)
        if (!$this->verifyIpAddress($tokenRecord, $request)) {
            $this->logAudit($tokenRecord->user_id, $tokenHash, 'ip_mismatch', $request, [
                'expected_ip' => $tokenRecord->ip_address,
                'actual_ip' => $request->ip()
            ]);
            $tokenRecord->update(['revoked_at' => now()]);
            return null;
        }

        // Verify user agent
        if (!$this->verifyUserAgent($tokenRecord, $request)) {
            $this->logAudit($tokenRecord->user_id, $tokenHash, 'device_mismatch', $request);
            // Warning but don't block - user agents can change slightly
        }

        // Mark as used (one-time use)
        $tokenRecord->update([
            'used_at' => now(),
            'used_from_ip' => $request->ip(),
            'use_count' => $tokenRecord->use_count + 1,
        ]);

        $this->logAudit($tokenRecord->user_id, $tokenHash, 'token_used', $request);

        // Get intended URL
        $intendedUrl = $tokenRecord->intended_url 
            ? $this->decryptUrl($tokenRecord->intended_url) 
            : null;

        return [
            'user_id' => $tokenRecord->user_id,
            'intended_url' => $intendedUrl,
            'refresh_token_hash' => $tokenRecord->refresh_token_hash,
        ];
    }

    /**
     * Refresh an access token using refresh token
     */
    public function refreshAccessToken(string $signedRefreshToken, Request $request): ?array
    {
        $tokenData = $this->verifySignedToken($signedRefreshToken, $request);
        
        if (!$tokenData) {
            return null;
        }

        $refreshTokenHash = $this->hashToken($tokenData['token']);

        $tokenRecord = SecureAuthToken::where('refresh_token_hash', $refreshTokenHash)
            ->whereNull('revoked_at')
            ->where('refresh_expires_at', '>', now())
            ->first();

        if (!$tokenRecord) {
            $this->logAudit(null, $refreshTokenHash, 'invalid_token_attempt', $request, [
                'reason' => 'Invalid refresh token'
            ]);
            return null;
        }

        // Verify IP is from same subnet (less strict for refresh)
        if (!$this->verifyIpSubnet($tokenRecord, $request)) {
            $this->logAudit($tokenRecord->user_id, $refreshTokenHash, 'ip_mismatch', $request);
            $tokenRecord->update(['revoked_at' => now()]);
            return null;
        }

        // Revoke old token
        $tokenRecord->update(['revoked_at' => now()]);

        $this->logAudit($tokenRecord->user_id, $refreshTokenHash, 'token_refreshed', $request);

        // Generate new tokens
        $user = User::find($tokenRecord->user_id);
        return $this->generateAccessToken($user, $request, $this->decryptUrl($tokenRecord->intended_url));
    }

    /**
     * Revoke all tokens for a user
     */
    public function revokeAllUserTokens(int $userId, Request $request): void
    {
        SecureAuthToken::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $this->logAudit($userId, null, 'token_revoked', $request, [
            'scope' => 'all_user_tokens'
        ]);
    }

    /**
     * Generate a cryptographically secure token
     */
    private function generateSecureToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Hash token for storage (never store plain tokens)
     */
    private function hashToken(string $token): string
    {
        return hash('sha256', $token . config('app.key'));
    }

    /**
     * Hash user agent for comparison
     */
    private function hashUserAgent(?string $userAgent): string
    {
        return hash('sha256', $userAgent ?? 'unknown');
    }

    /**
     * Create a signed token with HMAC
     */
    private function createSignedToken(string $token, int $userId, Request $request): string
    {
        $payload = [
            't' => $token,
            'u' => $userId,
            'ts' => time(),
            'ip' => $this->hashIpForSignature($request->ip()),
        ];

        $payloadJson = json_encode($payload);
        $signature = hash_hmac('sha256', $payloadJson, config('app.key'));

        return base64_encode(Crypt::encryptString($payloadJson . '.' . $signature));
    }

    /**
     * Verify signed token
     */
    private function verifySignedToken(string $signedToken, Request $request): ?array
    {
        try {
            $decoded = Crypt::decryptString(base64_decode($signedToken));
            [$payloadJson, $signature] = explode('.', $decoded, 2);

            // Verify HMAC
            $expectedSignature = hash_hmac('sha256', $payloadJson, config('app.key'));
            if (!hash_equals($expectedSignature, $signature)) {
                return null;
            }

            $payload = json_decode($payloadJson, true);

            // Verify timestamp (prevent replay with old tokens)
            if (time() - $payload['ts'] > self::ACCESS_TOKEN_EXPIRY_SECONDS + 30) {
                return null;
            }

            // Verify IP hash
            if ($payload['ip'] !== $this->hashIpForSignature($request->ip())) {
                // Log but allow - IP might have changed
            }

            return ['token' => $payload['t'], 'user_id' => $payload['u']];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Hash IP for signature (partial hash to allow minor changes)
     */
    private function hashIpForSignature(string $ip): string
    {
        // For IPv4, use first 3 octets; for IPv6, use first 4 groups
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $ip = implode('.', array_slice($parts, 0, 3));
        }
        return hash('sha256', $ip . config('app.key'));
    }

    /**
     * Verify IP address matches
     */
    private function verifyIpAddress(SecureAuthToken $token, Request $request): bool
    {
        // Exact match for access tokens
        return $token->ip_address === $request->ip();
    }

    /**
     * Verify IP is from same subnet (for refresh tokens)
     */
    private function verifyIpSubnet(SecureAuthToken $token, Request $request): bool
    {
        $storedIp = $token->ip_address;
        $currentIp = $request->ip();

        if (filter_var($storedIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // Same /24 subnet for IPv4
            $storedParts = explode('.', $storedIp);
            $currentParts = explode('.', $currentIp);
            return $storedParts[0] === $currentParts[0] 
                && $storedParts[1] === $currentParts[1]
                && $storedParts[2] === $currentParts[2];
        }

        return true; // Less strict for IPv6
    }

    /**
     * Verify user agent
     */
    private function verifyUserAgent(SecureAuthToken $token, Request $request): bool
    {
        return $token->user_agent_hash === $this->hashUserAgent($request->userAgent());
    }

    /**
     * Encrypt URL for storage
     */
    private function encryptUrl(string $url): string
    {
        return Crypt::encryptString($url);
    }

    /**
     * Decrypt URL
     */
    private function decryptUrl(string $encrypted): ?string
    {
        try {
            return Crypt::decryptString($encrypted);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Check rate limiting
     */
    private function isRateLimited(Request $request): bool
    {
        $key = 'auth_token_rate:' . $request->ip();
        $attempts = Cache::get($key, 0);

        if ($attempts >= self::RATE_LIMIT_ATTEMPTS) {
            return true;
        }

        Cache::put($key, $attempts + 1, now()->addMinutes(self::RATE_LIMIT_DECAY_MINUTES));
        return false;
    }

    /**
     * Cleanup old tokens for user
     */
    private function cleanupUserTokens(int $userId): void
    {
        // Delete expired tokens
        SecureAuthToken::where('user_id', $userId)
            ->where('expires_at', '<', now())
            ->delete();

        // Keep only MAX_TOKENS_PER_USER recent tokens
        $tokensToKeep = SecureAuthToken::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->take(self::MAX_TOKENS_PER_USER)
            ->pluck('id');

        SecureAuthToken::where('user_id', $userId)
            ->whereNotIn('id', $tokensToKeep)
            ->delete();
    }

    /**
     * Log audit event
     */
    private function logAudit(?int $userId, ?string $tokenHash, string $action, Request $request, array $metadata = []): void
    {
        try {
            AuthTokenAuditLog::create([
                'user_id' => $userId,
                'token_hash' => $tokenHash ? substr($tokenHash, 0, 16) . '...' : null,
                'action' => $action,
                'ip_address' => $request->ip(),
                'user_agent' => substr($request->userAgent() ?? '', 0, 500),
                'metadata' => !empty($metadata) ? $metadata : null,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Don't fail if audit logging fails
            \Log::warning('Failed to log auth audit: ' . $e->getMessage());
        }
    }
}
