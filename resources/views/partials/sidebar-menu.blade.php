@php
    $user = Auth::user();
    $isMobile = $isMobile ?? false;
@endphp

<div class="space-y-1">
    @if ($user->type == 'super admin')
        {{-- ========== SUPER ADMIN MENU ========== --}}
        
        {{-- Main Section --}}
        <p class="px-3 pt-4 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Main</p>
        
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('dashboard') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-layout-dashboard class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Dashboard</span>
        </a>

        <x-separator class="my-3" />

        {{-- Management Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Management</p>
        
        <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('users.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-building-2 class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Companies</span>
        </a>
        
        <a href="{{ route('plans.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('plans.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-tag class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Plans</span>
        </a>
        
        <a href="{{ route('coupons.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('coupons.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-ticket class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Coupons</span>
        </a>
        
        <a href="{{ route('order.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('order.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-bar-chart-3 class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Reports</span>
        </a>

        <x-separator class="my-3" />

        {{-- System Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">System</p>
        
        <a href="{{ route('permissions.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('permissions.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-shield-check class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Permissions</span>
        </a>
        
        <a href="{{ route('referral-program.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('referral-program.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-megaphone class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Referrals</span>
        </a>
        
        <a href="{{ route('systems.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('systems.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-settings class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Settings</span>
        </a>

    @else
        {{-- ========== COMPANY USER MENU ========== --}}
        
        {{-- Main Section --}}
        <p class="px-3 pt-4 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Main</p>
        
        <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('home') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-layout-dashboard class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Overview</span>
        </a>

        <x-separator class="my-3" />

        {{-- Subscribers Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Subscribers</p>
        
        <a href="{{ route('customer.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('customer.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-users class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Subscribers</span>
        </a>
        

        <x-separator class="my-3" />

        {{-- Billing Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Billing</p>
        
        <a href="{{ route('packages.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('packages.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-wifi class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Internet Tariffs</span>
        </a>
        
        
        <a href="{{ route('voucher.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('voucher.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-ticket class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Access Codes</span>
        </a>
        
        <a href="{{ route('netpoints.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('netpoints.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-star class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">NetPoints</span>
        </a>
        
        <a href="{{ route('invoice.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('invoice.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-file-text class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Invoices</span>
        </a>

        <x-separator class="my-3" />

        {{-- Network Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Network</p>
        
        <a href="{{ route('nas.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('nas.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-router class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Nas</span>
        </a>

        <x-separator class="my-3" />

        {{-- Support Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Support</p>
        
        <a href="{{ route('tickets.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('tickets.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-headphones class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Tickets</span>
        </a>
        
        <a href="{{ route('sms.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('sms.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-message-square class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">SMS & Alerts</span>
        </a>

        <x-separator class="my-3" />

        {{-- Reports Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Reports</p>
        
        {{-- Transactions Dropdown --}}
        <div x-data="{ transOpen: {{ request()->routeIs('transaction.*') ? 'true' : 'false' }} }">
            <button 
                type="button"
                @click="transOpen = !transOpen" 
                class="flex w-full items-center justify-between gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('transaction.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}"
            >
                <span class="flex items-center gap-3">
                    <x-lucide-credit-card class="h-4 w-4 flex-shrink-0" />
                    <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Transactions</span>
                </span>
                <x-lucide-chevron-down 
                    x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}" 
                    class="h-4 w-4 transition-transform duration-200" 
                    x-bind:class="transOpen ? 'rotate-180' : ''" 
                />
            </button>
            <div 
                x-show="transOpen && (!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }})" 
                x-collapse 
                x-cloak 
                class="mt-1 ml-4 space-y-1 border-l border-border pl-4"
            >
                <a href="{{ route('transaction.index') }}" class="flex items-center rounded-md px-3 py-1.5 text-sm transition-all {{ request()->routeIs('transaction.index') ? 'bg-accent text-accent-foreground font-medium' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">Daily Summary</a>
                <a href="{{ route('transaction.period') }}" class="flex items-center rounded-md px-3 py-1.5 text-sm transition-all {{ request()->routeIs('transaction.period') ? 'bg-accent text-accent-foreground font-medium' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">Custom Period</a>
                <a href="{{ route('transaction.mpesa') }}" class="flex items-center rounded-md px-3 py-1.5 text-sm transition-all {{ request()->routeIs('transaction.mpesa') ? 'bg-accent text-accent-foreground font-medium' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">M-Pesa Payments</a>
                <a href="{{ route('transaction.balance') }}" class="flex items-center rounded-md px-3 py-1.5 text-sm transition-all {{ request()->routeIs('transaction.balance') ? 'bg-accent text-accent-foreground font-medium' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">Balances</a>
            </div>
        </div>
        
        <a href="{{ route('expense.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('expense.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-wallet class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Expenses</span>
        </a>
        
        <a href="/dashboard/ai-revenue" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->is('dashboard/ai-revenue') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-brain class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">AI Revenue</span>
        </a>

        <x-separator class="my-3" />

        {{-- Settings Section --}}
        <p class="px-3 pt-2 pb-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider" x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Settings</p>
        
        <a href="{{ route('plans.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('plans.index') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-crown class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Subscription</span>
        </a>
        
        {{-- Team & Access Dropdown --}}
        <div x-data="{ teamOpen: {{ request()->routeIs('users.*', 'roles.*') ? 'true' : 'false' }} }">
            <button 
                type="button"
                @click="teamOpen = !teamOpen" 
                class="flex w-full items-center justify-between gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('users.*', 'roles.*') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}"
            >
                <span class="flex items-center gap-3">
                    <x-lucide-users-round class="h-4 w-4 flex-shrink-0" />
                    <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">Team & Access</span>
                </span>
                <x-lucide-chevron-down 
                    x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}" 
                    class="h-4 w-4 transition-transform duration-200" 
                    x-bind:class="teamOpen ? 'rotate-180' : ''" 
                />
            </button>
            <div 
                x-show="teamOpen && (!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }})" 
                x-collapse 
                x-cloak 
                class="mt-1 ml-4 space-y-1 border-l border-border pl-4"
            >
                <a href="{{ route('users.index') }}" class="flex items-center rounded-md px-3 py-1.5 text-sm transition-all {{ request()->routeIs('users.*') ? 'bg-accent text-accent-foreground font-medium' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">Team Members</a>
                <a href="{{ route('roles.index') }}" class="flex items-center rounded-md px-3 py-1.5 text-sm transition-all {{ request()->routeIs('roles.*') ? 'bg-accent text-accent-foreground font-medium' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">Roles & Permissions</a>
            </div>
        </div>
        
        <a href="{{ route('settings') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all {{ request()->routeIs('settings') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground' }}">
            <x-lucide-sliders-horizontal class="h-4 w-4 flex-shrink-0" />
            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">System Configuration</span>
        </a>
    @endif
</div>