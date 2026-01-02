<?php
// app/Http/Controllers/Auth/DeviceController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    /**
     * Show active devices/sessions
     */
    public function index()
    {
        $user = Auth::user();

        $sessions = $user->sessions()
            ->whereNull('logout_at')
            ->orderByDesc('last_activity_at')
            ->get();

        $currentSessionId = session()->getId();

        return view('auth.devices', compact('sessions', 'currentSessionId'));
    }

    /**
     * Show login history
     */
    public function history()
    {
        $user = Auth::user();

        $histories = $user->loginHistories()
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('auth.login-history', compact('histories'));
    }

    /**
     * Terminate a specific session
     */
    public function terminate(Request $request, int $sessionId)
    {
        $user = Auth::user();

        $session = $user->sessions()->find($sessionId);

        if (!$session) {
            return back()->with('error', 'Session not found.');
        }

        // Don't allow terminating current session
        if ($session->session_id === session()->getId()) {
            return back()->with('error', 'Use logout to end your current session.');
        }

        // Remove from sessions table
        DB::table('sessions')
            ->where('id', $session->session_id)
            ->delete();

        // Update our tracking
        $session->update([
            'logout_at' => now(),
            'is_current' => false,
        ]);

        return back()->with('success', 'Device logged out successfully.');
    }

    /**
     * Logout all other devices
     */
    public function terminateOthers(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = Auth::user();
        $currentSessionId = session()->getId();

        // End all other sessions in our tracking
        $count = $user->sessions()
            ->where('session_id', '!=', $currentSessionId)
            ->whereNull('logout_at')
            ->update([
                'logout_at' => now(),
                'is_current' => false,
            ]);

        // Remove from Laravel sessions table
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();

        // Also use Laravel's built-in method
        Auth::logoutOtherDevices($request->password);

        return back()->with('success', "Logged out from {$count} other device(s).");
    }
}