<?php
// app/Http/Middleware/SubdomainSession.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SubdomainSession
{
    /**
     * Handle an incoming request.
     * Set different session cookie names for demo vs app/auth
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        
        if ($host === 'demo.radiaxisp.com') {
            // Demo gets its own isolated session
            config([
                'session.cookie' => 'radiax_demo_session',
                'session.domain' => 'demo.radiaxisp.com',
            ]);
        } else {
            // App and Auth share session
            config([
                'session.cookie' => 'radiax_session',
                'session.domain' => '.radiaxisp.com',
            ]);
        }
        
        return $next($request);
    }
}