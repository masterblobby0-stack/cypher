<?php
// app/Http/Middleware/RedirectIfAuthenticated.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    protected const DEMO_USER_EMAIL = 'demo@radiaxisp.com';

    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;
        $host = $request->getHost();

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();
                
                // Demo user
                if ($user->email === self::DEMO_USER_EMAIL) {
                    // Demo user should only be on demo subdomain
                    if ($host !== 'demo.radiaxisp.com') {
                        return redirect()->away('https://demo.radiaxisp.com/home');
                    }
                    return redirect('/home');
                }
                
                // Real user
                // Real user should NOT be on demo subdomain
                if ($host === 'demo.radiaxisp.com') {
                    return redirect()->away('https://app.radiaxisp.com/home');
                }
                
                // Real user on auth subdomain - go to app
                if ($host === 'auth.radiaxisp.com') {
                    return redirect()->away('https://app.radiaxisp.com/home');
                }
                
                // Real user on app subdomain - go to appropriate dashboard
                return match($user->type ?? 'user') {
                    'super admin' => redirect('/dashboard'),
                    'company' => redirect('/home'),
                    default => redirect('/user-dashboard'),
                };
            }
        }

        return $next($request);
    }
}