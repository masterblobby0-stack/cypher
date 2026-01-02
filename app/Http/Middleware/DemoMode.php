<?php
// app/Http/Middleware/DemoMode.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoMode
{
    /**
     * POST routes that ARE allowed (non-create actions like login, search, etc.)
     */
    protected array $allowedPostRoutes = [
        // Authentication (LOCAL only - not cross-subdomain)
        'login',
        'logout',
        'demo.login',
        
        // Theme & UI
        'change.mode',
        'user.theme.toggle',
        
        // Search & Data fetching (POST used for filtering)
        'search.json',
        'customers.datatable',
        'transaction.period.data',
        'leads.json',
        'customer.transaction.data',
        
        // STK Push & Payment queries (viewing/querying, not creating)
        'customer.queryStk',
        'customer.queryRenewalStk',
        'plan.payment.status',
        'plan.extra.clients.status',
        
        // NAS/Router status checks
        'nas.checkStatus',
        
        // Cookie consent
        'cookie-consent',
    ];

    /**
     * Routes that should ALWAYS be blocked (even PUT/PATCH)
     */
    protected array $alwaysBlockedRoutes = [
        // Sensitive settings that shouldn't be changed
        'company.payment.settings',
        'sms.setting',
        'whatsapp.setting',
        'email.settings',
        'company.email.settings',
        'payment.settings',
        'pusher.setting',
        'recaptcha.settings.store',
        'storage.settings',
        
        // User password changes
        'update.password',
        'user.password.update',
        
        // Impersonation
        'login.with.company',
        
        // Cross-subdomain auth (BLOCK in demo mode)
        'auth.secure.callback',
        'auth.refresh',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip if demo mode is off
        if (!config('app.demo_mode', false)) {
            return $next($request);
        }

        // =============================================
        // DEMO MODE: Block cross-subdomain authentication
        // =============================================
        
        // Block access to secure callback (prevents auth.radiaxisp.com login)
        if ($request->routeIs('auth.secure.callback')) {
            return $this->demoResponse(
                $request, 
                'Cross-subdomain authentication is disabled in demo mode. Please use the demo login.',
                '/demo-login'
            );
        }

        // Block any redirect attempts to auth subdomain
        $referer = $request->headers->get('referer', '');
        if (str_contains($referer, 'auth.radiaxisp.com') && !$request->routeIs('demo.*')) {
            return redirect('/demo-login')->with('warning', 'Please use the demo login to access the demo.');
        }

        // Always allow GET requests (viewing)
        if ($request->isMethod('GET')) {
            return $next($request);
        }

        // Check if route is always blocked (even for edits)
        foreach ($this->alwaysBlockedRoutes as $route) {
            if ($request->routeIs($route)) {
                return $this->demoResponse($request, 'This action is not available in demo mode. Create an account for full access!');
            }
        }

        // Block ALL DELETE requests
        if ($request->isMethod('DELETE')) {
            return $this->demoResponse($request, 'Deleting is disabled in demo mode. Create an account for full access!');
        }

        // For POST requests - only allow specific non-create actions
        if ($request->isMethod('POST')) {
            // Check if this POST is allowed
            foreach ($this->allowedPostRoutes as $route) {
                if ($request->routeIs($route)) {
                    return $next($request);
                }
            }
            
            // Block all other POST requests (these are typically "create" actions)
            return $this->demoResponse($request, 'Creating new items is disabled in demo mode. Create an account for full access!');
        }

        // Allow PUT and PATCH requests (editing existing items)
        if ($request->isMethod('PUT') || $request->isMethod('PATCH')) {
            return $next($request);
        }

        // Block any other methods
        return $this->demoResponse($request, 'This action is not available in demo mode.');
    }

    /**
     * Return demo mode restriction response
     */
    protected function demoResponse(Request $request, string $message, ?string $redirectTo = null): Response
    {
        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'demo_mode' => true,
                'cta' => [
                    'text' => 'Create Account',
                    'url' => 'https://auth.radiaxisp.com/register/company'
                ]
            ], 403);
        }

        // For regular requests, use ToastMagic
        if (class_exists(\Devrabiul\ToastMagic\Facades\ToastMagic::class)) {
            \Devrabiul\ToastMagic\Facades\ToastMagic::warning($message);
        }

        if ($redirectTo) {
            return redirect($redirectTo)->with('warning', $message);
        }

        return back()->with('warning', $message);
    }
}