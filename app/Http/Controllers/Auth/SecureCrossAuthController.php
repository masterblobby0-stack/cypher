<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SecureTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SecureCrossAuthController extends Controller
{
    private SecureTokenService $tokenService;

    public function __construct(SecureTokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * Handle secure callback from auth subdomain
     * Route: GET /auth/secure-callback
     */
    public function callback(Request $request)
    {
        $accessToken = $request->query('token');
        
        if (!$accessToken) {
            Log::warning('Auth callback without token', ['ip' => $request->ip()]);
            return redirect('/login')->with('error', 'Invalid authentication request.');
        }

        try {
            $tokenData = $this->tokenService->validateAccessToken($accessToken, $request);

            if (!$tokenData) {
                return redirect('/login')->with('error', 'Authentication failed. Please try again.');
            }

            // Get user and verify still active
            $user = \App\Models\User::find($tokenData['user_id']);
            
            if (!$user || $user->is_active == 0 || $user->delete_status == 0) {
                return redirect('/login')->with('error', 'Account is not active.');
            }

            // Log the user in with remember token
            Auth::login($user, true);

            // Regenerate session for security
            $request->session()->regenerate();

            // Store refresh token in secure cookie
            if ($request->query('refresh_token')) {
                $this->setRefreshTokenCookie($request->query('refresh_token'));
            }

            // Determine redirect URL
            $intendedUrl = $tokenData['intended_url'];
            
            if (!$intendedUrl || $this->isAuthUrl($intendedUrl)) {
                $intendedUrl = $this->getDefaultUrl($user);
            }

            return redirect($intendedUrl);

        } catch (\Exception $e) {
            Log::error('Auth callback error', [
                'error' => $e->getMessage(),
                'ip' => $request->ip()
            ]);
            return redirect('/login')->with('error', 'Authentication error. Please try again.');
        }
    }

    /**
     * Refresh access token
     * Route: POST /auth/refresh
     */
    public function refresh(Request $request)
    {
        $refreshToken = $request->cookie('refresh_token') ?? $request->input('refresh_token');

        if (!$refreshToken) {
            return response()->json(['error' => 'No refresh token'], 401);
        }

        try {
            $tokens = $this->tokenService->refreshAccessToken($refreshToken, $request);

            if (!$tokens) {
                return response()->json(['error' => 'Invalid refresh token'], 401);
            }

            $response = response()->json([
                'success' => true,
                'expires_in' => $tokens['expires_in'],
            ]);

            // Update refresh token cookie
            $this->setRefreshTokenCookie($tokens['refresh_token']);

            return $response;

        } catch (\Exception $e) {
            return response()->json(['error' => 'Token refresh failed'], 500);
        }
    }

    /**
     * Logout and revoke all tokens
     * Route: POST /auth/logout
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            // Revoke all tokens
            $this->tokenService->revokeAllUserTokens($user->id, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Clear refresh token cookie
        $cookie = cookie()->forget('refresh_token');

        return redirect('https://auth.radiaxisp.com/login')
            ->withCookie($cookie)
            ->with('success', 'Logged out successfully');
    }

    /**
     * Set secure refresh token cookie
     */
    private function setRefreshTokenCookie(string $refreshToken): void
    {
        cookie()->queue(cookie(
            'refresh_token',
            $refreshToken,
            60 * 24 * 7, // 7 days
            '/',
            '.radiaxisp.com', // Shared across subdomains
            true,  // Secure (HTTPS only)
            true,  // HttpOnly
            false, // Raw
            'Strict' // SameSite
        ));
    }

    /**
     * Check if URL is an auth URL
     */
    private function isAuthUrl(string $url): bool
    {
        $authPaths = ['/login', '/logout', '/register', '/password', 'auth.radiaxisp.com'];
        foreach ($authPaths as $path) {
            if (str_contains($url, $path)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get default URL based on user type
     */
    private function getDefaultUrl($user): string
    {
        return match($user->type) {
            'super admin' => '/dashboard',
            'company' => '/home',
            default => '/user-dashboard',
        };
    }
}
