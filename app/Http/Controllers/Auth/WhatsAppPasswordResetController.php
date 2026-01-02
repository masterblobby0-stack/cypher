<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Utility;
use App\Helpers\OtpHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class WhatsAppPasswordResetController extends Controller
{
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
        
        return view('auth.forgot-password-whatsapp', compact('pageConfigs'));
    }

    /**
     * Send OTP to user's WhatsApp
     */
    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Find user by email
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            // Don't reveal if user exists or not for security
            return back()->with('status', 'If an account exists with this email, you will receive a WhatsApp message with reset instructions.');
        }

        // Check if user has a phone number
        $phone = $user->phone ?? $user->mobile ?? null;

        if (empty($phone)) {
            Log::warning('Password reset attempted for user without phone', ['user_id' => $user->id]);
            return back()->withErrors([
                'email' => 'No phone number associated with this account. Please contact support.'
            ]);
        }

        // Normalize phone number
        $normalizedPhone = OtpHelper::normalizePhoneNumber($phone);

        if (!$normalizedPhone) {
            return back()->withErrors([
                'email' => 'Invalid phone number format on your account. Please contact support.'
            ]);
        }

        // Send OTP via WhatsApp
        $result = OtpHelper::sendOtp($user->id, $phone, OtpHelper::TYPE_PASSWORD_RESET);

        if (!$result['success']) {
            // Handle specific error cases
            if ($result['error_code'] === 'COOLDOWN') {
                return back()->withErrors([
                    'email' => $result['message']
                ]);
            }
            
            if ($result['error_code'] === 'RATE_LIMITED') {
                return back()->withErrors([
                    'email' => $result['message']
                ]);
            }

            return back()->withErrors([
                'email' => 'Failed to send verification code. Please try again later.'
            ]);
        }

        // Store email in session for verification step
        session()->put('password_reset_email', $request->email);
        session()->put('password_reset_user_id', $user->id);
        session()->put('password_reset_phone_masked', $result['masked_phone']);

        return redirect()->route('password.verify-otp')->with('status', $result['message']);
    }

    /**
     * Show OTP verification form
     */
    public function showVerifyOtpForm()
    {
        if (!session()->has('password_reset_email')) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Please enter your email first.'
            ]);
        }

        $pageConfigs = ['myLayout' => 'blank'];
        $maskedPhone = session('password_reset_phone_masked', '****');
        $email = session('password_reset_email');

        return view('auth.verify-reset-otp', compact('pageConfigs', 'maskedPhone', 'email'));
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
            return redirect()->route('password.request')->withErrors([
                'email' => 'Session expired. Please start again.'
            ]);
        }

        // Verify OTP
        $result = OtpHelper::verifyOtp($userId, $request->otp, OtpHelper::TYPE_PASSWORD_RESET);

        if (!$result['success']) {
            if ($result['error_code'] === 'EXPIRED' || $result['error_code'] === 'MAX_ATTEMPTS') {
                // Clear session and redirect to start
                session()->forget(['password_reset_email', 'password_reset_user_id', 'password_reset_phone_masked']);
                return redirect()->route('password.request')->withErrors([
                    'email' => $result['message']
                ]);
            }

            return back()->withErrors([
                'otp' => $result['message']
            ]);
        }

        // Store verification token in session
        session()->put('password_reset_verified', true);
        session()->put('password_reset_token', $result['verification_token']);

        return redirect()->route('password.reset-form');
    }

    /**
     * Show password reset form (after OTP verified)
     */
    public function showResetForm()
    {
        if (!session('password_reset_verified')) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Please verify your identity first.'
            ]);
        }

        $pageConfigs = ['myLayout' => 'blank'];
        $email = session('password_reset_email');

        return view('auth.reset-password-whatsapp', compact('pageConfigs', 'email'));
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
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
            ],
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        $userId = session('password_reset_user_id');
        $token = session('password_reset_token');

        if (!$userId || !session('password_reset_verified')) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Session expired. Please start again.'
            ]);
        }

        // Validate verification token
        if (!OtpHelper::validateVerificationToken($userId, $token, OtpHelper::TYPE_PASSWORD_RESET)) {
            session()->forget(['password_reset_email', 'password_reset_user_id', 'password_reset_phone_masked', 'password_reset_verified', 'password_reset_token']);
            return redirect()->route('password.request')->withErrors([
                'email' => 'Verification expired. Please start again.'
            ]);
        }

        // Find and update user
        $user = User::find($userId);

        if (!$user) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'User not found.'
            ]);
        }

        // Update password
        $user->password = Hash::make($request->password);
        $user->save();

        // Clear verification token
        OtpHelper::clearVerificationToken($userId, OtpHelper::TYPE_PASSWORD_RESET);

        // Clear all session data
        session()->forget([
            'password_reset_email',
            'password_reset_user_id',
            'password_reset_phone_masked',
            'password_reset_verified',
            'password_reset_token'
        ]);

        // Log the password reset
        Log::info('Password reset successful', [
            'user_id' => $user->id,
            'ip' => $request->ip()
        ]);

        // Send confirmation via WhatsApp (optional)
        $this->sendPasswordChangedNotification($user);

        ToastMagic::success('Password reset successfully! Please login with your new password.');

        return redirect()->route('login')->with('status', 'Your password has been reset successfully!');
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
                'redirect' => route('password.request')
            ]);
        }

        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
                'redirect' => route('password.request')
            ]);
        }

        $phone = $user->phone ?? $user->mobile ?? null;

        // Invalidate existing OTP first
        OtpHelper::invalidateOtp($userId, OtpHelper::TYPE_PASSWORD_RESET);

        // Send new OTP
        $result = OtpHelper::sendOtp($userId, $phone, OtpHelper::TYPE_PASSWORD_RESET);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'retry_after' => $result['retry_after'] ?? null
            ]);
        }

        // Update masked phone in session
        session()->put('password_reset_phone_masked', $result['masked_phone']);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'masked_phone' => $result['masked_phone']
        ]);
    }

    /**
     * Send password changed notification
     */
    private function sendPasswordChangedNotification(User $user): void
    {
        try {
            $phone = $user->phone ?? $user->mobile ?? null;
            
            if (empty($phone)) {
                return;
            }

            $normalizedPhone = OtpHelper::normalizePhoneNumber($phone);
            
            if (!$normalizedPhone) {
                return;
            }

            $appName = config('app.name', 'RadiAX ISP');
            $message = "*Password Changed*\n\n" .
                "Your password was successfully changed.\n\n" .
                "If you did not make this change, please contact support immediately.\n\n" .
                "Time: " . now()->format('Y-m-d H:i:s') . "\n\n" .
                "- {$appName}";

            // Send via WhatsApp (fire and forget)
            $apiUrl = config('services.whatsapp.url', env('WAPI_URL'));
            $apiToken = config('services.whatsapp.token', env('WAPI_TOKEN'));

            if (!empty($apiUrl) && !empty($apiToken)) {
                \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiToken,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(10)
                ->post($apiUrl, [
                    'phoneNumber' => '+' . $normalizedPhone,
                    'message' => $message,
                    'type' => 'text',
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('Failed to send password change notification', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}