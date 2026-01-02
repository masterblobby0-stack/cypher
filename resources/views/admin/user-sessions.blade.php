@extends('layouts.app')

@section('title', 'User Sessions - ' . $targetUser->name)

@section('content')
<div class="space-y-4">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('dashboard') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li>
                <a href="{{ route('users.index') }}" class="text-muted-foreground hover:text-foreground">Users</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">{{ Str::limit($targetUser->name, 20) }} Sessions</li>
        </ol>
    </nav>

    {{-- User Info Header --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                {{-- Avatar --}}
                <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center">
                    <span class="text-lg font-bold text-primary">{{ strtoupper(substr($targetUser->name, 0, 2)) }}</span>
                </div>
                
                <div>
                    <h1 class="text-base font-bold text-foreground">{{ $targetUser->name }}</h1>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-[11px] text-muted-foreground">{{ $targetUser->email }}</span>
                        <span class="text-muted-foreground/30">•</span>
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-primary/10 text-primary font-medium">{{ ucfirst($targetUser->type) }}</span>
                    </div>
                </div>
            </div>

            {{-- Force Logout Button --}}
            <x-dialog>
                <x-dialog.trigger class="h-8 px-3 text-[11px] inline-flex items-center justify-center rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90">
                    <x-lucide-power class="h-3 w-3 mr-1.5" />
                    Force Logout All
                </x-dialog.trigger>
                <x-dialog.content class="sm:max-w-md">
                    <x-dialog.header>
                        <x-dialog.title class="flex items-center gap-2">
                            <x-lucide-alert-triangle class="h-5 w-5 text-destructive" />
                            Force Logout User
                        </x-dialog.title>
                        <x-dialog.description>
                            This will immediately log out {{ $targetUser->name }} from all devices. They will need to log in again.
                        </x-dialog.description>
                    </x-dialog.header>
                    <form action="{{ route('admin.users.force-logout', $targetUser->id) }}" method="POST">
                        @csrf
                        <div class="py-4 space-y-3">
                            <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                                <p class="text-[11px] text-amber-700 dark:text-amber-400">
                                    <strong>Warning:</strong> This action cannot be undone. The user will be logged out immediately.
                                </p>
                            </div>
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Reason (optional)</x-label>
                                <x-input name="reason" class="h-9 text-[11px]" placeholder="e.g., Security concern, Account review" />
                            </div>
                        </div>
                        <x-dialog.footer>
                            <x-dialog.close variant="outline">Cancel</x-dialog.close>
                            <x-button type="submit" variant="destructive" size="sm">
                                <x-lucide-power class="h-3 w-3 mr-1" />
                                Force Logout
                            </x-button>
                        </x-dialog.footer>
                    </form>
                </x-dialog.content>
            </x-dialog>
        </div>
    </x-card>

    {{-- Session Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-monitor class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active Sessions</p>
                    <p class="text-lg font-bold text-foreground">{{ count($sessions) }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-activity class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Online Now</p>
                    <p class="text-lg font-bold text-emerald-600">{{ collect($sessions)->where('is_active', true)->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Successful Logins</p>
                    <p class="text-lg font-bold text-foreground">{{ $loginHistory->where('status', 'success')->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-x-circle class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Failed Attempts</p>
                    <p class="text-lg font-bold text-red-600">{{ $loginHistory->where('status', 'failed')->count() }}</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Active Sessions --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-monitor-smartphone class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Active Sessions</h5>
                    <p class="text-[9px] text-muted-foreground">Currently logged in devices</p>
                </div>
            </div>
        </div>

        @if(count($sessions) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-[11px]">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Device</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Location</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">IP Address</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Login Time</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Last Active</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                            <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($sessions as $session)
                            <tr class="hover:bg-muted/30">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-md bg-muted flex items-center justify-center">
                                            @switch($session['device_type'])
                                                @case('mobile')
                                                    <x-lucide-smartphone class="h-4 w-4 text-muted-foreground" />
                                                    @break
                                                @case('tablet')
                                                    <x-lucide-tablet class="h-4 w-4 text-muted-foreground" />
                                                    @break
                                                @default
                                                    <x-lucide-monitor class="h-4 w-4 text-muted-foreground" />
                                            @endswitch
                                        </div>
                                        <div>
                                            <p class="font-medium text-foreground">{{ $session['browser'] }}</p>
                                            <p class="text-[10px] text-muted-foreground">{{ $session['platform'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="flex items-center gap-1">
                                        <x-lucide-map-pin class="h-3 w-3 text-muted-foreground" />
                                        {{ $session['location'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-muted font-mono">{{ $session['ip_address'] }}</code>
                                </td>
                                <td class="px-3 py-2">{{ $session['login_at'] }}</td>
                                <td class="px-3 py-2">{{ $session['last_activity_human'] }}</td>
                                <td class="px-3 py-2">
                                    @if($session['is_active'])
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>
                                            Online
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-300 font-medium">
                                            Idle
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <button 
                                        type="button" 
                                        onclick="revokeAdminSession({{ $session['id'] }})"
                                        class="p-1.5 rounded-md hover:bg-destructive/10 text-muted-foreground hover:text-destructive transition-colors"
                                        title="Revoke Session"
                                    >
                                        <x-lucide-x class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-12 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-muted flex items-center justify-center mb-3">
                    <x-lucide-monitor-off class="h-8 w-8 text-muted-foreground" />
                </div>
                <h3 class="text-sm font-medium text-foreground">No Active Sessions</h3>
                <p class="text-[11px] text-muted-foreground mt-1">This user has no active sessions.</p>
            </div>
        @endif
    </x-card>

    {{-- Login History --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-history class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Login History</h5>
                    <p class="text-[9px] text-muted-foreground">Recent authentication attempts</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">IP Address</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Device</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Location</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Time</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($loginHistory as $log)
                        <tr class="hover:bg-muted/30">
                            <td class="px-3 py-2">
                                @switch($log->status)
                                    @case('success')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                            <x-lucide-check class="h-2.5 w-2.5 mr-1" />Success
                                        </span>
                                        @break
                                    @case('failed')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 font-medium">
                                            <x-lucide-x class="h-2.5 w-2.5 mr-1" />Failed
                                        </span>
                                        @break
                                    @case('blocked')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                                            <x-lucide-shield-off class="h-2.5 w-2.5 mr-1" />Blocked
                                        </span>
                                        @break
                                    @case('locked')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-100 border border-slate-700 font-medium">
                                            <x-lucide-lock class="h-2.5 w-2.5 mr-1" />Locked
                                        </span>
                                        @break
                                    @case('logout')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-300 font-medium">
                                            <x-lucide-log-out class="h-2.5 w-2.5 mr-1" />Logout
                                        </span>
                                        @break
                                    @case('admin_force_logout')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 border border-purple-300 font-medium">
                                            <x-lucide-power class="h-2.5 w-2.5 mr-1" />Force Logout
                                        </span>
                                        @break
                                    @default
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-300 font-medium">
                                            {{ ucfirst($log->status) }}
                                        </span>
                                @endswitch
                            </td>
                            <td class="px-3 py-2">
                                <code class="text-[10px] px-1 py-0.5 rounded bg-muted font-mono">{{ $log->ip_address }}</code>
                            </td>
                            <td class="px-3 py-2">
                                <span class="text-foreground">{{ $log->browser ?? 'Unknown' }}</span>
                                <span class="text-muted-foreground">/</span>
                                <span class="text-muted-foreground">{{ $log->platform ?? 'Unknown' }}</span>
                            </td>
                            <td class="px-3 py-2">
                                @if($log->city || $log->country)
                                    {{ $log->city }}{{ $log->city && $log->country ? ', ' : '' }}{{ $log->country }}
                                @else
                                    <span class="text-muted-foreground">Unknown</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <span title="{{ $log->created_at }}">
                                    {{ $log->created_at->format('M d, Y H:i') }}
                                </span>
                            </td>
                            <td class="px-3 py-2 max-w-[200px]">
                                <span class="text-muted-foreground truncate block" title="{{ $log->failure_reason }}">
                                    {{ $log->failure_reason ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center">
                                <x-lucide-history class="h-8 w-8 mx-auto text-muted-foreground mb-2" />
                                <p class="text-muted-foreground">No login history found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
// Force logout user
async function forceLogoutUser(userId, userName) {
    const result = await Swal.fire({
        title: 'Force Logout User?',
        html: `
            <p class="text-sm text-gray-600 mb-4">This will log out <strong>${userName}</strong> from all devices.</p>
            <div class="text-left">
                <label class="text-xs text-gray-500">Reason (optional)</label>
                <input type="text" id="logoutReason" class="w-full mt-1 px-3 py-2 text-sm border rounded-md" placeholder="e.g., Security concern">
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Force Logout'
    });

    if (result.isConfirmed) {
        const reason = document.getElementById('logoutReason')?.value || '';
        
        try {
            const response = await fetch(`/admin/users/${userId}/force-logout`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ reason: reason })
            });
            
            const data = await response.json();
            
            if (data.success) {
                Swal.fire('Success!', data.message, 'success').then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire('Error!', 'Failed to force logout user', 'error');
        }
    }
}

// Revoke a specific session
async function revokeAdminSession(sessionId) {
    const result = await Swal.fire({
        title: 'Revoke Session?',
        text: 'This will terminate this specific session.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Revoke'
    });

    if (result.isConfirmed) {
        try {
            const response = await fetch(`/admin/sessions/${sessionId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                Swal.fire('Success!', data.message, 'success').then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire('Error!', 'Failed to revoke session', 'error');
        }
    }
}
</script>
@endpush