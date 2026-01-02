<?php

namespace App\Http\Controllers\Auth;

use App\Events\VerifyReCaptchaToken;
use App\Models\Customer;
use App\Models\LoginDetail;
use App\Models\LoginHistory;
use App\Models\Plan;
use App\Models\Utility;
use App\Models\User;
use App\Models\UserSession;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use DateTime;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use App\Services\Auth\SecureTokenService;


class AuthenticatedSessionController extends Controller
{
    /**
     * Demo user email - this user can only access demo.radiaxisp.com
     */
    protected const DEMO_USER_EMAIL = 'demo@radiaxisp.com';

    /**
     * Display the login view.
     *
     * @return \Illuminate\View\View
     */
    public function create(Request $request)
    {
        // Store intended URL if coming from a redirect
        if ($request->has('redirect')) {
            session()->put('url.intended', $request->get('redirect'));
        } elseif (!session()->has('url.intended') && url()->previous() !== route('login')) {
            $previous = url()->previous();
            if ($previous && !Str::contains($previous, ['/login', '/register', '/password', '/forgot'])) {
                session()->put('url.intended', $previous);
            }
        }

        // Return login view (handled by showLoginForm)
    }

    /**
     * Handle an incoming authentication request.
     *
     * @param \App\Http\Requests\Auth\LoginRequest $request
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        // =============================================
        // Rate Limiting
        // =============================================
        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            // Log blocked attempt
            $this->logAuthAttempt($request, 'blocked', null, 'Rate limited');

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('status', __('Too many login attempts. Please try again in :seconds seconds.', ['seconds' => $seconds]));
        }

        // =============================================
        // Find User
        // =============================================
        $user = User::where('email', $request->email)->first();

        if ($user != null) {
            $companyUser = User::where('id', $user->created_by)->first();
        }

        // =============================================
        // Check if User Exists
        // =============================================
        if (!$user) {
            RateLimiter::hit($throttleKey, 300);
            $this->logAuthAttempt($request, 'failed', null, 'User not found');

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('status', __('These credentials do not match our records.'));
        }

        // =============================================
        // BLOCK DEMO USER FROM AUTH SUBDOMAIN LOGIN
        // Demo user can only auto-login via demo.radiaxisp.com
        // =============================================
        if ($user->email === self::DEMO_USER_EMAIL) {
            $this->logAuthAttempt($request, 'blocked', $user, 'Demo user attempted login via auth subdomain');
            
            return redirect()->away('https://demo.radiaxisp.com/demo-login')
                ->with('info', 'Demo account can only be accessed via demo.radiaxisp.com');
        }

        // =============================================
        // Check Account Lock Status
        // =============================================
        if ($user->isLocked()) {
            $minutes = $user->getLockRemainingMinutes();
            $this->logAuthAttempt($request, 'locked', $user);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('status', __('Your account is locked due to too many failed attempts. Please try again in :minutes minutes.', ['minutes' => $minutes]));
        }

        // =============================================
        // Check Account Suspension
        // =============================================
        if ($user->is_suspended ?? false) {
            $this->logAuthAttempt($request, 'failed', $user, 'Account suspended');

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('status', __('Your account has been suspended. Please contact support.'));
        }

        // =============================================
        // Existing Checks (Preserved)
        // =============================================
        if ($user != null && $user->is_disable == 0 && $user->type != 'company' && $user->type != 'super admin') {
            $this->logAuthAttempt($request, 'failed', $user, 'Account disabled');
            return redirect()->back()->with('status', __('Your Account is disable, please contact your Administrator.'));
        }

        if (($user != null && $user->is_enable_login == 0 || (isset($companyUser) && $companyUser != null) && $companyUser->is_enable_login == 0) && $user->type != 'super admin') {
            $this->logAuthAttempt($request, 'failed', $user, 'Login disabled by company');
            return redirect()->back()->with('status', __('Your Account is disable from company.'));
        }

        $settings = Utility::settings();

        // =============================================
        // ReCaptcha Validation (Preserved)
        // =============================================
        $validation = [];

        if (isset($settings['recaptcha_module']) && $settings['recaptcha_module'] == 'on') {
            if ($settings['google_recaptcha_version'] == 'v2-checkbox') {
                $validation['g-recaptcha-response'] = 'required|captcha';
            } elseif ($settings['google_recaptcha_version'] == 'v3') {
                $result = event(new VerifyReCaptchaToken($request));

                if (!isset($result[0]['status']) || $result[0]['status'] != true) {
                    $key = 'g-recaptcha-response';
                    $request->merge([$key => null]);
                    $validation['g-recaptcha-response'] = 'required';
                }
            } else {
                $validation = [];
            }
        } else {
            $validation = [];
        }

        $validated = validator($request->all(), $validation)->validate();

        // =============================================
        // Attempt Authentication
        // =============================================
        try {
            $request->authenticate();
        } catch (ValidationException $e) {
            // Authentication failed
            RateLimiter::hit($throttleKey, 300);

            // Record failed attempt
            if ($user) {
                $locked = $user->recordFailedAttempt();
                $this->logAuthAttempt($request, $locked ? 'locked' : 'failed', $user, 'Wrong password');

                if ($locked) {
                    return redirect()->back()
                        ->withInput($request->only('email'))
                        ->with('status', __('Too many failed attempts. Your account has been locked for 30 minutes.'));
                }

                $remaining = $user->getRemainingAttempts();
                return redirect()->back()
                    ->withInput($request->only('email'))
                    ->with('status', __('These credentials do not match our records. :remaining attempts remaining.', ['remaining' => $remaining]));
            }

            throw $e;
        }

        // =============================================
        // Authentication Successful - Clear Rate Limiter
        // =============================================
        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();
        $user = Auth::user();

        // =============================================
        // DOUBLE CHECK: Block demo user after authentication
        // (In case they bypassed the earlier check somehow)
        // =============================================
        if ($user->email === self::DEMO_USER_EMAIL) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return redirect()->away('https://demo.radiaxisp.com/demo-login')
                ->with('info', 'Demo account can only be accessed via demo.radiaxisp.com');
        }

        // =============================================
        // Additional Security Checks (Preserved)
        // =============================================
        $companyUser = User::find($user->created_by);
        $status = $companyUser ? $companyUser->delete_status : 1;

        if ($user->delete_status == 0 || $status == 0) {
            $this->logAuthAttempt($request, 'failed', $user, 'Account deleted');
            auth()->logout();
            return redirect()->back()->with('status', __('Your Account is deleted by admin, please contact your Administrator.'));
        }

        if ($user->is_active == 0) {
            $this->logAuthAttempt($request, 'failed', $user, 'Account inactive');
            auth()->logout();
            return redirect()->back()->with('status', __('Your Account is deactive by admin, please contact your Administrator.'));
        }

        // =============================================
        // Plan Expiry Check (Preserved)
        // =============================================
        if (isset($user->type) && $user->type == 'company') {
            $plan = Plan::find($user->plan);
            if ($plan) {
                if ($plan->duration != 'lifetime') {
                    $datetime1 = new \DateTime($user->plan_expire_date);
                    $datetime2 = new \DateTime(date('Y-m-d'));
                    $interval = $datetime2->diff($datetime1);
                    $days = $interval->format('%r%a');
                    if ($days <= 0) {
                        $user->assignPlan(1);
                        // Use getRedirectUrl for plan expired redirect
                        $redirectUrl = $this->getRedirectUrl($request, $user);
                        return redirect()->to($redirectUrl)->with('error', __('Your Plan is expired.'));
                    }
                }

                if ($user->trial_expire_date != null) {
                    if (\Auth::user()->trial_expire_date < date('Y-m-d')) {
                        $user->assignPlan(1);
                        $redirectUrl = $this->getRedirectUrl($request, $user);
                        return redirect()->to($redirectUrl)->with('error', __('Your Trial plan Expired.'));
                    }
                }
            }
        }

        // =============================================
        // Set Timezone (Preserved)
        // =============================================
        $setting = Utility::settingsById($user->creatorId());
        $timezone = $setting['timezone'] ? $setting['timezone'] : 'Africa/Nairobi';
        date_default_timezone_set($timezone);

        // =============================================
        // Clear Failed Attempts & Record Login
        // =============================================
        $user->clearFailedAttempts();
        $user->recordLogin($request->ip(), session()->getId());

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
            session()->flash('warning', __('?? New device or location detected. If this wasn\'t you, please change your password immediately.'));
        }

        // =============================================
        // User Log (Preserved - for non-company/admin users)
        // =============================================
        if ($user->type != 'company' && $user->type != 'super admin') {
            $this->createLoginDetail($user, $request);
        }

        // =============================================
        // Secure Cross-Subdomain Redirect
        // Always redirect to app.radiaxisp.com (never demo)
        // =============================================
        $tokenService = app(SecureTokenService::class);
        
        // Get intended URL
        $intendedUrl = session()->pull('url.intended') ?? $request->input('redirect');
        
        // Clean intended URL
        if ($intendedUrl) {
            $intendedUrl = str_replace('http://', 'https://', $intendedUrl);
            
            // Block auth URLs and demo subdomain
            if (str_contains($intendedUrl, '/login') || 
                str_contains($intendedUrl, 'auth.radiaxisp.com') ||
                str_contains($intendedUrl, 'demo.radiaxisp.com')) {
                $intendedUrl = null;
            }
        }
        
        // Default URL - always app.radiaxisp.com
        if (!$intendedUrl) {
            $intendedUrl = match($user->type) {
                'super admin' => 'https://app.radiaxisp.com/dashboard',
                'company' => 'https://app.radiaxisp.com/home',
                default => 'https://app.radiaxisp.com/user-dashboard',
            };
        }
        
        try {
            $tokens = $tokenService->generateAccessToken($user, $request, $intendedUrl);
            
            ToastMagic::success('Welcome ' . $user->name);
            
            // Redirect to app with secure token (NEVER to demo)
            $callbackUrl = 'https://app.radiaxisp.com/auth/secure-callback?' . http_build_query([
                'token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
            ]);
            
            return redirect()->away($callbackUrl);
            
        } catch (\Exception $e) {
            Log::error('Token generation failed', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Authentication error. Please try again.');
        }
    }

    /**
     * Get the redirect URL after successful login
     */
    protected function getRedirectUrl(Request $request, $user): string
    {
        $appBaseUrl = 'https://app.radiaxisp.com';

        // Priority 1: Check for redirect parameter
        $redirectParam = $request->input('redirect');
        if ($redirectParam && $this->isValidRedirectUrl($redirectParam)) {
            session()->forget('url.intended');
            return $redirectParam;
        }

        // Priority 2: Check session
        $intendedUrl = session()->pull('url.intended');
        if ($intendedUrl && $this->isValidRedirectUrl($intendedUrl)) {
            return $intendedUrl;
        }

        // Priority 3: Default based on user type
        switch ($user->type) {
            case 'super admin':
                return $appBaseUrl . '/dashboard';
            case 'company':
                return $appBaseUrl . '/home';
            default:
                return $appBaseUrl . '/user-dashboard';
        }
    }

