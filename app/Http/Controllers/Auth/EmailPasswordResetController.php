<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Utility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class EmailPasswordResetController extends Controller
{
    /**
     * OTP Configuration
     */
    private const OTP_EXPIRY = 900; // 15 minutes
    private const OTP_MAX_ATTEMPTS = 3;
    private const OTP_COOLDOWN = 60; // 1 minute between requests
    private const OTP_RATE_LIMIT = 5; // Max requests per hour
    private const VERIFICATION_TOKEN_EXPIRY = 900; // 15 minutes

    /**
     * Show the forgot password form
     */
    public function showForgotForm($lang = '')
    {
        if ($lang == '') {
            $lang = Utility::getValByName('default_language');
        }

        $languages = Utility::languages();
        $langList = $languages ? $languages->toArray() : ['en' => 'English'];
        $lang = array_key_exists($lang, $langList) ? $lang : 'en';

        \App::setLocale($lang);
        $pageConfigs = ['myLayout' => 'blank'];
        
        return view('auth.forgot-password-email', compact('pageConfigs'));
    }

    /**
     * Send OTP to user's email
     */
    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($request->email));

        // Find user by email
        $user = User::where('email', $email)->first();

        if (!$user) {
            // Don't reveal if user exists - but still show success message
            // This prevents email enumeration attacks
            return back()->with('status', 'If an account exists with this email, you will receive a verification code.');
        }

        // Check cooldown
        $cooldownKey = "password_reset_cooldown:{$user->id}";
        if (Cache::has($cooldownKey)) {
            $remainingSeconds = Cache::get($cooldownKey) - time();
            if ($remainingSeconds > 0) {
                return back()->withErrors([
                    'email' => "Please wait {$remainingSeconds} seconds before requesting another code."
                ]);
            }
        }

        // Check rate limit
        $rateLimitKey = "password_reset_rate:{$user->id}";
        $attempts = (int) Cache::get($rateLimitKey, 0);
        if ($attempts >= self::OTP_RATE_LIMIT) {
            return back()->withErrors([
                'email' => 'Too many requests. Please try again in an hour.'
            ]);
        }

        // Generate 6-digit OTP
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store OTP in cache
        $otpKey = "password_reset_otp:{$user->id}";
        Cache::put($otpKey, [
            'otp' => $otp,
            'attempts' => 0,
            'created_at' => now()->toISOString(),
            'email' => $email,
        ], self::OTP_EXPIRY);

        // Set cooldown
        Cache::put($cooldownKey, time() + self::OTP_COOLDOWN, self::OTP_COOLDOWN);

        // Increment rate limit
        Cache::put($rateLimitKey, $attempts + 1, 3600);

        // Send email
        try {
            $this->sendOtpEmail($user, $otp);
        } catch (\Exception $e) {
            Log::error('Failed to send password reset email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return back()->withErrors([
                'email' => 'Failed to send verification code. Please try again later.'
            ]);
        }

        // Store email in session for verification step
        session()->put('password_reset_email', $email);
        session()->put('password_reset_user_id', $user->id);

        Log::info('Password reset OTP sent', ['user_id' => $user->id]);

        return redirect()->route('auth.password.verify-otp')->with('status', 'Verification code sent to your email.');
    }

    /**
     * Send OTP via email
     */
    private function sendOtpEmail(User $user, string $otp): void
    {
        $appName = config('app.name', 'RadiAX ISP');
        $expiryMinutes = ceil(self::OTP_EXPIRY / 60);

        // Get super admin email settings
        $settings = Utility::settingsById(1); // Super admin settings
        
        // Configure mail with super admin settings
        config([
            'mail.default' => $settings['mail_driver'] ?? 'smtp',
            'mail.mailers.smtp.host' => $settings['mail_host'] ?? env('MAIL_HOST'),
            'mail.mailers.smtp.port' => $settings['mail_port'] ?? env('MAIL_PORT'),
            'mail.mailers.smtp.username' => $settings['mail_username'] ?? env('MAIL_USERNAME'),
            'mail.mailers.smtp.password' => $settings['mail_password'] ?? env('MAIL_PASSWORD'),
            'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?? env('MAIL_ENCRYPTION'),
            'mail.from.address' => $settings['mail_from_address'] ?? env('MAIL_FROM_ADDRESS'),
            'mail.from.name' => $settings['mail_from_name'] ?? env('MAIL_FROM_NAME', $appName),
        ]);

        $subject = "Password Reset Code - {$appName}";
        
        $htmlContent = view('emails.password-reset-otp', [
            'user' => $user,
            'otp' => $otp,
            'appName' => $appName,
            'expiryMinutes' => $expiryMinutes,
        ])->render();

        Mail::send([], [], function ($message) use ($user, $subject, $htmlContent, $settings, $appName) {
            $message->to($user->email, $user->name)
                ->subject($subject)
                ->html($htmlContent);
        });
    }

    /**
     * Show OTP verification form
     */
    public function showVerifyOtpForm()
    {
        if (!session()->has('password_reset_email')) {
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Please enter your email first.'
            ]);
        }

        $pageConfigs = ['myLayout' => 'blank'];
        $email = session('password_reset_email');
        $maskedEmail = $this->maskEmail($email);

        return view('auth.verify-reset-otp-email', compact('pageConfigs', 'maskedEmail', 'email'));
    }

    /**
     * Mask email for display
     */
    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return '****@****.***';
        }

        $name = $parts[0];
        $domain = $parts[1];

        // Mask the name part
        if (strlen($name) <= 2) {
            $maskedName = str_repeat('*', strlen($name));
        } else {
            $maskedName = substr($name, 0, 2) . str_repeat('*', strlen($name) - 2);
        }

        // Mask part of domain
        $domainParts = explode('.', $domain);
        if (count($domainParts) >= 2) {
            $domainName = $domainParts[0];
            $tld = implode('.', array_slice($domainParts, 1));
            $maskedDomain = substr($domainName, 0, 1) . '***.' . $tld;
        } else {
            $maskedDomain = '***.' . $domain;
        }

        return $maskedName . '@' . $maskedDomain;
    }

    /**
     * Verify the OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $userId = session('password_reset_user_id');
        $email = session('password_reset_email');

        if (!$userId || !$email) {
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Session expired. Please start again.'
            ]);
        }

        // Get OTP from cache
        $otpKey = "password_reset_otp:{$userId}";
        $otpData = Cache::get($otpKey);

        if (!$otpData) {
            session()->forget(['password_reset_email', 'password_reset_user_id']);
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Verification code expired. Please request a new one.'
            ]);
        }

        // Check attempts
        if ($otpData['attempts'] >= self::OTP_MAX_ATTEMPTS) {
            Cache::forget($otpKey);
            session()->forget(['password_reset_email', 'password_reset_user_id']);
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Too many failed attempts. Please request a new code.'
            ]);
        }

        // Verify OTP (timing-safe comparison)
        $inputOtp = preg_replace('/\D/', '', trim($request->otp));
        if (!hash_equals($otpData['otp'], $inputOtp)) {
            $otpData['attempts']++;
            Cache::put($otpKey, $otpData, self::OTP_EXPIRY);

            $remaining = self::OTP_MAX_ATTEMPTS - $otpData['attempts'];
            
            Log::warning('Invalid password reset OTP attempt', [
                'user_id' => $userId,
                'attempts' => $otpData['attempts']
            ]);

            return back()->withErrors([
                'otp' => "Invalid verification code. {$remaining} attempt" . ($remaining !== 1 ? 's' : '') . " remaining."
            ]);
        }

        // OTP verified - clear it from cache
        Cache::forget($otpKey);

        // Generate verification token
        $verificationToken = hash('sha256', Str::random(40) . microtime(true));
        $tokenKey = "password_reset_verified:{$userId}";
        Cache::put($tokenKey, [
            'token' => $verificationToken,
            'created_at' => now()->toISOString(),
        ], self::VERIFICATION_TOKEN_EXPIRY);

        // Store verification in session
        session()->put('password_reset_verified', true);
        session()->put('password_reset_token', $verificationToken);

        Log::info('Password reset OTP verified', ['user_id' => $userId]);

        return redirect()->route('auth.password.reset-form');
    }

    /**
     * Show password reset form (after OTP verified)
     */
    public function showResetForm()
    {
        if (!session('password_reset_verified')) {
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Please verify your identity first.'
            ]);
        }

        $pageConfigs = ['myLayout' => 'blank'];
        $email = session('password_reset_email');

        return view('auth.reset-password-email', compact('pageConfigs', 'email'));
    }

    /**
     * Reset the password
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]/',
            ],
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character (@$!%*?&#).',
        ]);

        $userId = session('password_reset_user_id');
        $token = session('password_reset_token');

        if (!$userId || !session('password_reset_verified')) {
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Session expired. Please start again.'
            ]);
        }

        // Validate verification token
        $tokenKey = "password_reset_verified:{$userId}";
        $tokenData = Cache::get($tokenKey);

        if (!$tokenData || !hash_equals($tokenData['token'], $token ?? '')) {
            $this->clearPasswordResetSession();
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'Verification expired. Please start again.'
            ]);
        }

        // Find user
        $user = User::find($userId);

        if (!$user) {
            $this->clearPasswordResetSession();
            return redirect()->route('auth.password.request')->withErrors([
                'email' => 'User not found.'
            ]);
        }

        // Update password
        $user->password = Hash::make($request->password);
        $user->save();

        // Clear verification token
        Cache::forget($tokenKey);

        // Clear session data
        $this->clearPasswordResetSession();

        // Log the password reset
        Log::info('Password reset successful', [
            'user_id' => $user->id,
            'ip' => $request->ip()
        ]);

        // Send confirmation email
        $this->sendPasswordChangedEmail($user);

        ToastMagic::success('Password reset successfully! Please login with your new password.');

        return redirect()->route('auth.login')->with('status', 'Your password has been reset successfully!');
    }

    /**
     * Resend OTP
     */
    public function resendOtp(Request $request)
    {
        $userId = session('password_reset_user_id');
        $email = session('password_reset_email');

        if (!$userId || !$email) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please start again.',
                'redirect' => route('auth.password.request')
            ]);
        }

        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
                'redirect' => route('auth.password.request')
            ]);
        }

        // Check cooldown
        $cooldownKey = "password_reset_cooldown:{$userId}";
        if (Cache::has($cooldownKey)) {
            $remainingSeconds = Cache::get($cooldownKey) - time();
            if ($remainingSeconds > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Please wait {$remainingSeconds} seconds before requesting another code.",
                    'retry_after' => $remainingSeconds
                ]);
            }
        }

        // Check rate limit
        $rateLimitKey = "password_reset_rate:{$userId}";
        $attempts = (int) Cache::get($rateLimitKey, 0);
        if ($attempts >= self::OTP_RATE_LIMIT) {
            return response()->json([
                'success' => false,
                'message' => 'Too many requests. Please try again in an hour.'
            ]);
        }

        // Invalidate existing OTP
        $otpKey = "password_reset_otp:{$userId}";
        Cache::forget($otpKey);

        // Generate new OTP
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store new OTP
        Cache::put($otpKey, [
            'otp' => $otp,
            'attempts' => 0,
            'created_at' => now()->toISOString(),
            'email' => $email,
        ], self::OTP_EXPIRY);

        // Set cooldown
        Cache::put($cooldownKey, time() + self::OTP_COOLDOWN, self::OTP_COOLDOWN);

        // Increment rate limit
        Cache::put($rateLimitKey, $attempts + 1, 3600);

        // Send email
        try {
            $this->sendOtpEmail($user, $otp);
        } catch (\Exception $e) {
            Log::error('Failed to resend password reset email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification code. Please try again.'
            ]);
        }

        Log::info('Password reset OTP resent', ['user_id' => $userId]);

        return response()->json([
            'success' => true,
            'message' => 'Verification code sent to your email.',
            'masked_email' => $this->maskEmail($email)
        ]);
    }

    /**
     * Clear password reset session data
     */
    private function clearPasswordResetSession(): void
    {
        session()->forget([
            'password_reset_email',
            'password_reset_user_id',
            'password_reset_verified',
            'password_reset_token'
        ]);
    }

    /**
     * Send password changed confirmation email
     */
    private function sendPasswordChangedEmail(User $user): void
    {
        try {
            $appName = config('app.name', 'RadiAX ISP');
            $settings = Utility::settingsById(1);

            config([
                'mail.default' => $settings['mail_driver'] ?? 'smtp',
                'mail.mailers.smtp.host' => $settings['mail_host'] ?? env('MAIL_HOST'),
                'mail.mailers.smtp.port' => $settings['mail_port'] ?? env('MAIL_PORT'),
                'mail.mailers.smtp.username' => $settings['mail_username'] ?? env('MAIL_USERNAME'),
                'mail.mailers.smtp.password' => $settings['mail_password'] ?? env('MAIL_PASSWORD'),
                'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?? env('MAIL_ENCRYPTION'),
                'mail.from.address' => $settings['mail_from_address'] ?? env('MAIL_FROM_ADDRESS'),
                'mail.from.name' => $settings['mail_from_name'] ?? env('MAIL_FROM_NAME', $appName),
            ]);

            $subject = "Password Changed - {$appName}";
            
            $htmlContent = view('emails.password-changed', [
                'user' => $user,
                'appName' => $appName,
                'changedAt' => now()->format('Y-m-d H:i:s'),
            ])->render();

            Mail::send([], [], function ($message) use ($user, $subject, $htmlContent) {
                $message->to($user->email, $user->name)
                    ->subject($subject)
                    ->html($htmlContent);
            });
        } catch (\Exception $e) {
            Log::warning('Failed to send password change confirmation email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}