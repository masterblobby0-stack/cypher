<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\UserSession;
use Symfony\Component\HttpFoundation\Response;

class CheckForceLogout
{
    /**
     * Routes that should skip session validation
     */
    protected array $excludedRoutes = [
        'login',
        'logout',
        'register',
        'password.*',
        'auth.*',
        'verification.*',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip for guests
        if (!Auth::check()) {
            return $next($request);
        }

        // Skip for excluded routes
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        $user = Auth::user();

        // Check if user was force logged out by admin
        if ($this->wasForceLoggedOut($user->id)) {
            return $this->handleForceLogout($request);
        }

        // Optional: Validate session (only if enabled and table exists)
        // This is non-blocking - if validation fails, we just log it
        $this->validateSessionSafely($user, $request);

        return $next($request);
    }

    /**
     * Check if route should skip validation
     */
    protected function shouldSkip(Request $request): bool
    {
        foreach ($this->excludedRoutes as $route) {
            if ($request->routeIs($route)) {
                return true;
            }
        }

        // Skip API heartbeat to prevent loops
        if ($request->is('api/heartbeat') || $request->is('api/sessions*')) {
            return true;
        }

        return false;
    }

    /**
     * Check if user was force logged out
     */
    protected function wasForceLoggedOut(int $userId): bool
    {
        return Cache::has("force_logout:{$userId}");
    }
/**
 * End current session (used by logout)
 */
public function endCurrentSession($user): void
{
    if (!$user) {
        return;
    }

    try {
        UserSession::where('user_id', $user->id)
            ->where('session_id', session()->getId())
            ->update([
                'logout_at' => now(),
                'is_current' => false,
            ]);
    } catch (\Exception $e) {
        Log::warning('Failed to end session: ' . $e->getMessage());
    }
}

