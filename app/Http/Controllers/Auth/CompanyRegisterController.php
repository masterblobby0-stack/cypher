<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use App\Models\Utility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class CompanyRegisterController extends Controller
{
    /**
     * Show the company registration form
     */
    public function showRegistrationForm()
    {
        $settings = Utility::settings();
        if (!isset($settings['enable_signup']) || $settings['enable_signup'] !== 'on') {
            return redirect()->route('login')->with('error', 'Self registration is currently disabled.');
        }

        return view('auth.company-register');
    }

    /**
     * Send OTP via WhatsApp
     */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        // Normalize phone number
        $phone = $this->normalizePhoneNumber($request->phone);
        
        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid Kenyan phone number (e.g., 0712345678)'
            ], 422);
        }

        // Check if phone already exists
        if (User::where('phone_number', $phone)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This phone number is already registered.'
            ], 422);
        }

        // Generate 6-digit OTP
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Store OTP in cache for 10 minutes
        $cacheKey = 'registration_otp_' . $phone;
        Cache::put($cacheKey, [
            'otp' => $otp,
            'attempts' => 0,
            'created_at' => now()
        ], 600); // 10 minutes

        // Send OTP via WhatsApp
        try {
            $message = "Your RadiAX ISP verification code is: {$otp}\n\nThis code expires in 10 minutes. Do not share this code with anyone.";
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer c22ce9e7969b48cf9adc05706b89dc3704f01c0d7eadbd5b4243e1ac452f84dc'
            ])->post('https://api.apiwap.com/api/v1/whatsapp/send-message', [
                'phoneNumber' => '+' . $phone,
                'message' => $message,
                'type' => 'text',
            ]);

            if ($response->successful()) {
                Log::info("OTP sent successfully to {$phone}");
                return response()->json([
                    'success' => true,
                    'message' => 'Verification code sent to your WhatsApp!',
                    'phone' => $phone
                ]);
            } else {
                Log::error("Failed to send OTP: " . $response->body());
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send verification code. Please try again.'
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error("WhatsApp OTP Error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification code. Please try again.'
            ], 500);
        }
    }

    /**
     * Verify OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'otp' => 'required|string|size:6',
        ]);

        $phone = $this->normalizePhoneNumber($request->phone);
        $cacheKey = 'registration_otp_' . $phone;
        $otpData = Cache::get($cacheKey);

        if (!$otpData) {
            return response()->json([
                'success' => false,
                'message' => 'Verification code expired. Please request a new one.'
            ], 422);
        }

        // Check attempts
        if ($otpData['attempts'] >= 3) {
            Cache::forget($cacheKey);
            return response()->json([
                'success' => false,
                'message' => 'Too many failed attempts. Please request a new code.'
            ], 422);
        }

        // Verify OTP
        if ($otpData['otp'] !== $request->otp) {
            $otpData['attempts']++;
            Cache::put($cacheKey, $otpData, 600);
            
            return response()->json([
                'success' => false,
                'message' => 'Invalid verification code. ' . (3 - $otpData['attempts']) . ' attempts remaining.'
            ], 422);
        }

        // OTP verified - create verification token
        $verificationToken = hash('sha256', $phone . now()->timestamp . random_bytes(16));
        Cache::put('verified_phone_' . $phone, $verificationToken, 1800); // 30 minutes
        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'message' => 'Phone number verified successfully!',
            'verification_token' => $verificationToken
        ]);
    }

   /**
 * Handle company self-registration
 */