    /**
     * Validate redirect URL
     */
    protected function isValidRedirectUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parsed = parse_url($url);
        if (!isset($parsed['host'])) {
            return false;
        }

        $host = $parsed['host'];
        
        // Must be radiaxisp.com domain
        if (!($host === 'radiaxisp.com' || str_ends_with($host, '.radiaxisp.com'))) {
            return false;
        }
        
        // Block demo subdomain - real users shouldn't be redirected there
        if ($host === 'demo.radiaxisp.com') {
            return false;
        }
        
        return true;
    }

    /**
     * Verify OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|numeric']);

        $sessionOtp = session('otp');
        $userId = session('otp_user_id');

        if ($request->otp == $sessionOtp) {
            // Clear OTP session
            session()->forget(['otp', 'otp_user_id']);

            // Authenticate the user
            $user = User::find($userId);
            
            // =============================================
            // BLOCK DEMO USER FROM OTP LOGIN
            // =============================================
            if ($user && $user->email === self::DEMO_USER_EMAIL) {
                return redirect()->away('https://demo.radiaxisp.com/demo-login')
                    ->with('info', 'Demo account can only be accessed via demo.radiaxisp.com');
            }
            
            Auth::loginUsingId($userId);

            // Record login (NEW)
            $user->recordLogin($request->ip(), session()->getId());
            $this->createUserSession($user, $request);
            $this->logAuthAttempt($request, 'success', $user);

            if ($user->type == 'company') {
                ToastMagic::success('Welcome ' . $user->name);
                return redirect()->intended(RouteServiceProvider::HOME);
            } elseif ($user->type == 'super admin') {
                ToastMagic::success('Welcome ' . $user->name);
                return redirect()->intended(RouteServiceProvider::DASHBOARD);
            } else {
                ToastMagic::success('Welcome ' . $user->name);
                return redirect()->intended(RouteServiceProvider::EMPHOME);
            }
        }

        return redirect()->back()->withErrors(['otp' => 'Invalid OTP. Try again.']);
    }

    /**
     * Destroy an authenticated session.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        $user = Auth::user();
        $isDemoUser = $user && $user->email === self::DEMO_USER_EMAIL;

        // =============================================
        // End Session & Log Logout (NEW)
        // =============================================
        if ($user) {
            // Update session record
            $this->endUserSession($user);

            // Log logout
            $this->logAuthAttempt($request, 'logout', $user);

            // Clear current session ID from user
            $user->update(['current_session_id' => null]);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $pageConfigs = ['myLayout' => 'blank'];
        ToastMagic::success('Logged out successfully');
        
        // Redirect demo user back to demo login, others to auth
        if ($isDemoUser) {
            return redirect()->away('https://demo.radiaxisp.com/demo-login');
        }
        
        return redirect()->away('https://auth.radiaxisp.com/login');
    }

    /**
     * Show Customer Login Form (Preserved)
     */
    public function showCustomerLoginForm($lang = null)
    {
        if (empty($lang)) {
            $lang = Utility::getValByName('default_language');
        }
        \App::setLocale($lang);
        $pageConfigs = ['myLayout' => 'blank'];
        return view('auth.customer_login', ['pageConfigs' => $pageConfigs]);
    }

    /**
     * Customer Login (Preserved)
     */
    public function customerLogin(Request $request)
    {
        $this->validate(
            $request,
            [
                'email' => 'required|email',
                'password' => 'required|min:6',
            ]
        );

        if (\Auth::guard('customer')->attempt(
            [
                'email' => $request->email,
                'password' => $request->password,
            ],
            $request->get('remember')
        )) {
            if (\Auth::guard('customer')->user()->is_active == 0) {
                \Auth::guard('customer')->logout();
            }
            $user = \Auth::guard('customer')->user();
            $user->update([
                'last_login_at' => Carbon::now()->toDateTimeString(),
            ]);
            $pageConfigs = ['myLayout' => 'blank'];
            return redirect()->route('customer.dashboard');
        }

        return $this->sendFailedLoginResponse(0);
    }

    public function showLoginForm($lang = null)
    {
        if (!$lang) {
            $lang = Utility::getValByName('default_language');
        }

        // Fix: Handle null case
        $languages = Utility::languages();
        $langList = $languages ? $languages->toArray() : ['en' => 'English'];
        $lang = array_key_exists($lang, $langList) ? $lang : 'en';

        \App::setLocale($lang);

        // Capture redirect URL from query parameter
        if (request()->has('redirect')) {
            $redirect = request()->get('redirect');
            // Don't store auth subdomain URLs or demo subdomain as intended (prevent loop)
            if (!str_contains($redirect, 'auth.radiaxisp.com') && !str_contains($redirect, 'demo.radiaxisp.com')) {
                session()->put('url.intended', $redirect);
            }
        }

        $settings = Utility::settings();
        $pageConfigs = ['myLayout' => 'blank'];
        return view('auth.login', ['settings' => $settings, 'pageConfigs' => $pageConfigs]);
    }

  /**
 * Show Link Request Form (Fixed)
 */
