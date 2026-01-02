<?php
// app/Http/Controllers/Auth/GoogleAuthController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SessionManagerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    protected SessionManagerService $sessionManager;

    public function __construct(SessionManagerService $sessionManager)
    {
        $this->sessionManager = $sessionManager;
    }

    /**
     * Redirect to Google OAuth
     */
    public function redirect(Request $request)
    {
        // Store intended URL before redirecting to Google
        if ($request->has('redirect')) {
            session()->put('url.intended', $request->get('redirect'));
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    /**
     * Handle Google callback
     */
    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            $this->sessionManager->logAttempt($request, 'failed', null, 'Google OAuth failed: ' . $e->getMessage());
            
            return redirect()->route('login')
                ->with('error', 'Google login failed. Please try again.');
        }

        // Find or create user
        $user = $this->findOrCreateUser($googleUser);

        // Check if account is active
        if (!$user->is_active) {
            $this->sessionManager->logAttempt($request, 'failed', $user, 'Account deactivated');
            
            return redirect()->route('login')
                ->with('error', 'Your account has been deactivated. Contact support.');
        }

        // Check if account is locked
        if ($user->isLocked()) {
            $minutes = $user->getLockRemainingMinutes();
            $this->sessionManager->logAttempt($request, 'locked', $user);
            
            return redirect()->route('login')
                ->with('error', "Account locked. Try again in {$minutes} minutes.");
        }

        // Login the user
        Auth::login($user, true); // Remember me = true

        // Update login info
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);
        $user->clearFailedAttempts();

        // Regenerate session
        $request->session()->regenerate();

        // Create session record
        $this->sessionManager->createSession($user, $request);

        // Log successful login
        $this->sessionManager->logAttempt($request, 'google', $user);

        // Check for suspicious login
        if ($this->sessionManager->isSuspiciousLogin($user, $request)) {
            session()->flash('info', '?? New device detected. If this wasn\'t you, please secure your account.');
        }

        // Redirect to intended URL
        $intended = session()->pull('url.intended', route('home'));
        
        return redirect($intended);
    }

    /**
     * Find existing user or create new one
     */
    protected function findOrCreateUser($googleUser): User
    {
        // First, try to find by Google ID
        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user) {
            // Update avatar if changed
            $user->update(['avatar' => $googleUser->getAvatar()]);
            return $user;
        }

        // Try to find by email
        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Link Google account to existing user
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
            return $user;
        }

        // Create new user
        return User::create([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'avatar' => $googleUser->getAvatar(),
            'password' => Hash::make(Str::random(32)), // Random password
            'email_verified_at' => now(), // Google verified
            'is_active' => true,
        ]);
    }
}