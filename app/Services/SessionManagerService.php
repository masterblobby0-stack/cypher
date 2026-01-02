<?php
// app/Services/SessionManagerService.php

namespace App\Services;

use App\Models\User;
use App\Models\UserSession;
use App\Models\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionManagerService
{
    protected DeviceDetectorService $deviceDetector;
    protected GeoLocationService $geoLocation;

    public function __construct(
        DeviceDetectorService $deviceDetector,
        GeoLocationService $geoLocation
    ) {
        $this->deviceDetector = $deviceDetector;
        $this->geoLocation = $geoLocation;
    }

    /**
     * Create a new session for user
     */
    public function createSession(User $user, Request $request): UserSession
    {
        $deviceInfo = $this->deviceDetector->parse($request);
        $locationInfo = $this->geoLocation->lookup($request->ip());

        // Mark all other sessions as not current
        $user->sessions()->update(['is_current' => false]);

        return UserSession::create([
            'user_id' => $user->id,
            'session_id' => session()->getId(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$deviceInfo,
            ...$locationInfo,
            'is_current' => true,
            'last_activity_at' => now(),
            'login_at' => now(),
        ]);
    }

    /**
     * Update session activity
     */
    public function updateActivity(User $user, Request $request): void
    {
        $sessionId = session()->getId();

        UserSession::where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->update([
                'last_activity_at' => now(),
                'ip_address' => $request->ip(),
            ]);
    }

    /**
     * End a session
     */
    public function endSession(User $user, ?string $sessionId = null): void
    {
        $query = $user->sessions();

        if ($sessionId) {
            $query->where('session_id', $sessionId);
        } else {
            $query->where('session_id', session()->getId());
        }

        $query->update([
            'logout_at' => now(),
            'is_current' => false,
        ]);
    }

    /**
     * End all other sessions (logout other devices)
     */
    public function endOtherSessions(User $user): int
    {
        $currentSessionId = session()->getId();

        $affected = $user->sessions()
            ->where('session_id', '!=', $currentSessionId)
            ->whereNull('logout_at')
            ->update([
                'logout_at' => now(),
                'is_current' => false,
            ]);

        // Also invalidate from sessions table
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();

        return $affected;
    }

    /**
     * End a specific session by ID
     */
    public function terminateSession(User $user, int $sessionId): bool
    {
        $session = $user->sessions()->find($sessionId);

        if (!$session) {
            return false;
        }

        // Remove from sessions table
        DB::table('sessions')
            ->where('id', $session->session_id)
            ->delete();

        // Update our tracking
        $session->update([
            'logout_at' => now(),
            'is_current' => false,
        ]);

        return true;
    }

    /**
     * Log authentication attempt
     */
    public function logAttempt(
        Request $request,
        string $status,
        ?User $user = null,
        ?string $failureReason = null
    ): LoginHistory {
        $deviceInfo = $this->deviceDetector->parse($request);
        $locationInfo = $this->geoLocation->lookup($request->ip());

        return LoginHistory::create([
            'user_id' => $user?->id,
            'email' => $request->input('email'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device_type' => $deviceInfo['device_type'],
            'browser' => $deviceInfo['browser'],
            'platform' => $deviceInfo['platform'],
            'country' => $locationInfo['country'],
            'city' => $locationInfo['city'],
            'status' => $status,
            'failure_reason' => $failureReason,
            'created_at' => now(),
        ]);
    }

    /**
     * Check for suspicious login (new device/location)
     */
    public function isSuspiciousLogin(User $user, Request $request): bool
    {
        $deviceInfo = $this->deviceDetector->parse($request);
        $locationInfo = $this->geoLocation->lookup($request->ip());

        // Check if we've seen this device before
        $knownDevice = $user->sessions()
            ->where('browser', $deviceInfo['browser'])
            ->where('platform', $deviceInfo['platform'])
            ->where('device_type', $deviceInfo['device_type'])
            ->exists();

        if (!$knownDevice) {
            return true;
        }

        // Check if we've seen this location before
        if ($locationInfo['country']) {
            $knownLocation = $user->sessions()
                ->where('country', $locationInfo['country'])
                ->exists();

            if (!$knownLocation) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clean up old sessions
     */
    public function cleanupOldSessions(int $days = 30): int
    {
        return UserSession::where('last_activity_at', '<', now()->subDays($days))
            ->orWhere('logout_at', '<', now()->subDays($days))
            ->delete();
    }
}