public function register(Request $request)
{
    $settings = Utility::settings();
    if (!isset($settings['enable_signup']) || $settings['enable_signup'] !== 'on') {
        return redirect()->route('login')->with('error', 'Self registration is currently disabled.');
    }

    // Normalize phone number
    $phone = $this->normalizePhoneNumber($request->phone);
    
    if (!$phone) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid phone number format.'
        ], 422);
    }

    // Verify the phone was verified
    $verificationToken = Cache::get('verified_phone_' . $phone);
    if (!$verificationToken || $verificationToken !== $request->verification_token) {
        return response()->json([
            'success' => false,
            'message' => 'Phone number not verified. Please verify your phone first.'
        ], 422);
    }

    $validator = \Validator::make($request->all(), [
        'company_name' => 'required|string|max:120',
        'owner_name' => 'required|string|max:120',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:8|confirmed',
        'location' => 'required|string|max:255',
        'terms' => 'accepted',
    ], [
        'terms.accepted' => 'You must accept the terms and conditions',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        DB::beginTransaction();

        // Generate unique referral code
        do {
            $referralCode = rand(100000, 999999);
        } while (User::where('referral_code', $referralCode)->exists());

        // Generate unique company ID
        do {
            $companyId = 'RAD' . str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (User::where('company_id', $companyId)->exists());

        // Get default plan (free plan)
        $defaultPlan = Plan::where('price', 0)->first() ?? Plan::first();

        // Get super admin ID for created_by
        $superAdmin = User::where('type', 'super admin')->first();
        $creatorId = $superAdmin ? $superAdmin->id : 1;

        // Create the company user
        $user = new User();
        $user->name = $request->company_name;
        $user->company_id = $companyId;
        $user->email = $request->email;
        $user->owner = $request->owner_name;
        $user->phone_number = $phone;
        $user->location = $request->location;
        $user->password = Hash::make($request->password);
        $user->type = 'company';
        $user->plan = $defaultPlan->id;
        $user->referral_code = $referralCode;
        $user->created_by = $creatorId;
        $user->is_enable_login = 1;
        $user->is_first_login = 0;
        
        // Set email as verified (phone was verified via WhatsApp)
        $user->email_verified_at = now();
        $user->phone_verified_at = now();

        // Handle referral code if provided
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->referral_code)->first();
            if ($referrer) {
                $user->referred_by = $referrer->id;
            }
        }

        $user->save();

        // Assign company role
        $role = Role::findByName('company');
        if (!$role) {
            throw new \Exception('Company role not found. Please contact support.');
        }
        $user->assignRole($role);

        // Sync permissions
        try {
            $user->syncPermissions($role->permissions);
        } catch (\Exception $e) {
            Log::warning('Permission sync failed during registration: ' . $e->getMessage());
        }

        // Initialize default data for the company
        $user->userDefaultDataRegister($user->id);

        // Initialize default company settings
        $this->initializeCompanySettings($user);

        DB::commit();

        // Clear verification token
        Cache::forget('verified_phone_' . $phone);

        // Auto-login the user
        Auth::login($user);

        // =============================================
        // FIX: Use direct URL instead of route helper
        // =============================================
        $appBaseUrl = config('app.app_url', 'https://app.radiaxisp.com');
        
        return response()->json([
            'success' => true,
            'message' => 'Welcome! Your company account has been created successfully.',
            'redirect' => $appBaseUrl . '/home',
            'company_name' => $user->name
        ]);

    } catch (\Exception $e) {
        DB::rollback();
        Log::error('Company self-registration failed: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Registration failed. Please try again or contact support.'
        ], 500);
    }
}


    /**
     * Initialize default company settings
     */
    private function initializeCompanySettings(User $user)
    {
        $defaultSettings = [
            'company_name' => $user->name,
            'company_email' => $user->email,
            'company_phone' => $user->phone_number,
            'company_address' => $user->location,
            'invoice_prefix' => 'INV',
            'invoice_color' => '#6366f1',
            'currency' => 'KES',
            'currency_symbol' => 'Ksh',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i:s',
            'timezone' => 'Africa/Nairobi',
        ];

        foreach ($defaultSettings as $name => $value) {
            DB::table('settings')->updateOrInsert(
                ['name' => $name, 'created_by' => $user->id],
                ['value' => $value]
            );
        }
    }

    /**
     * Normalize phone number to 254 format
     */
    private function normalizePhoneNumber($phone)
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Handle different formats
        if (preg_match('/^(07|01)(\d{8})$/', $phone, $matches)) {
            return '254' . substr($phone, 1);
        }
        
        if (preg_match('/^254[17][0-9]{8}$/', $phone)) {
            return $phone;
        }

        if (preg_match('/^\+254[17][0-9]{8}$/', $phone)) {
            return substr($phone, 1);
        }

        return null;
    }
}