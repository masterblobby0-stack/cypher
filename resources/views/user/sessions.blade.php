@extends('layouts.app')

@section('title', 'Active Sessions')

@section('content')
<div class="space-y-4">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li>
                <a href="{{ route('profile') }}" class="text-muted-foreground hover:text-foreground">Account</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Sessions</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground flex items-center gap-2">
                <x-lucide-shield-check class="h-5 w-5 text-primary" />
                Active Sessions
            </h1>
            <p class="text-[11px] text-muted-foreground mt-0.5">
                Manage devices and sessions that are currently logged into your account
            </p>
        </div>
        
        {{-- Logout All Button --}}
        <x-dialog>
            <x-dialog.trigger class="h-8 px-3 text-[11px] inline-flex items-center justify-center rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90">
                <x-lucide-log-out class="h-3 w-3 mr-1.5" />
                Logout All Other Devices
            </x-dialog.trigger>
            <x-dialog.content class="sm:max-w-md">
                <x-dialog.header>
                    <x-dialog.title class="flex items-center gap-2">
                        <x-lucide-alert-triangle class="h-5 w-5 text-destructive" />
                        Logout All Devices
                    </x-dialog.title>
                    <x-dialog.description>
                        This will log you out from all devices except your current session. You'll need to log in again on those devices.
                    </x-dialog.description>
                </x-dialog.header>
                <form action="{{ route('account.sessions.revoke-all') }}" method="POST">
                    @csrf
                    <div class="py-4 space-y-3">
                        <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                            <p class="text-[11px] text-amber-700 dark:text-amber-400 flex items-start gap-2">
                                <x-lucide-info class="h-4 w-4 flex-shrink-0 mt-0.5" />
                                <span>For security, please enter your password to confirm this action.</span>
                            </p>
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Current Password</x-label>
                            <x-input type="password" name="password" class="h-9 text-[11px]" placeholder="Enter your password" required />
                        </div>
                    </div>
                    <x-dialog.footer>
                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                        <x-button type="submit" variant="destructive" size="sm">
                            <x-lucide-log-out class="h-3 w-3 mr-1" />
                            Logout All Devices
                        </x-button>
                    </x-dialog.footer>
                </form>
            </x-dialog.content>
        </x-dialog>
    </div>

    {{-- Security Notice --}}
    <x-card class="p-3 border-blue-200 dark:border-blue-800 bg-blue-50/50 dark:bg-blue-900/10">
        <div class="flex items-start gap-3">
            <div class="p-2 rounded-lg bg-blue-100 dark:bg-blue-900/30">
                <x-lucide-shield class="h-5 w-5 text-blue-600" />
            </div>
            <div>
                <h3 class="text-sm font-semibold text-blue-800 dark:text-blue-400">Security Notice</h3>
                <p class="text-[11px] text-blue-700/80 dark:text-blue-300/80 mt-0.5">
                    If you see any device or location you don't recognize, log it out immediately and change your password.
                </p>
            </div>
        </div>
    </x-card>

    {{-- Sessions List --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-monitor-smartphone class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Your Devices</h5>
                        <p class="text-[9px] text-muted-foreground">{{ count($sessions) }} active session(s)</p>
                    </div>
                </div>
                <button type="button" onclick="refreshSessions()" class="p-1.5 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground transition-colors">
                    <x-lucide-refresh-cw class="h-4 w-4" id="refreshIcon" />
                </button>
            </div>
        </div>

        <div class="p-3 space-y-3" id="sessionsContainer">
            @forelse($sessions as $session)
                <div class="p-3 rounded-lg border {{ $session['is_current'] ? 'border-emerald-300 dark:border-emerald-700 bg-emerald-50/50 dark:bg-emerald-900/10' : 'border-border bg-muted/30' }} transition-all hover:shadow-sm">
                    <div class="flex items-start gap-3">
                        {{-- Device Icon --}}
                        <div class="relative">
                            <div class="w-10 h-10 rounded-lg {{ $session['is_current'] ? 'bg-emerald-100 dark:bg-emerald-900/30' : 'bg-muted' }} flex items-center justify-center">
                                @switch($session['device_type'])
                                    @case('mobile')
                                        <x-lucide-smartphone class="h-5 w-5 {{ $session['is_current'] ? 'text-emerald-600' : 'text-muted-foreground' }}" />
                                        @break
                                    @case('tablet')
                                        <x-lucide-tablet class="h-5 w-5 {{ $session['is_current'] ? 'text-emerald-600' : 'text-muted-foreground' }}" />
                                        @break
                                    @default
                                        <x-lucide-monitor class="h-5 w-5 {{ $session['is_current'] ? 'text-emerald-600' : 'text-muted-foreground' }}" />
                                @endswitch
                            </div>
                            @if($session['is_active'])
                                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-emerald-500 border-2 border-background rounded-full"></span>
                            @endif
                        </div>

                        {{-- Session Details --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h6 class="text-[12px] font-semibold text-foreground">
                                            {{ $session['device_name'] }}
                                        </h6>
                                        @if($session['is_current'])
                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-400 border border-emerald-300 dark:border-emerald-700 font-medium">
                                                This Device
                                            </span>
                                        @endif
                                        @if($session['is_active'] && !$session['is_current'])
                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-400 border border-blue-300 dark:border-blue-700 font-medium flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 bg-blue-500 rounded-full animate-pulse"></span>
                                                Online
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Browser & Platform --}}
                                    <div class="flex items-center gap-1.5 mt-1 text-[10px] text-muted-foreground">
                                        <x-lucide-globe class="h-3 w-3" />
                                        <span>{{ $session['browser'] }} {{ $session['browser_version'] }}</span>
                                        <span class="text-muted-foreground/50">•</span>
                                        <span>{{ $session['platform'] }}</span>
                                    </div>

                                    {{-- Location & IP --}}
                                    <div class="flex items-center gap-1.5 mt-0.5 text-[10px] text-muted-foreground">
                                        <x-lucide-map-pin class="h-3 w-3" />
                                        <span>{{ $session['location'] }}</span>
                                        <span class="text-muted-foreground/50">•</span>
                                        <code class="text-[9px] px-1 py-0.5 rounded bg-muted font-mono">{{ $session['ip_address'] }}</code>
                                    </div>

                                    {{-- Login Time --}}
                                    <div class="flex items-center gap-3 mt-1.5 text-[9px] text-muted-foreground">
                                        <span class="flex items-center gap-1">
                                            <x-lucide-log-in class="h-2.5 w-2.5" />
                                            Signed in {{ $session['login_at_human'] }}
                                        </span>
                                        @if(!$session['is_current'])
                                            <span class="flex items-center gap-1">
                                                <x-lucide-activity class="h-2.5 w-2.5" />
                                                Last active {{ $session['last_activity_human'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Revoke Button --}}
                                @if(!$session['is_current'])
                                    <x-dialog>
                                        <x-dialog.trigger class="h-7 px-2 text-[10px] inline-flex items-center justify-center rounded-md border border-destructive/30 text-destructive hover:bg-destructive/10 transition-colors">
                                            <x-lucide-log-out class="h-3 w-3 mr-1" />
                                            Logout
                                        </x-dialog.trigger>
                                        <x-dialog.content class="sm:max-w-sm">
                                            <x-dialog.header>
                                                <x-dialog.title>Logout Device</x-dialog.title>
                                                <x-dialog.description>
                                                    Are you sure you want to log out from "{{ $session['device_name'] }}"?
                                                </x-dialog.description>
                                            </x-dialog.header>
                                            <div class="py-3">
                                                <div class="p-3 rounded-lg bg-muted space-y-1.5 text-[11px]">
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Browser:</span>
                                                        <span class="font-medium">{{ $session['browser'] }}</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Platform:</span>
                                                        <span class="font-medium">{{ $session['platform'] }}</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Location:</span>
                                                        <span class="font-medium">{{ $session['location'] }}</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">IP Address:</span>
                                                        <code class="font-mono text-[10px]">{{ $session['ip_address'] }}</code>
                                                    </div>
                                                </div>
                                            </div>
                                            <x-dialog.footer>
                                                <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                                <x-button type="button" variant="destructive" size="sm" onclick="revokeSession({{ $session['id'] }})">
                                                    <x-lucide-log-out class="h-3 w-3 mr-1" />
                                                    Logout Device
                                                </x-button>
                                            </x-dialog.footer>
                                        </x-dialog.content>
                                    </x-dialog>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center">
                    <div class="w-16 h-16 mx-auto rounded-full bg-muted flex items-center justify-center mb-3">
                        <x-lucide-monitor-off class="h-8 w-8 text-muted-foreground" />
                    </div>
                    <h3 class="text-sm font-medium text-foreground">No Active Sessions</h3>
                    <p class="text-[11px] text-muted-foreground mt-1">You don't have any active sessions.</p>
                </div>
            @endforelse
        </div>
    </x-card>

    {{-- Security Tips --}}
    <x-card class="p-4">
        <h5 class="text-sm font-semibold text-foreground mb-3 flex items-center gap-2">
            <x-lucide-lightbulb class="h-4 w-4 text-amber-500" />
            Security Tips
        </h5>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="p-3 rounded-lg bg-muted/50">
                <div class="flex items-center gap-2 mb-1">
                    <x-lucide-key class="h-4 w-4 text-primary" />
                    <span class="text-[11px] font-medium">Use Strong Passwords</span>
                </div>
                <p class="text-[10px] text-muted-foreground">Create unique passwords with letters, numbers, and symbols.</p>
            </div>
            <div class="p-3 rounded-lg bg-muted/50">
                <div class="flex items-center gap-2 mb-1">
                    <x-lucide-eye-off class="h-4 w-4 text-primary" />
                    <span class="text-[11px] font-medium">Log Out on Shared Devices</span>
                </div>
                <p class="text-[10px] text-muted-foreground">Always log out when using public or shared computers.</p>
            </div>
            <div class="p-3 rounded-lg bg-muted/50">
                <div class="flex items-center gap-2 mb-1">
                    <x-lucide-bell class="h-4 w-4 text-primary" />
                    <span class="text-[11px] font-medium">Monitor Activity</span>
                </div>
                <p class="text-[10px] text-muted-foreground">Regularly review your active sessions for suspicious activity.</p>
            </div>
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
// Revoke a specific session
async function revokeSession(sessionId) {
    try {
        const response = await fetch(`/account/sessions/${sessionId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Show success message
            showToast('Device logged out successfully', 'success');
            // Reload page to refresh session list
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(data.message || 'Failed to logout device', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    }
}

// Refresh sessions list
async function refreshSessions() {
    const icon = document.getElementById('refreshIcon');
    icon.classList.add('animate-spin');
    
    try {
        const response = await fetch('{{ route("api.sessions") }}', {
            headers: {
                'Accept': 'application/json',
            }
        });
        
        if (response.ok) {
            window.location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
    } finally {
        setTimeout(() => icon.classList.remove('animate-spin'), 500);
    }
}

// Simple toast function (replace with your toast library)
function showToast(message, type = 'info') {
    // If you have a toast library, use it here
    // Otherwise, simple alert
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type,
            title: message,
            showConfirmButton: false,
            timer: 3000
        });
    } else {
        alert(message);
    }
}

// Heartbeat to keep session alive and detect force logout
setInterval(async () => {
    try {
        const response = await fetch('{{ route("api.heartbeat") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            }
        });
        
        const data = await response.json();
        
        if (!data.authenticated || data.force_logout) {
            showToast('Your session has been terminated', 'warning');
            setTimeout(() => window.location.href = '/login', 2000);
        }
    } catch (error) {
        console.warn('Heartbeat error:', error);
    }
}, 60000); // Every minute
</script>
@endpush