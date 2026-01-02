@extends('layouts.app')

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
            <li class="text-foreground font-medium">
                {{ \Auth::user()->type == 'super admin' ? 'Companies' : 'Users' }}
            </li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-building-2 class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">
                        {{ \Auth::user()->type == 'super admin' ? 'Companies' : 'Users' }}
                    </h1>
                    <p class="text-[11px] text-muted-foreground">
                        {{ \Auth::user()->type == 'super admin' ? 'Manage registered companies and their billing' : 'Manage system users' }}
                    </p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                {{-- Search --}}
                <div class="relative">
                    <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                    <input type="text" id="searchUser" 
                        class="h-7 w-48 pl-8 pr-3 text-[11px] rounded-md border border-input bg-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Search {{ \Auth::user()->type == 'super admin' ? 'company' : 'user' }}...">
                </div>

                {{-- Filter by Status --}}
                @if(\Auth::user()->type == 'super admin')
                <select id="statusFilter" class="h-7 text-[11px] px-2 rounded-md border border-input bg-background">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="trial">Trial</option>
                    <option value="suspended">Suspended</option>
                    <option value="deactivated">Deactivated</option>
                </select>

                @if(Route::has('users.export'))
                <a href="{{ route('users.export') }}" 
                    class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors"
                    title="Export Companies">
                    <x-lucide-download class="h-3 w-3 mr-1" />
                    Export
                </a>
                @endif
                @endif

                @if (\Auth::user()->type == 'company')
                <a href="{{ route('user.userlog') }}" 
                    class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors"
                    title="User Logs History">
                    <x-lucide-history class="h-3 w-3 mr-1" />
                    Logs
                </a>
                @endif

                @can('create user')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1" />
                        {{ \Auth::user()->type == 'super admin' ? 'Add Company' : 'Add User' }}
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-xl">
                        <x-dialog.header>
                            <x-dialog.title>{{ \Auth::user()->type == 'super admin' ? 'Create Company' : 'Create User' }}</x-dialog.title>
                            <x-dialog.description>Fill in the details below</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('user.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan
            </div>
        </div>
    </x-card>

    {{-- Stats Cards for Super Admin --}}
    @if(\Auth::user()->type == 'super admin' && isset($stats))
    <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-building-2 class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $stats['total'] ?? $users->total() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $stats['active'] ?? 0 }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-clock class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Trial</p>
                    <p class="text-sm font-bold text-blue-600">{{ $stats['trial'] ?? 0 }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-pause-circle class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Suspended</p>
                    <p class="text-sm font-bold text-amber-600">{{ $stats['suspended'] ?? 0 }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-x-circle class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Deactivated</p>
                    <p class="text-sm font-bold text-red-600">{{ $stats['deactivated'] ?? 0 }}</p>
                </div>
            </div>
        </x-card>
    </div>
    @else
    {{-- Stats Cards for Company Admin --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-users class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $users->total() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-user-check class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $users->where('is_disable', 1)->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-user-x class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Disabled</p>
                    <p class="text-sm font-bold text-amber-600">{{ $users->where('is_disable', 0)->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-shield class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Login Enabled</p>
                    <p class="text-sm font-bold text-blue-600">{{ $users->where('is_enable_login', 1)->count() }}</p>
                </div>
            </div>
        </x-card>
    </div>
    @endif

    {{-- Users/Companies Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" id="usersGrid">
        @forelse ($users as $user)
        @php
            $companyStatus = $user->company_status ?? 'active';
            $statusColors = [
                'active' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                'trial' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                'suspended' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                'deactivated' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            ];
            $statusIcons = [
                'active' => 'check-circle',
                'trial' => 'clock',
                'suspended' => 'pause-circle',
                'deactivated' => 'x-circle',
            ];
        @endphp
        
        <x-card class="user-card overflow-hidden" 
            data-name="{{ strtolower($user->name) }}" 
            data-email="{{ strtolower($user->email) }}"
            data-status="{{ $companyStatus }}">
            
            {{-- Card Header --}}
            <div class="relative p-3 pb-10 bg-gradient-to-br from-primary/10 to-primary/5">
                {{-- Status Badge --}}
                <div class="absolute top-2 right-2 flex items-center gap-1">
                    @if(\Auth::user()->type == 'super admin')
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ $statusColors[$companyStatus] ?? $statusColors['active'] }} font-medium">
                            <x-lucide-{{ $statusIcons[$companyStatus] ?? 'help-circle' }} class="h-3 w-3 mr-0.5" />
                            {{ ucfirst($companyStatus) }}
                        </span>
                        
                        @if($companyStatus === 'trial' && isset($user->trial_ends_at))
                            @php
                                $trialDaysLeft = now()->diffInDays(\Carbon\Carbon::parse($user->trial_ends_at), false);
                            @endphp
                            <span class="text-[9px] px-1.5 py-0.5 rounded {{ $trialDaysLeft <= 2 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' }} font-medium">
                                {{ max(0, $trialDaysLeft) }}d left
                            </span>
                        @endif
                    @else
                        @if($user->is_disable == 1)
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                <span class="w-1 h-1 rounded-full bg-emerald-500 mr-1"></span>
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 font-medium">
                                Disabled
                            </span>
                        @endif
                    @endif
                </div>

                {{-- Plan/Role Badge --}}
                <div class="mb-2 flex items-center gap-1">
                    @if (\Auth::user()->type == 'super admin')
                        <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-primary text-primary-foreground font-medium">
                            {{ !empty($user->currentPlan) ? $user->currentPlan->name : 'No Plan' }}
                        </span>
                        @if(!empty($user->currentPlan) && $user->currentPlan->pricing_type === 'hybrid')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                                Hybrid
                            </span>
                        @endif
                    @else
                        <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-primary text-primary-foreground font-medium">
                            {{ ucfirst($user->type) }}
                        </span>
                    @endif
                </div>

                {{-- Avatar --}}
                <div class="absolute -bottom-8 left-3">
                    <div class="h-16 w-16 rounded-xl border-4 border-card bg-muted overflow-hidden shadow-sm">
                        @if($user->avatar)
                            <img src="{{ asset('uploads/avatar/' . $user->avatar) }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                        @else
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=6366f1&color=fff&size=100" 
                                alt="{{ $user->name }}" class="h-full w-full object-cover">
                        @endif
                    </div>
                </div>

                {{-- Dropdown Menu --}}
                @if (Gate::check('edit user') || Gate::check('delete user'))
                <div class="absolute top-2 left-2">
                    <x-dropdown-menu>
                        <x-dropdown-menu.trigger class="p-1 rounded hover:bg-white/50 text-muted-foreground hover:text-foreground transition-colors">
                            <x-lucide-more-vertical class="h-4 w-4" />
                        </x-dropdown-menu.trigger>
                        <x-dropdown-menu.content class="w-52">
                            <x-dropdown-menu.label>Actions</x-dropdown-menu.label>
                            <x-dropdown-menu.separator />
                            
                            @if(\Auth::user()->type == 'super admin')
                                {{-- Login as Company --}}
                                <x-dropdown-menu.item>
                                    <a href="{{ route('login.with.company', $user->id) }}" class="flex items-center w-full">
                                        <x-lucide-log-in class="h-3 w-3 mr-2" />
                                        Login as Company
                                    </a>
                                </x-dropdown-menu.item>
                                
                                {{-- View Invoices --}}
                                @if(Route::has('company.invoices'))
                                <x-dropdown-menu.item>
                                    <a href="{{ route('company.invoices', $user->id) }}" class="flex items-center w-full">
                                        <x-lucide-receipt class="h-3 w-3 mr-2" />
                                        View Invoices
                                    </a>
                                </x-dropdown-menu.item>
                                @endif
                                
                                {{-- Status History --}}
                                @if(Route::has('company.status-history'))
                                <x-dropdown-menu.item>
                                    <a href="{{ route('company.status-history', $user->id) }}" class="flex items-center w-full">
                                        <x-lucide-history class="h-3 w-3 mr-2" />
                                        Status History
                                    </a>
                                </x-dropdown-menu.item>
                                @endif
                                
                                <x-dropdown-menu.separator />
                                
                                {{-- Status Actions --}}
                                @if($companyStatus !== 'active' && Route::has('company.activate'))
                                    <x-dropdown-menu.item>
                                        <form action="{{ route('company.activate', $user->id) }}" method="POST" class="w-full">
                                            @csrf
                                            <button type="submit" class="flex items-center w-full text-emerald-600">
                                                <x-lucide-check-circle class="h-3 w-3 mr-2" />
                                                Activate
                                            </button>
                                        </form>
                                    </x-dropdown-menu.item>
                                @endif
                                
                                @if($companyStatus === 'active')
                                    <x-dropdown-menu.item>
                                        <button onclick="suspendCompany({{ $user->id }}, '{{ addslashes($user->name) }}')" class="flex items-center w-full text-amber-600">
                                            <x-lucide-pause-circle class="h-3 w-3 mr-2" />
                                            Suspend
                                        </button>
                                    </x-dropdown-menu.item>
                                @endif
                                
                                @if($companyStatus === 'trial')
                                    <x-dropdown-menu.item>
                                        <button onclick="extendTrial({{ $user->id }}, '{{ addslashes($user->name) }}')" class="flex items-center w-full text-blue-600">
                                            <x-lucide-plus-circle class="h-3 w-3 mr-2" />
                                            Extend Trial
                                        </button>
                                    </x-dropdown-menu.item>
                                @endif
                                
                                @if($companyStatus !== 'deactivated')
                                    <x-dropdown-menu.item>
                                        <button onclick="deactivateCompany({{ $user->id }}, '{{ addslashes($user->name) }}')" class="flex items-center w-full text-red-600">
                                            <x-lucide-x-circle class="h-3 w-3 mr-2" />
                                            Deactivate
                                        </button>
                                    </x-dropdown-menu.item>
                                @endif
                                
                                @if(in_array($companyStatus, ['suspended', 'deactivated']) && Route::has('company.reactivate'))
                                    <x-dropdown-menu.item>
                                        <form action="{{ route('company.reactivate', $user->id) }}" method="POST" class="w-full">
                                            @csrf
                                            <button type="submit" class="flex items-center w-full text-blue-600">
                                                <x-lucide-refresh-cw class="h-3 w-3 mr-2" />
                                                Reactivate
                                            </button>
                                        </form>
                                    </x-dropdown-menu.item>
                                @endif
                                
                                <x-dropdown-menu.separator />
                                
                                {{-- Custom Invoice --}}
                                <x-dropdown-menu.item>
                                    <button onclick="createCustomInvoice({{ $user->id }}, '{{ addslashes($user->name) }}')" class="flex items-center w-full">
                                        <x-lucide-file-plus class="h-3 w-3 mr-2" />
                                        Create Invoice
                                    </button>
                                </x-dropdown-menu.item>
                            @endif
                            
@if($companyStatus !== 'trial')
<x-dropdown-menu.item>
    <button onclick="startTrial({{ $user->id }}, '{{ addslashes($user->name) }}')" class="flex items-center w-full text-blue-600">
        <x-lucide-clock class="h-3 w-3 mr-2" />
        Start Trial
    </button>
</x-dropdown-menu.item>
@endif
                            {{-- Login Toggle --}}
                            @if ($user->is_enable_login == 1)
                                <x-dropdown-menu.item>
                                    <a href="{{ route('users.login', \Crypt::encrypt($user->id)) }}" class="flex items-center w-full text-red-600">
                                        <x-lucide-lock class="h-3 w-3 mr-2" />
                                        Disable Login
                                    </a>
                                </x-dropdown-menu.item>
                            @else
                                <x-dropdown-menu.item>
                                    <a href="{{ route('users.login', \Crypt::encrypt($user->id)) }}" class="flex items-center w-full text-emerald-600">
                                        <x-lucide-unlock class="h-3 w-3 mr-2" />
                                        Enable Login
                                    </a>
                                </x-dropdown-menu.item>
                            @endif

                            @can('delete user')
                                <x-dropdown-menu.separator />
                                <x-dropdown-menu.item>
                                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="w-full" onsubmit="return confirm('Are you sure you want to delete this {{ \Auth::user()->type == 'super admin' ? 'company' : 'user' }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="flex items-center w-full text-red-600">
                                            <x-lucide-trash-2 class="h-3 w-3 mr-2" />
                                            Delete
                                        </button>
                                    </form>
                                </x-dropdown-menu.item>
                            @endcan
                        </x-dropdown-menu.content>
                    </x-dropdown-menu>
                </div>
                @endif
            </div>

            {{-- Card Body --}}
            <div class="p-3 pt-10">
                {{-- User Info --}}
                <div class="flex items-start justify-between mb-2">
                    <div class="flex-1 min-w-0">
                        <h3 class="text-sm font-semibold text-foreground truncate">{{ $user->name }}</h3>
                        @if(\Auth::user()->type == 'super admin' && $user->company_id)
                            <p class="text-[10px] text-muted-foreground font-mono">{{ $user->company_id }}</p>
                        @endif
                    </div>
                    @if($user->is_enable_login == 0)
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                            Login Off
                        </span>
                    @endif
                </div>
                
                <div class="space-y-1 mb-3">
                    <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                        <x-lucide-mail class="h-3 w-3 flex-shrink-0" />
                        <span class="truncate">{{ $user->email }}</span>
                    </div>
                    
                    @if (\Auth::user()->type == 'super admin')
                        <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                            <x-lucide-phone class="h-3 w-3 flex-shrink-0" />
                            <span>{{ $user->phone_number ?? 'N/A' }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                            <x-lucide-map-pin class="h-3 w-3 flex-shrink-0" />
                            <span class="truncate">{{ $user->location ?? 'N/A' }}</span>
                        </div>
                        @if($user->owner)
                            <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                                <x-lucide-user class="h-3 w-3 flex-shrink-0" />
                                <span class="truncate">{{ $user->owner }}</span>
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Super Admin Extra Info --}}
                @if (\Auth::user()->type == 'super admin')
                    {{-- Invoice Stats --}}
                    <div class="grid grid-cols-3 gap-1.5 mb-3">
                        <div class="p-2 rounded-lg bg-muted/50 text-center">
                            <p class="text-xs font-bold text-foreground">{{ $user->total_invoices_generated ?? 0 }}</p>
                            <p class="text-[8px] text-muted-foreground">Invoices</p>
                        </div>
                        <div class="p-2 rounded-lg {{ ($user->unpaid_invoices_count ?? 0) > 0 ? 'bg-amber-500/10' : 'bg-muted/50' }} text-center">
                            <p class="text-xs font-bold {{ ($user->unpaid_invoices_count ?? 0) > 0 ? 'text-amber-600' : 'text-foreground' }}">{{ $user->unpaid_invoices_count ?? 0 }}</p>
                            <p class="text-[8px] text-muted-foreground">Unpaid</p>
                        </div>
                        <div class="p-2 rounded-lg {{ ($user->total_outstanding_balance ?? 0) > 0 ? 'bg-red-500/10' : 'bg-muted/50' }} text-center">
                            <p class="text-[10px] font-bold {{ ($user->total_outstanding_balance ?? 0) > 0 ? 'text-red-600' : 'text-foreground' }}">{{ number_format($user->total_outstanding_balance ?? 0, 0) }}</p>
                            <p class="text-[8px] text-muted-foreground">Balance</p>
                        </div>
                    </div>

                    {{-- Company Stats --}}
                    <div class="grid grid-cols-2 gap-1.5 mb-3">
                        <div class="p-2 rounded-lg bg-muted/50 text-center">
                            <p class="text-xs font-bold text-foreground">{{ $user->totalCompanyUser($user->id) }}</p>
                            <p class="text-[8px] text-muted-foreground">Users</p>
                        </div>
                        <div class="p-2 rounded-lg bg-muted/50 text-center">
                            <p class="text-xs font-bold text-foreground">{{ $user->totalCompanyCustomer($user->id) }}</p>
                            <p class="text-[8px] text-muted-foreground">Customers</p>
                        </div>
                    </div>

                    {{-- Billing Info --}}
                    <div class="space-y-1.5 mb-3">
                        @if($companyStatus === 'trial' && isset($user->trial_ends_at))
                            <div class="flex items-center justify-between p-2 rounded-lg bg-blue-500/10">
                                <span class="text-[10px] text-blue-700 dark:text-blue-400">Trial Ends</span>
                                <span class="text-[10px] font-medium text-blue-700 dark:text-blue-400">
                                    {{ \Carbon\Carbon::parse($user->trial_ends_at)->format('M d, Y') }}
                                </span>
                            </div>
                        @endif
                        
                        @if($user->next_invoice_date)
                            <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                                <span class="text-[10px] text-muted-foreground">Next Invoice</span>
                                <span class="text-[10px] font-medium text-foreground">
                                    {{ \Carbon\Carbon::parse($user->next_invoice_date)->format('M d, Y') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap gap-1.5">
                        <x-dialog>
                            <x-dialog.trigger class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                                <x-lucide-arrow-up-circle class="h-3 w-3 mr-1" />
                                Plan
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-xl">
                                <x-dialog.header>
                                    <x-dialog.title>Change Plan - {{ $user->name }}</x-dialog.title>
                                    <x-dialog.description>Select a plan for this company</x-dialog.description>
                                </x-dialog.header>
                                <div class="py-3">
                                    @include('user.plan', ['user' => $user, 'plans' => $plans])
                                </div>
                            </x-dialog.content>
                        </x-dialog>

                        @if(Route::has('company.invoices'))
                        <a href="{{ route('company.invoices', $user->id) }}" 
                            class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                            <x-lucide-receipt class="h-3 w-3 mr-1" />
                            Invoices
                        </a>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        @can('edit user')
                            <x-dialog>
                                <x-dialog.trigger class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                                    <x-lucide-key class="h-3 w-3 mr-1" />
                                    Password
                                </x-dialog.trigger>
                                <x-dialog.content class="sm:max-w-md">
                                    <x-dialog.header>
                                        <x-dialog.title>Reset Password</x-dialog.title>
                                        <x-dialog.description>Reset password for {{ $user->name }}</x-dialog.description>
                                    </x-dialog.header>
                                    <div class="py-3">
                                        @include('user.reset', ['user' => $user])
                                    </div>
                                </x-dialog.content>
                            </x-dialog>

                            <x-dialog>
                                <x-dialog.trigger class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                                    <x-lucide-edit class="h-3 w-3 mr-1" />
                                    Edit
                                </x-dialog.trigger>
                                <x-dialog.content class="sm:max-w-xl">
                                    <x-dialog.header>
                                        <x-dialog.title>Edit Company</x-dialog.title>
                                        <x-dialog.description>Update {{ $user->name }} details</x-dialog.description>
                                    </x-dialog.header>
                                    <div class="py-3">
                                        @include('user.edit', ['user' => $user])
                                    </div>
                                </x-dialog.content>
                            </x-dialog>
                        @endcan
                    </div>
                @else
                    {{-- Regular user view (for company admin) --}}
                    <div class="flex flex-wrap gap-1.5">
                        @can('edit user')
                            <x-dialog>
                                <x-dialog.trigger class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                                    <x-lucide-edit class="h-3 w-3 mr-1" />
                                    Edit
                                </x-dialog.trigger>
                                <x-dialog.content class="sm:max-w-xl">
                                    <x-dialog.header>
                                        <x-dialog.title>Edit User</x-dialog.title>
                                        <x-dialog.description>Update {{ $user->name }} details</x-dialog.description>
                                    </x-dialog.header>
                                    <div class="py-3">
                                        @include('user.edit', ['user' => $user, 'roles' => $roles])
                                    </div>
                                </x-dialog.content>
                            </x-dialog>

                            <x-dialog>
                                <x-dialog.trigger class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                                    <x-lucide-key class="h-3 w-3 mr-1" />
                                    Password
                                </x-dialog.trigger>
                                <x-dialog.content class="sm:max-w-md">
                                    <x-dialog.header>
                                        <x-dialog.title>Reset Password</x-dialog.title>
                                        <x-dialog.description>Reset password for {{ $user->name }}</x-dialog.description>
                                    </x-dialog.header>
                                    <div class="py-3">
                                        @include('user.reset', ['user' => $user])
                                    </div>
                                </x-dialog.content>
                            </x-dialog>
                        @endcan
                    </div>
                @endif

                {{-- Footer Info --}}
                <div class="mt-3 pt-3 border-t border-border">
                    <div class="flex items-center justify-between text-[10px]">
                        <span class="text-muted-foreground">
                            @if(\Auth::user()->type == 'super admin')
                                Joined {{ $user->created_at->format('M d, Y') }}
                            @else
                                Last login
                            @endif
                        </span>
                        <span class="text-foreground">
                            @if(\Auth::user()->type == 'super admin')
                                {{ $user->created_at->diffForHumans() }}
                            @else
                                {{ !empty($user->last_login_at) ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : 'Never' }}
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </x-card>
        @empty
        <div class="col-span-full">
            <x-card class="p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 rounded-full bg-muted flex items-center justify-center mb-3">
                        <x-lucide-building-2 class="h-8 w-8 text-muted-foreground" />
                    </div>
                    <h3 class="text-sm font-medium text-foreground mb-1">No {{ \Auth::user()->type == 'super admin' ? 'companies' : 'users' }} found</h3>
                    <p class="text-[11px] text-muted-foreground mb-4">Get started by creating your first {{ \Auth::user()->type == 'super admin' ? 'company' : 'user' }}</p>
                    @can('create user')
                    <x-dialog>
                        <x-dialog.trigger class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />
                            {{ \Auth::user()->type == 'super admin' ? 'Add Company' : 'Add User' }}
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-xl">
                            <x-dialog.header>
                                <x-dialog.title>{{ \Auth::user()->type == 'super admin' ? 'Create Company' : 'Create User' }}</x-dialog.title>
                                <x-dialog.description>Fill in the details below</x-dialog.description>
                            </x-dialog.header>
                            <div class="py-3">
                                @include('user.create')
                            </div>
                        </x-dialog.content>
                    </x-dialog>
                    @endcan
                </div>
            </x-card>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($users->hasPages())
    <div class="flex justify-center">
        {{ $users->links() }}
    </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchUser');
    const statusFilter = document.getElementById('statusFilter');
    const userCards = document.querySelectorAll('.user-card');

    function filterCards() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const statusTerm = statusFilter ? statusFilter.value.toLowerCase() : '';

        userCards.forEach(card => {
            const name = card.dataset.name || '';
            const email = card.dataset.email || '';
            const status = card.dataset.status || '';
            
            const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm);
            const matchesStatus = !statusTerm || status === statusTerm;
            
            if (matchesSearch && matchesStatus) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    searchInput.addEventListener('input', filterCards);
    if (statusFilter) {
        statusFilter.addEventListener('change', filterCards);
    }
});

// Suspend Company
function suspendCompany(id, name) {
    Swal.fire({
        title: 'Suspend Company',
        html: `
            <p class="mb-3 text-sm">Are you sure you want to suspend <strong>${name}</strong>?</p>
            <p class="mb-3 text-xs text-gray-500">The company will lose access to the system until reactivated.</p>
            <input id="suspend-reason" class="swal2-input text-sm" placeholder="Reason for suspension (optional)">
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        confirmButtonText: 'Suspend',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            return document.getElementById('suspend-reason').value || 'Manual suspension by admin';
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/company/${id}/suspend`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="reason" value="${result.value}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Deactivate Company
function deactivateCompany(id, name) {
    Swal.fire({
        title: 'Deactivate Company',
        html: `
            <p class="mb-3 text-sm text-red-600">This will permanently deactivate <strong>${name}</strong>.</p>
            <p class="mb-3 text-xs text-gray-500">Login will be disabled and the company will need to be manually reactivated.</p>
            <input id="deactivate-reason" class="swal2-input text-sm" placeholder="Reason for deactivation (optional)">
        `,
        icon: 'error',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Deactivate',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            return document.getElementById('deactivate-reason').value || 'Manual deactivation by admin';
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/company/${id}/deactivate`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="reason" value="${result.value}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Extend Trial
function extendTrial(id, name) {
    Swal.fire({
        title: 'Extend Trial Period',
        html: `
            <p class="mb-3 text-sm">Extend trial for <strong>${name}</strong></p>
            <div class="text-left">
                <label class="block text-sm font-medium mb-1">Additional Days</label>
                <input id="trial-days" type="number" class="swal2-input text-sm" value="7" min="1" max="90" placeholder="Number of days">
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        confirmButtonText: 'Extend Trial',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            const days = document.getElementById('trial-days').value;
            if (!days || days < 1 || days > 90) {
                Swal.showValidationMessage('Please enter between 1 and 90 days');
                return false;
            }
            return days;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/company/${id}/extend-trial`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="days" value="${result.value}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Start Trial
function startTrial(id, name) {
    Swal.fire({
        title: 'Start Trial Period',
        html: `
            <p class="mb-3 text-sm">Start trial for <strong>${name}</strong></p>
            <div class="text-left">
                <label class="block text-sm font-medium mb-1">Trial Days</label>
                <input id="trial-days" type="number" class="swal2-input text-sm" value="7" min="1" max="90" placeholder="Number of days">
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        confirmButtonText: 'Start Trial',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            const days = document.getElementById('trial-days').value;
            if (!days || days < 1 || days > 90) {
                Swal.showValidationMessage('Please enter between 1 and 90 days');
                return false;
            }
            return days;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/company/${id}/start-trial`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                <input type="hidden" name="days" value="${result.value}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Create Custom Invoice
function createCustomInvoice(id, name) {
    Swal.fire({
        title: 'Create Custom Invoice',
        html: `
            <p class="mb-3 text-sm">Create invoice for <strong>${name}</strong></p>
            <div class="text-left space-y-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <input id="invoice-description" class="swal2-input text-sm" placeholder="e.g., Additional services">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Item Description</label>
                    <input id="invoice-item" class="swal2-input text-sm" placeholder="e.g., Consultation fee">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-sm font-medium mb-1">Quantity</label>
                        <input id="invoice-qty" type="number" class="swal2-input text-sm" value="1" min="1">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Unit Price (KSH)</label>
                        <input id="invoice-price" type="number" class="swal2-input text-sm" placeholder="0.00" min="0" step="0.01">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Due in (days)</label>
                    <input id="invoice-due" type="number" class="swal2-input text-sm" value="7" min="1" max="90">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        confirmButtonText: 'Create Invoice',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            const item = document.getElementById('invoice-item').value;
            const qty = document.getElementById('invoice-qty').value;
            const price = document.getElementById('invoice-price').value;
            
            if (!item || !price) {
                Swal.showValidationMessage('Item description and price are required');
                return false;
            }
            
            return {
                description: document.getElementById('invoice-description').value,
                items: [{ description: item, quantity: parseInt(qty), unit_price: parseFloat(price) }],
                due_days: document.getElementById('invoice-due').value
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/company/${id}/custom-invoice`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(result.value)
            })
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Invoice Created',
                        text: `Invoice ${response.invoice.invoice_number} has been created.`,
                        confirmButtonColor: '#10b981'
                    }).then(() => window.location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to create invoice', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Something went wrong', 'error'));
        }
    });
}
</script>
@endpush
@endsection