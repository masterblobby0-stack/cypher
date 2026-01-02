@extends('layouts.app')

@section('title', 'Active Sessions')

@section('content')
<div class="space-y-3">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-muted-foreground">Account</li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Sessions</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-monitor-smartphone class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Active Sessions</h1>
                    <p class="text-[11px] text-muted-foreground">Manage your logged-in devices and sessions</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <button id="refreshSessions" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
                    <x-lucide-refresh-cw class="h-3 w-3 mr-1" />Refresh
                </button>
                <button id="terminateAllOthers" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-red-500 text-white hover:bg-red-600">
                    <x-lucide-log-out class="h-3 w-3 mr-1" />Logout All Other Devices
                </button>
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2" id="sessionStats">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-monitor class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Sessions</p>
                    <p class="text-sm font-bold text-foreground" id="totalSessions">-</p>
                    <p class="text-[9px] text-muted-foreground">Active devices</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-circle-check class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Online Now</p>
                    <p class="text-sm font-bold text-emerald-600" id="onlineNow">-</p>
                    <p class="text-[9px] text-emerald-500">Currently active</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-smartphone class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Mobile</p>
                    <p class="text-sm font-bold text-blue-600" id="mobileDevices">-</p>
                    <p class="text-[9px] text-blue-500">Mobile devices</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-monitor class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Desktop</p>
                    <p class="text-sm font-bold text-amber-600" id="desktopDevices">-</p>
                    <p class="text-[9px] text-amber-500">Desktop devices</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Sessions List --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-lucide-shield-check class="h-4 w-4 text-muted-foreground" />
                    <h3 class="text-sm font-semibold text-foreground">Your Devices</h3>
                </div>
                <span class="text-[10px] text-muted-foreground">Sessions auto-refresh every 30s</span>
            </div>
        </div>
        
        <div class="p-3 space-y-2" id="sessionsList">
            {{-- Loading State --}}
            <div class="flex flex-col items-center justify-center py-8">
                <x-lucide-loader-2 class="h-6 w-6 text-primary animate-spin mb-2" />
                <p class="text-[11px] text-muted-foreground">Loading sessions...</p>
            </div>
        </div>
    </x-card>

    {{-- Security Info Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-blue-500/10">
                <x-lucide-info class="h-4 w-4 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-1">Security Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-2">
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Session Duration</p>
                        <p class="text-[11px] text-muted-foreground">Sessions expire after 30 days of inactivity</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Suspicious Activity?</p>
                        <p class="text-[11px] text-muted-foreground">Logout unfamiliar devices immediately</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Stay Secure</p>
                        <p class="text-[11px] text-muted-foreground">Enable two-factor authentication</p>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
</div>

{{-- Session Card Template --}}
<template id="sessionCardTemplate">
    <div class="session-card p-3 rounded-lg border border-border bg-card hover:bg-muted/30 transition-all" data-session-id="">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3">
                {{-- Device Icon --}}
                <div class="relative">
                    <div class="h-10 w-10 rounded-full bg-primary/10 flex items-center justify-center session-avatar">
                        <x-lucide-monitor class="h-5 w-5 text-primary session-icon" />
                    </div>
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 border-2 border-background rounded-full session-status-dot bg-emerald-500"></span>
                </div>
                
                {{-- Device Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                        <span class="text-sm font-medium text-foreground session-device-info">Chrome on Windows</span>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium session-status">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>Online
                        </span>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-primary/10 text-primary border border-primary/30 font-medium current-badge" style="display: none;">
                            <x-lucide-check class="h-2.5 w-2.5 mr-0.5" />This Device
                        </span>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] text-muted-foreground">
                        <span class="inline-flex items-center">
                            <x-lucide-globe class="h-3 w-3 mr-1" />
                            <span class="session-ip font-mono">127.0.0.1</span>
                        </span>
                        <span class="hidden sm:inline">•</span>
                        <span class="inline-flex items-center">
                            <x-lucide-map-pin class="h-3 w-3 mr-1" />
                            <span class="session-location">Unknown</span>
                        </span>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] text-muted-foreground mt-1">
                        <span class="inline-flex items-center">
                            <x-lucide-clock class="h-3 w-3 mr-1" />
                            <span class="session-activity">Last active: just now</span>
                        </span>
                        <span class="hidden sm:inline">•</span>
                        <span class="inline-flex items-center">
                            <x-lucide-log-in class="h-3 w-3 mr-1" />
                            <span class="session-login">Logged in: today</span>
                        </span>
                    </div>
                </div>
            </div>
            
            {{-- Actions --}}
            <div class="session-actions flex items-center gap-1.5 sm:flex-shrink-0">
                <button class="terminate-btn inline-flex items-center gap-1 px-2.5 py-1.5 text-[10px] font-medium text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md hover:bg-red-100 dark:hover:bg-red-900/40 transition-all">
                    <x-lucide-log-out class="h-3 w-3" />
                    <span>Logout</span>
                </button>
            </div>
        </div>
    </div>
</template>

{{-- Empty State Template --}}
<template id="emptyStateTemplate">
    <div class="flex flex-col items-center justify-center py-8">
        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
            <x-lucide-monitor-smartphone class="h-6 w-6 text-muted-foreground" />
        </div>
        <h3 class="text-sm font-medium text-foreground mb-1">No sessions found</h3>
        <p class="text-[11px] text-muted-foreground">Your active sessions will appear here</p>
    </div>
</template>

{{-- Error State Template --}}
<template id="errorStateTemplate">
    <div class="flex flex-col items-center justify-center py-8">
        <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mb-2">
            <x-lucide-alert-circle class="h-6 w-6 text-red-500" />
        </div>
        <h3 class="text-sm font-medium text-foreground mb-1">Failed to load sessions</h3>
        <p class="text-[11px] text-muted-foreground mb-3">There was an error loading your sessions</p>
        <button onclick="loadSessions()" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
            <x-lucide-refresh-cw class="h-3 w-3 mr-1" />Try Again
        </button>
    </div>
</template>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sessionsList = document.getElementById('sessionsList');
    const template = document.getElementById('sessionCardTemplate');
    const emptyTemplate = document.getElementById('emptyStateTemplate');
    const errorTemplate = document.getElementById('errorStateTemplate');
    
    // Device icon mapping
    const deviceIcons = {
        'desktop': 'monitor',
        'mobile': 'smartphone',
        'tablet': 'tablet',
        'default': 'monitor-smartphone'
    };
    
    // Load sessions
    window.loadSessions = function() {
        // Show loading state
        sessionsList.innerHTML = `
            <div class="flex flex-col items-center justify-center py-8">
                <svg class="h-6 w-6 text-primary animate-spin mb-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <p class="text-[11px] text-muted-foreground">Loading sessions...</p>
            </div>
        `;
        
        fetch('{{ route("sessions.list") }}')
            .then(response => response.json())
            .then(data => {
                renderSessions(data.sessions);
                updateStats(data.sessions);
            })
            .catch(error => {
                console.error('Error loading sessions:', error);
                sessionsList.innerHTML = '';
                sessionsList.appendChild(errorTemplate.content.cloneNode(true));
            });
    }
    
    // Render sessions
    function renderSessions(sessions) {
        sessionsList.innerHTML = '';
        
        if (sessions.length === 0) {
            sessionsList.appendChild(emptyTemplate.content.cloneNode(true));
            return;
        }
        
        sessions.forEach(session => {
            const card = template.content.cloneNode(true);
            const cardEl = card.querySelector('.session-card');
            
            cardEl.dataset.sessionId = session.id;
            
            // Set device icon based on type
            const iconContainer = card.querySelector('.session-avatar');
            const deviceType = session.device_type || 'default';
            const iconClass = deviceIcons[deviceType] || deviceIcons['default'];
            
            // Update icon color based on device type
            if (deviceType === 'mobile') {
                iconContainer.classList.remove('bg-primary/10');
                iconContainer.classList.add('bg-blue-500/10');
                iconContainer.innerHTML = `<svg class="h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>`;
            } else if (deviceType === 'tablet') {
                iconContainer.classList.remove('bg-primary/10');
                iconContainer.classList.add('bg-purple-500/10');
                iconContainer.innerHTML = `<svg class="h-5 w-5 text-purple-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><line x1="12" x2="12.01" y1="18" y2="18"/></svg>`;
            } else {
                iconContainer.innerHTML = `<svg class="h-5 w-5 text-primary" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>`;
            }
            
            // Set device info
            card.querySelector('.session-device-info').textContent = session.device_info || 'Unknown Device';
            
            // Set status
            const statusBadge = card.querySelector('.session-status');
            const statusDot = card.querySelector('.session-status-dot');
            
            if (session.is_online) {
                statusBadge.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium';
                statusBadge.innerHTML = '<span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>Online';
                statusDot.classList.remove('bg-slate-400');
                statusDot.classList.add('bg-emerald-500', 'animate-pulse');
            } else {
                statusBadge.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700 font-medium';
                statusBadge.innerHTML = '<span class="w-1.5 h-1.5 bg-slate-400 rounded-full mr-1"></span>Offline';
                statusDot.classList.remove('bg-emerald-500', 'animate-pulse');
                statusDot.classList.add('bg-slate-400');
            }
            
            // Set current device badge
            if (session.is_current) {
                card.querySelector('.current-badge').style.display = 'inline-flex';
                card.querySelector('.session-actions').style.display = 'none';
            }
            
            // Set details
            card.querySelector('.session-ip').textContent = session.ip_address || 'Unknown IP';
            card.querySelector('.session-location').textContent = session.location || 'Unknown location';
            card.querySelector('.session-activity').textContent = session.last_activity || 'Unknown';
            card.querySelector('.session-login').textContent = session.login_at || 'Unknown';
            
            // Set terminate action
            const terminateBtn = card.querySelector('.terminate-btn');
            terminateBtn.addEventListener('click', () => terminateSession(session.id));
            
            sessionsList.appendChild(card);
        });
    }
    
    // Update stats
    function updateStats(sessions) {
        document.getElementById('totalSessions').textContent = sessions.length;
        document.getElementById('onlineNow').textContent = sessions.filter(s => s.is_online).length;
        document.getElementById('mobileDevices').textContent = sessions.filter(s => s.device_type === 'mobile').length;
        document.getElementById('desktopDevices').textContent = sessions.filter(s => s.device_type === 'desktop').length;
    }
    
    // Terminate session
    function terminateSession(sessionId) {
        if (!confirm('Are you sure you want to logout this device?')) {
            return;
        }
        
        fetch(`{{ url('account/sessions') }}/${sessionId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove card with animation
                const card = document.querySelector(`[data-session-id="${sessionId}"]`);
                if (card) {
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'translateX(20px)';
                    setTimeout(() => {
                        card.remove();
                        loadSessions(); // Reload to update stats
                    }, 300);
                }
                showToast('success', data.message);
            } else {
                showToast('error', data.error || 'Failed to terminate session');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', 'Failed to terminate session');
        });
    }
    
    // Terminate all other sessions
    document.getElementById('terminateAllOthers').addEventListener('click', function() {
        if (!confirm('Are you sure you want to logout all other devices? This action cannot be undone.')) {
            return;
        }
        
        fetch('{{ route("sessions.terminate-others") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message);
                loadSessions();
            } else {
                showToast('error', data.error || 'Failed to terminate sessions');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', 'Failed to terminate sessions');
        });
    });
    
    // Refresh button
    document.getElementById('refreshSessions').addEventListener('click', function() {
        const icon = this.querySelector('svg');
        icon.classList.add('animate-spin');
        loadSessions();
        setTimeout(() => icon.classList.remove('animate-spin'), 1000);
    });
    
    // Auto-refresh every 30 seconds
    setInterval(loadSessions, 30000);
    
    // Toast notification helper
    function showToast(type, message) {
        if (typeof ToastMagic !== 'undefined') {
            ToastMagic[type](message);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'success' ? 'success' : 'error',
                title: message,
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            alert(message); 
        }
    }
    
    // Real-time updates with Echo (if available)
    if (typeof Echo !== 'undefined') {
        Echo.private('user.{{ auth()->id() }}')
            .listen('.session.terminated', (e) => {
                console.log('Session terminated:', e);
                loadSessions();
            })
            .listen('.session.updated', (e) => {
                console.log('Session updated:', e);
                loadSessions();
            });
    }
    
    // Initial load
    loadSessions();
});
</script>
@endsection