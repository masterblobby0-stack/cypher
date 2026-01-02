@extends('layouts.app')

@push('scripts')
<script>
    function nasStats() {
        return {
            total: 0,
            online: 0,
            offline: 0,
            loading: true,
            fetchCounts() {
                fetch("{{ route('nas.counts') }}")
                    .then(res => res.json())
                    .then(data => {
                        this.total = data.total;
                        this.online = data.online;
                        this.offline = data.offline;
                        this.loading = false;
                    })
                    .catch(() => {
                        console.error("Failed to fetch NAS counts");
                        this.loading = false;
                    });
            },
            init() {
                this.fetchCounts();
                setInterval(() => this.fetchCounts(), 10000);
            }
        };
    }

    function dashboardData() {
        return {
            loading: true,
            init() {
                setTimeout(() => {
                    this.loading = false;
                }, 800);
            }
        };
    }
</script>
@endpush

@section('content')
<div x-data="dashboardData()" x-init="init()" class="space-y-3">
    
    {{-- Subscription Warning --}}
    @if(Auth::user()->type == 'company' && Auth::user()->plan_expire_date)
        @php
            $expirationDate = \Carbon\Carbon::parse(Auth::user()->plan_expire_date);
            $now = \Carbon\Carbon::now();
            $totalSeconds = $now->diffInSeconds($expirationDate, false);
            $isExpiringSoon = $totalSeconds > 0 && $totalSeconds <= (5 * 24 * 60 * 60);
            $daysLeft = floor($totalSeconds / 86400);
            $hoursLeft = floor(($totalSeconds % 86400) / 3600);
        @endphp

        @if($isExpiringSoon)
            <x-card class="p-3 border-amber-200 bg-amber-50/50 dark:bg-amber-900/10">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-amber-100 dark:bg-amber-900/30">
                            <x-lucide-alert-triangle class="h-5 w-5 text-amber-600" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400">Subscription Expiring Soon</h3>
                            <p class="text-[11px] text-amber-700/80 dark:text-amber-300/80 mt-0.5">
                                Expires in <strong>{{ $daysLeft > 0 ? "$daysLeft day" . ($daysLeft > 1 ? 's' : '') : '' }} {{ $hoursLeft > 0 ? "$hoursLeft hour" . ($hoursLeft > 1 ? 's' : '') : '' }}</strong>
                                <span class="text-[10px] ml-1">({{ $expirationDate->format('M d, Y') }})</span>
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('plans.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-medium rounded-md bg-amber-600 text-white hover:bg-amber-700 transition-colors">
                        <x-lucide-credit-card class="h-3.5 w-3.5" />
                        Renew Now
                    </a>
                </div>
            </x-card>
        @endif
    @endif

    {{-- System Notices --}}
    @if(Auth::user()->type == 'company' && $notices->where('end_date', '>=', now())->count() > 0)
        @foreach($notices->where('end_date', '>=', now()) as $notice)
            <x-card class="p-3 border-blue-200 bg-blue-50/50 dark:bg-blue-900/10">
                <div class="flex items-center gap-3">
                    <div class="p-1.5 rounded-md bg-blue-100 dark:bg-blue-900/30">
                        <x-lucide-info class="h-4 w-4 text-blue-600" />
                    </div>
                    <p class="text-[11px] text-blue-800 dark:text-blue-300">
                        <span class="font-semibold">{{ $notice->title }}:</span> {{ $notice->message }}
                    </p>
                </div>
            </x-card>
        @endforeach
    @endif

    {{-- Header Section --}}
    <x-card class="p-3">
        {{-- Skeleton --}}
        <div x-show="loading" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 animate-pulse">
            <div>
                <div class="flex items-center gap-2">
                    <div class="h-5 w-40 bg-muted rounded"></div>
                    <div class="h-4 w-20 bg-muted rounded hidden sm:block"></div>
                </div>
                <div class="h-4 w-56 bg-muted rounded mt-1.5"></div>
            </div>
            <div class="h-7 w-20 bg-muted rounded"></div>
        </div>
        
        {{-- Actual Content --}}
        <div x-show="!loading" x-cloak class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-foreground">
                        Welcome back, {{ \Auth::user()->name }}
                    </h3>
                    <span class="text-[10px] text-muted-foreground hidden sm:inline" id="current-date"></span>
                </div>
                <p class="text-[11px] text-muted-foreground mt-0.5">Here's what's happening with your network today</p>
            </div>
            <p class="text-xl font-bold text-foreground" id="current-time"></p>
        </div>
    </x-card>

    {{-- Notice Board Widget --}}
    <div>
        @include('components.notice-board-widget')
    </div>



    {{-- Quick Stats Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        {{-- Today's Income --}}
        <x-card class="p-3">
            {{-- Skeleton --}}
            <div x-show="loading" class="animate-pulse">
                <div class="flex items-center justify-between mb-2">
                    <div class="h-3 w-20 bg-muted rounded"></div>
                    <div class="h-7 w-7 bg-muted rounded-md"></div>
                </div>
                <div class="h-6 w-28 bg-muted rounded mb-1.5"></div>
                <div class="flex items-center gap-1.5">
                    <div class="h-4 w-10 bg-muted rounded-full"></div>
                    <div class="h-3 w-14 bg-muted rounded"></div>
                </div>
            </div>
            
            {{-- Actual Content --}}
            <div x-show="!loading" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[9px] font-medium text-muted-foreground uppercase tracking-wider">Today's Income</span>
                    <div class="p-1.5 rounded-md bg-orange-500/10">
                        <x-lucide-wallet class="h-4 w-4 text-orange-500" />
                    </div>
                </div>
                <p class="text-xl font-bold text-foreground">
                    {{ isset($admin_payment_setting['currency_symbol']) ? $admin_payment_setting['currency_symbol'] : 'Ksh' }} {{ number_format($data['todayIncome']) }}
                </p>
                <div class="flex items-center gap-1.5 mt-1.5">
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">+7%</span>
                    <span class="text-[9px] text-muted-foreground">vs yesterday</span>
                </div>
            </div>
        </x-card>

        {{-- Today's Entries --}}
        <x-card class="p-3">
            {{-- Skeleton --}}
            <div x-show="loading" class="animate-pulse">
                <div class="flex items-center justify-between mb-2">
                    <div class="h-3 w-20 bg-muted rounded"></div>
                    <div class="h-7 w-7 bg-muted rounded-md"></div>
                </div>
                <div class="h-6 w-16 bg-muted rounded mb-1.5"></div>
                <div class="flex items-center gap-1.5">
                    <div class="h-4 w-10 bg-muted rounded-full"></div>
                    <div class="h-3 w-14 bg-muted rounded"></div>
                </div>
            </div>
            
            {{-- Actual Content --}}
            <div x-show="!loading" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[9px] font-medium text-muted-foreground uppercase tracking-wider">Today's Entries</span>
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-user-plus class="h-4 w-4 text-purple-500" />
                    </div>
                </div>
                <p class="text-xl font-bold text-foreground">{{ $data['todayEntries'] }}</p>
                <div class="flex items-center gap-1.5 mt-1.5">
                    @if ($data['percentageChangeEntries'] >= 0)
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">+{{ $data['percentageChangeEntries'] }}%</span>
                    @else
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">{{ $data['percentageChangeEntries'] }}%</span>
                    @endif
                    <span class="text-[9px] text-muted-foreground">vs yesterday</span>
                </div>
            </div>
        </x-card>

        {{-- Monthly Revenue --}}
        <x-card class="p-3">
            {{-- Skeleton --}}
            <div x-show="loading" class="animate-pulse">
                <div class="flex items-center justify-between mb-2">
                    <div class="h-3 w-24 bg-muted rounded"></div>
                    <div class="h-7 w-7 bg-muted rounded-md"></div>
                </div>
                <div class="h-6 w-32 bg-muted rounded mb-1.5"></div>
                <div class="flex items-center gap-1.5">
                    <div class="h-4 w-10 bg-muted rounded-full"></div>
                    <div class="h-3 w-16 bg-muted rounded"></div>
                </div>
            </div>
            
            {{-- Actual Content --}}
            <div x-show="!loading" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[9px] font-medium text-muted-foreground uppercase tracking-wider">Monthly Revenue</span>
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-trending-up class="h-4 w-4 text-emerald-500" />
                    </div>
                </div>
                <p class="text-xl font-bold text-foreground">
                    {{ isset($admin_payment_setting['currency_symbol']) ? $admin_payment_setting['currency_symbol'] : 'Ksh' }} {{ number_format($data['thisMonthIncome']) }}
                </p>
                <div class="flex items-center gap-1.5 mt-1.5">
                    @if ($data['incomePercentageChange'] >= 0)
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">+{{ $data['incomePercentageChange'] }}%</span>
                    @else
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">{{ $data['incomePercentageChange'] }}%</span>
                    @endif
                    <span class="text-[9px] text-muted-foreground">vs last month</span>
                </div>
            </div>
        </x-card>

        {{-- Total Customers --}}
        <x-card class="p-3">
            {{-- Skeleton --}}
            <div x-show="loading" class="animate-pulse">
                <div class="flex items-center justify-between mb-2">
                    <div class="h-3 w-24 bg-muted rounded"></div>
                    <div class="h-7 w-7 bg-muted rounded-md"></div>
                </div>
                <div class="h-6 w-16 bg-muted rounded mb-1.5"></div>
                <div class="flex items-center gap-1.5">
                    <div class="h-3 w-14 bg-muted rounded"></div>
                    <div class="h-3 w-14 bg-muted rounded"></div>
                </div>
            </div>
            
            {{-- Actual Content --}}
            <div x-show="!loading" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[9px] font-medium text-muted-foreground uppercase tracking-wider">Total Customers</span>
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-users class="h-4 w-4 text-blue-500" />
                    </div>
                </div>
                <p class="text-xl font-bold text-foreground">{{ number_format($data['totalCustomers']) }}</p>
                <div class="flex items-center gap-1.5 mt-1.5">
                    <span class="text-[9px] text-muted-foreground">{{ $data['activeCustomers'] }} active</span>
                    <span class="text-muted-foreground/30">•</span>
                    <span class="text-[9px] text-muted-foreground">{{ $data['onlineCustomers'] }} online</span>
                </div>
            </div>
        </x-card>
    </div>


    {{-- Main Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Customer Statistics --}}
        <x-card class="overflow-hidden">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-pie-chart class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Customer Overview</h5>
                        <p class="text-[9px] text-muted-foreground">Active subscriptions & status</p>
                    </div>
                </div>
                <a href="{{ url('/customer') }}" class="text-[10px] text-primary hover:text-primary/80 font-medium">View All</a>
            </div>
            <div class="p-3">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse">
                    <div class="h-36 w-full bg-muted rounded-lg mb-2"></div>
                    <div class="grid grid-cols-3 gap-1.5">
                        <div class="h-14 bg-muted rounded-lg"></div>
                        <div class="h-14 bg-muted rounded-lg"></div>
                        <div class="h-14 bg-muted rounded-lg"></div>
                    </div>
                </div>
                
                {{-- Actual Content --}}
                <div x-show="!loading" x-cloak>
                    <div id="customerStatsChart"></div>
                    <div class="grid grid-cols-3 gap-1.5 mt-2">
                        <div class="text-center p-2 bg-muted/50 rounded-lg">
                            <p class="text-sm font-bold text-foreground">{{ $data['activeCustomers'] }}</p>
                            <p class="text-[9px] text-muted-foreground">Active</p>
                        </div>
                        <div class="text-center p-2 bg-muted/50 rounded-lg">
                            <p class="text-sm font-bold text-foreground">{{ $data['expiredCustomers'] }}</p>
                            <p class="text-[9px] text-muted-foreground">Expired</p>
                        </div>
                        <div class="text-center p-2 bg-muted/50 rounded-lg">
                            <p class="text-sm font-bold text-foreground">{{ $data['onlineCustomers'] }}</p>
                            <p class="text-[9px] text-muted-foreground">Online</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 mt-1.5">
                        <div class="flex items-center gap-2 p-2 bg-emerald-50 dark:bg-emerald-500/10 rounded-lg">
                            <div class="w-1.5 h-1.5 rounded-full bg-emerald-500"></div>
                            <div>
                                <p class="text-[11px] font-semibold text-foreground">{{ $data['onlinePPPoE'] }}</p>
                                <p class="text-[9px] text-muted-foreground">PPPoE Online</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 p-2 bg-orange-50 dark:bg-orange-500/10 rounded-lg">
                            <div class="w-1.5 h-1.5 rounded-full bg-orange-500"></div>
                            <div>
                                <p class="text-[11px] font-semibold text-foreground">{{ $data['onlineHotspot'] }}</p>
                                <p class="text-[9px] text-muted-foreground">Hotspot Online</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Weekly Sales --}}
        <x-card class="overflow-hidden">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-orange-500/10">
                        <x-lucide-bar-chart-3 class="h-4 w-4 text-orange-500" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Weekly Sales</h5>
                        <p class="text-[9px] text-muted-foreground">Revenue by day</p>
                    </div>
                </div>
                <span class="text-[9px] text-muted-foreground">This Week</span>
            </div>
            <div class="p-3">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse">
                    <div class="h-6 w-28 bg-muted rounded mb-2"></div>
                    <div class="h-32 w-full bg-muted rounded-lg mb-2"></div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <div class="h-12 bg-muted rounded-lg"></div>
                        <div class="h-12 bg-muted rounded-lg"></div>
                    </div>
                </div>
                
                {{-- Actual Content --}}
                <div x-show="!loading" x-cloak>
                    <p class="text-xl font-bold text-foreground mb-2">
                        {{ isset($admin_payment_setting['currency_symbol']) ? $admin_payment_setting['currency_symbol'] : 'Ksh' }} {{ number_format($weeklyTransactions) }}
                    </p>
                    <div id="weeklySalesChart"></div>
                    <div class="grid grid-cols-2 gap-1.5 mt-2">
                        <div class="p-2 bg-muted/50 rounded-lg">
                            <p class="text-[11px] font-bold text-foreground">
                                {{ isset($admin_payment_setting['currency_symbol']) ? $admin_payment_setting['currency_symbol'] : 'Ksh' }} {{ number_format($weeklyPPPoETransactions) }}
                            </p>
                            <p class="text-[9px] text-muted-foreground">PPPoE Sales</p>
                        </div>
                        <div class="p-2 bg-muted/50 rounded-lg">
                            <p class="text-[11px] font-bold text-foreground">
                                {{ isset($admin_payment_setting['currency_symbol']) ? $admin_payment_setting['currency_symbol'] : 'Ksh' }} {{ number_format($weeklyHotspotTransactions) }}
                            </p>
                            <p class="text-[9px] text-muted-foreground">Hotspot Sales</p>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Weekly Entries --}}
        <x-card class="overflow-hidden">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-user-plus class="h-4 w-4 text-blue-500" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Weekly Entries</h5>
                        <p class="text-[9px] text-muted-foreground">New registrations</p>
                    </div>
                </div>
                <span class="text-[9px] text-muted-foreground">This Week</span>
            </div>
            <div class="p-3">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse">
                    <div class="h-36 w-full bg-muted rounded-lg mb-2"></div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <div class="h-12 bg-muted rounded-lg"></div>
                        <div class="h-12 bg-muted rounded-lg"></div>
                    </div>
                </div>
                
                {{-- Actual Content --}}
                <div x-show="!loading" x-cloak>
                    <div id="weeklyEntriesChart"></div>
                    <div class="grid grid-cols-2 gap-1.5 mt-2">
                        <div class="flex items-center gap-2 p-2 bg-blue-50 dark:bg-blue-500/10 rounded-lg">
                            <div class="p-1.5 rounded-md bg-blue-100 dark:bg-blue-500/20">
                                <x-lucide-wifi class="h-3.5 w-3.5 text-blue-500" />
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-foreground">{{ $entriesData['hotspotEntries'] }}</p>
                                <p class="text-[9px] text-muted-foreground">Hotspot</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 p-2 bg-orange-50 dark:bg-orange-500/10 rounded-lg">
                            <div class="p-1.5 rounded-md bg-orange-100 dark:bg-orange-500/20">
                                <x-lucide-router class="h-3.5 w-3.5 text-orange-500" />
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-foreground">{{ $entriesData['pppoeEntries'] }}</p>
                                <p class="text-[9px] text-muted-foreground">PPPoE</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Second Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Yearly Reports - Takes 2 columns --}}
        <x-card class="lg:col-span-2 overflow-hidden">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-line-chart class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Yearly Overview</h5>
                        <p class="text-[9px] text-muted-foreground">Monthly revenue vs expenses</p>
                    </div>
                </div>
                <span class="text-[9px] text-muted-foreground">{{ date('Y') }}</span>
            </div>
            <div class="p-3">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse">
                    <div class="h-52 w-full bg-muted rounded-lg"></div>
                </div>
                
                {{-- Actual Content --}}
                <div x-show="!loading" x-cloak>
                    <div id="yearlyReportsChart"></div>
                </div>
            </div>
        </x-card>

        {{-- Network Status --}}
        <x-card class="overflow-hidden" x-data="nasStats()" x-init="init()">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-server class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Network Status</h5>
                        <p class="text-[9px] text-muted-foreground">Real-time connectivity</p>
                    </div>
                </div>
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            </div>
            <div class="p-3 space-y-2">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse space-y-2">
                    <div class="h-14 w-full bg-muted rounded-lg"></div>
                    <div class="h-14 w-full bg-muted rounded-lg"></div>
                    <div class="h-14 w-full bg-muted rounded-lg"></div>
                </div>
                
                {{-- Actual Content --}}
                <template x-if="!loading">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between p-2.5 bg-muted/50 rounded-lg">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 rounded-lg bg-primary/10">
                                    <x-lucide-server class="h-4 w-4 text-primary" />
                                </div>
                                <div>
                                    <p class="text-[9px] text-muted-foreground">Total Sites</p>
                                    <p class="text-sm font-bold text-foreground">{{ $data['totalSites'] }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between p-2.5 bg-emerald-50 dark:bg-emerald-500/10 rounded-lg">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 rounded-lg bg-emerald-100 dark:bg-emerald-500/20">
                                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                                </div>
                                <div>
                                    <p class="text-[9px] text-muted-foreground">Online</p>
                                    <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400" x-text="online"></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center text-[8px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">Active</span>
                        </div>
                        <div class="flex items-center justify-between p-2.5 bg-red-50 dark:bg-red-500/10 rounded-lg">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 rounded-lg bg-red-100 dark:bg-red-500/20">
                                    <x-lucide-x-circle class="h-4 w-4 text-red-500" />
                                </div>
                                <div>
                                    <p class="text-[9px] text-muted-foreground">Offline</p>
                                    <p class="text-sm font-bold text-red-600 dark:text-red-400" x-text="offline"></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center text-[8px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">Down</span>
                        </div>
                    </div>
                </template>
            </div>
        </x-card>
    </div>

    {{-- Third Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        {{-- Recent Transactions --}}
        <x-card class="overflow-hidden">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-credit-card class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Recent Transactions</h5>
                        <p class="text-[9px] text-muted-foreground">Latest payments</p>
                    </div>
                </div>
                <a href="{{ url('/transaction') }}" class="text-[10px] text-primary hover:text-primary/80 font-medium">View All</a>
            </div>
            <div class="p-3">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse space-y-2">
                    @for($i = 0; $i < 4; $i++)
                        <div class="flex items-center justify-between p-2.5 bg-muted/50 rounded-lg">
                            <div class="flex items-center gap-2.5">
                                <div class="h-8 w-8 bg-muted rounded-full"></div>
                                <div>
                                    <div class="h-3 w-16 bg-muted rounded mb-1"></div>
                                    <div class="h-2.5 w-20 bg-muted rounded"></div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="h-3 w-14 bg-muted rounded mb-1"></div>
                                <div class="h-2.5 w-16 bg-muted rounded"></div>
                            </div>
                        </div>
                    @endfor
                </div>
                
                {{-- Actual Content --}}
                <div x-show="!loading" x-cloak class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse($recentTrans as $trans)
                        <div class="flex items-center justify-between p-2.5 bg-muted/30 hover:bg-muted/50 rounded-lg transition-colors">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center {{ $trans->category == 'Hotspot' ? 'bg-orange-100 dark:bg-orange-500/20' : 'bg-blue-100 dark:bg-blue-500/20' }}">
                                    @if($trans->category == 'Hotspot')
                                        <x-lucide-wifi class="h-3.5 w-3.5 text-orange-500" />
                                    @else
                                        <x-lucide-router class="h-3.5 w-3.5 text-blue-500" />
                                    @endif
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-foreground">{{ $trans->category }}</p>
                                    <p class="text-[9px] text-muted-foreground">{{ $trans->phone }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                    +{{ isset($admin_payment_setting['currency_symbol']) ? $admin_payment_setting['currency_symbol'] : 'Ksh' }} {{ number_format($trans->amount) }}
                                </p>
                                <p class="text-[9px] text-muted-foreground">{{ $trans->date }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8">
                            <div class="w-12 h-12 mx-auto mb-2 rounded-full bg-muted flex items-center justify-center">
                                <x-lucide-inbox class="h-5 w-5 text-muted-foreground" />
                            </div>
                            <p class="text-[11px] text-muted-foreground">No recent transactions</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </x-card>

        {{-- Top Packages --}}
        <x-card class="overflow-hidden">
            <div class="flex items-center justify-between p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-package class="h-4 w-4 text-purple-500" />
                    </div>
                    <div>
                        <h5 class="text-[11px] font-semibold text-foreground">Top Packages Today</h5>
                        <p class="text-[9px] text-muted-foreground">Best performing plans</p>
                    </div>
                </div>
                <a href="{{ url('/package') }}" class="text-[10px] text-primary hover:text-primary/80 font-medium">View All</a>
            </div>
            <div class="p-3">
                {{-- Skeleton --}}
                <div x-show="loading" class="animate-pulse">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-border">
                                <th class="text-left pb-2"><div class="h-3 w-14 bg-muted rounded"></div></th>
                                <th class="text-center pb-2"><div class="h-3 w-10 bg-muted rounded mx-auto"></div></th>
                                <th class="text-right pb-2"><div class="h-3 w-14 bg-muted rounded ml-auto"></div></th>
                            </tr>
                        </thead>
                        <tbody>
                            @for($i = 0; $i < 4; $i++)
                                <tr class="border-b border-border/50">
                                    <td class="py-2.5">
                                        <div class="h-3 w-20 bg-muted rounded mb-1"></div>
                                        <div class="h-2.5 w-14 bg-muted rounded"></div>
                                    </td>
                                    <td class="py-2.5 text-center"><div class="h-3 w-6 bg-muted rounded mx-auto"></div></td>
                                    <td class="py-2.5 text-right"><div class="h-3 w-16 bg-muted rounded ml-auto"></div></td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
                
                {{-- Actual Content --}}
                <div x-show="!loading" x-cloak class="overflow-x-auto">
                    <table class="w-full text-[11px] text-left">
                        <thead class="text-[9px] text-muted-foreground uppercase tracking-wider">
                            <tr class="border-b border-border">
                                <th class="pb-2 font-medium">Package</th>
                                <th class="pb-2 text-center font-medium">Sales</th>
                                <th class="pb-2 text-right font-medium">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topPackagesDetails as $package)
                                <tr class="border-b border-border/50 last:border-0">
                                    <td class="py-2.5">
                                        <p class="font-medium text-foreground">{{ $package['name_plan'] }}</p>
                                        <p class="text-[9px] text-muted-foreground">{{ $package['category'] }}</p>
                                    </td>
                                    <td class="py-2.5 text-center font-semibold text-foreground">{{ $package['total_sales'] }}</td>
                                    <td class="py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ \Auth::user()->priceFormat($package['total_revenue']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-muted-foreground">No package data today</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </x-card>
    </div>


    {{-- Top Data Users --}}
    <x-card class="overflow-hidden">
        <div class="flex items-center justify-between p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-indigo-500/10">
                    <x-lucide-activity class="h-4 w-4 text-indigo-500" />
                </div>
                <div>
                    <h5 class="text-[11px] font-semibold text-foreground">Top Data Users</h5>
                    <p class="text-[9px] text-muted-foreground">Highest bandwidth consumption</p>
                </div>
            </div>
            <span class="text-[9px] text-muted-foreground">This Month</span>
        </div>
        <div class="p-3">
            {{-- Skeleton --}}
            <div x-show="loading" class="animate-pulse overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border">
                            <th class="text-left pb-2"><div class="h-3 w-16 bg-muted rounded"></div></th>
                            <th class="text-center pb-2"><div class="h-3 w-14 bg-muted rounded mx-auto"></div></th>
                            <th class="text-right pb-2"><div class="h-3 w-16 bg-muted rounded ml-auto"></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @for($i = 0; $i < 5; $i++)
                            <tr class="border-b border-border/50">
                                <td class="py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-7 w-7 bg-muted rounded-full"></div>
                                        <div class="h-3 w-28 bg-muted rounded"></div>
                                    </div>
                                </td>
                                <td class="py-2.5 text-center"><div class="h-4 w-16 bg-muted rounded-full mx-auto"></div></td>
                                <td class="py-2.5 text-right"><div class="h-3 w-14 bg-muted rounded ml-auto"></div></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            
            {{-- Actual Content --}}
            <div x-show="!loading" x-cloak class="overflow-x-auto">
                <table class="w-full text-[11px] text-left">
                    <thead class="text-[9px] text-muted-foreground uppercase tracking-wider">
                        <tr class="border-b border-border">
                            <th class="pb-2 font-medium">Customer</th>
                            <th class="pb-2 text-center font-medium">Package</th>
                            <th class="pb-2 text-right font-medium">Data Used</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topUsers as $index => $user)
                            <tr class="border-b border-border/50 last:border-0">
                                <td class="py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-primary/10 flex items-center justify-center text-primary text-[10px] font-bold">
                                            {{ $index + 1 }}
                                        </div>
                                        <span class="font-medium text-foreground">{{ $user->username }}</span>
                                    </div>
                                </td>
                                <td class="py-2.5 text-center">
                                    <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded bg-muted text-muted-foreground font-medium">{{ $user->package }}</span>
                                </td>
                                <td class="py-2.5 text-right font-semibold text-foreground">
                                    {{ number_format($user->total_data_usage / (1024 * 1024 * 1024), 2) }} GB
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-muted-foreground">No usage data available</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
    // Date & Time
    function updateDateTime() {
        const now = new Date();
        const dateOptions = { weekday: 'short', month: 'short', day: 'numeric' };
        const timeOptions = { hour: 'numeric', minute: '2-digit', hour12: true };
        const dateEl = document.getElementById('current-date');
        const timeEl = document.getElementById('current-time');
        if (dateEl) dateEl.textContent = now.toLocaleDateString('en-US', dateOptions);
        if (timeEl) timeEl.textContent = now.toLocaleTimeString('en-US', timeOptions);
    }
    updateDateTime();
    setInterval(updateDateTime, 60000);

    const currencySymbol = @json($admin_payment_setting['currency_symbol'] ?? 'Ksh');

    // Customer Stats Chart
    const customerStatsChart = document.getElementById("customerStatsChart");
    if (customerStatsChart) {
        var options = {
            series: [{{ $data['activeCustomers'] }}, {{ $data['expiredCustomers'] }}, {{ $data['onlineCustomers'] }}],
            chart: { height: 140, type: "donut" },
            labels: ["Active", "Expired", "Online"],
            colors: ["#22c55e", "#ef4444", "#3b82f6"],
            stroke: { width: 2, colors: ["#ffffff"] },
            legend: { show: false },
            plotOptions: {
                pie: {
                    donut: {
                        size: '75%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                fontSize: '10px',
                                color: '#64748B',
                                formatter: () => {{ $data['totalCustomers'] }}
                            }
                        }
                    }
                }
            },
            dataLabels: { enabled: false },
            tooltip: { enabled: true }
        };
        new ApexCharts(customerStatsChart, options).render();
    }

    // Weekly Sales Chart
    const weeklySalesChart = document.getElementById("weeklySalesChart");
    if (weeklySalesChart) {
        var options = {
            series: [{ name: "Sales", data: @json($weeklySales) }],
            chart: { type: "bar", height: 130, toolbar: { show: false } },
            colors: ["#f97316"],
            plotOptions: { bar: { columnWidth: "55%", borderRadius: 4 } },
            grid: { show: false },
            dataLabels: { enabled: false },
            xaxis: {
                categories: ["M", "T", "W", "T", "F", "S", "S"],
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: "#9ca3af", fontSize: "10px" } }
            },
            yaxis: { show: false },
            tooltip: { y: { formatter: (val) => currencySymbol + ' ' + val.toLocaleString() } }
        };
        new ApexCharts(weeklySalesChart, options).render();
    }

    // Weekly Entries Chart
    const weeklyEntriesChart = document.getElementById("weeklyEntriesChart");
    if (weeklyEntriesChart) {
        var options = {
            series: [
                { name: "Hotspot", data: @json($weeklyEntriesH) },
                { name: "PPPoE", data: @json($weeklyEntriesP) }
            ],
            chart: { type: 'bar', height: 140, stacked: true, toolbar: { show: false } },
            colors: ['#3b82f6', '#f97316'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
            dataLabels: { enabled: false },
            grid: { show: false },
            legend: { show: true, position: 'top', horizontalAlign: 'left', fontSize: '10px', markers: { width: 8, height: 8 } },
            xaxis: {
                categories: ["M", "T", "W", "T", "F", "S", "S"],
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: "#9ca3af", fontSize: "10px" } }
            },
            yaxis: { show: false }
        };
        new ApexCharts(weeklyEntriesChart, options).render();
    }

    // Yearly Reports Chart
    const yearlyReportsChart = document.getElementById("yearlyReportsChart");
    if (yearlyReportsChart) {
        var options = {
            series: [
                { name: "Revenue", data: @json($yearlySales) },
                { name: "Expenses", data: @json($yearlyExpenses) }
            ],
            chart: { type: 'bar', height: 210, stacked: true, toolbar: { show: false } },
            colors: ['#f97316', '#fed7aa'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
            dataLabels: { enabled: false },
            grid: { strokeDashArray: 4, borderColor: "#e5e7eb" },
            legend: { show: true, position: 'top', horizontalAlign: 'left', fontSize: '10px', markers: { width: 8, height: 8 } },
            xaxis: {
                categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: "#9ca3af", fontSize: "10px" } }
            },
            yaxis: {
                labels: {
                    formatter: (val) => currencySymbol + ' ' + (val / 1000).toFixed(0) + 'k',
                    style: { colors: "#9ca3af", fontSize: "10px" }
                }
            }
        };
        new ApexCharts(yearlyReportsChart, options).render();
    }
</script>
@endpush