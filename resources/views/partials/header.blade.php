{{-- resources/views/partials/header.blade.php --}}

@php
    $user = Auth::user();
    $isDemoMode = config('app.demo_mode');
@endphp

{{-- Demo Banner (only shows in demo mode) --}}
@if($isDemoMode)
<div class="fixed top-0 left-0 right-0 z-[60]" id="demo-banner">
<div class="bg-primary text-primary-foreground shadow-lg">
        <div class="max-w-7xl mx-auto px-3 py-1.5">
            <div class="flex items-center justify-between gap-3">
                {{-- Left Side - Demo Info --}}
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    {{-- Live Badge --}}
                    <div class="hidden sm:flex items-center gap-1.5 bg-white/20 backdrop-blur px-2 py-0.5 rounded-full text-xs font-semibold shrink-0">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                        </span>
                        DEMO
                    </div>
                    
                    {{-- Message --}}
                    <div class="flex items-center gap-2 text-xs truncate">
                        <span class="text-white/90 truncate">
                            <span class="font-medium">Demo Mode</span>
                            <span class="hidden md:inline text-white/70"> — Data resets daily</span>
                        </span>
                    </div>
                </div>

                {{-- Right Side - Actions --}}
                <div class="flex items-center gap-2 shrink-0">
                    
                    {{-- Create Account Button --}}
                    <a href="/signup" 
                       class="inline-flex items-center gap-1 px-3 py-1 bg-white text-purple-700 rounded-full text-xs font-bold hover:bg-purple-50 transition-all hover:scale-105 shadow-sm">
                        <x-lucide-user-plus class="h-3 w-3" />
                        <span class="hidden sm:inline">Create Account</span>
                        <span class="sm:hidden">Sign Up</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Main Header --}}
<header class="fixed left-0 right-0 z-50 h-12 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60"
        style="top: {{ $isDemoMode ? '36px' : '0' }}">
    <div class="flex items-center justify-between h-full px-4">
        {{-- Left Side --}}
        <div class="flex items-center gap-2">
            {{-- Mobile Menu Toggle --}}
            <button 
                type="button" 
                @click="sidebarOpen = !sidebarOpen" 
                class="lg:hidden p-2 rounded-md hover:bg-accent text-muted-foreground"
            >
                <x-lucide-menu class="h-5 w-5" />
            </button>

            {{-- Logo --}}
            <a href="{{ $user?->type == 'super admin' ? route('dashboard') : route('home') }}" class="flex items-center gap-2">
                <img src="/assets/images/logo-icon.svg" class="h-7" alt="Logo" />
                <span class="hidden sm:block text-sm font-semibold text-foreground">{{ config('variables.templateName') }}</span>
            </a>

            {{-- Desktop Sidebar Toggle --}}
            <button 
                type="button" 
                @click="toggleCollapse()" 
                class="hidden lg:flex p-2 rounded-md hover:bg-accent text-muted-foreground"
            >
                <template x-if="!sidebarCollapsed">
                    <x-lucide-panel-left-close class="h-4 w-4" />
                </template>
                <template x-if="sidebarCollapsed">
                    <x-lucide-panel-left-open class="h-4 w-4" />
                </template>
            </button>
        </div>

        {{-- Right Side --}}
        <div class="flex items-center gap-1">
            {{-- Theme Toggle --}}
            <button 
                type="button"
                id="theme-toggle"
                class="p-2 rounded-md hover:bg-accent text-muted-foreground"
            >
                <x-lucide-sun class="h-4 w-4 block dark:hidden" />
                <x-lucide-moon class="h-4 w-4 hidden dark:block" />
            </button>

            {{-- User Dropdown --}}
            <div class="relative" x-data="{ userMenuOpen: false }">
                <button 
                    type="button"
                    @click="userMenuOpen = !userMenuOpen"
                    @click.outside="userMenuOpen = false"
                    class="h-9 px-2 inline-flex items-center gap-2 rounded-md hover:bg-accent bg-transparent"
                >
                    <div class="h-7 w-7 rounded-full overflow-hidden flex-shrink-0">
                        <img 
                            src="https://ui-avatars.com/api/?name={{ urlencode($user?->name) }}&background=6366f1&color=fff&bold=true&size=32" 
                            alt="{{ $user?->name }}"
                            class="h-full w-full object-cover"
                        />
                    </div>
                    <span class="hidden md:block text-sm font-medium text-foreground max-w-[100px] truncate">{{ $user?->name }}</span>
                    <x-lucide-chevron-down class="h-4 w-4 text-muted-foreground hidden md:block" />
                </button>
                
                {{-- Dropdown Menu --}}
                <div 
                    x-show="userMenuOpen"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="transform opacity-0 scale-95"
                    x-transition:enter-end="transform opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="transform opacity-100 scale-100"
                    x-transition:leave-end="transform opacity-0 scale-95"
                    x-cloak
                    class="absolute right-0 mt-2 w-56 rounded-md border border-border bg-popover text-popover-foreground shadow-md"
                >
                    <div class="px-3 py-2 border-b border-border">
                        <p class="text-sm font-medium truncate">{{ $user?->name }}</p>
                        <p class="text-xs text-muted-foreground truncate">{{ $user?->email }}</p>
                    </div>
                    <div class="p-1">
                        <a href="{{ route('profile') }}" class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm hover:bg-accent hover:text-accent-foreground">
                            <x-lucide-user class="h-4 w-4 mr-2 text-muted-foreground" />Profile
                        </a>
                        @if($user?->type == 'super admin')
                        <a href="{{ route('systems.index') }}" class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm hover:bg-accent hover:text-accent-foreground">
                            <x-lucide-settings class="h-4 w-4 mr-2 text-muted-foreground" />Settings
                        </a>
                        @else
                        <a href="{{ route('settings') }}" class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm hover:bg-accent hover:text-accent-foreground">
                            <x-lucide-settings class="h-4 w-4 mr-2 text-muted-foreground" />Settings
                        </a>
                        @endif
                    </div>
                    @if($user?->type == 'company')
                        @impersonating($guard = null)
                        <div class="border-t border-border p-1">
                            <a href="{{ route('exit.company') }}" class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm text-amber-600 hover:bg-accent">
                                <x-lucide-user-x class="h-4 w-4 mr-2" />Exit Company
                            </a>
                        </div>
                        @endImpersonating
                    @endif
                    <div class="border-t border-border p-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm text-destructive hover:bg-accent">
                                <x-lucide-log-out class="h-4 w-4 mr-2" />Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

@push('scripts')
<script>
document.getElementById('theme-toggle')?.addEventListener('click', function() {
    document.documentElement.classList.toggle('dark');
    document.documentElement.classList.toggle('light');
    
    fetch('/change/mode', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    });
});
</script>
@endpush