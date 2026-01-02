<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $this->updateLastActivity($request);
        }

        return $next($request);
    }

    protected function updateLastActivity(Request $request): void
    {
        $userId = Auth::id();
        $sessionId = session()->getId();
        
        // Only update every 60 seconds to reduce DB load
        $cacheKey = "user_activity:{$userId}:{$sessionId}";
        
        if (!Cache::has($cacheKey)) {
            Cache::put($cacheKey, true, 60);
            
            UserSession::where('user_id', $userId)
                ->where('session_id', $sessionId)
                ->update(['last_activity_at' => now()]);
        }
    }
}
