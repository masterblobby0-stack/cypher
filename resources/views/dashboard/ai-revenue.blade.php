{{-- resources/views/dashboard/ai-revenue.blade.php --}}
@extends('layouts.app')

@section('content')
<div x-data="analyticsDashboard()" x-init="init()" class="space-y-3">
    
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Advanced Analytics</li>
        </ol>
    </nav>
{{-- Header --}}
<x-card class="p-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="p-2.5 rounded-xl bg-primary/10">
                <x-lucide-bar-chart-3 class="h-6 w-6 text-primary" />
            </div>
            <div>
                <h1 class="text-base font-bold text-foreground">Advanced Analytics Dashboard</h1>
                <p class="text-[11px] text-muted-foreground">Track revenue, predict trends, and monitor customer health</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select x-model="dateRange" @@change="loadAllData()" class="h-8 px-3 text-[11px] rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring">
                <option value="7">Last 7 days</option>
                <option value="30">Last 30 days</option>
                <option value="90">Last 90 days</option>
                <option value="365">Last year</option>
            </select>
            <button type="button" @@click="loadAllData()" class="h-8 px-3 text-[11px] font-medium rounded-md border border-input bg-background hover:bg-accent inline-flex items-center">
                <x-lucide-refresh-cw class="h-3 w-3 mr-1" x-bind:class="loading && 'animate-spin'" />
                Refresh
            </button>
            <button type="button" @@click="exportData()" class="h-8 px-3 text-[11px] font-medium rounded-md border border-emerald-200 bg-background text-emerald-600 hover:bg-emerald-50 inline-flex items-center">
                <x-lucide-download class="h-3 w-3 mr-1" />
                Export
            </button>
        </div>
    </div>
