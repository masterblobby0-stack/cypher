@extends('layouts.app')

@section('content')
<div x-data="{ search: '', filterStatus: '' }" class="space-y-3">
    
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Customer Invoices</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-file-text class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Customer Invoices</h1>
                    <p class="text-[11px] text-muted-foreground">View and manage customer billing invoices</p>
                </div>
            </div>
            
            <div class="flex flex-wrap items-center gap-2">
                {{-- Search --}}
                <div class="relative">
                    <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                    <input 
                        type="text" 
                        x-model="search"
                        placeholder="Search invoices..."
                        class="h-8 w-48 pl-8 pr-3 text-[11px] rounded-md border border-input bg-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    >
                </div>
                
                {{-- Status Filter --}}
                <select x-model="filterStatus" class="h-8 px-3 text-[11px] rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring">
                    <option value="">All Status</option>
                    <option value="paid">Paid</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="partial">Partial</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-file-text class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $invoices->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Paid</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $invoices->where('status', 'paid')->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-clock class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Unpaid</p>
                    <p class="text-sm font-bold text-amber-600">{{ $invoices->where('status', 'unpaid')->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-wallet class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Revenue</p>
                    <p class="text-sm font-bold text-foreground">{{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($invoices->where('status', 'paid')->sum('amount_paid')) }}</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Invoices Table --}}
    <x-card>
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">Invoice ID</th>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">Customer</th>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">Issued Date</th>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">Date Paid</th>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">Total Amount</th>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">Paid Amount</th>
                        <th class="px-3 py-2.5 text-center font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2.5 text-center font-medium text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($invoices as $invoice)
                    <tr 
                        class="hover:bg-muted/30 transition-colors"
                        x-show="
                            (search === '' || '{{ strtolower($invoice->invoice_number) }}'.includes(search.toLowerCase()) || '{{ strtolower($invoice->customer->account ?? '') }}'.includes(search.toLowerCase())) &&
                            (filterStatus === '' || '{{ $invoice->status }}' === filterStatus)
                        "
                    >
                        <td class="px-3 py-3">
                            <span class="font-medium text-primary">{{ $invoice->invoice_number }}</span>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-primary/10 flex items-center justify-center">
                                    <x-lucide-user class="h-3.5 w-3.5 text-primary" />
                                </div>
                                <div>
                                    <p class="font-medium text-foreground">{{ $invoice->customer->account ?? 'N/A' }}</p>
                                    <p class="text-[10px] text-muted-foreground">{{ $invoice->customer->name ?? '' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-muted-foreground">
                            {{ $invoice->issue_date ? \Carbon\Carbon::parse($invoice->issue_date)->format('M d, Y') : '-' }}
                        </td>
                        <td class="px-3 py-3 text-muted-foreground">
                            @if($invoice->paid_at)
                                {{ \Carbon\Carbon::parse($invoice->paid_at)->format('M d, Y') }}
                            @else
                                <span class="text-muted-foreground/50">--</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <span class="font-semibold text-foreground">
                                {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($invoice->total_amount, 2) }}
                            </span>
                        </td>
                        <td class="px-3 py-3">
                            <span class="font-semibold {{ $invoice->amount_paid > 0 ? 'text-emerald-600' : 'text-muted-foreground' }}">
                                {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($invoice->amount_paid, 2) }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center">
                            @php
                                $statusConfig = [
                                    'paid' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400', 'check-circle'],
                                    'unpaid' => ['bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', 'clock'],
                                    'partial' => ['bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400', 'loader'],
                                    'cancelled' => ['bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400', 'x-circle'],
                                ];
                                $config = $statusConfig[$invoice->status] ?? $statusConfig['unpaid'];
                            @endphp
                            <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded font-medium {{ $config[0] }}">
                                <x-dynamic-component :component="'lucide-' . $config[1]" class="h-3 w-3" />
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex items-center justify-center gap-1">
                                {{-- View --}}
                                <a 
                                    href="{{ route('invoice.show', encrypt($invoice->id)) }}" 
                                    class="h-7 w-7 inline-flex items-center justify-center rounded bg-primary/10 text-primary hover:bg-primary/20 transition-colors"
                                    title="View Invoice"
                                >
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                </a>
                                
                                {{-- Print --}}
                                <button 
                                    type="button"
                                    onclick="window.open('{{ route('invoice.show', encrypt($invoice->id)) }}?print=1', '_blank')"
                                    class="h-7 w-7 inline-flex items-center justify-center rounded bg-muted text-muted-foreground hover:bg-muted/80 transition-colors"
                                    title="Print Invoice"
                                >
                                    <x-lucide-printer class="h-3.5 w-3.5" />
                                </button>
                                
                                {{-- Delete --}}
                                @can('delete invoice')
                                <form action="{{ route('invoice.destroy', encrypt($invoice->id)) }}" method="POST" class="inline" onsubmit="return confirm('Delete this invoice?')">
                                    @csrf
                                    @method('DELETE')
                                    <button 
                                        type="submit"
                                        class="h-7 w-7 inline-flex items-center justify-center rounded bg-red-500/10 text-red-600 hover:bg-red-500/20 transition-colors"
                                        title="Delete Invoice"
                                    >
                                        <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-3 py-12 text-center">
                            <x-lucide-file-x class="h-10 w-10 text-muted-foreground mx-auto mb-3" />
                            <p class="text-sm font-medium text-foreground">No invoices found</p>
                            <p class="text-[11px] text-muted-foreground mt-1">There are no customer invoices to display.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        {{-- No Results Message (for search/filter) --}}
        <div 
            x-show="search !== '' || filterStatus !== ''"
            x-cloak
            class="hidden"
            :class="{ 'hidden': document.querySelectorAll('tbody tr:not([style*=\'display: none\'])').length > 0 }"
        >
            <div class="text-center py-8 border-t border-border">
                <x-lucide-search-x class="h-8 w-8 text-muted-foreground mx-auto mb-2" />
                <p class="text-sm text-muted-foreground">No invoices match your search criteria</p>
            </div>
        </div>
    </x-card>

    {{-- Pagination --}}
    @if($invoices instanceof \Illuminate\Pagination\LengthAwarePaginator && $invoices->hasPages())
    <div class="flex justify-center">
        {{ $invoices->links() }}
    </div>
    @endif
</div>
@endsection