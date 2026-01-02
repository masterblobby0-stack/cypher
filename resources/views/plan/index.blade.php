@extends('layouts.app')

@php
    $currentUser = \Auth::user();
    $isCompany = $currentUser->type == 'company';
@endphp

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
            <li class="text-foreground font-medium">{{ $isCompany ? 'My Plan & Billing' : 'Plans' }}</li>
        </ol>
    </nav>

    @if($isCompany && isset($currentPlan))
        {{-- ==================== COMPANY VIEW ==================== --}}
        
        {{-- Company Status Alert --}}
        @if($currentUser->company_status === 'trial')
            <div class="p-4 rounded-lg bg-blue-500/10 border border-blue-500/20">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg bg-blue-500/20">
                        <x-lucide-clock class="h-5 w-5 text-blue-600" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-blue-700 dark:text-blue-400">
                            You're on a Free Trial
                        </h3>
                        <p class="text-[11px] text-blue-600 dark:text-blue-500">
                            @if($currentUser->trial_ends_at)
                                Your trial ends on {{ $currentUser->trial_ends_at->format('M d, Y') }} 
                                ({{ $currentUser->trialDaysLeft() }} days remaining)
                            @else
                                Trial period active
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded-full bg-blue-500/20 text-blue-700 font-semibold">
                        <x-lucide-sparkles class="h-3 w-3 mr-1" />
                        Trial
                    </span>
                </div>
            </div>
        @elseif($currentUser->company_status === 'suspended')
            <div class="p-4 rounded-lg bg-red-500/10 border border-red-500/20">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg bg-red-500/20">
                        <x-lucide-alert-octagon class="h-5 w-5 text-red-600" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-red-700 dark:text-red-400">
                            Account Suspended
                        </h3>
                        <p class="text-[11px] text-red-600 dark:text-red-500">
                            {{ $currentUser->deactivation_reason ?? 'Please pay your outstanding invoices to restore access.' }}
                        </p>
                    </div>
                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded-full bg-red-500/20 text-red-700 font-semibold">
                        <x-lucide-ban class="h-3 w-3 mr-1" />
                        Suspended
                    </span>
                </div>
            </div>
        @endif

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-3">
                
                {{-- Invoice Statistics Cards --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    <x-card class="p-3">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-primary/10">
                                <x-lucide-file-text class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <p class="text-[9px] text-muted-foreground uppercase">Total Invoices</p>
                                <p class="text-sm font-bold text-foreground">{{ $currentUser->total_invoices_generated ?? 0 }}</p>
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
                                <p class="text-sm font-bold {{ ($currentUser->unpaid_invoices_count ?? 0) > 0 ? 'text-amber-600' : 'text-foreground' }}">
                                    {{ $currentUser->unpaid_invoices_count ?? 0 }}
                                </p>
                            </div>
                        </div>
                    </x-card>
                    
                    <x-card class="p-3 col-span-2">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-red-500/10">
                                <x-lucide-alert-circle class="h-4 w-4 text-red-500" />
                            </div>
                            <div>
                                <p class="text-[9px] text-muted-foreground uppercase">Outstanding Balance</p>
                                <p class="text-sm font-bold {{ ($currentUser->total_outstanding_balance ?? 0) > 0 ? 'text-red-600' : 'text-foreground' }}">
                                    KSH {{ number_format($currentUser->total_outstanding_balance ?? 0, 2) }}
                                </p>
                            </div>
                        </div>
                    </x-card>
                </div>

                {{-- Current Billing Period Estimate --}}
                @if(isset($currentBill))
                <x-card class="p-4">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <div class="p-2 rounded-lg bg-primary/10">
                                <x-lucide-calculator class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-foreground">Current Billing Estimate</h2>
                                <p class="text-[10px] text-muted-foreground">
                                    @if(isset($currentBill['billing_period']))
                                        {{ $currentBill['billing_period']['start']->format('M d') }} - {{ $currentBill['billing_period']['end']->format('M d, Y') }}
                                    @else
                                        {{ now()->subDays(30)->format('M d') }} - {{ now()->format('M d, Y') }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xl font-bold text-primary">KSH {{ number_format($currentBill['total'], 2) }}</p>
                            <p class="text-[10px] text-muted-foreground">Estimated total</p>
                        </div>
                    </div>
                    
                    @if($currentPlan->pricing_type === 'hybrid')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {{-- PPPoE Breakdown --}}
                            <div class="p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/20">
                                <div class="flex items-center gap-2 mb-2">
                                    <x-lucide-router class="h-4 w-4 text-emerald-600" />
                                    <h3 class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">PPPoE Charges</h3>
                                </div>
                                @if(isset($currentBill['breakdown']['pppoe']))
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">Active Clients:</span>
                                            <span class="font-semibold text-foreground">{{ number_format($currentBill['breakdown']['pppoe']['count']) }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">Current Tier:</span>
                                            <span class="font-semibold text-foreground">{{ $currentBill['breakdown']['pppoe']['current_tier'] ?? 'N/A' }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">Rate:</span>
                                            <span class="text-foreground">KSH {{ number_format($currentBill['breakdown']['pppoe']['current_rate'] ?? 0) }}/client</span>
                                        </div>
                                        <div class="pt-1.5 border-t border-emerald-500/20">
                                            <div class="flex justify-between font-bold">
                                                <span>PPPoE Total:</span>
                                                <span class="text-emerald-600">KSH {{ number_format($currentBill['breakdown']['pppoe']['cost'], 2) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <p class="text-muted-foreground text-[11px]">No active PPPoE clients</p>
                                @endif
                            </div>

                            {{-- Hotspot Breakdown --}}
                            <div class="p-3 rounded-lg bg-purple-500/10 border border-purple-500/20">
                                <div class="flex items-center gap-2 mb-2">
                                    <x-lucide-wifi class="h-4 w-4 text-purple-600" />
                                    <h3 class="text-[11px] font-semibold text-purple-700 dark:text-purple-400">Hotspot Commission</h3>
                                </div>
                                @if(isset($currentBill['breakdown']['hotspot']))
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">Total Sales:</span>
                                            <span class="font-semibold text-foreground">KSH {{ number_format($currentBill['breakdown']['hotspot']['sales'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">Commission Rate:</span>
                                            <span class="text-foreground">{{ $currentBill['breakdown']['hotspot']['percentage'] }}%</span>
                                        </div>
                                        @if(isset($currentBill['breakdown']['hotspot']['minimum_applied']) && $currentBill['breakdown']['hotspot']['minimum_applied'])
                                            <div class="p-1.5 rounded bg-amber-500/10 text-amber-700 dark:text-amber-400 text-[10px]">
                                                <x-lucide-info class="h-3 w-3 inline mr-1" />
                                                Minimum KSH 500 applied
                                            </div>
                                        @endif
                                        <div class="pt-1.5 border-t border-purple-500/20">
                                            <div class="flex justify-between font-bold">
                                                <span>Hotspot Total:</span>
                                                <span class="text-purple-600">KSH {{ number_format($currentBill['breakdown']['hotspot']['amount'], 2) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <p class="text-muted-foreground text-[11px]">No hotspot sales this period</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h3 class="text-[11px] font-semibold text-blue-700 dark:text-blue-400">Fixed Monthly Fee</h3>
                                    <p class="text-[10px] text-muted-foreground">Same amount every 30 days</p>
                                </div>
                                <span class="text-xl font-bold text-blue-600">KSH {{ number_format($currentPlan->price, 2) }}</span>
                            </div>
                        </div>
                    @endif
                </x-card>
                @endif

                {{-- Pending Invoices Alert --}}
                @if(isset($pendingInvoices) && $pendingInvoices->count() > 0)
                <div class="p-4 rounded-lg bg-amber-500/10 border border-amber-500/20">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-amber-500/20">
                            <x-lucide-alert-triangle class="h-5 w-5 text-amber-600" />
                        </div>
                        <div class="flex-1">
                            <h3 class="text-sm font-semibold text-amber-700 dark:text-amber-400">
                                You have {{ $pendingInvoices->count() }} pending invoice(s)
                            </h3>
                            <p class="text-[11px] text-amber-600 dark:text-amber-500 mb-3">
                                @if($currentUser->company_status === 'suspended')
                                    Your account is suspended. Pay outstanding invoices to restore access.
                                @else
                                    Please pay your outstanding invoices to avoid service interruption.
                                    @php
                                        $plan = \App\Models\Plan::find($currentUser->plan);
                                        $maxUnpaid = $plan ? ($plan->max_unpaid_invoices ?? 3) : 3;
                                    @endphp
                                    ({{ $maxUnpaid - $pendingInvoices->count() }} invoices remaining before suspension)
                                @endif
                            </p>
                            <div class="space-y-2">
                                @foreach($pendingInvoices->take(3) as $invoice)
                                @php $encryptedInvoiceId = encrypt($invoice->id); @endphp
                                <div class="flex justify-between items-center bg-card rounded-lg p-2.5">
                                    <div>
                                        <span class="text-[11px] font-medium text-foreground">{{ $invoice->invoice_number }}</span>
                                        @if($invoice->invoice_type === 'initial')
                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 ml-1">Setup</span>
                                        @endif
                                        <span class="text-[10px] text-muted-foreground ml-2">Due: {{ $invoice->due_date->format('M d, Y') }}</span>
                                        @if($invoice->isOverdue())
                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 ml-1">Overdue</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-bold text-foreground">KSH {{ number_format($invoice->balance, 2) }}</span>
                                        <x-button size="sm" onclick="payInvoice('{{ $encryptedInvoiceId }}', {{ $invoice->balance }}, '{{ $invoice->invoice_number }}')">
                                            Pay Now
                                        </x-button>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @if($pendingInvoices->count() > 3)
                                <a href="{{ route('invoices.index') }}" class="inline-block mt-2 text-[11px] text-amber-700 hover:underline">
                                    View all {{ $pendingInvoices->count() }} invoices ?
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                {{-- Recent Invoices Table --}}
                <x-card>
                    <div class="p-3 border-b border-border">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <x-lucide-receipt class="h-4 w-4 text-primary" />
                                <h2 class="text-sm font-bold text-foreground">Recent Invoices</h2>
                            </div>
                            <a href="{{ route('invoices.index') }}" class="text-[11px] text-primary hover:underline">View All ?</a>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-[11px]">
                            <thead class="bg-muted/50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Invoice #</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Type</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Period</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Amount</th>
                                    <th class="px-3 py-2 text-center font-medium text-muted-foreground">Status</th>
                                    <th class="px-3 py-2 text-left font-medium text-muted-foreground">Due Date</th>
                                    <th class="px-3 py-2 text-center font-medium text-muted-foreground">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @forelse ($recentInvoices ?? [] as $invoice)
                                    @php $encryptedInvoiceId = encrypt($invoice->id); @endphp
                                    <tr class="hover:bg-muted/30">
                                        <td class="px-3 py-2">
                                            <a href="{{ route('invoices.show', $encryptedInvoiceId) }}" class="text-primary hover:underline font-medium">
                                                {{ $invoice->invoice_number }}
                                            </a>
                                        </td>
                                        <td class="px-3 py-2">
                                            @php
                                                $typeColors = [
                                                    'initial' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                                                    'recurring' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                                    'custom' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
                                                    'adjustment' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                                ];
                                            @endphp
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded font-medium {{ $typeColors[$invoice->invoice_type] ?? $typeColors['recurring'] }}">
                                                {{ ucfirst($invoice->invoice_type ?? 'recurring') }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2">
                                            <span>{{ $invoice->billing_period_start->format('M d') }} - {{ $invoice->billing_period_end->format('M d') }}</span>
                                        </td>
                                        <td class="px-3 py-2">
                                            <span class="font-bold text-foreground">KSH {{ number_format($invoice->total_amount, 2) }}</span>
                                            @if($invoice->balance > 0 && $invoice->balance < $invoice->total_amount)
                                                <span class="text-[9px] text-muted-foreground block">
                                                    Balance: KSH {{ number_format($invoice->balance, 2) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            @php
                                                $statusStyles = [
                                                    'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                                    'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                                    'overdue' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                                    'partial' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                                                    'cancelled' => 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
                                                ];
                                            @endphp
                                            <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded font-medium {{ $statusStyles[$invoice->status] ?? $statusStyles['pending'] }}">
                                                {{ ucfirst($invoice->status) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 {{ $invoice->isOverdue() ? 'text-destructive font-bold' : 'text-foreground' }}">
                                            {{ $invoice->due_date->format('M d, Y') }}
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            @if($invoice->status !== 'paid' && $invoice->status !== 'cancelled')
                                                <x-button size="sm" onclick="payInvoice('{{ $encryptedInvoiceId }}', {{ $invoice->balance }}, '{{ $invoice->invoice_number }}')">
                                                    Pay
                                                </x-button>
                                            @else
                                                <a href="{{ route('invoices.show', $encryptedInvoiceId) }}" class="inline-flex items-center justify-center h-7 px-2 text-[10px] rounded-md border border-input bg-background hover:bg-accent">
                                                    View
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-3 py-8 text-center">
                                            <x-lucide-receipt class="h-8 w-8 text-muted-foreground mx-auto mb-2" />
                                            <p class="text-sm font-medium text-foreground">No invoices yet</p>
                                            <p class="text-[11px] text-muted-foreground">
                                                @if($currentUser->company_status === 'trial')
                                                    Your first invoice will be generated after your trial ends.
                                                @else
                                                    Invoices are generated every 30 days
                                                @endif
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-3">
                {{-- Account Status Card --}}
                <x-card class="p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <x-lucide-shield-check class="h-4 w-4 text-primary" />
                        <h3 class="text-sm font-bold text-foreground">Account Status</h3>
                    </div>
                    <div class="space-y-2">
                        @php
                            $statusColors = [
                                'active' => 'bg-emerald-500/10 text-emerald-600',
                                'trial' => 'bg-blue-500/10 text-blue-600',
                                'suspended' => 'bg-red-500/10 text-red-600',
                                'deactivated' => 'bg-gray-500/10 text-gray-600',
                            ];
                            $statusIcons = [
                                'active' => 'check-circle',
                                'trial' => 'clock',
                                'suspended' => 'pause-circle',
                                'deactivated' => 'x-circle',
                            ];
                        @endphp
                        <div class="flex justify-between items-center p-2.5 {{ $statusColors[$currentUser->company_status] ?? 'bg-muted/50' }} rounded-lg">
                            <span class="text-[11px] font-medium">Status</span>
                            <span class="text-[11px] font-bold flex items-center gap-1">
                                @php $iconName = $statusIcons[$currentUser->company_status] ?? 'help-circle'; @endphp
                                <x-dynamic-component :component="'lucide-' . $iconName" class="h-3 w-3" />
                                {{ ucfirst($currentUser->company_status) }}
                            </span>
                        </div>
                        
                        @if($currentUser->company_status === 'trial' && $currentUser->trial_ends_at)
                            <div class="flex justify-between items-center p-2.5 bg-blue-500/10 rounded-lg">
                                <span class="text-[11px] text-muted-foreground">Trial Ends</span>
                                <span class="text-[11px] font-semibold text-blue-600">{{ $currentUser->trial_ends_at->format('M d, Y') }}</span>
                            </div>
                        @endif
                        
                        <div class="flex justify-between items-center p-2.5 bg-muted/50 rounded-lg">
                            <span class="text-[11px] text-muted-foreground">Company ID</span>
                            <span class="text-[11px] font-mono text-foreground">{{ $currentUser->company_id }}</span>
                        </div>
                        
                        <div class="flex justify-between items-center p-2.5 bg-muted/50 rounded-lg">
                            <span class="text-[11px] text-muted-foreground">Billing Cycle</span>
                            <span class="text-[11px] font-semibold text-foreground">30 Days</span>
                        </div>
                        
                        @if($currentUser->next_invoice_date)
                            <div class="flex justify-between items-center p-2.5 bg-muted/50 rounded-lg">
                                <span class="text-[11px] text-muted-foreground">Next Invoice</span>
                                <span class="text-[11px] font-semibold text-foreground">{{ \Carbon\Carbon::parse($currentUser->next_invoice_date)->format('M d, Y') }}</span>
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- Invoice Limits Warning --}}
                @php
                    $plan = \App\Models\Plan::find($currentUser->plan);
                    $maxUnpaid = $plan ? ($plan->max_unpaid_invoices ?? 3) : 3;
                    $unpaidCount = $currentUser->unpaid_invoices_count ?? 0;
                    $warningThreshold = $maxUnpaid - 1;
                @endphp
                @if($unpaidCount >= $warningThreshold && $unpaidCount < $maxUnpaid)
                    <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20">
                        <div class="flex items-center gap-2 mb-1">
                            <x-lucide-alert-triangle class="h-4 w-4 text-amber-600" />
                            <h4 class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Warning</h4>
                        </div>
                        <p class="text-[10px] text-amber-600 dark:text-amber-500">
                            You have {{ $unpaidCount }} unpaid invoice(s). Your account will be suspended after {{ $maxUnpaid }} unpaid invoices.
                        </p>
                    </div>
                @endif

                {{-- Your Pricing --}}
                <x-card class="p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <x-lucide-info class="h-4 w-4 text-primary" />
                        <h3 class="text-sm font-bold text-foreground">Your Pricing</h3>
                    </div>
                    
                    @if($currentPlan->pricing_type === 'hybrid')
                        <div class="space-y-3">
                            <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg">
                                <div class="flex items-center gap-1.5 mb-2">
                                    <x-lucide-router class="h-3.5 w-3.5 text-emerald-600" />
                                    <h4 class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">PPPoE Pricing</h4>
                                </div>
                                <div class="space-y-1 text-[11px]">
                                    <div class="flex justify-between">
                                        <span class="text-muted-foreground">0-{{ $currentPlan->pppoe_tier1_limit }} clients</span>
                                        <span class="font-semibold text-foreground">KSH {{ $currentPlan->pppoe_rate_tier1 }}/client</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-muted-foreground">{{ $currentPlan->pppoe_tier1_limit }}-{{ $currentPlan->pppoe_tier2_limit ?? 500 }} clients</span>
                                        <span class="font-semibold text-foreground">KSH {{ $currentPlan->pppoe_rate_tier2 }}/client</span>
                                    </div>
                                    @if($currentPlan->pppoe_rate_tier3)
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">{{ $currentPlan->pppoe_tier2_limit ?? 500 }}+ clients</span>
                                            <span class="font-semibold text-foreground">KSH {{ $currentPlan->pppoe_rate_tier3 }}/client</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="p-3 bg-purple-500/10 border border-purple-500/20 rounded-lg">
                                <div class="flex items-center gap-1.5 mb-2">
                                    <x-lucide-wifi class="h-3.5 w-3.5 text-purple-600" />
                                    <h4 class="text-[11px] font-semibold text-purple-700 dark:text-purple-400">Hotspot Commission</h4>
                                </div>
                                <div class="space-y-1 text-[11px]">
                                    <div class="flex justify-between">
                                        <span class="text-muted-foreground">Commission Rate</span>
                                        <span class="font-semibold text-foreground">{{ $currentPlan->hotspot_percentage }}%</span>
                                    </div>
                                    <div class="flex justify-between text-amber-600">
                                        <span>Minimum Charge</span>
                                        <span class="font-semibold">KSH 500</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-4 bg-blue-500/10 border border-blue-500/20 rounded-lg text-center">
                            <x-lucide-credit-card class="h-6 w-6 text-blue-600 mx-auto mb-2" />
                            <p class="text-2xl font-bold text-blue-600">KSH {{ number_format($currentPlan->price) }}</p>
                            <p class="text-[11px] text-muted-foreground">every 30 days</p>
                        </div>
                    @endif
                </x-card>

                {{-- Pricing Calculator --}}
                @if($currentPlan->pricing_type === 'hybrid')
                <x-card class="p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <x-lucide-calculator class="h-4 w-4 text-primary" />
                        <h3 class="text-sm font-bold text-foreground">Estimate Calculator</h3>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <x-label for="calcPppoeCount" class="text-[11px] mb-1">PPPoE Clients</x-label>
                            <x-input type="number" id="calcPppoeCount" value="{{ $currentBill['breakdown']['pppoe']['count'] ?? 50 }}" min="0" />
                        </div>
                        <div>
                            <x-label for="calcHotspotSales" class="text-[11px] mb-1">Hotspot Sales (KSH)</x-label>
                            <x-input type="number" id="calcHotspotSales" value="{{ $currentBill['breakdown']['hotspot']['sales'] ?? 10000 }}" min="0" />
                        </div>
                        <x-button id="calculateBtn" class="w-full">
                            <x-lucide-calculator class="h-4 w-4 mr-2" />
                            Calculate
                        </x-button>
                        <div id="calcResult" class="hidden p-3 bg-muted/50 rounded-lg">
                            <div id="calcBreakdown" class="space-y-1.5 text-[11px]"></div>
                        </div>
                    </div>
                </x-card>
                @endif
            </div>
        </div>

    @elseif (\Auth::user()->type == 'super admin')
        {{-- ==================== SUPER ADMIN VIEW ==================== --}}
        
        {{-- Page Header --}}
        <x-card class="p-3">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-primary/10">
                        <x-lucide-crown class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <h1 class="text-base font-bold text-foreground">Plans Management</h1>
                        <p class="text-[11px] text-muted-foreground">Create and manage subscription plans with trial periods and invoice settings</p>
                    </div>
                </div>
                
                <div class="flex flex-wrap items-center gap-1.5">
                    {{-- Search --}}
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                        <input type="text" id="searchPlan" 
                            class="h-7 w-48 pl-8 pr-3 text-[11px] rounded-md border border-input bg-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                            placeholder="Search plans...">
                    </div>
                    
                    <a href="{{ route('invoices.index') }}" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                        <x-lucide-receipt class="h-3 w-3 mr-1" />
                        All Invoices
                    </a>

                    <button onclick="bulkGenerateInvoices()" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                        <x-lucide-file-plus class="h-3 w-3 mr-1" />
                        Generate Invoices
                    </button>
                    
                    @can('create plan')
                    <x-dialog>
                        <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                            <x-lucide-plus class="h-3 w-3 mr-1" />
                            Create Plan
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                            <x-dialog.header>
                                <x-dialog.title>Create Plan</x-dialog.title>
                                <x-dialog.description>Add a new subscription plan with pricing and trial settings</x-dialog.description>
                            </x-dialog.header>
                            <div class="py-3">
                                @include('plan.create')
                            </div>
                        </x-dialog.content>
                    </x-dialog>
                    @endcan
                </div>
            </div>
        </x-card>

        {{-- Company Status Stats --}}
        @if(isset($companyStats))
        <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-building-2 class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Total Companies</p>
                        <p class="text-sm font-bold text-foreground">{{ $companyStats['total'] }}</p>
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
                        <p class="text-sm font-bold text-emerald-600">{{ $companyStats['active'] }}</p>
                    </div>
                </div>
            </x-card>
            
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-clock class="h-4 w-4 text-blue-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">On Trial</p>
                        <p class="text-sm font-bold text-blue-600">{{ $companyStats['trial'] }}</p>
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
                        <p class="text-sm font-bold text-amber-600">{{ $companyStats['suspended'] }}</p>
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
                        <p class="text-sm font-bold text-red-600">{{ $companyStats['deactivated'] }}</p>
                    </div>
                </div>
            </x-card>
        </div>
        @endif

        {{-- Invoice Stats --}}
        @if(isset($invoiceStats))
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-file-text class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Total Invoices</p>
                        <p class="text-sm font-bold text-foreground">{{ number_format($invoiceStats['total']) }}</p>
                    </div>
                </div>
            </x-card>
            
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-check class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Total Revenue</p>
                        <p class="text-sm font-bold text-emerald-600">KSH {{ number_format($invoiceStats['total_revenue'], 0) }}</p>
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
                        <p class="text-sm font-bold text-amber-600">{{ $invoiceStats['pending'] }}</p>
                    </div>
                </div>
            </x-card>
            
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-red-500/10">
                        <x-lucide-alert-circle class="h-4 w-4 text-red-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Outstanding</p>
                        <p class="text-sm font-bold text-red-600">KSH {{ number_format($invoiceStats['outstanding'], 0) }}</p>
                    </div>
                </div>
            </x-card>
        </div>
        @endif

        {{-- Plan Stats --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-crown class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Total Plans</p>
                        <p class="text-sm font-bold text-foreground">{{ $plans->total() }}</p>
                    </div>
                </div>
            </x-card>
            
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Active Plans</p>
                        <p class="text-sm font-bold text-emerald-600">{{ $plans->where('is_disable', 1)->count() }}</p>
                    </div>
                </div>
            </x-card>
            
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-credit-card class="h-4 w-4 text-blue-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Fixed Price</p>
                        <p class="text-sm font-bold text-blue-600">{{ $plans->where('pricing_type', 'fixed')->count() }}</p>
                    </div>
                </div>
            </x-card>
            
            <x-card class="p-3">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-trending-up class="h-4 w-4 text-purple-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Hybrid</p>
                        <p class="text-sm font-bold text-purple-600">{{ $plans->where('pricing_type', 'hybrid')->count() }}</p>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Plans Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" id="plansGrid">
            @foreach ($plans as $plan)
            <x-card class="plan-card overflow-hidden" data-plan-name="{{ strtolower($plan->name) }}">
                <div class="p-4">
                    {{-- Plan Header --}}
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center text-[11px] px-2.5 py-1 rounded-full bg-primary text-primary-foreground font-semibold">
                            {{ $plan->name }}
                        </span>
                        <div class="flex items-center gap-1">
                            @if($plan->pricing_type === 'hybrid')
                                <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    Hybrid
                                </span>
                            @else
                                <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 font-medium">
                                    Fixed
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Trial & Setup Info --}}
                    <div class="flex items-center gap-2 mb-3 text-[10px]">
                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                            <x-lucide-clock class="h-3 w-3 mr-1" />
                            {{ $plan->trial_days ?? 7 }} days trial
                        </span>
                        @if(($plan->initial_fee ?? 0) > 0)
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                                <x-lucide-banknote class="h-3 w-3 mr-1" />
                                KSH {{ number_format($plan->initial_fee) }} setup
                            </span>
                        @endif
                    </div>

                    {{-- Pricing Display --}}
                    <div class="p-3 bg-muted/50 rounded-lg mb-3">
                        @if($plan->pricing_type === 'fixed')
                            <div class="text-center">
                                <p class="text-2xl font-bold text-foreground">KSH {{ number_format($plan->price) }}</p>
                                <p class="text-[10px] text-muted-foreground">per 30 days</p>
                            </div>
                        @else
                            <div class="space-y-2">
                                <div>
                                    <p class="text-[9px] text-muted-foreground uppercase">PPPoE (Flat Rate by Tier)</p>
                                    <div class="flex justify-between text-[11px]">
                                        <span>Tier 1 (0-{{ $plan->pppoe_tier1_limit }})</span>
                                        <span class="font-bold text-emerald-600">KSH {{ $plan->pppoe_rate_tier1 }}/client</span>
                                    </div>
                                    <div class="flex justify-between text-[11px]">
                                        <span>Tier 2 ({{ $plan->pppoe_tier1_limit }}-{{ $plan->pppoe_tier2_limit ?? 500 }})</span>
                                        <span class="font-bold text-emerald-600">KSH {{ $plan->pppoe_rate_tier2 }}/client</span>
                                    </div>
                                    @if($plan->pppoe_rate_tier3)
                                        <div class="flex justify-between text-[11px]">
                                            <span>Tier 3 ({{ $plan->pppoe_tier2_limit ?? 500 }}+)</span>
                                            <span class="font-bold text-emerald-600">KSH {{ $plan->pppoe_rate_tier3 }}/client</span>
                                        </div>
                                    @endif
                                </div>
                                <hr class="border-border">
                                <div>
                                    <p class="text-[9px] text-muted-foreground uppercase">Hotspot</p>
                                    <div class="flex justify-between text-[11px]">
                                        <span>Commission</span>
                                        <span class="font-bold text-purple-600">{{ $plan->hotspot_percentage }}%</span>
                                    </div>
                                    <div class="flex justify-between text-[11px] text-amber-600">
                                        <span>Minimum</span>
                                        <span class="font-bold">KSH 500</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Features --}}
                    <ul class="space-y-1.5 mb-3 text-[11px]">
                        <li class="flex items-center gap-1.5">
                            <x-lucide-check-circle class="h-3.5 w-3.5 text-emerald-500" />
                            <span>{{ $plan->max_customers == -1 ? 'Unlimited' : number_format($plan->max_customers) }} Customers</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <x-lucide-check-circle class="h-3.5 w-3.5 text-emerald-500" />
                            <span>{{ $plan->trial_days ?? 7 }}-Day Free Trial</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <x-lucide-check-circle class="h-3.5 w-3.5 text-emerald-500" />
                            <span>Auto-suspend after {{ $plan->max_unpaid_invoices ?? 3 }} unpaid invoices</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <x-lucide-check-circle class="h-3.5 w-3.5 text-emerald-500" />
                            <span>{{ $plan->grace_period_days ?? 7 }}-Day Payment Grace Period</span>
                        </li>
                    </ul>

                    {{-- Companies Count --}}
                    @if(isset($plan->companies_count))
                        <div class="flex items-center justify-between py-2 border-t border-border text-[11px]">
                            <span class="text-muted-foreground">Companies</span>
                            <a href="{{ route('plans.companies', $plan->id) }}" class="font-semibold text-primary hover:underline">
                                {{ $plan->companies_count }} companies
                            </a>
                        </div>
                    @endif

                    {{-- Status --}}
                    <div class="flex items-center justify-between py-2 border-t border-border">
                        <span class="text-[11px] text-muted-foreground">Status</span>
                        <form action="{{ route('plans.disable') }}" method="POST">
                            @csrf
                            <input type="hidden" name="id" value="{{ $plan->id }}">
                            <input type="hidden" name="is_disable" value="{{ $plan->is_disable ? 0 : 1 }}">
                            <button type="submit" class="text-[10px] px-2 py-0.5 rounded-full font-medium {{ $plan->is_disable ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' }}">
                                {{ $plan->is_disable ? 'Enabled' : 'Disabled' }}
                            </button>
                        </form>
                    </div>

                    {{-- Actions --}}
                    <div class="flex gap-1.5 pt-2">
                        @can('edit plan')
                        <x-dialog>
                            <x-dialog.trigger class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                                <x-lucide-edit class="h-3 w-3 mr-1" />
                                Edit
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                                <x-dialog.header>
                                    <x-dialog.title>Edit Plan: {{ $plan->name }}</x-dialog.title>
                                    <x-dialog.description>Update plan pricing and settings</x-dialog.description>
                                </x-dialog.header>
                                <div class="py-3">
                                    @include('plan.edit', ['plan' => $plan])
                                </div>
                            </x-dialog.content>
                        </x-dialog>
                        @endcan

                        <button onclick="viewPlanStats({{ $plan->id }}, '{{ $plan->name }}')" class="flex-1 h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                            <x-lucide-bar-chart-3 class="h-3 w-3 mr-1" />
                            Stats
                        </button>

                        @can('delete plan')
                        <form action="{{ route('plans.destroy', $plan->id) }}" method="POST" class="flex-1" onsubmit="return confirm('Delete plan {{ $plan->name }}? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full h-7 text-[10px] px-2 inline-flex items-center justify-center rounded-md border border-destructive text-destructive hover:bg-destructive hover:text-destructive-foreground transition-colors">
                                <x-lucide-trash-2 class="h-3 w-3 mr-1" />
                                Delete
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </x-card>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($plans->hasPages())
        <div class="flex justify-center">
            {{ $plans->links() }}
        </div>
        @endif

        {{-- Pricing Models Info --}}
        <x-card class="p-4">
            <div class="flex items-center gap-2 mb-3">
                <x-lucide-info class="h-4 w-4 text-primary" />
                <h3 class="text-sm font-bold text-foreground">Billing System Overview</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="p-3 bg-blue-500/10 border border-blue-500/20 rounded-lg">
                    <h4 class="text-[11px] font-semibold text-blue-700 dark:text-blue-400 mb-1">Trial Period</h4>
                    <p class="text-[11px] text-muted-foreground">New companies get a configurable free trial. After trial ends, an initial invoice is generated.</p>
                </div>
                <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-lg">
                    <h4 class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 mb-1">Invoice-Based Billing</h4>
                    <p class="text-[11px] text-muted-foreground">Companies are billed via invoices every 30 days. Auto-suspension after X unpaid invoices.</p>
                </div>
                <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg">
                    <h4 class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Hybrid Pricing</h4>
                    <p class="text-[11px] text-muted-foreground">PPPoE: Flat rate based on tier (not cumulative). Hotspot: % commission with KSH 500 minimum.</p>
                </div>
            </div>
        </x-card>
    @endif
</div>
@endsection

@if($isCompany && isset($currentPlan))
@push('scripts')
<script>
    const currentPlan = @json($currentPlan);
    const HOTSPOT_MINIMUM = 500;

    function payInvoice(encryptedId, amount, invoiceNumber) {
        Swal.fire({
            title: "Pay Invoice",
            html: `
                <div class="text-left">
                    <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 mb-4">
                        <div class="flex justify-between mb-2">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Invoice:</span>
                            <span class="text-sm font-bold">${invoiceNumber}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Amount Due:</span>
                            <span class="text-lg font-bold text-blue-600">KSH ${amount.toLocaleString()}</span>
                        </div>
                    </div>
                    <label class="block text-sm font-medium mb-1">M-Pesa Phone Number</label>
                    <input id="swal-input-phone" class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-blue-500" placeholder="07XXXXXXXX or 01XXXXXXXX">
                    <p class="text-xs text-gray-500 mt-1">You'll receive an STK push on this number</p>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: "Pay Now",
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            preConfirm: () => {
                const phone = document.getElementById('swal-input-phone').value;
                if (!phone.match(/^07\d{8}$/) && !phone.match(/^01\d{8}$/)) {
                    Swal.showValidationMessage('Enter a valid phone number (07XXXXXXXX or 01XXXXXXXX)');
                    return false;
                }
                return phone;
            }
        }).then((result) => {
            if (result.isConfirmed) initiateInvoicePayment(encryptedId, result.value);
        });
    }

    function initiateInvoicePayment(encryptedId, phone) {
        Swal.fire({
            title: "Processing...",
            html: "Initiating M-Pesa payment request...",
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch(`/invoices/${encryptedId}/pay-mpesa`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ phone })
        })
        .then(r => r.json())
        .then(response => {
            if (response.success) {
                Swal.fire({
                    title: "STK Push Sent!",
                    html: `
                        <div class="text-center">
                            <div class="animate-pulse mb-4">
                                <svg class="h-16 w-16 mx-auto text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <p class="text-gray-600">Check your phone and enter your M-Pesa PIN</p>
                            <p class="text-sm text-gray-500 mt-2">Amount: <strong>KSH ${response.amount.toLocaleString()}</strong></p>
                        </div>
                    `,
                    showConfirmButton: false,
                    allowOutsideClick: false
                });
                pollInvoicePayment(response.invoice_id, response.checkoutRequestID);
            } else {
                Swal.fire("Error", response.message || "Failed to initiate payment", "error");
            }
        })
        .catch(() => Swal.fire("Error", "Something went wrong. Please try again.", "error"));
    }

    function pollInvoicePayment(encryptedId, checkoutId) {
        let attempts = 0;
        const maxAttempts = 24; // 2 minutes total
        
        const interval = setInterval(() => {
            attempts++;
            
            if (attempts > maxAttempts) {
                clearInterval(interval);
                Swal.fire({
                    icon: "warning",
                    title: "Timeout",
                    text: "Could not verify payment. Please check your M-Pesa messages or try again.",
                    confirmButtonColor: '#3b82f6'
                });
                return;
            }

            fetch(`/invoices/${encryptedId}/verify`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ ref: checkoutId })
            })
            .then(r => r.json())
            .then(response => {
                if (response.status === 'confirmed') {
                    clearInterval(interval);
                    Swal.fire({
                        icon: "success",
                        title: "Payment Successful!",
                        text: "Your invoice has been paid. Thank you!",
                        confirmButtonColor: '#10b981'
                    }).then(() => window.location.reload());
                } else if (['cancelled', 'failed'].includes(response.status)) {
                    clearInterval(interval);
                    Swal.fire({
                        icon: "error",
                        title: "Payment Cancelled",
                        text: "The payment was cancelled or failed. Please try again.",
                        confirmButtonColor: '#ef4444'
                    });
                } else if (response.status === 'insufficient_funds') {
                    clearInterval(interval);
                    Swal.fire({
                        icon: "error",
                        title: "Insufficient Funds",
                        text: "Your M-Pesa account has insufficient funds.",
                        confirmButtonColor: '#ef4444'
                    });
                }
            })
            .catch(console.error);
        }, 5000);
    }

    // Pricing Calculator
    document.getElementById('calculateBtn')?.addEventListener('click', function() {
        const pppoeCount = parseInt(document.getElementById('calcPppoeCount').value) || 0;
        const hotspotSales = parseFloat(document.getElementById('calcHotspotSales').value) || 0;

        const tier1Limit = {{ $currentPlan->pppoe_tier1_limit ?? 100 }};
        const tier2Limit = {{ $currentPlan->pppoe_tier2_limit ?? 500 }};
        const tier1Rate = {{ $currentPlan->pppoe_rate_tier1 ?? 23 }};
        const tier2Rate = {{ $currentPlan->pppoe_rate_tier2 ?? 20 }};
        const tier3Rate = {{ $currentPlan->pppoe_rate_tier3 ?? 15 }};
        const hotspotPercentage = {{ $currentPlan->hotspot_percentage ?? 5 }};

        // Flat rate calculation based on tier
        let pppoeCost = 0;
        let pppoeDescription = '';
        
        if (pppoeCount === 0) {
            pppoeCost = 0;
            pppoeDescription = 'No clients';
        } else if (pppoeCount <= tier1Limit) {
            pppoeCost = pppoeCount * tier1Rate;
            pppoeDescription = `${pppoeCount} × KSH ${tier1Rate} (Tier 1)`;
        } else if (pppoeCount <= tier2Limit) {
            pppoeCost = pppoeCount * tier2Rate;
            pppoeDescription = `${pppoeCount} × KSH ${tier2Rate} (Tier 2)`;
        } else {
            pppoeCost = pppoeCount * tier3Rate;
            pppoeDescription = `${pppoeCount} × KSH ${tier3Rate} (Tier 3)`;
        }

        let hotspotCommission = (hotspotSales * hotspotPercentage) / 100;
        let hotspotCost = hotspotSales > 0 ? Math.max(hotspotCommission, HOTSPOT_MINIMUM) : 0;
        const total = pppoeCost + hotspotCost;

        let hotspotNote = '';
        if (hotspotSales > 0 && hotspotCommission < HOTSPOT_MINIMUM) {
            hotspotNote = '<div class="text-[10px] text-amber-600 py-1">* Minimum KSH 500 applied</div>';
        }

        document.getElementById('calcBreakdown').innerHTML = `
            <div class="flex justify-between py-1 border-b border-border">
                <span>PPPoE</span>
                <span class="font-bold">KSH ${pppoeCost.toLocaleString()}</span>
            </div>
            <div class="text-[10px] text-muted-foreground pb-1">${pppoeDescription}</div>
            <div class="flex justify-between py-1 border-b border-border">
                <span>Hotspot (${hotspotPercentage}%)</span>
                <span class="font-bold">KSH ${hotspotCost.toLocaleString()}</span>
            </div>
            ${hotspotNote}
            <div class="flex justify-between py-2 border-t-2 border-border mt-2">
                <span class="font-bold">Total</span>
                <span class="font-bold text-primary text-lg">KSH ${total.toLocaleString()}</span>
            </div>
        `;
        document.getElementById('calcResult').classList.remove('hidden');
    });
</script>
@endpush
@endif

@if(\Auth::user()->type == 'super admin')
@push('scripts')
<script>
    // Search plans
    document.getElementById('searchPlan')?.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        document.querySelectorAll('.plan-card').forEach(card => {
            card.style.display = card.dataset.planName.includes(searchTerm) ? '' : 'none';
        });
    });

    // View plan statistics
    function viewPlanStats(planId, planName) {
        Swal.fire({
            title: 'Loading...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch(`/plan/${planId}/statistics`)
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    const stats = response.data;
                    Swal.fire({
                        title: `${planName} Statistics`,
                        html: `
                            <div class="text-left space-y-3">
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="p-3 bg-gray-100 dark:bg-gray-800 rounded-lg">
                                        <p class="text-xs text-gray-500">Total Companies</p>
                                        <p class="text-xl font-bold">${stats.total_companies}</p>
                                    </div>
                                    <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-lg">
                                        <p class="text-xs text-green-600">Active</p>
                                        <p class="text-xl font-bold text-green-700">${stats.active_companies}</p>
                                    </div>
                                    <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                                        <p class="text-xs text-blue-600">On Trial</p>
                                        <p class="text-xl font-bold text-blue-700">${stats.trial_companies}</p>
                                    </div>
                                    <div class="p-3 bg-amber-100 dark:bg-amber-900/30 rounded-lg">
                                        <p class="text-xs text-amber-600">Suspended</p>
                                        <p class="text-xl font-bold text-amber-700">${stats.suspended_companies}</p>
                                    </div>
                                </div>
                                <hr class="my-3">
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Total Invoices:</span>
                                        <span class="font-bold">${stats.total_invoices}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Total Revenue:</span>
                                        <span class="font-bold text-green-600">KSH ${stats.total_revenue.toLocaleString()}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Outstanding:</span>
                                        <span class="font-bold text-red-600">KSH ${stats.outstanding_balance.toLocaleString()}</span>
                                    </div>
                                </div>
                            </div>
                        `,
                        confirmButtonText: 'Close',
                        confirmButtonColor: '#3b82f6'
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Failed to load statistics', 'error'));
    }

    // Bulk generate invoices
    function bulkGenerateInvoices() {
        Swal.fire({
            title: 'Generate Monthly Invoices',
            text: 'This will generate invoices for all active companies due for billing. Continue?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Generate',
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Generating...',
                    html: 'Please wait while invoices are being generated...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                fetch('{{ route("invoices.bulk-generate") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(r => r.json())
                .then(response => {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Invoices Generated',
                            html: `
                                <div class="text-left">
                                    <p><strong>${response.generated}</strong> invoices generated</p>
                                    <p><strong>${response.skipped}</strong> skipped (already billed this month)</p>
                                    ${response.errors.length > 0 ? `<p class="text-red-600"><strong>${response.errors.length}</strong> errors</p>` : ''}
                                </div>
                            `,
                            confirmButtonColor: '#10b981'
                        }).then(() => window.location.reload());
                    } else {
                        Swal.fire('Error', response.message || 'Failed to generate invoices', 'error');
                    }
                })
                .catch(() => Swal.fire('Error', 'Something went wrong', 'error'));
            }
        });
    }
</script>
@endpush
@endif