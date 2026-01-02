<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFirstLogin
{
    /**
     * Handle an incoming request.
     * Redirect first-time company users to settings page
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && 
            $user->type === 'company' && 
            $user->is_first_login && 
            !$request->routeIs('company.settings.*') &&
            !$request->routeIs('logout') &&
            !$request->routeIs('profile')
        ) {
            return redirect()->route('company.settings.index')
                ->with('setup_required', true)
                ->with('setup_message', 'Please complete your company setup before continuing.');
        }

        return $next($request);
    }
}