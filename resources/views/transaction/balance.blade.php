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
            <li class="text-foreground font-medium">Customer Balances</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground">Customer Balances</h1>
            <p class="text-[11px] text-muted-foreground">View and manage customer account balances</p>
        </div>
    </div>

    {{-- Main Card --}}
    <x-card>
        {{-- Card Header with Search --}}
        <div class="p-3 border-b border-border">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-wallet class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">All Customers</h5>
                        <p class="text-[9px] text-muted-foreground">{{ $customerBalance->total() }} total records</p>
                    </div>
                </div>

                {{-- Search --}}
                <div class="relative">
                    <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                    <input 
                        type="text" 
                        placeholder="Search customers..." 
                        class="h-8 w-full sm:w-[220px] text-[11px] rounded-md border border-input bg-background pl-8 pr-3 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-1"
                        id="searchInput"
                    />
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Customer</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Expiry</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Balance</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Type</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border" id="customerTableBody">
                    @forelse($customerBalance as $customer)
                    <tr class="hover:bg-muted/30 transition-colors">
                        {{-- Customer --}}
                        <td class="px-3 py-2.5">
                            <a href="{{ route('customer.show', encrypt($customer->id)) }}" class="flex items-center gap-2 group">
                                <div class="w-7 h-7 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                                    <span class="text-[10px] font-bold text-primary">
                                        {{ strtoupper(substr($customer->fullname ?? $customer->account, 0, 2)) }}
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-foreground group-hover:text-primary truncate">
                                        {{ $customer->fullname ?? $customer->account }}
                                    </p>
                                    <p class="text-[9px] text-muted-foreground">{{ $customer->account }}</p>
                                </div>
                            </a>
                        </td>

                        {{-- Expiry --}}
                        <td class="px-3 py-2.5">
                            @php
                                $expiry = \Carbon\Carbon::parse($customer->expiry);
                                $isExpired = $expiry->isPast();
                                $daysLeft = now()->diffInDays($expiry, false);
                            @endphp
                            <div>
                                <p class="text-foreground">{{ $expiry->format('M d, Y') }}</p>
                                <p class="text-[9px] {{ $isExpired ? 'text-red-500' : ($daysLeft <= 3 ? 'text-amber-500' : 'text-muted-foreground') }}">
                                    @if($isExpired)
                                        Expired {{ abs($daysLeft) }} days ago
                                    @elseif($daysLeft == 0)
                                        Expires today
                                    @else
                                        {{ $daysLeft }} days left
                                    @endif
                                </p>
                            </div>
                        </td>

                        {{-- Balance --}}
                        <td class="px-3 py-2.5">
                            <span class="font-semibold {{ $customer->balance >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ \Auth::user()->priceFormat($customer->balance) }}
                            </span>
                        </td>

                        {{-- Type --}}
                        <td class="px-3 py-2.5">
                            @php
                                $typeColors = [
                                    'PPPoE' => 'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800',
                                    'Hotspot' => 'bg-purple-100 text-purple-700 border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800',
                                    'Static' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                ];
                                $colorClass = $typeColors[$customer->service] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            @endphp
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded border font-medium {{ $colorClass }}">
                                @if($customer->service === 'PPPoE')
                                    <x-lucide-router class="h-2.5 w-2.5 mr-1" />
                                @elseif($customer->service === 'Hotspot')
                                    <x-lucide-wifi class="h-2.5 w-2.5 mr-1" />
                                @else
                                    <x-lucide-server class="h-2.5 w-2.5 mr-1" />
                                @endif
                                {{ $customer->service }}
                            </span>
                        </td>

                        {{-- Status --}}
                        <td class="px-3 py-2.5">
                            @if ($customer->status == 'on')
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800 font-medium">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800 font-medium">
                                    <span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></span>
                                    Expired
                                </span>
                            @endif
                        </td>

                        {{-- Action --}}
                        <td class="px-3 py-2.5">
                            @can('show customer')
                            <a 
                                href="{{ route('customer.show', encrypt($customer->id)) }}" 
                                class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-medium text-primary bg-primary/10 rounded-md hover:bg-primary/20 transition-colors"
                            >
                                <x-lucide-eye class="h-3 w-3" />
                                View
                            </a>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-users class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <p class="text-muted-foreground text-[11px]">No customers found</p>
                                <p class="text-[10px] text-muted-foreground mt-1">Customer balances will appear here</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($customerBalance->hasPages())
        <div class="p-3 border-t border-border">
            {{ $customerBalance->links() }}
        </div>
        @endif
    </x-card>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        {{-- Total Customers --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-users class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $customerBalance->total() }}</p>
                </div>
            </div>
        </x-card>

        {{-- Active --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $customerBalance->where('status', 'on')->count() }}</p>
                </div>
            </div>
        </x-card>

        {{-- Expired --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-x-circle class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Expired</p>
                    <p class="text-sm font-bold text-red-600">{{ $customerBalance->where('status', '!=', 'on')->count() }}</p>
                </div>
            </div>
        </x-card>

        {{-- Total Balance --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-indigo-500/10">
                    <x-lucide-wallet class="h-4 w-4 text-indigo-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Balance</p>
                    <p class="text-sm font-bold text-indigo-600">{{ \Auth::user()->priceFormat($customerBalance->sum('balance')) }}</p>
                </div>
            </div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('customerTableBody');
    const rows = tableBody.querySelectorAll('tr');

    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});
</script>
@endpush