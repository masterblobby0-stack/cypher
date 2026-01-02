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
            <li class="text-foreground font-medium">M-Pesa Transactions</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground">M-Pesa Transactions</h1>
            <p class="text-[11px] text-muted-foreground">View all incoming M-Pesa payments</p>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        {{-- Total Transactions --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-receipt class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $mpesaTransactions->total() }}</p>
                </div>
            </div>
        </x-card>

        {{-- Resolved --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Resolved</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $mpesaTransactions->where('status', true)->count() }}</p>
                </div>
            </div>
        </x-card>

        {{-- Unresolved --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-alert-circle class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Unresolved</p>
                    <p class="text-sm font-bold text-amber-600">{{ $mpesaTransactions->where('status', false)->count() }}</p>
                </div>
            </div>
        </x-card>

        {{-- Total Amount --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-indigo-500/10">
                    <x-lucide-banknote class="h-4 w-4 text-indigo-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Amount</p>
                    <p class="text-sm font-bold text-indigo-600">{{ \Auth::user()->priceFormat($mpesaTransactions->sum('TransAmount')) }}</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Main Card --}}
    <x-card>
        {{-- Card Header with Search & Filters --}}
        <div class="p-3 border-b border-border">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <svg class="h-4 w-4 text-emerald-600" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                        </svg>
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">All Transactions</h5>
                        <p class="text-[9px] text-muted-foreground">{{ $mpesaTransactions->total() }} payment records</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Status Filter --}}
                    <select 
                        id="statusFilter"
                        class="h-8 text-[11px] rounded-md border border-input bg-background px-2 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-1"
                    >
                        <option value="all">All Status</option>
                        <option value="resolved">Resolved</option>
                        <option value="unresolved">Unresolved</option>
                    </select>

                    {{-- Search --}}
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                        <input 
                            type="text" 
                            placeholder="Search transactions..." 
                            class="h-8 w-full sm:w-[200px] text-[11px] rounded-md border border-input bg-background pl-8 pr-3 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-1"
                            id="searchInput"
                        />
                    </div>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Mpesa Code') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Account') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Paybill/Till') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Name') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Amount') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border" id="transactionTableBody">
                    @forelse($mpesaTransactions as $transaction)
                    <tr class="hover:bg-muted/30 transition-colors" data-status="{{ $transaction->status ? 'resolved' : 'unresolved' }}">
                        {{-- M-Pesa Code --}}
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="p-1 rounded bg-emerald-100 dark:bg-emerald-900/30">
                                    <x-lucide-hash class="h-3 w-3 text-emerald-600" />
                                </div>
                                <span class="font-mono font-semibold text-foreground">{{ $transaction->TransID }}</span>
                            </div>
                        </td>

                        {{-- Account/Bill Ref --}}
                        <td class="px-3 py-2.5">
                            <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono">
                                {{ $transaction->BillRefNumber ?: 'N/A' }}
                            </span>
                        </td>

                        {{-- Paybill/Till --}}
                        <td class="px-3 py-2.5 text-muted-foreground">
                            {{ $transaction->BusinessShortCode }}
                        </td>

                        {{-- Name --}}
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                                    <span class="text-[9px] font-bold text-primary">
                                        {{ strtoupper(substr($transaction->FirstName ?? 'U', 0, 1)) }}
                                    </span>
                                </div>
                                <span class="text-foreground">{{ $transaction->FirstName ?? 'Unknown' }}</span>
                            </div>
                        </td>

                        {{-- Amount --}}
                        <td class="px-3 py-2.5">
                            <span class="font-semibold text-emerald-600">
                                {{ \Auth::user()->priceFormat($transaction->TransAmount) }}
                            </span>
                        </td>

                        {{-- Status --}}
                        <td class="px-3 py-2.5">
                            @if($transaction->status)
                                <div class="flex flex-col gap-0.5">
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800 font-medium w-fit">
                                        <x-lucide-check class="h-2.5 w-2.5 mr-1" />
                                        Resolved
                                    </span>
                                    <span class="text-[9px] text-muted-foreground truncate max-w-[100px]" title="{{ $transaction->customer }}">
                                        ? {{ $transaction->customer }}
                                    </span>
                                </div>
                            @else
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800 font-medium">
                                    <x-lucide-alert-circle class="h-2.5 w-2.5 mr-1" />
                                    Unresolved
                                </span>
                            @endif
                        </td>

                        {{-- Date --}}
                        <td class="px-3 py-2.5">
                            @php
                                $transTime = $transaction->TransTime;
                                // Parse M-Pesa date format (YYYYMMDDHHmmss)
                                if (strlen($transTime) === 14) {
                                    $formatted = \Carbon\Carbon::createFromFormat('YmdHis', $transTime);
                                } else {
                                    $formatted = \Carbon\Carbon::parse($transTime);
                                }
                            @endphp
                            <div>
                                <p class="text-foreground">{{ $formatted->format('M d, Y') }}</p>
                                <p class="text-[9px] text-muted-foreground">{{ $formatted->format('h:i A') }}</p>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-receipt class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <p class="text-muted-foreground text-[11px]">No transactions found</p>
                                <p class="text-[10px] text-muted-foreground mt-1">M-Pesa transactions will appear here</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($mpesaTransactions->hasPages())
        <div class="p-3 border-t border-border">
            {{ $mpesaTransactions->links() }}
        </div>
        @endif
    </x-card>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const tableBody = document.getElementById('transactionTableBody');
    const rows = tableBody.querySelectorAll('tr[data-status]');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value;

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const status = row.dataset.status;
            
            const matchesSearch = text.includes(searchTerm);
            const matchesStatus = statusValue === 'all' || status === statusValue;

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);
});
</script>
@endpush
```__