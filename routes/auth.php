<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CompanyRegisterController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\EmailPasswordResetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth Subdomain Routes (auth.radiaxisp.com)
|--------------------------------------------------------------------------
| 
| These routes handle all authentication for the application.
| Login, registration, password reset, and OAuth all happen here.
| After successful auth, users are redirected to app.radiaxisp.com
|
*/

// Constants for redirects
$appBaseUrl = 'https://app.radiaxisp.com';
$demoBaseUrl = 'https://demo.radiaxisp.com';
$demoEmail = env('DEMO_USER_EMAIL', 'demo@radiaxisp.com');

/*
|--------------------------------------------------------------------------
| Root & Dashboard Redirects
|--------------------------------------------------------------------------
| Auth subdomain doesn't have dashboards - redirect to app subdomain
*/

Route::get('/', function () use ($appBaseUrl, $demoBaseUrl, $demoEmail) {
    if (auth()->check()) {
        $user = auth()->user();
        
        if ($user->email === $demoEmail) {
            return redirect()->away($demoBaseUrl . '/home');
        }
        
        $path = match($user->type) {
            'super admin' => '/dashboard',
            'company' => '/home',
            default => '/user-dashboard',
        };
        
        return redirect()->away($appBaseUrl . $path);
    }
    return redirect('/login');
});

Route::get('/home', function () use ($appBaseUrl, $demoBaseUrl, $demoEmail) {
    if (auth()->check()) {
        $user = auth()->user();
        
        if ($user->email === $demoEmail) {
            return redirect()->away($demoBaseUrl . '/home');
        }
        
        return redirect()->away($appBaseUrl . '/home');
    }
    return redirect('/login');
});

Route::get('/dashboard', function () use ($appBaseUrl) {
    if (auth()->check()) {
        return redirect()->away($appBaseUrl . '/dashboard');
    }
    return redirect('/login');
});

Route::get('/user-dashboard', function () use ($appBaseUrl) {
    if (auth()->check()) {
        return redirect()->away($appBaseUrl . '/user-dashboard');
    }
    return redirect('/login');
});

/*
|--------------------------------------------------------------------------
| Guest Routes (Unauthenticated Users Only)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    
    // ==================== LOGIN ====================
    Route::get('/login', [AuthenticatedSessionController::class, 'showLoginForm'])
        ->name('auth.login');
    
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('auth.login.submit');
    
    // ==================== REGISTRATION ====================
    Route::get('/register', fn() => redirect('/register/company'))
        ->name('auth.register');
    
    Route::get('/register/company', [CompanyRegisterController::class, 'showRegistrationForm'])
        ->name('auth.company.register');
    
    Route::post('/register/company', [CompanyRegisterController::class, 'register'])
        ->name('auth.company.register.store');
    
    Route::post('/register/company/send-otp', [CompanyRegisterController::class, 'sendOtp'])
        ->name('auth.company.register.send-otp');
    
    Route::post('/register/company/verify-otp', [CompanyRegisterController::class, 'verifyOtp'])
        ->name('auth.company.register.verify-otp');

    // ==================== OTP VERIFICATION (Login) ====================
    Route::get('/verify-otp', [AuthenticatedSessionController::class, 'showOtpForm'])
        ->name('auth.otp-verify');
    
    Route::post('/verify-otp', [AuthenticatedSessionController::class, 'verifyOtp'])
        ->name('auth.otp-verify.submit');

    // ==================== PASSWORD RESET ====================
    Route::get('/forgot-password', [EmailPasswordResetController::class, 'showForgotForm'])
        ->name('auth.password.request');
    
    Route::post('/forgot-password', [EmailPasswordResetController::class, 'sendResetOtp'])
        ->name('auth.password.email');
    
    Route::get('/verify-reset-otp', [EmailPasswordResetController::class, 'showVerifyOtpForm'])
        ->name('auth.password.verify-otp');
    
    Route::post('/verify-reset-otp', [EmailPasswordResetController::class, 'verifyOtp'])
        ->name('auth.password.verify-otp.submit');
    
    Route::get('/reset-password', [EmailPasswordResetController::class, 'showResetForm'])
        ->name('auth.password.reset-form');
    
    Route::post('/reset-password', [EmailPasswordResetController::class, 'resetPassword'])
        ->name('auth.password.update');
    
    Route::post('/resend-reset-otp', [EmailPasswordResetController::class, 'resendOtp'])
        ->name('auth.password.resend-otp');

    // ==================== GOOGLE OAUTH ====================
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google');
    
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('auth.logout');
    
    Route::get('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('auth.logout.get');
});

/*
|--------------------------------------------------------------------------
| Demo Auto-Login
|--------------------------------------------------------------------------
*/

Route::get('/demo-auto-login', function () {
    if (!config('app.demo_mode')) {
        abort(404);
    }
    
    $demoUser = \App\Models\User::where('email', env('DEMO_USER_EMAIL', 'demo@radiaxisp.com'))->first();
    
    if (!$demoUser) {
        return redirect('/login')->with('error', 'Demo account not configured.');
    }
    
    auth()->login($demoUser);
    return redirect()->away('https://demo.radiaxisp.com/home');
})->name('auth.demo.auto-login');

/*
|--------------------------------------------------------------------------
| Fallback Route
|--------------------------------------------------------------------------
*/

Route::fallback(function () use ($appBaseUrl) {
    if (auth()->check()) {
        return redirect()->away($appBaseUrl . '/home');
    }
    return redirect('/login');
});