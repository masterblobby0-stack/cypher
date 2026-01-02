<?php
// app/Http/Middleware/BlockDemoOnApp.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class BlockDemoOnApp
{
    /**
     * Demo user email
     */
    protected const DEMO_USER_EMAIL = 'demo@radiaxisp.com';

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        // =============================================
        // Block demo user on app.radiaxisp.com
        // =============================================
        if ($host === 'app.radiaxisp.com') {
            if (auth()->check() && auth()->user()->email === self::DEMO_USER_EMAIL) {
                
                Log::warning('Demo user blocked from app.radiaxisp.com', [
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                ]);
                
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Demo account can only be used on demo.radiaxisp.com',
                        'redirect' => 'https://demo.radiaxisp.com/home'
                    ], 403);
                }

                return redirect()->away('https://demo.radiaxisp.com/home')
                    ->with('warning', 'Demo account can only be used on demo.radiaxisp.com');
            }
        }

        // =============================================
        // Block demo user on auth.radiaxisp.com
        // =============================================
        if ($host === 'auth.radiaxisp.com') {
            if (auth()->check() && auth()->user()->email === self::DEMO_USER_EMAIL) {
                
                Log::warning('Demo user blocked from auth.radiaxisp.com', [
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                ]);
                
                return redirect()->away('https://demo.radiaxisp.com/home')
                    ->with('warning', 'Demo account can only be used on demo.radiaxisp.com');
            }
        }

        // =============================================
        // Block non-demo users on demo.radiaxisp.com
        // =============================================
        if ($host === 'demo.radiaxisp.com') {
            if (auth()->check() && auth()->user()->email !== self::DEMO_USER_EMAIL) {
                
                Log::info('Real user redirected from demo to app', [
                    'user_email' => auth()->user()->email,
                    'path' => $request->path(),
                ]);
                
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please use app.radiaxisp.com for your account',
                        'redirect' => 'https://app.radiaxisp.com/home'
                    ], 403);
                }

                return redirect()->away('https://app.radiaxisp.com/home')
                    ->with('info', 'Redirecting to app.radiaxisp.com for your account');
            }
        }

        return $next($request);
    }
}