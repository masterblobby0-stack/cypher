<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use App\Models\UserSession;
use App\Models\Utility;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class LoginController extends Controller
{
    /**
     * Base URL for main app
     */
    protected string $appBaseUrl = 'https://app.radiaxisp.com';

    /**
     * Base URL for auth subdomain
     */
    protected string $authBaseUrl = 'https://auth.radiaxisp.com';

    /**
     * Maximum login attempts before lockout
     */
    protected int $maxAttempts = 5;

    /**
     * Lockout duration in seconds (5 minutes)
     */
    protected int $decaySeconds = 300;

    /**
     * Show the login form.
     */
    public function index(Request $request)
    {
        // Store intended URL if coming from a redirect
        if ($request->has('redirect')) {
            session()->put('url.intended', $request->get('redirect'));
        }

        $pageConfigs = ['myLayout' => 'blank'];
        $settings = Utility::settings();

        return view('content.auth.login', [
            'pageConfigs' => $pageConfigs,
            'settings' => $settings,
        ]);
    }

    /**
     * Handle a login request (first step: credentials).
     */
    public function login(Request $request)
    {
        // =============================================
        // Rate Limiting
        // =============================================
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, $this->maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->logAuthAttempt($request, 'blocked', null, 'Rate limited');

            throw ValidationException::withMessages([
                'email' => __('Too many login attempts. Please try again in :seconds seconds.', [
                    'seconds' => $seconds,
                ]),
            ])->status(429);
        }

        // =============================================
        // Validate Input
        // =============================================
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // =============================================
        // Find User
        // =============================================
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            RateLimiter::hit($throttleKey, $this->decaySeconds);
            $this->logAuthAttempt($request, 'failed', null, 'User not found');

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // =============================================
        // Check Account Lock Status
        // =============================================
        if (method_exists($user, 'isLocked') && $user->isLocked()) {
            $minutes = $user->getLockRemainingMinutes();
            $this->logAuthAttempt($request, 'locked', $user);

            throw ValidationException::withMessages([
                'email' => __('Your account is locked due to too many failed attempts. Please try again in :minutes minutes.', [
                    'minutes' => $minutes,
                ]),
            ]);
        }

        // =============================================
        // Check Account Suspension
        // =============================================
        if ($user->is_suspended ?? false) {
            $this->logAuthAttempt($request, 'failed', $user, 'Account suspended');

            throw ValidationException::withMessages([
                'email' => __('Your account has been suspended. Reason: :reason', [
                    'reason' => $user->suspended_reason ?? 'Contact support for details.',
                ]),
            ]);
        }

        // =============================================
        // Check Account Status
        // =============================================
        if ($user->is_disable == 0 && !in_array($user->type, ['company', 'super admin'])) {
            $this->logAuthAttempt($request, 'failed', $user, 'Account disabled');

            throw ValidationException::withMessages([
                'email' => __('Your account is disabled. Please contact your Administrator.'),
            ]);
        }

        if ($user->is_active == 0) {
            $this->logAuthAttempt($request, 'failed', $user, 'Account inactive');

            throw ValidationException::withMessages([
                'email' => __('Your account is deactivated. Please contact your Administrator.'),
            ]);
        }

        // Check company user login status
        if ($user->type != 'super admin') {
            $companyUser = User::find($user->created_by);
            if ($companyUser && $companyUser->is_enable_login == 0) {
                $this->logAuthAttempt($request, 'failed', $user, 'Company login disabled');

                throw ValidationException::withMessages([
                    'email' => __('Login is disabled by your company administrator.'),
                ]);
            }
        }

        // =============================================
        // Attempt Authentication
        // =============================================
        if (!Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, $this->decaySeconds);

            // Record failed attempt
            if (method_exists($user, 'recordFailedAttempt')) {
                $locked = $user->recordFailedAttempt();
                $this->logAuthAttempt($request, $locked ? 'locked' : 'failed', $user, 'Wrong password');

                if ($locked) {
                    throw ValidationException::withMessages([
                        'email' => __('Too many failed attempts. Your account has been locked for 30 minutes.'),
                    ]);
                }

                $remaining = $user->getRemainingAttempts();

                throw ValidationException::withMessages([
                    'email' => __('These credentials do not match our records. :remaining attempts remaining.', [
                        'remaining' => $remaining,
                    ]),
                ]);
            }

            $this->logAuthAttempt($request, 'failed', $user, 'Wrong password');

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // =============================================
        // Authentication Successful
        // =============================================
        RateLimiter::clear($throttleKey);

        if (method_exists($user, 'clearFailedAttempts')) {
            $user->clearFailedAttempts();
        }

        // Regenerate session to prevent session fixation
        $request->session()->regenerate();

        // =============================================
        // Check if OTP is required
        // =============================================
        $settings = Utility::settings();
        $requireOtp = $settings['require_otp_login'] ?? false;

        if ($requireOtp && $user->type != 'super admin') {
            // Generate a random OTP
            $otp = rand(100000, 999999);

            // Store OTP and user ID in the session
            Session::put('otp', $otp);
            Session::put('otp_user_id', Auth::id());
            Session::put('otp_expires_at', now()->addMinutes(10));

            // Log OTP generation
            $this->logAuthAttempt($request, 'otp_sent', $user);

            // Send OTP to user via email or SMS
            // Mail::to($user->email)->send(new OtpMail($otp));

            // For development, log the OTP
            \Log::info("OTP for {$user->email}: {$otp}");

            // Logout the user temporarily until OTP is verified
            Auth::logout();

            ToastMagic::info('OTP sent to your email');
            return redirect()->route('otp.verify.form');
        }

        // =============================================
        // No OTP Required - Complete Login
        // =============================================
        return $this->completeLogin($user, $request);
    }

    /**
     * Show the OTP verification form.
     */
    public function showOtpForm()
    {
        // Check if OTP session exists
        if (!Session::has('otp_user_id')) {
            return redirect()->away($this->authBaseUrl . '/login')->with('error', 'Session expired. Please login again.');
        }

        // Check if OTP expired
        $expiresAt = Session::get('otp_expires_at');
        if ($expiresAt && now()->isAfter($expiresAt)) {
            Session::forget(['otp', 'otp_user_id', 'otp_expires_at']);
            return redirect()->away($this->authBaseUrl . '/login')->with('error', 'OTP expired. Please login again.');
        }

        $pageConfigs = ['myLayout' => 'blank'];
        return view('content.auth.otp-verify', ['pageConfigs' => $pageConfigs]);
    }

    /**
     * Handle OTP verification.
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $inputOtp = $request->input('otp');
        $storedOtp = Session::get('otp');
        $userId = Session::get('otp_user_id');
        $expiresAt = Session::get('otp_expires_at');

        // Check if session exists
        if (!$userId) {
            return redirect()->away($this->authBaseUrl . '/login')->with('error', 'Session expired. Please login again.');
        }

        // Check if OTP expired
        if ($expiresAt && now()->isAfter($expiresAt)) {
            Session::forget(['otp', 'otp_user_id', 'otp_expires_at']);
            return redirect()->away($this->authBaseUrl . '/login')->with('error', 'OTP expired. Please login again.');
        }

        // =============================================
        // Verify OTP (Development mode: bypass)
        // =============================================
        $isDevelopment = app()->environment('local', 'development');

        if ($isDevelopment || $inputOtp == $storedOtp) {
            $user = User::find($userId);

            if (!$user) {
                Session::forget(['otp', 'otp_user_id', 'otp_expires_at']);
                return redirect()->away($this->authBaseUrl . '/login')->with('error', 'User not found. Please login again.');
            }

            // Clear OTP data from session
            Session::forget(['otp', 'otp_user_id', 'otp_expires_at']);

            // Log the user in
            Auth::login($user);

            // Complete the login process
            return $this->completeLogin($user, $request);
        }

        // Log failed OTP attempt
        $user = User::find($userId);
        $this->logAuthAttempt($request, 'otp_failed', $user, 'Invalid OTP');

        return back()->withErrors(['otp' => 'The provided OTP is invalid.']);
    }

    /**
     * Resend OTP
     */
    public function resendOtp(Request $request)
    {
        $userId = Session::get('otp_user_id');

        if (!$userId) {
            return redirect()->away($this->authBaseUrl . '/login')->with('error', 'Session expired. Please login again.');
        }

        $user = User::find($userId);

        if (!$user) {
            return redirect()->away($this->authBaseUrl . '/login')->with('error', 'User not found. Please login again.');
        }

        // Rate limit OTP resend
        $resendKey = 'otp_resend_' . $userId;
        if (RateLimiter::tooManyAttempts($resendKey, 3)) {
            $seconds = RateLimiter::availableIn($resendKey);
            return back()->with('error', "Too many resend attempts. Try again in {$seconds} seconds.");
        }

        RateLimiter::hit($resendKey, 60);

        // Generate new OTP
        $otp = rand(100000, 999999);
        Session::put('otp', $otp);
        Session::put('otp_expires_at', now()->addMinutes(10));

        // Send OTP
        // Mail::to($user->email)->send(new OtpMail($otp));

        // For development
        \Log::info("Resent OTP for {$user->email}: {$otp}");

        $this->logAuthAttempt($request, 'otp_resent', $user);

        ToastMagic::success('OTP resent to your email');
        return back();
    }

    /**
     * Complete the login process
     */
    protected function completeLogin(User $user, Request $request)
    {
        // =============================================
        // Set Timezone
        // =============================================
        $setting = Utility::settingsById($user->creatorId());
        $timezone = $setting['timezone'] ?? 'Africa/Nairobi';
        date_default_timezone_set($timezone);

        // =============================================
        // Record Login
        // =============================================
        if (method_exists($user, 'recordLogin')) {
            $user->recordLogin($request->ip(), session()->getId());
        } else {
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);
        }

        // =============================================
        // Create Session Record
        // =============================================
        $this->createUserSession($user, $request);

        // =============================================
        // Log Successful Login
        // =============================================
        $this->logAuthAttempt($request, 'success', $user);

        // =============================================
        // Check for Suspicious Login
        // =============================================
        if ($this->isSuspiciousLogin($user, $request)) {
            session()->flash('warning', __('?? New device or location detected. If this wasn\'t you, please secure your account.'));
        }

        // =============================================
        // Check Password Change Requirements
        // =============================================
        if (method_exists($user, 'mustChangePassword') && $user->mustChangePassword()) {
            session()->flash('warning', __('?? Your password has expired. Please change it for security.'));
        }

        // =============================================
        // Get Redirect URL (Cross-Subdomain Support)
        // =============================================
        $redirectUrl = $this->getRedirectUrl($request, $user);

        ToastMagic::success('Welcome ' . $user->name);

        // Use redirect()->away() for cross-subdomain redirects
        return redirect()->away($redirectUrl);
    }

    /**
     * Get the redirect URL after successful login
     * Handles cross-subdomain redirects for app.radiaxisp.com and auth.radiaxisp.com
     */
    protected function getRedirectUrl(Request $request, User $user, ?string $defaultRoute = null): string
    {
        // Priority 1: Check for redirect parameter in request (from query string)
        $redirectParam = $request->input('redirect');
        if ($redirectParam && $this->isValidRedirectUrl($redirectParam)) {
            session()->forget('url.intended');
            return $redirectParam;
        }

        // Priority 2: Check session for intended URL (stored by middleware)
        $intendedUrl = session()->pull('url.intended');
        if ($intendedUrl && $this->isValidRedirectUrl($intendedUrl)) {
            return $intendedUrl;
        }

        // Priority 3: Default route based on user type or override
        if ($defaultRoute) {
            return $this->appBaseUrl . '/' . ltrim($defaultRoute, '/');
        }

        // Determine default route based on user type
        switch ($user->type) {
            case 'super admin':
                return $this->appBaseUrl . '/dashboard';
            case 'company':
                return $this->appBaseUrl . '/home';
            default:
                return $this->appBaseUrl . '/user-dashboard';
        }
    }

    /**
     * Validate redirect URL to prevent open redirect vulnerabilities
     */
    protected function isValidRedirectUrl(string $url): bool
    {
        // Must be a valid URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        // Parse the URL
        $parsed = parse_url($url);

        if (!isset($parsed['host'])) {
            return false;
        }

        $host = $parsed['host'];

        // Only allow redirects to radiaxisp.com and its subdomains
        if ($host === 'radiaxisp.com' || str_ends_with($host, '.radiaxisp.com')) {
            return true;
        }

        return false;
    }

    /**
     * Logout the user.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            // End session record
            $this->endUserSession($user);

            // Log logout
            $this->logAuthAttempt($request, 'logout', $user);

            // Clear current session ID
            if (\Schema::hasColumn('users', 'current_session_id')) {
                $user->update(['current_session_id' => null]);
            }
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        ToastMagic::success('Logged out successfully');

        // Redirect to auth subdomain login page
        return redirect()->away($this->authBaseUrl . '/login');
    }

    /*
    |--------------------------------------------------------------------------
    | Security Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Get the rate limiting throttle key
     */
    protected function throttleKey(Request $request): string
    {
        return Str::lower($request->input('email')) . '|' . $request->ip();
    }

    /**
     * Log authentication attempt
     */
    protected function logAuthAttempt(Request $request, string $status, ?User $user = null, ?string $reason = null): void
    {
        try {
            if (!$this->tableExists('login_histories')) {
                return;
            }

            LoginHistory::create([
                'user_id' => $user?->id,
                'email' => $request->input('email') ?? $user?->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'device_type' => $this->getDeviceType($request->userAgent()),
                'browser' => $this->getBrowser($request->userAgent()),
                'platform' => $this->getPlatform($request->userAgent()),
                'country' => $this->getCountryFromIp($request->ip()),
                'city' => $this->getCityFromIp($request->ip()),
                'status' => $status,
                'failure_reason' => $reason,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::warning('Failed to log auth attempt: ' . $e->getMessage());
        }
    }

    /**
     * Create user session record
     */
    protected function createUserSession(User $user, Request $request): void
    {
        try {
            if (!$this->tableExists('user_sessions')) {
                return;
            }

            // Mark all other sessions as not current
            UserSession::where('user_id', $user->id)->update(['is_current' => false]);

            UserSession::create([
                'user_id' => $user->id,
                'session_id' => session()->getId(),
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
        } catch (\Exception $e) {
            \Log::warning('Failed to create user session: ' . $e->getMessage());
        }
    }

    /**
     * End user session
     */
    protected function endUserSession(User $user): void
    {
        try {
            if (!$this->tableExists('user_sessions')) {
                return;
            }

            UserSession::where('user_id', $user->id)
                ->where('session_id', session()->getId())
                ->update([
                    'logout_at' => now(),
                    'is_current' => false,
                ]);
        } catch (\Exception $e) {
            \Log::warning('Failed to end user session: ' . $e->getMessage());
        }
    }

    /**
     * Check if login is suspicious
     */
    protected function isSuspiciousLogin(User $user, Request $request): bool
    {
        try {
            if (!$this->tableExists('user_sessions')) {
                return false;
            }

            $currentBrowser = $this->getBrowser($request->userAgent());
            $currentPlatform = $this->getPlatform($request->userAgent());
            $currentDeviceType = $this->getDeviceType($request->userAgent());

            // Get the latest session (current one)
            $latestSession = UserSession::where('user_id', $user->id)
                ->latest('id')
                ->first();

            // Check if we've seen this device before (excluding current session)
            $knownDevice = UserSession::where('user_id', $user->id)
                ->where('browser', $currentBrowser)
                ->where('platform', $currentPlatform)
                ->where('device_type', $currentDeviceType)
                ->when($latestSession, function ($query) use ($latestSession) {
                    return $query->where('id', '!=', $latestSession->id);
                })
                ->exists();

            // If this is not a known device and user has previous sessions, it's suspicious
            $previousSessionCount = UserSession::where('user_id', $user->id)
                ->when($latestSession, function ($query) use ($latestSession) {
                    return $query->where('id', '!=', $latestSession->id);
                })
                ->count();

            if (!$knownDevice && $previousSessionCount > 0) {
                return true;
            }

            // Check for new country
            $currentCountry = $this->getCountryFromIp($request->ip());
            if ($currentCountry) {
                $knownCountry = UserSession::where('user_id', $user->id)
                    ->where('country', $currentCountry)
                    ->when($latestSession, function ($query) use ($latestSession) {
                        return $query->where('id', '!=', $latestSession->id);
                    })
                    ->exists();

                $hasCountryHistory = UserSession::where('user_id', $user->id)
                    ->whereNotNull('country')
                    ->when($latestSession, function ($query) use ($latestSession) {
                        return $query->where('id', '!=', $latestSession->id);
                    })
                    ->exists();

                if (!$knownCountry && $hasCountryHistory) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            \Log::warning('Failed to check suspicious login: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if table exists
     */
    protected function tableExists(string $table): bool
    {
        return Cache::remember("table_exists_{$table}", 3600, function () use ($table) {
            return \Schema::hasTable($table);
        });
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