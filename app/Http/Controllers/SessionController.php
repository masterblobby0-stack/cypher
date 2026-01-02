<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserSession;
use App\Models\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class SessionController extends Controller
{
    /**
     * Display user's active sessions
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Ensure current session exists in database
        $this->ensureCurrentSessionExists($user, $request);
        
        $sessions = UserSession::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->where(function ($query) {
                $query->where('last_activity_at', '>', now()->subHours(24))
                    ->orWhere('is_current', true);
            })
            ->orderByDesc('is_current')
            ->orderByDesc('last_activity_at')
            ->get()
            ->map(function ($session) {
                return $this->formatSession($session);
            });

        $currentSessionId = session()->getId();

        return view('user.sessions', compact('sessions', 'currentSessionId'));
    }

    /**
     * Ensure the current session exists in database
     */
    protected function ensureCurrentSessionExists(User $user, Request $request): void
    {
        $sessionId = session()->getId();
        
        // Check if current session exists
        $exists = UserSession::where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->whereNull('logout_at')
            ->exists();
        
        if (!$exists) {
            // Mark all other sessions as not current
            UserSession::where('user_id', $user->id)
                ->update(['is_current' => false]);
            
            // Create session record for current session
            UserSession::create([
                'user_id' => $user->id,
                'session_id' => $sessionId,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'device_type' => $this->getDeviceType($request->userAgent()),
                'device_name' => $this->getDeviceName($request->userAgent()),
                'browser' => $this->getBrowser($request->userAgent()),
                'browser_version' => $this->getBrowserVersion($request->userAgent()),
                'platform' => $this->getPlatform($request->userAgent()),
                'platform_version' => $this->getPlatformVersion($request->userAgent()),
                'country' => $this->getCountryFromIp($request->ip()),
                'city' => $this->getCityFromIp($request->ip()),
                'is_current' => true,
                'last_activity_at' => now(),
                'login_at' => now(),
            ]);
            
            Log::info("Created session record for user {$user->id} on sessions page visit");
        }
    }

    /**
     * Get active sessions via API
     */
    public function getActiveSessions(Request $request)
    {
        $user = Auth::user();
        
        // Ensure current session exists
        $this->ensureCurrentSessionExists($user, $request);
        
        $sessions = UserSession::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->where('last_activity_at', '>', now()->subHours(24))
            ->orderByDesc('is_current')
            ->orderByDesc('last_activity_at')
            ->get()
            ->map(function ($session) {
                return $this->formatSession($session);
            });

        return response()->json([
            'success' => true,
            'sessions' => $sessions,
            'current_session_id' => session()->getId(),
        ]);
    }

    /**
     * Revoke a specific session (logout device)
     */
    public function revokeSession(Request $request, $sessionId)
    {
        $user = Auth::user();
        
        $session = UserSession::where('id', $sessionId)
            ->where('user_id', $user->id)
            ->first();

        if (!$session) {
            return $this->errorResponse('Session not found', $request);
        }

        // Prevent revoking current session through this method
        if ($session->session_id === session()->getId()) {
            return $this->errorResponse('Cannot revoke current session. Use logout instead.', $request);
        }

        // Mark session as logged out
        $session->update([
            'logout_at' => now(),
            'is_current' => false,
            'revoked_by' => $user->id,
            'revoke_reason' => 'User revoked from session management',
        ]);

        // Invalidate the actual Laravel session
        $this->invalidateLaravelSession($session->session_id);

        // Log the action
        $this->logSessionAction($user, $session, 'session_revoked');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Device logged out successfully',
            ]);
        }

        ToastMagic::success('Device logged out successfully');
        return redirect()->back();
    }

    /**
     * Revoke all sessions except current (logout all devices)
     */
    public function revokeAllSessions(Request $request)
    {
        $user = Auth::user();
        $currentSessionId = session()->getId();

        // Require password confirmation for security
        if ($request->has('password')) {
            if (!Hash::check($request->password, $user->password)) {
                return $this->errorResponse('Incorrect password', $request, 422);
            }
        }

        // Get all active sessions except current
        $sessions = UserSession::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->where('session_id', '!=', $currentSessionId)
            ->get();

        $revokedCount = 0;

        foreach ($sessions as $session) {
            $session->update([
                'logout_at' => now(),
                'is_current' => false,
                'revoked_by' => $user->id,
                'revoke_reason' => 'User logged out all devices',
            ]);

            $this->invalidateLaravelSession($session->session_id);
            $revokedCount++;
        }

        // Also revoke any secure auth tokens if exists
        if (class_exists(\App\Models\SecureAuthToken::class)) {
            \App\Models\SecureAuthToken::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        // Log the action
        if (class_exists(LoginHistory::class)) {
            try {
                LoginHistory::create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'logout_all_devices',
                    'failure_reason' => "Revoked {$revokedCount} sessions",
                    'created_at' => now(),
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to log logout_all_devices: ' . $e->getMessage());
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $revokedCount > 0 
                    ? "Logged out from {$revokedCount} device(s)" 
                    : "No other devices to log out",
                'revoked_count' => $revokedCount,
            ]);
        }

        ToastMagic::success($revokedCount > 0 
            ? "Logged out from {$revokedCount} device(s)" 
            : "No other devices to log out");
        return redirect()->back();
    }

    /**
     * Admin: View all active sessions for a user
     */
    public function adminViewUserSessions($userId)
    {
        if (!Auth::user()->can('manage users') && Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied');
            return redirect()->back();
        }

        $targetUser = User::findOrFail($userId);
        
        $sessions = UserSession::where('user_id', $userId)
            ->whereNull('logout_at')
            ->orderByDesc('last_activity_at')
            ->get()
            ->map(function ($session) {
                return $this->formatSession($session);
            });

        $loginHistory = collect([]);
        if (class_exists(LoginHistory::class)) {
            $loginHistory = LoginHistory::where('user_id', $userId)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
        }

        return view('admin.user-sessions', compact('targetUser', 'sessions', 'loginHistory'));
    }

    /**
     * Admin: Force logout a user from all devices
     */
    public function adminForceLogout(Request $request, $userId)
    {
        $admin = Auth::user();
        
        if (!$admin->can('manage users') && $admin->type !== 'super admin') {
            return $this->errorResponse('Permission denied', $request, 403);
        }

        $targetUser = User::findOrFail($userId);
        
        // Prevent super admin from being force logged out by non-super admin
        if ($targetUser->type === 'super admin' && $admin->type !== 'super admin') {
            return $this->errorResponse('Cannot force logout super admin', $request, 403);
        }

        $reason = $request->input('reason', 'Forced logout by administrator');

        // Revoke all sessions
        $sessions = UserSession::where('user_id', $userId)
            ->whereNull('logout_at')
            ->get();

        $revokedCount = 0;

        foreach ($sessions as $session) {
            $session->update([
                'logout_at' => now(),
                'is_current' => false,
                'revoked_by' => $admin->id,
                'revoke_reason' => $reason,
            ]);

            $this->invalidateLaravelSession($session->session_id);
            $revokedCount++;
        }

        // Revoke auth tokens if exists
        if (class_exists(\App\Models\SecureAuthToken::class)) {
            \App\Models\SecureAuthToken::where('user_id', $userId)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        // Update user record
        $targetUser->update([
            'current_session_id' => null,
            'force_logout_at' => now(),
        ]);

        // Set a flag that will force re-authentication on next request
        Cache::put("force_logout:{$userId}", now()->timestamp, 3600);

        // Log the action
        if (class_exists(LoginHistory::class)) {
            try {
                LoginHistory::create([
                    'user_id' => $userId,
                    'email' => $targetUser->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'admin_force_logout',
                    'failure_reason' => "Admin {$admin->id} forced logout: {$reason}",
                    'created_at' => now(),
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to log admin force logout: ' . $e->getMessage());
            }
        }

        Log::info('Admin force logout', [
            'admin_id' => $admin->id,
            'target_user_id' => $userId,
            'reason' => $reason,
            'sessions_revoked' => $revokedCount,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "User logged out from {$revokedCount} device(s)",
                'revoked_count' => $revokedCount,
            ]);
        }

        ToastMagic::success("User logged out from {$revokedCount} device(s)");
        return redirect()->back();
    }

    /**
     * Admin: Force logout a specific session
     */
    public function adminRevokeSession(Request $request, $sessionId)
    {
        $admin = Auth::user();
        
        if (!$admin->can('manage users') && $admin->type !== 'super admin') {
            return $this->errorResponse('Permission denied', $request, 403);
        }

        $session = UserSession::findOrFail($sessionId);
        $targetUser = User::find($session->user_id);

        // Security check
        if ($targetUser && $targetUser->type === 'super admin' && $admin->type !== 'super admin') {
            return $this->errorResponse('Cannot revoke super admin session', $request, 403);
        }

        $session->update([
            'logout_at' => now(),
            'is_current' => false,
            'revoked_by' => $admin->id,
            'revoke_reason' => $request->input('reason', 'Revoked by administrator'),
        ]);

        $this->invalidateLaravelSession($session->session_id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Session revoked successfully',
            ]);
        }

        ToastMagic::success('Session revoked successfully');
        return redirect()->back();
    }

    /**
     * Get session statistics for admin dashboard
     */
    public function adminSessionStats()
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $stats = [
            'total_active_sessions' => UserSession::whereNull('logout_at')
                ->where('last_activity_at', '>', now()->subHours(24))
                ->count(),
            
            'active_users' => UserSession::whereNull('logout_at')
                ->where('last_activity_at', '>', now()->subMinutes(15))
                ->distinct('user_id')
                ->count('user_id'),
            
            'sessions_by_device' => UserSession::whereNull('logout_at')
                ->where('last_activity_at', '>', now()->subHours(24))
                ->select('device_type', DB::raw('count(*) as count'))
                ->groupBy('device_type')
                ->pluck('count', 'device_type'),
            
            'sessions_by_browser' => UserSession::whereNull('logout_at')
                ->where('last_activity_at', '>', now()->subHours(24))
                ->select('browser', DB::raw('count(*) as count'))
                ->groupBy('browser')
                ->orderByDesc('count')
                ->limit(5)
                ->pluck('count', 'browser'),
        ];

        // Add login history stats if table exists
        if (class_exists(LoginHistory::class) && \Schema::hasTable('login_histories')) {
            $stats['logins_today'] = LoginHistory::whereDate('created_at', today())
                ->where('status', 'success')
                ->count();
            
            $stats['failed_logins_today'] = LoginHistory::whereDate('created_at', today())
                ->where('status', 'failed')
                ->count();
            
            $stats['suspicious_logins_today'] = LoginHistory::whereDate('created_at', today())
                ->whereIn('status', ['blocked', 'locked'])
                ->count();
        }

        return response()->json(['success' => true, 'stats' => $stats]);
    }

    /**
     * Bulk revoke sessions (admin)
     */
    public function adminBulkRevoke(Request $request)
    {
        $admin = Auth::user();
        
        if (!$admin->can('manage users') && $admin->type !== 'super admin') {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $sessionIds = $request->input('session_ids', []);
        $reason = $request->input('reason', 'Bulk revoked by administrator');

        if (empty($sessionIds)) {
            return response()->json(['error' => 'No sessions selected'], 400);
        }

        $revokedCount = 0;

        foreach ($sessionIds as $sessionId) {
            $session = UserSession::find($sessionId);
            if ($session && is_null($session->logout_at)) {
                $session->update([
                    'logout_at' => now(),
                    'is_current' => false,
                    'revoked_by' => $admin->id,
                    'revoke_reason' => $reason,
                ]);
                $this->invalidateLaravelSession($session->session_id);
                $revokedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Revoked {$revokedCount} session(s)",
            'revoked_count' => $revokedCount,
        ]);
    }

    /**
     * Update last activity for current session (heartbeat)
     */
    public function heartbeat(Request $request)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['authenticated' => false], 401);
        }

        // Check if user was force logged out
        $forceLogout = Cache::get("force_logout:{$user->id}");
        if ($forceLogout) {
            Auth::logout();
            $request->session()->invalidate();
            Cache::forget("force_logout:{$user->id}");
            
            return response()->json([
                'authenticated' => false,
                'force_logout' => true,
                'message' => 'You have been logged out by an administrator',
            ], 401);
        }

        // Update session activity
        UserSession::where('user_id', $user->id)
            ->where('session_id', session()->getId())
            ->update(['last_activity_at' => now()]);

        return response()->json([
            'authenticated' => true,
            'timestamp' => now()->timestamp,
        ]);
    }

    /**
     * Show login history
     */
    public function loginHistory(Request $request)
    {
        $user = Auth::user();
        
        $history = collect([]);
        
        if (class_exists(LoginHistory::class) && \Schema::hasTable('login_histories')) {
            $history = LoginHistory::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->paginate(20);
        }

        return view('user.login-history', compact('history'));
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Format session for display
     */
    protected function formatSession(UserSession $session): array
    {
        $isCurrentSession = $session->session_id === session()->getId();
        
        return [
            'id' => $session->id,
            'session_id' => $session->session_id,
            'device_type' => $session->device_type ?? 'desktop',
            'device_name' => $session->device_name ?? $this->guessDeviceName($session),
            'device_icon' => $this->getDeviceIcon($session->device_type),
            'browser' => $session->browser ?? 'Unknown',
            'browser_version' => $session->browser_version,
            'platform' => $session->platform ?? 'Unknown',
            'platform_version' => $session->platform_version,
            'ip_address' => $session->ip_address,
            'location' => $this->formatLocation($session->city, $session->country),
            'country' => $session->country,
            'city' => $session->city,
            'is_current' => $isCurrentSession,
            'login_at' => $session->login_at?->format('M d, Y H:i'),
            'login_at_human' => $session->login_at?->diffForHumans(),
            'last_activity' => $session->last_activity_at?->format('M d, Y H:i'),
            'last_activity_human' => $session->last_activity_at?->diffForHumans(),
            'is_active' => $session->last_activity_at && $session->last_activity_at->gt(now()->subMinutes(15)),
        ];
    }

    /**
     * Guess device name from session data
     */
    protected function guessDeviceName(UserSession $session): string
    {
        $browser = $session->browser ?? 'Browser';
        $platform = $session->platform ?? '';
        
        if ($session->device_type === 'mobile') {
            if (str_contains(strtolower($platform), 'ios')) {
                return 'iPhone';
            }
            if (str_contains(strtolower($platform), 'android')) {
                return 'Android Phone';
            }
            return 'Mobile Device';
        }
        
        if ($session->device_type === 'tablet') {
            if (str_contains(strtolower($platform), 'ios')) {
                return 'iPad';
            }
            return 'Tablet';
        }
        
        return "{$browser} on {$platform}";
    }

    /**
     * Get device icon class
     */
    protected function getDeviceIcon(?string $deviceType): string
    {
        return match ($deviceType) {
            'mobile' => 'ti ti-device-mobile',
            'tablet' => 'ti ti-device-tablet',
            default => 'ti ti-device-desktop',
        };
    }

    /**
     * Format location string
     */
    protected function formatLocation(?string $city, ?string $country): string
    {
        if ($city && $country) {
            return "{$city}, {$country}";
        }
        return $country ?? $city ?? 'Unknown location';
    }

    /**
     * Invalidate Laravel session from database
     */
    protected function invalidateLaravelSession(string $sessionId): void
    {
        try {
            // If using database sessions
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('id', $sessionId)
                    ->delete();
            }
            
            // If using file sessions
            if (config('session.driver') === 'file') {
                $path = storage_path('framework/sessions/' . $sessionId);
                if (file_exists($path)) {
                    unlink($path);
                }
            }
            
            // If using redis sessions
            if (config('session.driver') === 'redis') {
                $prefix = config('session.cookie', 'laravel_session');
                Cache::store('redis')->forget("{$prefix}:{$sessionId}");
            }
        } catch (\Exception $e) {
            Log::warning('Failed to invalidate session: ' . $e->getMessage());
        }
    }

    /**
     * Log session action
     */
    protected function logSessionAction(User $user, UserSession $session, string $action): void
    {
        if (!class_exists(LoginHistory::class)) {
            return;
        }

        try {
            LoginHistory::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'device_type' => $session->device_type,
                'browser' => $session->browser,
                'platform' => $session->platform,
                'status' => $action,
                'failure_reason' => "Target session: {$session->id}",
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to log session action: ' . $e->getMessage());
        }
    }

    /**
     * Error response helper
     */
    protected function errorResponse(string $message, Request $request, int $status = 400)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], $status);
        }

        ToastMagic::error($message);
        return redirect()->back();
    }

    /*
    |--------------------------------------------------------------------------
    | Device Detection Helpers
    |--------------------------------------------------------------------------
    */

    protected function getDeviceType(?string $userAgent): string
    {
        if (!$userAgent) {
            return 'desktop';
        }

        $mobileRegex = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tabletRegex = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';

        if (preg_match($mobileRegex, $userAgent)) {
            return 'mobile';
        } elseif (preg_match($tabletRegex, $userAgent)) {
            return 'tablet';
        }

        return 'desktop';
    }

    protected function getDeviceName(?string $userAgent): ?string
    {
        if (!$userAgent) {
            return null;
        }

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
        if (!$userAgent) {
            return null;
        }

        if (preg_match('/Edg/i', $userAgent)) return 'Edge';
        if (preg_match('/OPR|Opera/i', $userAgent)) return 'Opera';
        if (preg_match('/Chrome/i', $userAgent)) return 'Chrome';
        if (preg_match('/Safari/i', $userAgent)) return 'Safari';
        if (preg_match('/Firefox/i', $userAgent)) return 'Firefox';
        if (preg_match('/MSIE|Trident/i', $userAgent)) return 'Internet Explorer';

        return null;
    }

    protected function getBrowserVersion(?string $userAgent): ?string
    {
        if (!$userAgent) {
            return null;
        }

        $patterns = [
            '/Edg\/([0-9.]+)/i',
            '/OPR\/([0-9.]+)/i',
            '/Chrome\/([0-9.]+)/i',
            '/Version\/([0-9.]+).*Safari/i',
            '/Firefox\/([0-9.]+)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $userAgent, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    protected function getPlatform(?string $userAgent): ?string
    {
        if (!$userAgent) {
            return null;
        }

        if (preg_match('/Windows NT 10/i', $userAgent)) return 'Windows 10';
        if (preg_match('/Windows NT 6.3/i', $userAgent)) return 'Windows 8.1';
        if (preg_match('/Windows NT 6.2/i', $userAgent)) return 'Windows 8';
        if (preg_match('/Windows NT 6.1/i', $userAgent)) return 'Windows 7';
        if (preg_match('/Windows/i', $userAgent)) return 'Windows';
        if (preg_match('/Macintosh|Mac OS X/i', $userAgent)) return 'macOS';
        if (preg_match('/Linux/i', $userAgent)) return 'Linux';
        if (preg_match('/Android/i', $userAgent)) return 'Android';
        if (preg_match('/iPhone|iPad|iPod/i', $userAgent)) return 'iOS';

        return null;
    }

    protected function getPlatformVersion(?string $userAgent): ?string
    {
        if (!$userAgent) {
            return null;
        }

        if (preg_match('/Mac OS X ([0-9_]+)/i', $userAgent, $matches)) {
            return str_replace('_', '.', $matches[1]);
        }

        if (preg_match('/OS ([0-9_]+) like Mac OS X/i', $userAgent, $matches)) {
            return str_replace('_', '.', $matches[1]);
        }

        if (preg_match('/Android ([0-9.]+)/i', $userAgent, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected function getCountryFromIp(?string $ip): ?string
    {
        if (!$ip || $this->isLocalIp($ip)) {
            return null;
        }

        try {
            $cacheKey = "geoip_country_{$ip}";
            return Cache::remember($cacheKey, 86400, function () use ($ip) {
                $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=country", false, stream_context_create([
                    'http' => ['timeout' => 2]
                ]));
                if ($response) {
                    $data = json_decode($response, true);
                    return $data['country'] ?? null;
                }
                return null;
            });
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function getCityFromIp(?string $ip): ?string
    {
        if (!$ip || $this->isLocalIp($ip)) {
            return null;
        }

        try {
            $cacheKey = "geoip_city_{$ip}";
            return Cache::remember($cacheKey, 86400, function () use ($ip) {
                $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=city", false, stream_context_create([
                    'http' => ['timeout' => 2]
                ]));
                if ($response) {
                    $data = json_decode($response, true);
                    return $data['city'] ?? null;
                }
                return null;
            });
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function isLocalIp(?string $ip): bool
    {
        if (!$ip) {
            return true;
        }

        return in_array($ip, ['127.0.0.1', '::1']) ||
            filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}