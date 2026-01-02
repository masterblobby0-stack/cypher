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
            <li>
                <a href="{{ route('transaction.index') }}" class="text-muted-foreground hover:text-foreground">Transactions</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Period Report</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-calendar-range class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Transaction Reports</h1>
                    <p class="text-[11px] text-muted-foreground">Filter and analyze transactions by date range, site, and status</p>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                @if(isset($startDate) && isset($endDate))
                <div class="flex items-center gap-1.5 text-[11px] text-primary bg-primary/10 px-3 py-1.5 rounded-full border border-primary/20">
                    <x-lucide-calendar class="h-3.5 w-3.5" />
                    <span>{{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}</span>
                </div>
                @endif
                
                @if(isset($status) && $status !== 'all')
                <div class="flex items-center gap-1.5 text-[11px] px-3 py-1.5 rounded-full border
                    {{ $status === 'completed' ? 'text-emerald-600 bg-emerald-500/10 border-emerald-500/20' : 'text-amber-600 bg-amber-500/10 border-amber-500/20' }}">
                    @if($status === 'completed')
                        <x-lucide-check-circle class="h-3.5 w-3.5" />
                        <span>Completed Only</span>
                    @else
                        <x-lucide-clock class="h-3.5 w-3.5" />
                        <span>Pending Only</span>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </x-card>

    {{-- Pending Transactions Alert --}}
    @if(isset($summary) && $summary['pending_count'] > 0 && (!isset($status) || $status === 'completed'))
    <div class="flex items-center gap-3 p-3 rounded-lg bg-amber-500/10 border border-amber-500/20">
        <div class="p-2 rounded-full bg-amber-500/20">
            <x-lucide-alert-triangle class="h-4 w-4 text-amber-600" />
        </div>
        <div class="flex-1">
            <p class="text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <strong>{{ number_format($summary['pending_count']) }}</strong> pending transactions 
                ({{ \Auth::user()->priceFormat($summary['pending_amount']) }}) are not included in the revenue total.
            </p>
            <p class="text-[10px] text-amber-600/80 dark:text-amber-500/80">
                These are M-Pesa payments awaiting confirmation callback.
            </p>
        </div>
        <a href="{{ route('transaction.period', array_merge(request()->query(), ['status' => 'pending'])) }}" 
           class="text-[11px] px-3 py-1.5 rounded-md bg-amber-500/20 text-amber-700 hover:bg-amber-500/30 transition-colors">
            View Pending
        </a>
    </div>
    @endif

    {{-- Main Grid Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-3">
        
        {{-- Filter Sidebar --}}
        <div class="lg:col-span-1">
            <x-card>
                <x-card.header class="pb-3">
                    <div class="flex items-center gap-2">
                        <x-lucide-filter class="h-4 w-4 text-primary" />
                        <x-card.title class="text-sm">Filter Transactions</x-card.title>
                    </div>
                </x-card.header>
                <x-card.content>
                    <form method="GET" action="{{ route('transaction.period') }}" class="space-y-3">
                        {{-- Start Date --}}
                        <x-form.item>
                            <x-form.label class="text-[11px]">Start Date</x-form.label>
                            <x-input 
                                type="date" 
                                name="start_date" 
                                required 
                                value="{{ old('start_date', $startDate ?? '') }}"
                                class="h-9 text-[11px]" 
                            />
                        </x-form.item>

                        {{-- End Date --}}
                        <x-form.item>
                            <x-form.label class="text-[11px]">End Date</x-form.label>
                            <x-input 
                                type="date" 
                                name="end_date" 
                                required 
                                value="{{ old('end_date', $endDate ?? '') }}"
                                class="h-9 text-[11px]" 
                            />
                        </x-form.item>

                        {{-- Site Selection --}}
                        <x-form.item>
                            <x-form.label class="text-[11px]">Select Site</x-form.label>
                            <x-select name="site_id" class="h-9 text-[11px]">
                                <option value="">All Sites</option>
                                @foreach ($sites as $site)
                                    <option value="{{ $site->id }}" {{ (old('site_id', $siteId ?? '') == $site->id) ? 'selected' : '' }}>
                                        {{ $site->name }}
                                    </option>
                                @endforeach
                            </x-select>
                        </x-form.item>

                        {{-- Service Type --}}
                        <x-form.item>
                            <x-form.label class="text-[11px]">Service Type</x-form.label>
                            <x-select name="service" class="h-9 text-[11px]">
                                <option value="all" {{ (old('service', $service ?? '') == 'all') ? 'selected' : '' }}>All Services</option>
                                <option value="Hotspot" {{ (old('service', $service ?? '') == 'Hotspot') ? 'selected' : '' }}>Hotspot</option>
                                <option value="PPPoE" {{ (old('service', $service ?? '') == 'PPPoE') ? 'selected' : '' }}>PPPoE</option>
                            </x-select>
                        </x-form.item>

                        {{-- Transaction Status --}}
                        <x-form.item>
                            <x-form.label class="text-[11px]">Transaction Status</x-form.label>
                            <x-select name="status" class="h-9 text-[11px]">
                                <option value="completed" {{ (old('status', $status ?? 'completed') == 'completed') ? 'selected' : '' }}>
                                    ? Completed Only
                                </option>
                                <option value="pending" {{ (old('status', $status ?? '') == 'pending') ? 'selected' : '' }}>
                                    ? Pending Only
                                </option>
                                <option value="all" {{ (old('status', $status ?? '') == 'all') ? 'selected' : '' }}>
                                    All Transactions
                                </option>
                            </x-select>
                            <p class="text-[9px] text-muted-foreground mt-1">
                                Revenue totals only include completed transactions
                            </p>
                        </x-form.item>

                        {{-- Quick Date Presets --}}
                        <div class="pt-2 border-t border-border">
                            <p class="text-[10px] text-muted-foreground mb-2">Quick Presets</p>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" onclick="setDateRange('today')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    Today
                                </button>
                                <button type="button" onclick="setDateRange('yesterday')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    Yesterday
                                </button>
                                <button type="button" onclick="setDateRange('week')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    This Week
                                </button>
                                <button type="button" onclick="setDateRange('lastweek')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    Last Week
                                </button>
                                <button type="button" onclick="setDateRange('month')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    This Month
                                </button>
                                <button type="button" onclick="setDateRange('lastmonth')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    Last Month
                                </button>
                                <button type="button" onclick="setDateRange('year')" class="text-[10px] px-2 py-1 rounded bg-muted hover:bg-muted/80 text-foreground transition-colors">
                                    This Year
                                </button>
                            </div>
                        </div>

                        {{-- Submit Button --}}
                        <x-button type="submit" class="w-full h-9 text-[11px]">
                            <x-lucide-search class="h-3.5 w-3.5 mr-1.5" />
                            Apply Filter
                        </x-button>

                        {{-- Reset Link --}}
                        @if(request()->hasAny(['start_date', 'end_date', 'site_id', 'service', 'status']))
                        <a href="{{ route('transaction.period') }}" class="flex items-center justify-center gap-1 text-[11px] text-muted-foreground hover:text-foreground transition-colors">
                            <x-lucide-x class="h-3 w-3" />
                            Clear All Filters
                        </a>
                        @endif
                    </form>
                </x-card.content>
            </x-card>

          {{-- Export Options --}}
<x-card class="mt-3">
    <x-card.header class="pb-3">
        <div class="flex items-center gap-2">
            <x-lucide-download class="h-4 w-4 text-primary" />
            <x-card.title class="text-sm">Export Data</x-card.title>
        </div>
    </x-card.header>
    <x-card.content>
        <div class="space-y-2">
            @if(Route::has('transaction.export'))
            <a href="{{ route('transaction.export', request()->query()) }}" 
               class="flex items-center gap-2 p-2 rounded-md hover:bg-muted text-[11px] text-foreground transition-colors">
                <x-lucide-file-spreadsheet class="h-4 w-4 text-emerald-500" />
                <span>Export to Excel</span>
            </a>
            @else
            <a href="{{ url('/report/transaction') }}" 
               class="flex items-center gap-2 p-2 rounded-md hover:bg-muted text-[11px] text-foreground transition-colors">
                <x-lucide-file-spreadsheet class="h-4 w-4 text-emerald-500" />
                <span>Export to Excel</span>
            </a>
            @endif
            <a href="#" class="flex items-center gap-2 p-2 rounded-md hover:bg-muted text-[11px] text-foreground transition-colors opacity-50 cursor-not-allowed">
                <x-lucide-file-text class="h-4 w-4 text-red-500" />
                <span>Export to PDF</span>
                <span class="text-[9px] text-muted-foreground">(Coming soon)</span>
            </a>
            <button onclick="window.print()" class="flex items-center gap-2 p-2 rounded-md hover:bg-muted text-[11px] text-foreground transition-colors w-full text-left">
                <x-lucide-printer class="h-4 w-4 text-blue-500" />
                <span>Print Report</span>
            </button>
        </div>
    </x-card.content>
</x-card>

            {{-- Quick Stats --}}
            @if(isset($summary))
            <x-card class="mt-3">
                <x-card.header class="pb-3">
                    <div class="flex items-center gap-2">
                        <x-lucide-bar-chart-3 class="h-4 w-4 text-primary" />
                        <x-card.title class="text-sm">Quick Stats</x-card.title>
                    </div>
                </x-card.header>
                <x-card.content class="space-y-2">
                    {{-- PPPoE Revenue --}}
                    <div class="flex items-center justify-between p-2 rounded-md bg-blue-500/10">
                        <div class="flex items-center gap-2">
                            <x-lucide-router class="h-3.5 w-3.5 text-blue-500" />
                            <span class="text-[11px] text-foreground">PPPoE</span>
                        </div>
                        <span class="text-[11px] font-semibold text-blue-600">
                            {{ \Auth::user()->priceFormat($summary['pppoe_income'] ?? 0) }}
                        </span>
                    </div>
                    
                    {{-- Hotspot Revenue --}}
                    <div class="flex items-center justify-between p-2 rounded-md bg-purple-500/10">
                        <div class="flex items-center gap-2">
                            <x-lucide-wifi class="h-3.5 w-3.5 text-purple-500" />
                            <span class="text-[11px] text-foreground">Hotspot</span>
                        </div>
                        <span class="text-[11px] font-semibold text-purple-600">
                            {{ \Auth::user()->priceFormat($summary['hotspot_income'] ?? 0) }}
                        </span>
                    </div>

                    {{-- Pending --}}
                    <div class="flex items-center justify-between p-2 rounded-md bg-amber-500/10">
                        <div class="flex items-center gap-2">
                            <x-lucide-clock class="h-3.5 w-3.5 text-amber-500" />
                            <span class="text-[11px] text-foreground">Pending</span>
                        </div>
                        <span class="text-[11px] font-semibold text-amber-600">
                            {{ $summary['pending_count'] ?? 0 }} ({{ \Auth::user()->priceFormat($summary['pending_amount'] ?? 0) }})
                        </span>
                    </div>

                    {{-- Unresolved M-Pesa --}}
                    <div class="flex items-center justify-between p-2 rounded-md bg-red-500/10">
                        <div class="flex items-center gap-2">
                            <x-lucide-alert-circle class="h-3.5 w-3.5 text-red-500" />
                            <span class="text-[11px] text-foreground">Unresolved M-Pesa</span>
                        </div>
                        <span class="text-[11px] font-semibold text-red-600">
                            {{ $summary['unresolved_mpesa'] ?? $thisMonthUnresolved ?? 0 }}
                        </span>
                    </div>
                </x-card.content>
            </x-card>
            @endif
        </div>

        {{-- Main Content Area --}}
        <div class="lg:col-span-3 space-y-3">
            
            {{-- Stats Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                {{-- Total Completed Transactions --}}
                <x-card class="p-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-emerald-500/10">
                            <x-lucide-check-circle class="h-5 w-5 text-emerald-500" />
                        </div>
                        <div>
                            <p class="text-[10px] text-muted-foreground uppercase tracking-wide">Completed</p>
                            <p class="text-xl font-bold text-foreground">{{ number_format($thisMonthEntries ?? 0) }}</p>
                            <p class="text-[10px] text-emerald-500">Confirmed payments</p>
                        </div>
                    </div>
                </x-card>

                {{-- Pending Transactions --}}
                <x-card class="p-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-amber-500/10">
                            <x-lucide-clock class="h-5 w-5 text-amber-500" />
                        </div>
                        <div>
                            <p class="text-[10px] text-muted-foreground uppercase tracking-wide">Pending</p>
                            <p class="text-xl font-bold text-amber-600">{{ number_format($summary['pending_count'] ?? 0) }}</p>
                            <p class="text-[10px] text-amber-500">Awaiting callback</p>
                        </div>
                    </div>
                </x-card>

                {{-- Unresolved M-Pesa --}}
                <x-card class="p-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-red-500/10">
                            <x-lucide-alert-triangle class="h-5 w-5 text-red-500" />
                        </div>
                        <div>
                            <p class="text-[10px] text-muted-foreground uppercase tracking-wide">Unresolved</p>
                            <p class="text-xl font-bold text-red-600">{{ number_format($thisMonthUnresolved ?? 0) }}</p>
                            <p class="text-[10px] text-red-500">M-Pesa unmatched</p>
                        </div>
                    </div>
                </x-card>
                
                {{-- Total Revenue (Completed Only) --}}
                <x-card class="p-3 border-2 border-emerald-500/30">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-emerald-500/10">
                            <x-lucide-wallet class="h-5 w-5 text-emerald-500" />
                        </div>
                        <div>
                            <p class="text-[10px] text-muted-foreground uppercase tracking-wide">Total Revenue</p>
                            <p class="text-xl font-bold text-emerald-600">{{ \Auth::user()->priceFormat($thisMonthIncome ?? 0) }}</p>
                            <p class="text-[10px] text-emerald-500">Confirmed only</p>
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- Transactions Table --}}
            <x-card>
                <x-card.header class="pb-3 border-b">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-lucide-list class="h-4 w-4 text-primary" />
                            <x-card.title class="text-sm">Transaction List</x-card.title>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-muted text-muted-foreground">
                                {{ $transactions->total() }} records
                            </span>
                            
                            {{-- Status Indicator --}}
                            @if(isset($status))
                            <span class="text-[10px] px-2 py-0.5 rounded-full 
                                {{ $status === 'completed' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : '' }}
                                {{ $status === 'pending' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' : '' }}
                                {{ $status === 'all' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : '' }}">
                                {{ ucfirst($status) }}
                            </span>
                            @endif
                        </div>
                        
                        <div class="flex items-center gap-2">
                            {{-- Status Quick Toggle --}}
                            <div class="flex rounded-md border border-border overflow-hidden">
                                <a href="{{ route('transaction.period', array_merge(request()->query(), ['status' => 'completed'])) }}" 
                                   class="px-2 py-1 text-[10px] {{ ($status ?? 'completed') === 'completed' ? 'bg-emerald-500 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80' }} transition-colors">
                                    Completed
                                </a>
                                <a href="{{ route('transaction.period', array_merge(request()->query(), ['status' => 'pending'])) }}" 
                                   class="px-2 py-1 text-[10px] {{ ($status ?? '') === 'pending' ? 'bg-amber-500 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80' }} transition-colors">
                                    Pending
                                </a>
                                <a href="{{ route('transaction.period', array_merge(request()->query(), ['status' => 'all'])) }}" 
                                   class="px-2 py-1 text-[10px] {{ ($status ?? '') === 'all' ? 'bg-blue-500 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80' }} transition-colors">
                                    All
                                </a>
                            </div>

                            {{-- Table Search --}}
                            <div class="relative">
                                <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                                <input type="text" id="table-search" placeholder="Search..." 
                                    class="pl-8 h-7 w-36 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-1 focus:ring-primary" />
                            </div>
                        </div>
                    </div>
                </x-card.header>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Customer') }}</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Package') }}</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Category') }}</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Phone') }}</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('M-Pesa Code') }}</th>
                                <th class="px-3 py-2 text-right font-medium text-muted-foreground">{{ __('Amount') }}</th>
                                <th class="px-3 py-2 text-center font-medium text-muted-foreground">{{ __('Status') }}</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($transactions as $item)
                            <tr class="hover:bg-muted/30 transaction-row">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="h-7 w-7 rounded-full bg-primary/10 flex items-center justify-center">
                                            <x-lucide-user class="h-3.5 w-3.5 text-primary" />
                                        </div>
                                        <div>
                                            <span class="font-medium text-foreground block">{{ $item->customer->username ?? 'N/A' }}</span>
                                            @if($item->account)
                                            <span class="text-[9px] text-muted-foreground">{{ $item->account }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800 font-medium">
                                        <x-lucide-package class="h-3 w-3 mr-1" />
                                        {{ $item->package->name_plan ?? $item->customer->package ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    @if($item->category === 'Hotspot')
                                    <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                                        <x-lucide-wifi class="h-3 w-3 mr-1" />
                                        Hotspot
                                    </span>
                                    @elseif($item->category === 'PPPoE' || str_contains($item->category ?? '', 'PPPoE'))
                                    <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                        <x-lucide-router class="h-3 w-3 mr-1" />
                                        PPPoE
                                    </span>
                                    @else
                                    <span class="text-[10px] text-muted-foreground">{{ $item->category ?? '-' }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-1 text-muted-foreground">
                                        <x-lucide-phone class="h-3 w-3" />
                                        <span class="font-mono">{{ $item->phone ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-1.5" x-data="{ copied: false }">
                                        @if($item->mpesa_code)
                                        <span class="font-mono text-foreground text-[10px] bg-muted px-1.5 py-0.5 rounded">{{ $item->mpesa_code }}</span>
                                        <button 
                                            @click="navigator.clipboard.writeText('{{ $item->mpesa_code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-foreground transition-colors"
                                            title="Copy"
                                        >
                                            <x-lucide-copy x-show="!copied" class="h-3 w-3" />
                                            <x-lucide-check x-show="copied" x-cloak class="h-3 w-3 text-emerald-500" />
                                        </button>
                                        @else
                                        <span class="text-muted-foreground">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <span class="font-semibold {{ $item->status == 1 ? 'text-emerald-600' : 'text-amber-600' }}">
                                        {{ \Auth::user()->priceFormat($item->amount) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    @if($item->status == 1)
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800 font-medium">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>
                                            Completed
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800 font-medium">
                                            <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-1 animate-pulse"></span>
                                            Pending
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex flex-col">
                                        <span class="text-foreground">{{ \Carbon\Carbon::parse($item->date)->format('M d, Y') }}</span>
                                        <span class="text-[9px] text-muted-foreground">{{ \Carbon\Carbon::parse($item->date)->format('H:i:s') }}</span>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                            <x-lucide-search-x class="h-6 w-6 text-muted-foreground" />
                                        </div>
                                        <h3 class="text-sm font-medium text-foreground mb-1">No transactions found</h3>
                                        <p class="text-[11px] text-muted-foreground mb-3">
                                            @if(isset($status) && $status === 'pending')
                                                No pending transactions in this period
                                            @elseif(isset($status) && $status === 'completed')
                                                No completed transactions in this period
                                            @else
                                                Try adjusting your filter criteria
                                            @endif
                                        </p>
                                        <a href="{{ route('transaction.period') }}" class="text-[11px] text-primary hover:underline flex items-center gap-1">
                                            <x-lucide-refresh-cw class="h-3 w-3" />
                                            Reset Filters
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        
                        {{-- Table Footer with Totals --}}
                        @if($transactions->count() > 0)
                        <tfoot class="bg-muted/30 border-t-2 border-border">
                            <tr>
                                <td colspan="5" class="px-3 py-2 text-right font-semibold text-foreground">
                                    Page Total:
                                </td>
                                <td class="px-3 py-2 text-right font-bold text-emerald-600">
                                    {{ \Auth::user()->priceFormat($transactions->sum('amount')) }}
                                </td>
                                <td colspan="2" class="px-3 py-2 text-[10px] text-muted-foreground">
                                    {{ $transactions->count() }} transactions
                                </td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>

                {{-- Pagination --}}
                @if($transactions->hasPages())
                <div class="p-3 border-t border-border">
                    {{ $transactions->withQueryString()->links() }}
                </div>
                @endif
            </x-card>

            {{-- Period Summary Card --}}
            @if($transactions->count() > 0 || ($thisMonthEntries ?? 0) > 0)
            <x-card class="p-3">
                <div class="flex items-start gap-3">
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-pie-chart class="h-4 w-4 text-purple-500" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-foreground mb-2">Period Summary</h3>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                            {{-- Success Rate --}}
                            <div class="p-2 rounded-lg bg-muted/50">
                                <p class="text-[10px] font-medium text-muted-foreground">Success Rate</p>
                                @php
                                    $totalTrans = ($thisMonthEntries ?? 0) + ($summary['pending_count'] ?? 0);
                                    $successRate = $totalTrans > 0 ? round(($thisMonthEntries / $totalTrans) * 100, 1) : 0;
                                @endphp
                                <p class="text-sm font-bold {{ $successRate >= 90 ? 'text-emerald-600' : ($successRate >= 70 ? 'text-amber-600' : 'text-red-600') }}">
                                    {{ $successRate }}%
                                </p>
                            </div>
                            
                            {{-- Avg. Transaction --}}
                            <div class="p-2 rounded-lg bg-muted/50">
                                <p class="text-[10px] font-medium text-muted-foreground">Avg. Transaction</p>
                                <p class="text-sm font-bold text-foreground">
                                    {{ ($thisMonthEntries ?? 0) > 0 ? \Auth::user()->priceFormat(($thisMonthIncome ?? 0) / $thisMonthEntries) : \Auth::user()->priceFormat(0) }}
                                </p>
                            </div>
                            
                            {{-- Confirmed Revenue --}}
                            <div class="p-2 rounded-lg bg-emerald-500/10">
                                <p class="text-[10px] font-medium text-emerald-600">Confirmed Revenue</p>
                                <p class="text-sm font-bold text-emerald-600">
                                    {{ \Auth::user()->priceFormat($thisMonthIncome ?? 0) }}
                                </p>
                            </div>
                            
                            {{-- Pending Amount --}}
                            <div class="p-2 rounded-lg bg-amber-500/10">
                                <p class="text-[10px] font-medium text-amber-600">Pending Amount</p>
                                <p class="text-sm font-bold text-amber-600">
                                    {{ \Auth::user()->priceFormat($summary['pending_amount'] ?? 0) }}
                                </p>
                            </div>
                            
                            {{-- Period Duration --}}
                            <div class="p-2 rounded-lg bg-muted/50">
                                <p class="text-[10px] font-medium text-muted-foreground">Period</p>
                                <p class="text-sm font-bold text-foreground">
                                    @if(isset($startDate) && isset($endDate))
                                        {{ \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)) + 1 }} days
                                    @else
                                        -
                                    @endif
                                </p>
                            </div>
                        </div>
                        
                        {{-- Revenue Breakdown --}}
                        @if(isset($summary))
                        <div class="mt-3 pt-3 border-t border-border">
                            <p class="text-[10px] font-medium text-muted-foreground mb-2">Revenue Breakdown (Completed Only)</p>
                            <div class="flex gap-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded bg-blue-500"></div>
                                    <span class="text-[10px] text-muted-foreground">PPPoE:</span>
                                    <span class="text-[10px] font-semibold text-foreground">{{ \Auth::user()->priceFormat($summary['pppoe_income'] ?? 0) }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded bg-purple-500"></div>
                                    <span class="text-[10px] text-muted-foreground">Hotspot:</span>
                                    <span class="text-[10px] font-semibold text-foreground">{{ \Auth::user()->priceFormat($summary['hotspot_income'] ?? 0) }}</span>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </x-card>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Quick date presets
    function setDateRange(preset) {
        const today = new Date();
        let startDate, endDate;
        
        switch(preset) {
            case 'today':
                startDate = endDate = today.toISOString().split('T')[0];
                break;
            case 'yesterday':
                const yesterday = new Date(today);
                yesterday.setDate(today.getDate() - 1);
                startDate = endDate = yesterday.toISOString().split('T')[0];
                break;
            case 'week':
                const weekStart = new Date(today);
                const day = weekStart.getDay();
                const diff = weekStart.getDate() - day + (day === 0 ? -6 : 1); // Adjust for Monday start
                weekStart.setDate(diff);
                startDate = weekStart.toISOString().split('T')[0];
                endDate = today.toISOString().split('T')[0];
                break;
            case 'lastweek':
                const lastWeekEnd = new Date(today);
                const dayOfWeek = lastWeekEnd.getDay();
                const diffToLastSunday = dayOfWeek === 0 ? 7 : dayOfWeek;
                lastWeekEnd.setDate(today.getDate() - diffToLastSunday);
                const lastWeekStart = new Date(lastWeekEnd);
                lastWeekStart.setDate(lastWeekEnd.getDate() - 6);
                startDate = lastWeekStart.toISOString().split('T')[0];
                endDate = lastWeekEnd.toISOString().split('T')[0];
                break;
            case 'month':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
                endDate = today.toISOString().split('T')[0];
                break;
            case 'lastmonth':
                const lastMonthStart = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                const lastMonthEnd = new Date(today.getFullYear(), today.getMonth(), 0);
                startDate = lastMonthStart.toISOString().split('T')[0];
                endDate = lastMonthEnd.toISOString().split('T')[0];
                break;
            case 'year':
                startDate = new Date(today.getFullYear(), 0, 1).toISOString().split('T')[0];
                endDate = today.toISOString().split('T')[0];
                break;
        }
        
        document.querySelector('input[name="start_date"]').value = startDate;
        document.querySelector('input[name="end_date"]').value = endDate;
    }
    
    // Table search functionality
    document.getElementById('table-search')?.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('.transaction-row');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + F to focus search
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            document.getElementById('table-search')?.focus();
        }
    });
</script>
@endpush

@push('styles')
<style>
    @media print {
        .lg\:col-span-1 { display: none !important; }
        .lg\:col-span-3 { grid-column: span 4 !important; }
        nav[aria-label="Breadcrumb"] { display: none !important; }
    }
</style>
@endpush
@endsection