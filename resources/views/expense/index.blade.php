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
            <li class="text-foreground font-medium">Expenses</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground">Expense Management</h1>
            <p class="text-[11px] text-muted-foreground">Track income, expenses and financial statistics</p>
        </div>
        @can('create expense')
        <x-dialog>
            <x-dialog.trigger class="h-8 px-3 text-[11px] inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                <x-lucide-plus class="h-3 w-3 mr-1" />Create Expense
            </x-dialog.trigger>
            <x-dialog.content class="sm:max-w-lg">
                <x-dialog.header>
                    <x-dialog.title>Create Expense</x-dialog.title>
                    <x-dialog.description>Add a new expense record</x-dialog.description>
                </x-dialog.header>
                @include('expense.create')
            </x-dialog.content>
        </x-dialog>
        @endcan
    </div>

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        {{-- Total Balance --}}
        <x-card class="p-3">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase tracking-wider">Total Balance</p>
                    <p class="text-xl font-bold text-foreground mt-1">
                        {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($balance) }}
                    </p>
                    <p class="text-[10px] text-muted-foreground mt-0.5">Available funds</p>
                </div>
                <div class="p-2.5 rounded-lg bg-primary/10">
                    <x-lucide-wallet class="h-5 w-5 text-primary" />
                </div>
            </div>
        </x-card>

        {{-- Total Income --}}
        <x-card class="p-3">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase tracking-wider">Total Income</p>
                    <p class="text-xl font-bold text-emerald-600 mt-1">
                        {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($totalIncome) }}
                    </p>
                    <p class="text-[10px] text-muted-foreground mt-0.5">All time earnings</p>
                </div>
                <div class="p-2.5 rounded-lg bg-emerald-500/10">
                    <x-lucide-trending-up class="h-5 w-5 text-emerald-500" />
                </div>
            </div>
        </x-card>

        {{-- Total Expenses --}}
        <x-card class="p-3">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase tracking-wider">Total Expenses</p>
                    <p class="text-xl font-bold text-red-600 mt-1">
                        {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($totalExpenses) }}
                    </p>
                    <p class="text-[10px] text-muted-foreground mt-0.5">All time spending</p>
                </div>
                <div class="p-2.5 rounded-lg bg-red-500/10">
                    <x-lucide-trending-down class="h-5 w-5 text-red-500" />
                </div>
            </div>
        </x-card>
    </div>

    {{-- Statistics Chart --}}
    <x-card class="overflow-hidden">
        <div class="p-3 border-b border-border">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-indigo-500/10">
                        <x-lucide-bar-chart-3 class="h-4 w-4 text-indigo-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Financial Statistics</h5>
                        <p class="text-[9px] text-muted-foreground">Monthly income vs expenses</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 text-[10px]">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-indigo-400"></span>
                        <span class="text-muted-foreground">Income</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-indigo-600"></span>
                        <span class="text-muted-foreground">Expenses</span>
                    </span>
                </div>
            </div>
        </div>
        <div class="p-3">
            <div id="expensesChart" style="width: 100%; min-height: 280px;"></div>
        </div>
    </x-card>

    {{-- Main Content Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
        {{-- Expenses Table --}}
        <div class="xl:col-span-2">
            <x-card>
                <div class="p-3 border-b border-border flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-red-500/10">
                            <x-lucide-receipt class="h-4 w-4 text-red-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Expense History</h5>
                            <p class="text-[9px] text-muted-foreground">Recent expense records</p>
                        </div>
                    </div>
                    <span class="text-[10px] px-2 py-1 rounded-md bg-muted text-muted-foreground">
                        {{ $expenses->total() }} records
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">ID</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Name</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Amount</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Date</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Category</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Payment</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse($expenses as $expense)
                            <tr class="hover:bg-muted/30">
                                <td class="px-3 py-2.5">
                                    <span class="font-mono text-muted-foreground">#{{ $expense->expense_id }}</span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="font-medium text-foreground">{{ $expense->title }}</span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="font-semibold text-red-600">
                                        {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($expense->amount) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-muted-foreground">{{ $expense->date }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-medium">
                                        {{ $expense->category }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 border border-blue-200 dark:border-blue-800 font-medium">
                                        {{ $expense->payment_method }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-1">
                                        {{-- Edit Dialog --}}
                                        <x-dialog>
                                            <x-dialog.trigger class="p-1.5 rounded-md hover:bg-muted text-muted-foreground hover:text-primary transition-colors">
                                                <x-lucide-pencil class="h-3.5 w-3.5" />
                                            </x-dialog.trigger>
                                            <x-dialog.content class="sm:max-w-lg">
                                                <x-dialog.header>
                                                    <x-dialog.title>Edit Expense #{{ $expense->expense_id }}</x-dialog.title>
                                                    <x-dialog.description>Update expense details</x-dialog.description>
                                                </x-dialog.header>
                                                @include('expense.edit', [
                                                    'expense' => $expense,
                                                    'category' => $category ?? [],
                                                    'payment' => $payment ?? [],
                                                ])
                                            </x-dialog.content>
                                        </x-dialog>

                                        @can('delete expense')
                                        <form action="{{ route('expense.destroy', $expense->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Delete this expense?')" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-muted-foreground hover:text-red-500 transition-colors">
                                                <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                        @endcan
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
                                        <p class="text-muted-foreground text-[11px]">No expenses found</p>
                                        @can('create expense')
                                        <p class="text-[10px] text-muted-foreground mt-1">Click "Create Expense" to add one</p>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($expenses->hasPages())
                <div class="p-3 border-t border-border">
                    {{ $expenses->links() }}
                </div>
                @endif
            </x-card>
        </div>

        {{-- Attachments Sidebar --}}
        <div class="xl:col-span-1">
            <x-card class="h-full flex flex-col">
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-purple-500/10">
                            <x-lucide-paperclip class="h-4 w-4 text-purple-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Attachments</h5>
                            <p class="text-[9px] text-muted-foreground">Expense receipts & files</p>
                        </div>
                    </div>
                </div>

                <div class="p-3 flex-1 overflow-y-auto max-h-[500px]">
                    @forelse($attachments as $attachment)
                    <div class="p-2.5 rounded-lg bg-muted/50 hover:bg-muted transition-colors mb-2 last:mb-0">
                        <div class="flex items-start gap-2.5">
                            <div class="p-2 rounded-md bg-background border border-border flex-shrink-0">
                                @php
                                    $ext = strtolower($attachment->file_type);
                                    $icon = match(true) {
                                        in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) => 'image',
                                        in_array($ext, ['pdf']) => 'file-text',
                                        in_array($ext, ['doc', 'docx']) => 'file-type',
                                        in_array($ext, ['xls', 'xlsx']) => 'table',
                                        default => 'file'
                                    };
                                @endphp
                                <x-dynamic-component :component="'lucide-' . $icon" class="h-4 w-4 text-muted-foreground" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-medium text-foreground truncate" title="{{ basename($attachment->file_path) }}">
                                    {{ Str::limit(basename($attachment->file_path), 25) }}
                                </p>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 border border-purple-200 dark:border-purple-800 font-medium uppercase">
                                        {{ $attachment->file_type }}
                                    </span>
                                    <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank" class="text-[9px] text-primary hover:underline">
                                        View
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="flex flex-col items-center justify-center py-8 text-center">
                        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                            <x-lucide-file-x class="h-6 w-6 text-muted-foreground" />
                        </div>
                        <p class="text-[11px] text-muted-foreground">No attachments</p>
                    </div>
                    @endforelse
                </div>

                @if($attachments->hasPages())
                <div class="p-3 border-t border-border">
                    {{ $attachments->links() }}
                </div>
                @endif
            </x-card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const currencySymbol = @json($admin_payment_setting['currency_symbol'] ?? 'Ksh');
    const yearlySales = @json($yearlySales);
    const yearlyExpenses = @json($yearlyExpenses);
    
    // Calculate dynamic max for y-axis
    const allValues = [...yearlySales, ...yearlyExpenses];
    const maxValue = Math.max(...allValues, 0);
    const yAxisMax = Math.ceil(maxValue * 1.2 / 100) * 100 || 1200;
    
    const expensesChartEl = document.getElementById("expensesChart");
    if (expensesChartEl && typeof ApexCharts !== 'undefined') {
        const options = {
            series: [
                {
                    name: "Income",
                    data: yearlySales
                },
                {
                    name: "Expenses",
                    data: yearlyExpenses
                }
            ],
            chart: {
                type: "bar",
                height: 280,
                toolbar: { show: false },
                fontFamily: 'inherit'
            },
            colors: ["#A5B4FC", "#6366F1"],
            plotOptions: {
                bar: {
                    columnWidth: "45%",
                    borderRadius: 4
                }
            },
            grid: {
                show: true,
                borderColor: "#E5E7EB",
                strokeDashArray: 4,
                padding: { left: 10, right: 10 }
            },
            dataLabels: { enabled: false },
            stroke: {
                width: 2,
                show: true,
                colors: ["transparent"]
            },
            xaxis: {
                categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
                axisTicks: { show: false },
                axisBorder: { show: false },
                labels: {
                    style: {
                        colors: "#6B7280",
                        fontSize: "10px"
                    }
                }
            },
            yaxis: {
                tickAmount: 5,
                max: yAxisMax,
                min: 0,
                labels: {
                    formatter: (val) => currencySymbol + ' ' + val.toLocaleString(),
                    style: {
                        colors: "#6B7280",
                        fontSize: "10px"
                    }
                }
            },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: (val) => currencySymbol + ' ' + val.toLocaleString()
                }
            },
            legend: { show: false }
        };
        
        const chart = new ApexCharts(expensesChartEl, options);
        chart.render();
    }
});
</script>
@endpush