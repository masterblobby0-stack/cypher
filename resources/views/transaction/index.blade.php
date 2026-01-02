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
            <li class="text-foreground font-medium">Transactions</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-receipt class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Transactions</h1>
                    <p class="text-[11px] text-muted-foreground">View all payment transactions</p>
                </div>
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-receipt class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $transactions->total() }}</p>
                    <p class="text-[9px] text-muted-foreground">Transactions</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Successful</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $transactions->where('status', 'success')->count() }}</p>
                    <p class="text-[9px] text-emerald-500">Completed</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-clock class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Pending</p>
                    <p class="text-sm font-bold text-amber-600">{{ $transactions->where('status', 'pending')->count() }}</p>
                    <p class="text-[9px] text-amber-500">Processing</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-banknote class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Amount</p>
                    <p class="text-sm font-bold text-blue-600">{{ \Auth::user()->priceFormat($transactions->sum('amount')) }}</p>
                    <p class="text-[9px] text-blue-500">Revenue</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Main Card --}}
    <x-card>
        {{-- Card Header with Search --}}
        <div class="p-3 border-b border-border">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                {{-- Search --}}
                <form method="GET" action="{{ url()->current() }}" class="flex-1 max-w-xs">
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                        <x-input type="text" name="search" value="{{ request('search') }}" 
                            class="pl-8 h-8 text-[11px]" placeholder="Search transactions..." />
                    </div>
                </form>

                {{-- Filter Actions --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    {{-- Status Filter --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                        >
                            <x-lucide-filter class="h-3 w-3 mr-1" />
                            Status
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute right-0 mt-1 w-36 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ url()->current() }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All Status</a>
                                <div class="my-1 border-t border-border"></div>
                                <a href="{{ url()->current() }}?status=success" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>Success
                                </a>
                                <a href="{{ url()->current() }}?status=pending" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>Pending
                                </a>
                                <a href="{{ url()->current() }}?status=failed" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></span>Failed
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Date Filter --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                        >
                            <x-lucide-calendar class="h-3 w-3 mr-1" />
                            Date
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute right-0 mt-1 w-36 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ url()->current() }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All Time</a>
                                <div class="my-1 border-t border-border"></div>
                                <a href="{{ url()->current() }}?date=today" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">Today</a>
                                <a href="{{ url()->current() }}?date=week" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">This Week</a>
                                <a href="{{ url()->current() }}?date=month" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">This Month</a>
                            </div>
                        </div>
                    </div>

                    @if(request()->hasAny(['search', 'status', 'date']))
                    <a href="{{ url()->current() }}" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors" title="Clear Filters">
                        <x-lucide-x class="h-3.5 w-3.5" />
                    </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Customer') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Package') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Phone') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Mpesa TRX') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Amount') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($transactions as $transaction)
                    <tr class="hover:bg-muted/30">
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <div class="h-7 w-7 rounded-full bg-primary/10 flex items-center justify-center">
                                    <x-lucide-user class="h-3.5 w-3.5 text-primary" />
                                </div>
                                <div>
                                    <span class="font-medium text-foreground">{{ $transaction->customer->username ?? 'N/A' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800 font-medium">
                                <x-lucide-package class="h-3 w-3 mr-1" />
                                {{ $transaction->package->name_plan ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1 text-muted-foreground">
                                <x-lucide-phone class="h-3 w-3" />
                                <span class="font-mono">{{ $transaction->phone ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1.5" x-data="{ copied: false }">
                                <span class="font-mono text-foreground">{{ $transaction->mpesa_code ?? 'N/A' }}</span>
                                @if($transaction->mpesa_code)
                                <button 
                                    @click="navigator.clipboard.writeText('{{ $transaction->mpesa_code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-foreground transition-colors"
                                    title="Copy"
                                >
                                    <x-lucide-copy x-show="!copied" class="h-3 w-3" />
                                    <x-lucide-check x-show="copied" x-cloak class="h-3 w-3 text-emerald-500" />
                                </button>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <span class="font-semibold text-foreground">
                                {{ \Auth::user()->priceFormat($transaction->amount) }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            @php
                                $status = strtolower($transaction->status ?? 'success');
                                $statusConfig = [
                                    'success' => ['bg' => 'bg-emerald-100 dark:bg-emerald-900/30', 'text' => 'text-emerald-700 dark:text-emerald-400', 'border' => 'border-emerald-200 dark:border-emerald-800', 'dot' => 'bg-emerald-500'],
                                    'pending' => ['bg' => 'bg-amber-100 dark:bg-amber-900/30', 'text' => 'text-amber-700 dark:text-amber-400', 'border' => 'border-amber-200 dark:border-amber-800', 'dot' => 'bg-amber-500'],
                                    'failed' => ['bg' => 'bg-red-100 dark:bg-red-900/30', 'text' => 'text-red-700 dark:text-red-400', 'border' => 'border-red-200 dark:border-red-800', 'dot' => 'bg-red-500'],
                                ];
                                $config = $statusConfig[$status] ?? $statusConfig['success'];
                            @endphp
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ $config['bg'] }} {{ $config['text'] }} border {{ $config['border'] }} font-medium">
                                <span class="w-1.5 h-1.5 {{ $config['dot'] }} rounded-full mr-1 {{ $status === 'pending' ? 'animate-pulse' : '' }}"></span>
                                {{ ucfirst($status) }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1 text-muted-foreground">
                                <x-lucide-calendar class="h-3 w-3" />
                                <span>{{ $transaction->date ?? 'N/A' }}</span>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8">
                            <div class="flex flex-col items-center justify-center text-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-receipt class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <h3 class="text-sm font-medium text-foreground mb-1">No transactions found</h3>
                                <p class="text-[11px] text-muted-foreground">Transactions will appear here once customers make payments</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($transactions->hasPages())
        <div class="p-3 border-t border-border">
            {{ $transactions->links() }}
        </div>
        @endif
    </x-card>

    {{-- Quick Info Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-blue-500/10">
                <x-lucide-info class="h-4 w-4 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-1">Transaction Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-2">
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Payment Method</p>
                        <p class="text-[11px] text-muted-foreground">M-Pesa STK Push</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Processing Time</p>
                        <p class="text-[11px] text-muted-foreground">Usually instant</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Support</p>
                        <a href="#" class="text-[11px] text-primary hover:underline flex items-center gap-1">
                            <x-lucide-external-link class="h-3 w-3" />Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
</div>
@endsection