</x-card>


    {{-- Quick Stats Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        {{-- Today's Revenue --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-20"></div>
                            <div class="h-6 bg-muted rounded w-28"></div>
                            <div class="h-4 bg-muted rounded w-16"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Today's Revenue</p>
                        <h3 class="text-xl font-bold text-foreground mt-1" x-text="formatCurrency(data.overview?.today?.revenue || 0)"></h3>
                        <div class="flex items-center gap-1 mt-1.5">
                            <template x-if="(data.overview?.today?.growth || 0) >= 0">
                                <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-trending-up class="h-3 w-3 mr-0.5" />
                                    +<span x-text="data.overview?.today?.growth || 0"></span>%
                                </span>
                            </template>
                            <template x-if="(data.overview?.today?.growth || 0) < 0">
                                <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">
                                    <x-lucide-trending-down class="h-3 w-3 mr-0.5" />
                                    <span x-text="data.overview?.today?.growth || 0"></span>%
                                </span>
                            </template>
                            <span class="text-[10px] text-muted-foreground">vs yesterday</span>
                        </div>
                    </div>
                    <div class="p-2 rounded-lg bg-primary/10">
                        <x-lucide-wallet class="h-5 w-5 text-primary" />
                    </div>
                </div>
            </template>
        </x-card>

        {{-- Monthly Revenue --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-20"></div>
                            <div class="h-6 bg-muted rounded w-28"></div>
                            <div class="h-4 bg-muted rounded w-16"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">This Month</p>
                        <h3 class="text-xl font-bold text-foreground mt-1" x-text="formatCurrency(data.overview?.this_month?.revenue || 0)"></h3>
                        <div class="flex items-center gap-1 mt-1.5">
                            <template x-if="(data.overview?.this_month?.growth || 0) >= 0">
                                <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-trending-up class="h-3 w-3 mr-0.5" />
                                    +<span x-text="data.overview?.this_month?.growth || 0"></span>%
                                </span>
                            </template>
                            <template x-if="(data.overview?.this_month?.growth || 0) < 0">
                                <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">
                                    <x-lucide-trending-down class="h-3 w-3 mr-0.5" />
                                    <span x-text="data.overview?.this_month?.growth || 0"></span>%
                                </span>
                            </template>
                            <span class="text-[10px] text-muted-foreground">vs last month</span>
                        </div>
                    </div>
                    <div class="p-2 rounded-lg bg-emerald-500/10">
                        <x-lucide-calendar-check class="h-5 w-5 text-emerald-500" />
                    </div>
                </div>
            </template>
        </x-card>

        {{-- MRR --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-28"></div>
                            <div class="h-3 bg-muted rounded w-20"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Monthly Recurring (MRR)</p>
                        <h3 class="text-xl font-bold text-foreground mt-1" x-text="formatCurrency(data.overview?.mrr || 0)"></h3>
                        <p class="text-[10px] text-muted-foreground mt-1.5">
                            ARR: <span class="font-medium text-foreground" x-text="formatCurrency(data.overview?.arr || 0)"></span>
                        </p>
                    </div>
                    <div class="p-2 rounded-lg bg-purple-500/10">
                        <x-lucide-repeat class="h-5 w-5 text-purple-500" />
                    </div>
                </div>
            </template>
        </x-card>

        {{-- Active Customers --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-16"></div>
                            <div class="h-3 bg-muted rounded w-20"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Active Customers</p>
                        <h3 class="text-xl font-bold text-foreground mt-1" x-text="(data.overview?.customers?.active || 0).toLocaleString()"></h3>
                        <p class="text-[10px] text-muted-foreground mt-1.5">
                            New: <span class="font-medium text-emerald-600">+<span x-text="data.overview?.customers?.new_this_month || 0"></span></span>
                        </p>
                    </div>
                    <div class="p-2 rounded-lg bg-blue-500/10">
                        <x-lucide-users class="h-5 w-5 text-blue-500" />
                    </div>
                </div>
            </template>
        </x-card>
    </div>

    {{-- Secondary Stats Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        {{-- Expiring Soon --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-12"></div>
                            <div class="h-3 bg-muted rounded w-20"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Expiring in 3 Days</p>
                        <h3 class="text-xl font-bold text-amber-600 mt-1" x-text="extended.expiring_soon || 0"></h3>
                        <p class="text-[10px] text-muted-foreground mt-1.5">
                            Expected: <span class="font-medium text-amber-600" x-text="formatCurrency(extended.expected_renewal_revenue || 0)"></span>
                        </p>
                    </div>
                    <div class="p-2 rounded-lg bg-amber-500/10">
                        <x-lucide-timer class="h-5 w-5 text-amber-500" />
                    </div>
                </div>
            </template>
        </x-card>

        {{-- Expired Accounts --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-12"></div>
                            <div class="h-3 bg-muted rounded w-20"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Expired Accounts</p>
                        <h3 class="text-xl font-bold text-red-600 mt-1" x-text="extended.expired_count || 0"></h3>
                        <p class="text-[10px] text-muted-foreground mt-1.5">
                            Lost: <span class="font-medium text-red-600" x-text="formatCurrency(extended.lost_revenue || 0)"></span>/mo
                        </p>
                    </div>
                    <div class="p-2 rounded-lg bg-red-500/10">
                        <x-lucide-user-x class="h-5 w-5 text-red-500" />
                    </div>
                </div>
            </template>
        </x-card>

        {{-- Avg Payment Time --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-12"></div>
                            <div class="h-3 bg-muted rounded w-28"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Avg Payment Time</p>
                        <h3 class="text-xl font-bold text-foreground mt-1"><span x-text="extended.avg_payment_time || 0"></span>h</h3>
                        <p class="text-[10px] text-muted-foreground mt-1.5">After expiry notification</p>
                    </div>
                    <div class="p-2 rounded-lg bg-blue-500/10">
                        <x-lucide-clock class="h-5 w-5 text-blue-500" />
                    </div>
                </div>
            </template>
        </x-card>

        {{-- Online Users --}}
        <x-card class="p-4">
            <template x-if="loading">
                <div class="animate-pulse">
                    <div class="flex justify-between">
                        <div class="space-y-2 flex-1">
                            <div class="h-3 bg-muted rounded w-20"></div>
                            <div class="h-6 bg-muted rounded w-12"></div>
                            <div class="h-3 bg-muted rounded w-20"></div>
                        </div>
                        <div class="h-10 w-10 bg-muted rounded-lg"></div>
                    </div>
                </div>
            </template>
            <template x-if="!loading">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[10px] text-muted-foreground font-medium uppercase tracking-wide">Online Now</p>
                        <h3 class="text-xl font-bold text-emerald-600 mt-1" x-text="extended.online_users || 0"></h3>
                        <p class="text-[10px] text-muted-foreground mt-1.5">
                            Peak today: <span class="font-medium text-emerald-600" x-text="extended.peak_users_today || 0"></span>
                        </p>
                    </div>
                    <div class="p-2 rounded-lg bg-emerald-500/10">
                        <x-lucide-wifi class="h-5 w-5 text-emerald-500" />
                    </div>
                </div>
            </template>
        </x-card>
    </div>

    {{-- Main Charts Row --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
        {{-- Revenue Forecast Chart --}}
        <div class="xl:col-span-2">
            <x-card>
                <div class="p-4 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-primary/10">
                                <x-lucide-line-chart class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-foreground">Revenue Forecast</h3>
                                <p class="text-[10px] text-muted-foreground">Predicted revenue for the next 30 days</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center text-[10px] px-2 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse mr-1"></span>
                                Live
                            </span>
                            <span class="text-[10px] text-muted-foreground" x-text="(forecast.metrics?.accuracy || '--') + '% accuracy'"></span>
                        </div>
                    </div>
                </div>
                <div class="p-4">
                    <template x-if="loading">
                        <div class="animate-pulse">
                            <div class="h-[300px] bg-muted rounded-lg"></div>
                        </div>
                    </template>
                    <div x-show="!loading" id="forecastChart" class="h-[300px]"></div>
                </div>
                <div class="px-4 pb-4">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <p class="text-[10px] text-muted-foreground">Predicted Revenue (30d)</p>
                            <p class="text-sm font-bold text-foreground mt-1" x-text="formatCurrency(forecast.summary?.total_forecasted_revenue || 0)"></p>
                        </div>
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <p class="text-[10px] text-muted-foreground">Projected Growth</p>
                            <p class="text-sm font-bold mt-1" :class="(forecast.summary?.growth_rate || 0) >= 0 ? 'text-emerald-600' : 'text-red-600'" x-text="((forecast.summary?.growth_rate || 0) >= 0 ? '+' : '') + (forecast.summary?.growth_rate || 0) + '%'"></p>
                        </div>
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <p class="text-[10px] text-muted-foreground">Trend</p>
                            <p class="text-sm font-bold text-foreground mt-1 flex items-center gap-1">
                                <template x-if="forecast.metrics?.trend === 'increasing'">
                                    <span class="text-emerald-600 flex items-center"><x-lucide-trending-up class="h-4 w-4 mr-1" /> Growing</span>
                                </template>
                                <template x-if="forecast.metrics?.trend === 'decreasing'">
                                    <span class="text-red-600 flex items-center"><x-lucide-trending-down class="h-4 w-4 mr-1" /> Declining</span>
                                </template>
                                <template x-if="forecast.metrics?.trend !== 'increasing' && forecast.metrics?.trend !== 'decreasing'">
                                    <span class="text-muted-foreground flex items-center"><x-lucide-minus class="h-4 w-4 mr-1" /> Stable</span>
                                </template>
                            </p>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Revenue Breakdown --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-emerald-500/10">
                        <x-lucide-pie-chart class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-foreground">Revenue Breakdown</h3>
                        <p class="text-[10px] text-muted-foreground">Distribution by service type</p>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <template x-if="loading">
                    <div class="animate-pulse">
                        <div class="h-[200px] bg-muted rounded-full w-[200px] mx-auto"></div>
                    </div>
                </template>
                <div x-show="!loading" id="breakdownChart" class="h-[200px]"></div>
            </div>
            <div class="px-4 pb-4 space-y-2" id="breakdown-legend">
                <template x-if="loading">
                    <div class="animate-pulse space-y-2">
                        <template x-for="i in 4" :key="i">
                            <div class="flex justify-between">
                                <div class="h-3 bg-muted rounded w-24"></div>
                                <div class="h-3 bg-muted rounded w-16"></div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </x-card>
    </div>

    {{-- Peak Hours & Payment Methods --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
        {{-- Peak Hours --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-orange-500/10">
                        <x-lucide-flame class="h-4 w-4 text-orange-500" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-foreground">Peak Payment Hours</h3>
                        <p class="text-[10px] text-muted-foreground">When customers are most likely to pay</p>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <template x-if="loading">
                    <div class="animate-pulse">
                        <div class="h-[180px] bg-muted rounded-lg"></div>
                    </div>
                </template>
                <div x-show="!loading" id="peakHoursChart" class="h-[180px]"></div>
                <div class="mt-4 grid grid-cols-3 gap-2">
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">Peak Hour</p>
                        <p class="text-sm font-bold text-orange-500" x-text="(extended.peak_hours?.peak_hour || '--') + ':00'"></p>
                    </div>
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">Best Day</p>
                        <p class="text-sm font-bold text-foreground" x-text="extended.peak_hours?.best_day || '--'"></p>
                    </div>
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">Avg/Hour</p>
                        <p class="text-sm font-bold text-foreground" x-text="extended.peak_hours?.avg_per_hour || '--'"></p>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Payment Methods --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-emerald-500/10">
                        <x-lucide-credit-card class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-foreground">Payment Methods</h3>
                        <p class="text-[10px] text-muted-foreground">How customers prefer to pay</p>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <template x-if="loading">
                    <div class="animate-pulse">
                        <div class="h-[180px] bg-muted rounded-full w-[180px] mx-auto"></div>
                    </div>
                </template>
                <div x-show="!loading" id="paymentMethodsChart" class="h-[180px]"></div>
                <div class="mt-4 space-y-2" id="payment-methods-list">
                    <template x-if="loading">
                        <div class="animate-pulse space-y-2">
                            <template x-for="i in 3" :key="i">
                                <div class="flex justify-between">
                                    <div class="h-3 bg-muted rounded w-24"></div>
                                    <div class="h-3 bg-muted rounded w-12"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Customer Growth & KPIs --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
        {{-- Customer Growth Chart --}}
        <div class="xl:col-span-2">
            <x-card>
                <div class="p-4 border-b border-border">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-blue-500/10">
                            <x-lucide-user-plus class="h-4 w-4 text-blue-500" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-foreground">Customer Growth</h3>
                            <p class="text-[10px] text-muted-foreground">New vs churned customers over time</p>
                        </div>
                    </div>
                </div>
                <div class="p-4">
                    <template x-if="loading">
                        <div class="animate-pulse">
                            <div class="h-[220px] bg-muted rounded-lg"></div>
                        </div>
                    </template>
                    <div x-show="!loading" id="customerGrowthChart" class="h-[220px]"></div>
                </div>
                <div class="px-4 pb-4 grid grid-cols-4 gap-2">
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">Net Growth</p>
                        <p class="text-sm font-bold" :class="(extended.customer_growth?.net || 0) >= 0 ? 'text-emerald-600' : 'text-red-600'" x-text="((extended.customer_growth?.net || 0) >= 0 ? '+' : '') + (extended.customer_growth?.net || 0)"></p>
                    </div>
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">New</p>
                        <p class="text-sm font-bold text-emerald-600" x-text="'+' + (extended.customer_growth?.total_new || 0)"></p>
                    </div>
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">Churned</p>
                        <p class="text-sm font-bold text-red-600" x-text="'-' + (extended.customer_growth?.total_churned || 0)"></p>
                    </div>
                    <div class="p-2 bg-muted/50 rounded-lg text-center">
                        <p class="text-[10px] text-muted-foreground">Retention</p>
                        <p class="text-sm font-bold text-foreground" x-text="(extended.customer_growth?.retention_rate || '--') + '%'"></p>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- KPIs Card --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-blue-500/10">
                        <x-lucide-activity class="h-4 w-4 text-blue-500" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-foreground">Key Performance Indicators</h3>
                        <p class="text-[10px] text-muted-foreground">Core metrics for business health</p>
                    </div>
                </div>
            </div>
            <div class="p-4 space-y-3">
                <template x-if="loading">
                    <div class="animate-pulse space-y-3">
                        <template x-for="i in 5" :key="i">
                            <div class="p-3 bg-muted/50 rounded-lg">
                                <div class="h-3 bg-muted rounded w-16 mb-2"></div>
                                <div class="h-5 bg-muted rounded w-24"></div>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!loading">
                    <div class="space-y-3">
                        {{-- ARPU --}}
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] text-muted-foreground">ARPU</span>
                                <span class="text-[11px] font-bold text-foreground" x-text="formatCurrency(data.overview?.arpu || 0)"></span>
                            </div>
                            <p class="text-[10px] text-muted-foreground">Avg revenue per active customer</p>
                        </div>

                        {{-- Churn Rate --}}
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] text-muted-foreground">Churn Rate</span>
                                <span class="text-[11px] font-bold" :class="(data.kpis?.churn_rate || 0) > 5 ? 'text-red-600' : 'text-emerald-600'" x-text="(data.kpis?.churn_rate || 0) + '%'"></span>
                            </div>
                            <div class="w-full bg-muted rounded-full h-1.5 mt-1">
                                <div class="bg-red-500 h-1.5 rounded-full transition-all" :style="'width: ' + Math.min((data.kpis?.churn_rate || 0) * 5, 100) + '%'"></div>
                            </div>
                        </div>

                        {{-- Collection Rate --}}
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] text-muted-foreground">Collection Rate</span>
                                <span class="text-[11px] font-bold text-emerald-600" x-text="(data.kpis?.collection_rate || 0) + '%'"></span>
                            </div>
                            <div class="w-full bg-muted rounded-full h-1.5 mt-1">
                                <div class="bg-emerald-500 h-1.5 rounded-full transition-all" :style="'width: ' + (data.kpis?.collection_rate || 0) + '%'"></div>
                            </div>
                        </div>

                        {{-- CLV --}}
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] text-muted-foreground">Avg. Customer LTV</span>
                                <span class="text-[11px] font-bold text-foreground" x-text="formatCurrency(data.kpis?.customer_lifetime_value || 0)"></span>
                            </div>
                            <p class="text-[10px] text-muted-foreground">Total revenue over lifetime</p>
                        </div>

                        {{-- Avg Transaction --}}
                        <div class="p-3 bg-muted/50 rounded-lg">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] text-muted-foreground">Avg Transaction</span>
                                <span class="text-[11px] font-bold text-foreground" x-text="formatCurrency(data.kpis?.avg_transaction_value || 0)"></span>
                            </div>
                            <p class="text-[10px] text-muted-foreground">Average payment amount</p>
                        </div>
                    </div>
                </template>
            </div>
        </x-card>
    </div>

    {{-- Churn Risk Analysis --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
        <div class="xl:col-span-2">
            <x-card>
                <div class="p-4 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-red-500/10">
                                <x-lucide-user-minus class="h-4 w-4 text-red-500" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-foreground">Churn Risk Analysis</h3>
                                <p class="text-[10px] text-muted-foreground">Customers likely to cancel based on patterns</p>
                            </div>
                        </div>
                        <button @click="showAllChurnRisks()" class="text-[11px] text-primary hover:underline">View All ?</button>
                    </div>
                </div>
                <div class="p-4">
                    {{-- Risk Summary Cards --}}
                    <div class="grid grid-cols-3 gap-3 mb-4">
                        <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-lg">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                <span class="text-[10px] font-medium text-red-600 dark:text-red-400">High Risk</span>
                            </div>
                            <p class="text-xl font-bold text-red-600 dark:text-red-400" x-text="churn.summary?.high_risk_count || 0"></p>
                            <p class="text-[10px] text-red-500">Immediate action</p>
                        </div>
                        <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-lg">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                <span class="text-[10px] font-medium text-amber-600 dark:text-amber-400">Medium Risk</span>
                            </div>
                            <p class="text-xl font-bold text-amber-600 dark:text-amber-400" x-text="churn.summary?.medium_risk_count || 0"></p>
                            <p class="text-[10px] text-amber-500">Monitor closely</p>
                        </div>
                        <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400">Low Risk</span>
                            </div>
                            <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400" x-text="churn.summary?.low_risk_count || 0"></p>
                            <p class="text-[10px] text-emerald-500">Healthy</p>
                        </div>
                    </div>

                    {{-- High Risk Table --}}
                    <div class="overflow-x-auto">
                        <table class="w-full text-[11px]">
                            <thead class="bg-muted/50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Customer</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Risk Score</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Factors</th>
                                    <th class="px-3 py-2 text-center font-medium text-muted-foreground">Action</th>
                                </tr>
                            </thead>
                            <tbody id="churn-table-body" class="divide-y divide-border">
                                <template x-if="loading">
                                    <tr>
                                        <td colspan="5" class="px-3 py-8 text-center">
                                            <x-lucide-loader-2 class="h-5 w-5 text-muted-foreground animate-spin mx-auto mb-2" />
                                            <p class="text-muted-foreground">Analyzing customer data...</p>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="!loading && (!churn.high_risk || churn.high_risk.length === 0)">
                                    <tr>
                                        <td colspan="5" class="px-3 py-8 text-center">
                                            <x-lucide-check-circle class="h-5 w-5 text-emerald-500 mx-auto mb-2" />
                                            <p class="text-muted-foreground">No high-risk customers detected</p>
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="customer in (churn.high_risk || []).slice(0, 5)" :key="customer.id">
                                    <tr class="hover:bg-muted/30">
                                        <td class="px-3 py-2">
                                            <p class="font-medium text-foreground" x-text="customer.name || 'Unknown'"></p>
                                            <p class="text-[10px] text-muted-foreground" x-text="customer.account || '-'"></p>
                                        </td>
                                        <td class="px-3 py-2 text-muted-foreground" x-text="customer.package || '-'"></td>
                                        <td class="px-3 py-2">
                                            <div class="flex items-center gap-2">
                                                <div class="w-12 bg-muted rounded-full h-1.5">
                                                    <div class="bg-red-500 h-1.5 rounded-full" :style="'width: ' + (customer.churn_probability || 0) + '%'"></div>
                                                </div>
                                                <span class="font-medium text-red-600" x-text="(customer.churn_probability || 0) + '%'"></span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="flex flex-wrap gap-1">
                                                <template x-for="factor in (customer.risk_factors || []).slice(0, 2)" :key="factor">
                                                    <span class="px-1.5 py-0.5 bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400 text-[9px] rounded" x-text="factor"></span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <a :href="'/customer/' + customer.id" class="inline-flex items-center justify-center h-6 px-2 text-[10px] rounded bg-primary/10 text-primary hover:bg-primary/20">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Top Packages --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-purple-500/10">
                        <x-lucide-trophy class="h-4 w-4 text-purple-500" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-foreground">Top Packages</h3>
                        <p class="text-[10px] text-muted-foreground">Best performing by revenue</p>
                    </div>
                </div>
            </div>
            <div class="p-4 space-y-2" id="top-packages-list">
                <template x-if="loading">
                    <div class="animate-pulse space-y-2">
                        <template x-for="i in 5" :key="i">
                            <div class="flex items-center gap-3 p-2 bg-muted/50 rounded-lg">
                                <div class="h-7 w-7 bg-muted rounded-full"></div>
                                <div class="flex-1 space-y-1">
                                    <div class="h-3 bg-muted rounded w-24"></div>
                                    <div class="h-2 bg-muted rounded w-full"></div>
                                </div>
                                <div class="h-4 bg-muted rounded w-16"></div>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!loading">
                    <template x-for="(pkg, index) in (data.top_packages || []).slice(0, 5)" :key="index">
                        <div class="flex items-center gap-3 p-2 bg-muted/30 rounded-lg">
                            <div class="w-7 h-7 rounded-full bg-primary/10 flex items-center justify-center">
                                <span class="text-[10px] font-bold text-primary" x-text="index + 1"></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] font-medium text-foreground truncate" x-text="pkg.name || 'Unknown'"></p>
                                <div class="flex items-center justify-between text-[10px] text-muted-foreground">
                                    <span x-text="(pkg.subscribers || 0) + ' subscribers'"></span>
                                </div>
                                <div class="w-full bg-muted rounded-full h-1 mt-1">
                                    <div class="bg-primary h-1 rounded-full" :style="'width: ' + ((pkg.revenue || 0) / Math.max(...(data.top_packages || []).map(p => p.revenue || 1)) * 100) + '%'"></div>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-600" x-text="formatCurrency(pkg.revenue || 0)"></span>
                        </div>
                    </template>
                </template>
            </div>
        </x-card>
    </div>

    {{-- Weekly Pattern --}}
    <x-card>
        <div class="p-4 border-b border-border">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-cyan-500/10">
                    <x-lucide-calendar-days class="h-4 w-4 text-cyan-500" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-foreground">Weekly Revenue Pattern</h3>
                    <p class="text-[10px] text-muted-foreground">Average revenue by day of week</p>
                </div>
            </div>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-7 gap-2" id="weekly-pattern">
                <template x-for="(day, key) in { mon: 'Mon', tue: 'Tue', wed: 'Wed', thu: 'Thu', fri: 'Fri', sat: 'Sat', sun: 'Sun' }" :key="key">
                    <div class="text-center">
                        <p class="text-[10px] text-muted-foreground mb-2" x-text="day"></p>
                        <div class="h-20 bg-muted/50 rounded-lg flex items-end justify-center p-1.5">
                            <template x-if="loading">
                                <div class="w-full bg-muted rounded animate-pulse" style="height: 50%"></div>
                            </template>
                            <template x-if="!loading">
                                <div class="w-full rounded transition-all duration-500" 
                                     :class="getWeeklyBarColor(extended.weekly_pattern?.[key]?.revenue || 0)"
                                     :style="'height: ' + getWeeklyBarHeight(extended.weekly_pattern?.[key]?.revenue || 0) + '%'"></div>
                            </template>
                        </div>
                        <p class="text-[10px] font-medium text-foreground mt-1.5" x-text="formatCurrency(extended.weekly_pattern?.[key]?.revenue || 0)"></p>
                    </div>
                </template>
            </div>
        </div>
    </x-card>

    {{-- Recent Transactions & Unresolved --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
        {{-- Recent Transactions --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-emerald-500/10">
                            <x-lucide-arrow-right-left class="h-4 w-4 text-emerald-500" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-foreground">Recent Transactions</h3>
                            <p class="text-[10px] text-muted-foreground">Latest successful payments</p>
                        </div>
                    </div>
                    <a href="{{ url('/transaction') }}" class="text-[11px] text-primary hover:underline">View All ?</a>
                </div>
            </div>
            <div class="p-4 space-y-2" id="recent-transactions-list">
                <template x-if="loading">
                    <div class="animate-pulse space-y-2">
                        <template x-for="i in 5" :key="i">
                            <div class="flex items-center justify-between p-2 bg-muted/50 rounded-lg">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 bg-muted rounded-full"></div>
                                    <div class="space-y-1">
                                        <div class="h-3 bg-muted rounded w-24"></div>
                                        <div class="h-2 bg-muted rounded w-32"></div>
                                    </div>
                                </div>
                                <div class="h-4 bg-muted rounded w-16"></div>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!loading">
                    <template x-for="(t, index) in (data.recent_transactions || []).slice(0, 5)" :key="index">
                        <div class="flex items-center justify-between p-2 bg-muted/30 rounded-lg">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-emerald-500/10 flex items-center justify-center">
                                    <x-lucide-check class="h-4 w-4 text-emerald-500" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-foreground" x-text="t.customer || 'Unknown'"></p>
                                    <p class="text-[10px] text-muted-foreground" x-text="(t.package || '-') + ' • ' + (t.date || '-')"></p>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-600" x-text="'+' + formatCurrency(t.amount || 0)"></span>
                        </div>
                    </template>
                </template>
            </div>
        </x-card>

        {{-- Unresolved Payments --}}
        <x-card>
            <div class="p-4 border-b border-border">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-amber-500/10">
                            <x-lucide-alert-triangle class="h-4 w-4 text-amber-500" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-foreground">Unresolved Payments</h3>
                            <p class="text-[10px] text-muted-foreground">M-Pesa payments needing attention</p>
                        </div>
                    </div>
                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 font-medium" x-text="(extended.unresolved_payments?.length || 0)"></span>
                </div>
            </div>
            <div class="p-4 space-y-2" id="unresolved-payments-list">
                <template x-if="loading">
                    <div class="animate-pulse space-y-2">
                        <template x-for="i in 5" :key="i">
                            <div class="flex items-center justify-between p-2 bg-muted/50 rounded-lg">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 bg-muted rounded-full"></div>
                                    <div class="space-y-1">
                                        <div class="h-3 bg-muted rounded w-24"></div>
                                        <div class="h-2 bg-muted rounded w-32"></div>
                                    </div>
                                </div>
                                <div class="h-4 bg-muted rounded w-16"></div>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!loading && (!extended.unresolved_payments || extended.unresolved_payments.length === 0)">
                    <div class="text-center py-8">
                        <x-lucide-check-circle-2 class="h-6 w-6 text-emerald-500 mx-auto mb-2" />
                        <p class="text-[11px] text-muted-foreground">No unresolved payments</p>
                    </div>
                </template>
                <template x-if="!loading && extended.unresolved_payments?.length > 0">
                    <template x-for="(p, index) in (extended.unresolved_payments || []).slice(0, 5)" :key="index">
                        <div class="flex items-center justify-between p-2 bg-amber-500/5 border border-amber-500/20 rounded-lg">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-amber-500/10 flex items-center justify-center">
                                    <x-lucide-help-circle class="h-4 w-4 text-amber-500" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-foreground" x-text="p.phone || 'Unknown'"></p>
                                    <p class="text-[10px] text-muted-foreground" x-text="(p.trans_id || '-') + ' • ' + (p.date || '-')"></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] font-bold text-amber-600" x-text="formatCurrency(p.amount || 0)"></span>
                                <a :href="'/transaction/mpesa/' + p.id + '/resolve'" class="block text-[10px] text-primary hover:underline mt-0.5">Resolve</a>
                            </div>
                        </div>
                    </template>
                </template>
            </div>
        </x-card>
    </div>

    {{-- Model Info Footer --}}
    <x-card class="p-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-primary/10">
                    <x-lucide-cpu class="h-6 w-6 text-primary" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-foreground">Analytics Engine</h3>
                    <p class="text-[10px] text-muted-foreground">Predictions improve as more data is collected</p>
                </div>
            </div>
            <div class="flex items-center gap-6">
                <div class="text-center">
                    <p class="text-lg font-bold text-foreground" x-text="(forecast.metrics?.accuracy || '--') + '%'"></p>
                    <p class="text-[10px] text-muted-foreground">Forecast Accuracy</p>
                </div>
                <div class="text-center">
                    <p class="text-lg font-bold text-foreground" x-text="forecast.metrics?.data_points || '--'"></p>
                    <p class="text-[10px] text-muted-foreground">Data Points</p>
                </div>
                <div class="text-center">
                    <p class="text-lg font-bold text-foreground">Today</p>
                    <p class="text-[10px] text-muted-foreground">Last Updated</p>
                </div>
            </div>
        </div>
    </x-card>
</div>

{{-- Churn Modal --}}
<div x-show="churnModalOpen" x-cloak class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4" @keydown.escape.window="churnModalOpen = false">
    <x-card class="max-w-2xl w-full max-h-[80vh] overflow-hidden" @click.away="churnModalOpen = false">
        <div class="p-4 border-b border-border flex items-center justify-between">
            <h3 class="text-sm font-bold text-foreground">All At-Risk Customers</h3>
            <button @click="churnModalOpen = false" class="h-6 w-6 rounded-full flex items-center justify-center hover:bg-muted">
                <x-lucide-x class="h-4 w-4 text-muted-foreground" />
            </button>
        </div>
        <div class="p-4 overflow-y-auto max-h-[60vh]" id="churn-modal-content">
            {{-- Dynamic content --}}
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
function analyticsDashboard() {
    return {
        loading: true,
        dateRange: '30',
        data: {},
        forecast: {},
        churn: {},
        extended: {},
        churnModalOpen: false,
        forecastChart: null,
        breakdownChart: null,
        peakHoursChart: null,
        paymentMethodsChart: null,
        customerGrowthChart: null,

        formatCurrency(amount) {
            return new Intl.NumberFormat('en-KE', {
                style: 'currency',
                currency: 'KES',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(amount || 0);
        },

        getWeeklyBarHeight(revenue) {
            const allRevenues = Object.values(this.extended.weekly_pattern || {}).map(d => d?.revenue || 0);
            const maxRevenue = Math.max(...allRevenues, 1);
            return Math.max((revenue / maxRevenue) * 100, 5);
        },

        getWeeklyBarColor(revenue) {
            const allRevenues = Object.values(this.extended.weekly_pattern || {}).map(d => d?.revenue || 0);
            const maxRevenue = Math.max(...allRevenues, 1);
            const percentage = (revenue / maxRevenue) * 100;
            if (percentage > 70) return 'bg-primary';
            if (percentage > 40) return 'bg-primary/70';
            return 'bg-primary/40';
        },

        async init() {
            await this.loadAllData();
            setInterval(() => this.loadAllData(), 300000);
        },

        async loadAllData() {
            this.loading = true;
            await Promise.all([
                this.loadDashboardData(),
                this.loadForecastData(),
                this.loadChurnData(),
                this.loadExtendedData()
            ]);
            this.loading = false;
            this.$nextTick(() => {
                this.renderCharts();
            });
        },

        async loadDashboardData() {
            try {
                const response = await fetch('{{ route("api.dashboard.data") }}');
                const result = await response.json();
                if (result.success) this.data = result.data;
            } catch (error) {
                console.error('Failed to load dashboard data:', error);
            }
        },

        async loadForecastData() {
            try {
                const response = await fetch('{{ route("api.forecast") }}?days=30');
                const result = await response.json();
                if (result.success) this.forecast = result.data;
            } catch (error) {
                console.error('Failed to load forecast data:', error);
            }
        },

        async loadChurnData() {
            try {
                const response = await fetch('{{ route("api.churn") }}');
                const result = await response.json();
                if (result.success) this.churn = result.data;
            } catch (error) {
                console.error('Failed to load churn data:', error);
            }
        },

        async loadExtendedData() {
            try {
                const response = await fetch('{{ route("api.extended") }}');
                const result = await response.json();
                if (result.success) this.extended = result.data;
            } catch (error) {
                console.error('Failed to load extended data:', error);
            }
        },

        renderCharts() {
            if (typeof ApexCharts === 'undefined') return;
            this.renderForecastChart();
            this.renderBreakdownChart();
            this.renderPeakHoursChart();
            this.renderPaymentMethodsChart();
            this.renderCustomerGrowthChart();
        },

        renderForecastChart() {
            const el = document.getElementById('forecastChart');
            if (!el || !this.forecast.historical) return;

            const historicalDates = (this.forecast.historical || []).map(h => h.date);
            const historicalValues = (this.forecast.historical || []).map(h => h.actual);
            const forecastDates = (this.forecast.predictions || []).map(p => p.date);
            const forecastValues = (this.forecast.predictions || []).map(p => p.predicted);
            const allDates = [...historicalDates, ...forecastDates];

            const options = {
                chart: { type: 'line', height: 300, toolbar: { show: false } },
                series: [
                    { name: 'Actual', data: [...historicalValues, ...Array(forecastDates.length).fill(null)] },
                    { name: 'Forecast', data: [...Array(Math.max(0, historicalDates.length - 1)).fill(null), historicalValues[historicalValues.length - 1] || 0, ...forecastValues] }
                ],
                stroke: { width: [3, 2], curve: 'smooth', dashArray: [0, 5] },
                colors: ['hsl(var(--primary))', '#22c55e'],
                xaxis: { categories: allDates, labels: { style: { fontSize: '10px', colors: 'hsl(var(--muted-foreground))' }, rotate: -45 }, tickAmount: 10 },
                yaxis: { labels: { formatter: (val) => this.formatCurrency(val), style: { fontSize: '10px', colors: 'hsl(var(--muted-foreground))' } } },
                grid: { borderColor: 'hsl(var(--border))', strokeDashArray: 4 },
                legend: { position: 'top' },
                tooltip: { y: { formatter: (val) => val ? this.formatCurrency(val) : '-' } }
            };

            if (this.forecastChart) {
                this.forecastChart.updateOptions(options);
            } else {
                this.forecastChart = new ApexCharts(el, options);
                this.forecastChart.render();
            }
        },

        renderBreakdownChart() {
            const el = document.getElementById('breakdownChart');
            const legendEl = document.getElementById('breakdown-legend');
            if (!el || !this.data.revenue_breakdown?.length) return;

            const options = {
                chart: { type: 'donut', height: 200 },
                series: this.data.revenue_breakdown.map(b => b.revenue || 0),
                labels: this.data.revenue_breakdown.map(b => b.category || 'Other'),
                colors: ['hsl(var(--primary))', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6'],
                legend: { show: false },
                plotOptions: { pie: { donut: { size: '70%' } } }
            };

            if (this.breakdownChart) {
                this.breakdownChart.updateOptions(options);
            } else {
                this.breakdownChart = new ApexCharts(el, options);
                this.breakdownChart.render();
            }

            const colors = ['hsl(var(--primary))', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6'];
            legendEl.innerHTML = this.data.revenue_breakdown.map((b, i) => `
                <div class="flex items-center justify-between py-1.5 ${i < this.data.revenue_breakdown.length - 1 ? 'border-b border-border' : ''}">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full" style="background: ${colors[i % colors.length]}"></span>
                        <span class="text-[11px] text-muted-foreground">${b.category || 'Other'}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[11px] font-medium text-foreground">${this.formatCurrency(b.revenue || 0)}</span>
                        <span class="text-[10px] text-muted-foreground ml-1">${b.percentage || 0}%</span>
                    </div>
                </div>
            `).join('');
        },

        renderPeakHoursChart() {
            const el = document.getElementById('peakHoursChart');
            if (!el || !this.extended.peak_hours?.hourly) return;

            const options = {
                chart: { type: 'bar', height: 180, toolbar: { show: false } },
                series: [{ name: 'Payments', data: this.extended.peak_hours.hourly.map(h => h.count || 0) }],
                plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
                colors: ['#f97316'],
                xaxis: { categories: this.extended.peak_hours.hourly.map(h => h.hour + ':00'), labels: { style: { fontSize: '9px', colors: 'hsl(var(--muted-foreground))' }, rotate: -45 } },
                yaxis: { labels: { style: { fontSize: '10px', colors: 'hsl(var(--muted-foreground))' } } },
                grid: { borderColor: 'hsl(var(--border))', strokeDashArray: 4 }
            };

            if (this.peakHoursChart) {
                this.peakHoursChart.updateOptions(options);
            } else {
                this.peakHoursChart = new ApexCharts(el, options);
                this.peakHoursChart.render();
            }
        },

        renderPaymentMethodsChart() {
            const el = document.getElementById('paymentMethodsChart');
            const listEl = document.getElementById('payment-methods-list');
            if (!el || !this.extended.payment_methods?.length) return;

            const options = {
                chart: { type: 'donut', height: 180 },
                series: this.extended.payment_methods.map(d => d.count || 0),
                labels: this.extended.payment_methods.map(d => d.method || 'Unknown'),
                colors: ['#22c55e', '#3b82f6', '#f59e0b', '#8b5cf6'],
                legend: { show: false },
                plotOptions: { pie: { donut: { size: '65%' } } }
            };

            if (this.paymentMethodsChart) {
                this.paymentMethodsChart.updateOptions(options);
            } else {
                this.paymentMethodsChart = new ApexCharts(el, options);
                this.paymentMethodsChart.render();
            }

            const colors = ['#22c55e', '#3b82f6', '#f59e0b', '#8b5cf6'];
            listEl.innerHTML = this.extended.payment_methods.map((d, i) => `
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full" style="background: ${colors[i % colors.length]}"></span>
                        <span class="text-[11px] text-muted-foreground">${d.method || 'Unknown'}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[11px] font-medium text-foreground">${d.count || 0}</span>
                        <span class="text-[10px] text-muted-foreground ml-1">(${d.percentage || 0}%)</span>
                    </div>
                </div>
            `).join('');
        },

        renderCustomerGrowthChart() {
            const el = document.getElementById('customerGrowthChart');
            if (!el || !this.extended.customer_growth) return;

            const options = {
                chart: { type: 'area', height: 220, toolbar: { show: false }, stacked: false },
                series: [
                    { name: 'New', data: this.extended.customer_growth.new || [] },
                    { name: 'Churned', data: (this.extended.customer_growth.churned || []).map(v => -Math.abs(v)) }
                ],
                colors: ['#22c55e', '#ef4444'],
                stroke: { curve: 'smooth', width: 2 },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.1 } },
                xaxis: { categories: this.extended.customer_growth.dates || [], labels: { style: { fontSize: '10px', colors: 'hsl(var(--muted-foreground))' } } },
                yaxis: { labels: { formatter: (val) => Math.abs(val).toString(), style: { fontSize: '10px', colors: 'hsl(var(--muted-foreground))' } } },
                grid: { borderColor: 'hsl(var(--border))', strokeDashArray: 4 },
                legend: { position: 'top' }
            };

            if (this.customerGrowthChart) {
                this.customerGrowthChart.updateOptions(options);
            } else {
                this.customerGrowthChart = new ApexCharts(el, options);
                this.customerGrowthChart.render();
            }
        },

        exportData() {
            window.open('{{ route("api.export") }}', '_blank');
        },

        showAllChurnRisks() {
            const content = document.getElementById('churn-modal-content');
            const allRisks = [...(this.churn.high_risk || []), ...(this.churn.medium_risk || [])].slice(0, 20);
            
            if (!allRisks.length) {
                content.innerHTML = '<p class="text-center text-muted-foreground py-8">No at-risk customers found</p>';
            } else {
                content.innerHTML = allRisks.map(customer => `
                    <div class="flex items-center justify-between p-3 border-b border-border last:border-0">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full ${(customer.churn_probability || 0) >= 70 ? 'bg-red-500' : 'bg-amber-500'}"></span>
                                <div>
                                    <p class="text-[11px] font-medium text-foreground">${customer.name || 'Unknown'}</p>
                                    <p class="text-[10px] text-muted-foreground">${customer.account || '-'}</p>
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1">
                                ${(customer.risk_factors || []).map(f => `<span class="px-1.5 py-0.5 bg-muted text-muted-foreground text-[9px] rounded">${f}</span>`).join('')}
                            </div>
                        </div>
                        <div class="text-right ml-4">
                            <p class="text-lg font-bold ${(customer.churn_probability || 0) >= 70 ? 'text-red-600' : 'text-amber-600'}">${customer.churn_probability || 0}%</p>
                            <a href="/customer/${customer.id}" class="text-[10px] text-primary hover:underline">View Details</a>
                        </div>
                    </div>
                `).join('');
            }
            
            this.churnModalOpen = true;
        }
    };
}
</script>
@endpush