    /**
     * Handle force logout
     */
    protected function handleForceLogout(Request $request): Response
    {
        $userId = Auth::id();
        
        // Clear the flag
        Cache::forget("force_logout:{$userId}");

        // Logout the user
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::info("User {$userId} was force logged out");

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Session terminated',
                'message' => 'You have been logged out by an administrator',
                'redirect' => $this->getLoginUrl(),
            ], 401);
        }

        return redirect($this->getLoginUrl())
            ->with('warning', 'You have been logged out by an administrator.');
    }

    /**
     * Safely validate session without blocking login
     * This is NON-BLOCKING - if something goes wrong, user stays logged in
     */
    protected function validateSessionSafely($user, Request $request): void
    {
        try {
            // Skip if table doesn't exist
            if (!$this->tableExists('user_sessions')) {
                return;
            }

            $sessionId = session()->getId();
            
            // Skip validation for very new sessions (first 30 seconds)
            $sessionStart = session()->get('_session_start_time');
            if (!$sessionStart) {
                session()->put('_session_start_time', now()->timestamp);
                return;
            }
            
            if ((now()->timestamp - $sessionStart) < 30) {
                return;
            }

            // Throttle validation - only check once per minute
            $cacheKey = "session_check:{$sessionId}";
            if (Cache::has($cacheKey)) {
                return;
            }
            Cache::put($cacheKey, true, 60);

            // Check if session exists in database
            $sessionRecord = UserSession::where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->whereNull('logout_at')
                ->first();

            if ($sessionRecord) {
                // Update last activity (throttled)
                $this->updateLastActivity($sessionRecord);
            } else {
                // Session not found - this could be a new session
                // Try to create it instead of blocking
                $this->createSessionRecordSafely($user, $request);
            }
        } catch (\Exception $e) {
            // Log but don't block - session validation is not critical
            Log::warning('Session validation error: ' . $e->getMessage());
        }
    }

    /**
     * Create session record if missing
     */
    protected function createSessionRecordSafely($user, Request $request): void
    {
        try {
            // Check if we already tried to create recently
            $cacheKey = "session_create_attempt:{$user->id}:" . session()->getId();
            if (Cache::has($cacheKey)) {
                return;
            }
            Cache::put($cacheKey, true, 300); // 5 minutes

            // Mark other sessions as not current
            UserSession::where('user_id', $user->id)
                ->update(['is_current' => false]);

            // Create new session record
            UserSession::create([
                'user_id' => $user->id,
                'session_id' => session()->getId(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'device_type' => $this->getDeviceType($request->userAgent()),
                'device_name' => $this->getDeviceName($request->userAgent()),
                'browser' => $this->getBrowser($request->userAgent()),
                'platform' => $this->getPlatform($request->userAgent()),
                'is_current' => true,
                'last_activity_at' => now(),
                'login_at' => now(),
            ]);

            Log::info("Created missing session record for user {$user->id}");
        } catch (\Exception $e) {
            Log::warning('Failed to create session record: ' . $e->getMessage());
        }
    }

    /**
     * Update last activity (throttled)
     */
    protected function updateLastActivity(UserSession $session): void
    {
        try {
            $cacheKey = "session_activity:{$session->id}";
            $lastUpdate = Cache::get($cacheKey);

            // Only update every 5 minutes
            if (!$lastUpdate || now()->diffInMinutes($lastUpdate) >= 5) {
                $session->update(['last_activity_at' => now()]);
                Cache::put($cacheKey, now(), 300);
            }
        } catch (\Exception $e) {
            // Ignore errors - this is not critical
        }
    }

    /**
     * Check if table exists (cached)
     */
    protected function tableExists(string $table): bool
    {
        return Cache::remember("table_exists_{$table}", 3600, function () use ($table) {
            return \Schema::hasTable($table);
        });
    }

    /**
     * Get login URL based on current domain
     */
    protected function getLoginUrl(): string
    {
        $host = request()->getHost();
        
        if ($host === 'demo.radiaxisp.com') {
            return 'https://demo.radiaxisp.com/demo-login';
        }
        
        return 'https://auth.radiaxisp.com/login';
    }

    /*
    |--------------------------------------------------------------------------
    | Device Detection Helpers
    |--------------------------------------------------------------------------
    */

    protected function getDeviceType(?string $userAgent): string
    {
        if (!$userAgent) return 'desktop';

        $mobileRegex = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tabletRegex = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';

        if (preg_match($mobileRegex, $userAgent)) return 'mobile';
        if (preg_match($tabletRegex, $userAgent)) return 'tablet';

        return 'desktop';
    }

    protected function getDeviceName(?string $userAgent): ?string
    {
        if (!$userAgent) return null;

        if (preg_match('/iPhone/i', $userAgent)) return 'iPhone';
        if (preg_match('/iPad/i', $userAgent)) return 'iPad';
        if (preg_match('/Android/i', $userAgent)) return 'Android Device';
        if (preg_match('/Windows/i', $userAgent)) return 'Windows PC';
        if (preg_match('/Macintosh|Mac OS/i', $userAgent)) return 'Mac';
        if (preg_match('/Linux/i', $userAgent)) return 'Linux PC';

        return null;
    }

    protected function getBrowser(?string $userAgent): ?string
    {
        if (!$userAgent) return null;

        if (preg_match('/Edg/i', $userAgent)) return 'Edge';
        if (preg_match('/OPR|Opera/i', $userAgent)) return 'Opera';
        if (preg_match('/Chrome/i', $userAgent)) return 'Chrome';
        if (preg_match('/Safari/i', $userAgent)) return 'Safari';
        if (preg_match('/Firefox/i', $userAgent)) return 'Firefox';
        if (preg_match('/MSIE|Trident/i', $userAgent)) return 'Internet Explorer';

        return null;
    }

    protected function getPlatform(?string $userAgent): ?string
    {
        if (!$userAgent) return null;

        if (preg_match('/Windows NT 10/i', $userAgent)) return 'Windows 10';
        if (preg_match('/Windows NT 6.3/i', $userAgent)) return 'Windows 8.1';
        if (preg_match('/Windows/i', $userAgent)) return 'Windows';
        if (preg_match('/Macintosh|Mac OS X/i', $userAgent)) return 'macOS';
        if (preg_match('/Linux/i', $userAgent)) return 'Linux';
        if (preg_match('/Android/i', $userAgent)) return 'Android';
        if (preg_match('/iPhone|iPad|iPod/i', $userAgent)) return 'iOS';

        return null;
    }
}