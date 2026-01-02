<?php
// app/Http/Middleware/Authenticate.php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        $host = $request->getHost();
        
        // Demo subdomain - go to demo login
        if ($host === 'demo.radiaxisp.com') {
            return '/demo-login';
        }
        
        // Auth subdomain
        if ($host === 'auth.radiaxisp.com') {
            return '/login';
        }
        
        // App subdomain & others - go to auth subdomain
        $path = $request->path();
        $noRedirectPaths = ['login', 'logout', 'auth/', 'register', 'demo-login'];
        
        foreach ($noRedirectPaths as $excludePath) {
            if (str_starts_with($path, $excludePath)) {
                return 'https://auth.radiaxisp.com/login';
            }
        }
        
        $intended = 'https://' . $host . '/' . $path;
        $query = $request->getQueryString();
        if ($query) {
            $intended .= '?' . $query;
        }
        
        return 'https://auth.radiaxisp.com/login?redirect=' . urlencode($intended);
    }
}