public function showLinkRequestForm($lang = '')
{
    if ($lang == '') {
        $lang = Utility::getValByName('default_language');
    }

    // Fix: Handle null case (same pattern as showLoginForm)
    $languages = Utility::languages();
    $langList = $languages ? $languages->toArray() : ['en' => 'English'];
    $lang = array_key_exists($lang, $langList) ? $lang : 'en';

    \App::setLocale($lang);
    $pageConfigs = ['myLayout' => 'blank'];
    return view('auth.forgot-password', ['pageConfigs' => $pageConfigs]);
}

    /**
     * Show Customer Login Lang (Preserved)
     */
    public function showCustomerLoginLang($lang = '')
    {
        if ($lang == '') {
            $lang = Utility::getValByName('default_language');
        }
        \App::setLocale($lang);
        $pageConfigs = ['myLayout' => 'blank'];
        return view('auth.customer_login', ['pageConfigs' => $pageConfigs]);
    }

    /**
     * Show Customer Link Request Form (Preserved)
     */
    public function showCustomerLinkRequestForm($lang = '')
    {
        if ($lang == '') {
            $lang = Utility::getValByName('default_language');
        }
        \App::setLocale($lang);
        $pageConfigs = ['myLayout' => 'blank'];
        return view('auth.passwords.customerEmail', ['pageConfigs' => $pageConfigs]);
    }

    /**
     * Post Customer Email (Preserved)
     */
    public function postCustomerEmail(Request $request)
    {
        $request->validate(
            [
                'email' => 'required|email|exists:customers',
            ]
        );

        $token = \Str::random(60);

        DB::table('password_resets')->insert(
            [
                'email' => $request->email,
                'token' => $token,
                'created_at' => Carbon::now(),
            ]
        );

        Mail::send(
            'auth.customerVerify',
            ['token' => $token],
            function ($message) use ($request) {
                $message->from(env('MAIL_USERNAME'), env('MAIL_FROM_NAME'));
                $message->to($request->email);
                $message->subject('Reset Password Notification');
            }
        );

        return back()->with('status', 'We have e-mailed your password reset link!');
    }

    /**
     * Show Reset Form (Preserved)
     */
    public function showResetForm(Request $request, $token = null)
    {
        return view('auth.passwords.reset')->with([
            'token' => $token,
            'email' => $request->email,
            'pageConfigs' => ['myLayout' => 'blank'],
        ]);
    }

    /**
     * Get Customer Password (Preserved)
     */
    public function getCustomerPassword($token)
    {
        return view('auth.passwords.customerReset', [
            'token' => $token,
            'pageConfigs' => ['myLayout' => 'blank'],
        ]);
    }

    /**
     * Update Customer Password (Preserved)
     */
    public function updateCustomerPassword(Request $request)
    {
        $request->validate(
            [
                'email' => 'required|email|exists:customers',
                'password' => 'required|string|min:6|confirmed',
                'password_confirmation' => 'required',
            ]
        );

        $updatePassword = DB::table('password_resets')->where([
            'email' => $request->email,
            'token' => $request->token,
        ])->first();

        if (!$updatePassword) {
            return back()->withInput()->with('error', 'Invalid token!');
        }

        $user = Customer::where('email', $request->email)->update(['password' => Hash::make($request->password)]);

        DB::table('password_resets')->where(['email' => $request->email])->delete();

        return redirect('/login')->with('message', 'Your password has been changed.');
    }

    /*
    |--------------------------------------------------------------------------
    | NEW: Security Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Log authentication attempt (NEW)
     */
    protected function logAuthAttempt(Request $request, string $status, ?User $user = null, ?string $reason = null): void
    {
        try {
            // Check if table exists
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
     * Create user session record (NEW)
     */
    protected function createUserSession(User $user, Request $request): void
    {
        try {
            // Check if table exists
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
     * End user session (NEW)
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
     * Check if login is suspicious (NEW)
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

            // Check if we've seen this device before
            $knownDevice = UserSession::where('user_id', $user->id)
                ->where('browser', $currentBrowser)
                ->where('platform', $currentPlatform)
                ->where('device_type', $currentDeviceType)
                ->exists();

            if (!$knownDevice) {
                return true;
            }

            // Check for new IP/location
            $currentCountry = $this->getCountryFromIp($request->ip());
            if ($currentCountry) {
                $knownCountry = UserSession::where('user_id', $user->id)
                    ->where('country', $currentCountry)
                    ->exists();

                if (!$knownCountry) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Create login detail (Preserved - extracted to method)
     */
    protected function createLoginDetail(User $user, Request $request): void
    {
        try {
            $ip = $request->ip();
            $query = @unserialize(file_get_contents('http://ip-api.com/php/' . $ip));

            if (!is_array($query)) {
                $query = [];
            }

            $whichbrowser = new \WhichBrowser\Parser($request->userAgent());
            if ($whichbrowser->device->type == 'bot') {
                return;
            }
            $referrer = isset($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER']) : null;

            $query['browser_name'] = $whichbrowser->browser->name ?? null;
            $query['os_name'] = $whichbrowser->os->name ?? null;
            $query['browser_language'] = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? mb_substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : null;
            $query['device_type'] = $this->getDeviceType($request->userAgent());
            $query['referrer_host'] = !empty($referrer['host']);
            $query['referrer_path'] = !empty($referrer['path']);

            isset($query['timezone']) ? date_default_timezone_set($query['timezone']) : '';
            $json = json_encode($query);

            $login_detail = new LoginDetail();
            $login_detail->user_id = $user->id;
            $login_detail->ip = $ip;
            $login_detail->date = date('Y-m-d H:i:s');
            $login_detail->Details = $json;
            $login_detail->created_by = $user->creatorId();
            $login_detail->save();
        } catch (\Exception $e) {
            \Log::warning('Failed to create login detail: ' . $e->getMessage());
        }
    }

    /**
     * Check if table exists (NEW)
     */
    protected function tableExists(string $table): bool
    {
        return Cache::remember("table_exists_{$table}", 3600, function () use ($table) {
            return \Schema::hasTable($table);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Device Detection Helpers (NEW)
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

        // macOS version
        if (preg_match('/Mac OS X ([0-9_]+)/i', $userAgent, $matches)) {
            return str_replace('_', '.', $matches[1]);
        }

        // iOS version
        if (preg_match('/OS ([0-9_]+) like Mac OS X/i', $userAgent, $matches)) {
            return str_replace('_', '.', $matches[1]);
        }

        // Android version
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
            $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=country");
            if ($response) {
                $data = json_decode($response, true);
                return $data['country'] ?? null;
            }
        } catch (\Exception $e) {
            // Silently fail
        }

        return null;
    }

    protected function getCityFromIp(?string $ip): ?string
    {
        if (!$ip || $this->isLocalIp($ip)) {
            return null;
        }

        try {
            $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=city");
            if ($response) {
                $data = json_decode($response, true);
                return $data['city'] ?? null;
            }
        } catch (\Exception $e) {
            // Silently fail
        }

        return null;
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

// for user log (Preserved)
if (!function_exists('get_device_type')) {
    function get_device_type($user_agent)
    {
        $mobile_regex = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tablet_regex = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';
        if (preg_match_all($mobile_regex, $user_agent)) {
            return 'mobile';
        } else {
            if (preg_match_all($tablet_regex, $user_agent)) {
                return 'tablet';
            } else {
                return 'desktop';
            }
        }
    }
}