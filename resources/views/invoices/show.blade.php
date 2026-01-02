@extends('layouts.app')

@php
    $encryptedId = encrypt($invoice->id);
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-3">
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
                <a href="{{ route('invoices.index') }}" class="text-muted-foreground hover:text-foreground">Invoices</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">{{ $invoice->invoice_number }}</li>
        </ol>
    </nav>

    {{-- Back Button --}}
    <a href="{{ route('invoices.index') }}" class="inline-flex items-center text-[11px] text-primary hover:text-primary/80 transition-colors">
        <x-lucide-arrow-left class="h-3.5 w-3.5 mr-1" />
        Back to Invoices
    </a>

    {{-- Main Invoice Card --}}
    <x-card class="p-4 md:p-6">
        {{-- Invoice Header --}}
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="p-2 rounded-lg bg-primary/10">
                        <x-lucide-receipt class="h-5 w-5 text-primary" />
                    </div>
                    <h1 class="text-lg font-bold text-foreground">{{ $invoice->invoice_number }}</h1>
                </div>
                <p class="text-[11px] text-muted-foreground">
                    Billing Period: {{ $invoice->billing_period_start->format('M d, Y') }} - {{ $invoice->billing_period_end->format('M d, Y') }}
                    <span class="text-[10px]">(30 days)</span>
                </p>
            </div>
            
            {{-- Status Badge --}}
            @php
                $statusStyles = [
                    'draft' => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
                    'pending' => 'bg-amber-100 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800',
                    'partially_paid' => 'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800',
                    'paid' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800',
                    'overdue' => 'bg-red-100 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800',
                    'cancelled' => 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-gray-800 dark:text-gray-500 dark:border-gray-700',
                ];
                $statusIcons = [
                    'draft' => 'file-edit',
                    'pending' => 'clock',
                    'partially_paid' => 'credit-card',
                    'paid' => 'check-circle',
                    'overdue' => 'alert-circle',
                    'cancelled' => 'x-circle',
                ];
            @endphp
            <span class="inline-flex items-center px-3 py-1.5 text-[11px] font-medium rounded-full border {{ $statusStyles[$invoice->status] ?? $statusStyles['pending'] }}">
                <x-dynamic-component :component="'lucide-' . ($statusIcons[$invoice->status] ?? 'help-circle')" class="h-3.5 w-3.5 mr-1.5" />
                {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}
            </span>
        </div>

        {{-- Company & Invoice Info --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 pb-6 border-b border-border">
            <div class="p-3 bg-muted/30 rounded-lg">
                <h3 class="text-[10px] font-medium text-muted-foreground uppercase tracking-wide mb-2">Bill To</h3>
                <p class="text-sm font-semibold text-foreground">{{ $invoice->company->name ?? 'N/A' }}</p>
                <p class="text-[11px] text-muted-foreground">{{ $invoice->company->email ?? '' }}</p>
                <p class="text-[11px] text-muted-foreground">Company ID: {{ $invoice->company->company_id ?? 'N/A' }}</p>
            </div>
            <div class="p-3 bg-muted/30 rounded-lg md:text-right">
                <h3 class="text-[10px] font-medium text-muted-foreground uppercase tracking-wide mb-2">Invoice Details</h3>
                <p class="text-[11px] text-muted-foreground">
                    <span class="font-medium text-foreground">Issue Date:</span> {{ $invoice->created_at->format('M d, Y') }}
                </p>
                <p class="text-[11px] text-muted-foreground">
                    <span class="font-medium text-foreground">Due Date:</span> 
                    <span class="{{ $invoice->isOverdue() ? 'text-destructive font-bold' : '' }}">
                        {{ $invoice->due_date->format('M d, Y') }}
                    </span>
                </p>
                <p class="text-[11px] text-muted-foreground">
                    <span class="font-medium text-foreground">Plan:</span> {{ $invoice->plan->name ?? 'N/A' }}
                </p>
            </div>
        </div>

        {{-- Invoice Breakdown --}}
        <div class="mb-6">
            <h3 class="text-sm font-semibold text-foreground mb-3 flex items-center gap-2">
                <x-lucide-list class="h-4 w-4 text-primary" />
                Billing Breakdown
            </h3>
            
            <div class="overflow-x-auto">
                <table class="w-full text-[11px]">
                    <thead>
                        <tr class="border-b border-border">
                            <th class="text-left py-2.5 px-3 font-medium text-muted-foreground">Description</th>
                            <th class="text-right py-2.5 px-3 font-medium text-muted-foreground">Details</th>
                            <th class="text-right py-2.5 px-3 font-medium text-muted-foreground">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @if($invoice->fixed_amount > 0)
                        {{-- Fixed Price --}}
                        <tr>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-blue-500/10 flex items-center justify-center">
                                        <x-lucide-credit-card class="h-3.5 w-3.5 text-blue-600" />
                                    </div>
                                    <span class="font-medium text-foreground">Fixed Monthly Fee</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-right text-muted-foreground">
                                Flat rate per 30 days
                            </td>
                            <td class="py-3 px-3 text-right font-semibold text-foreground">
                                KSH {{ number_format($invoice->fixed_amount, 2) }}
                            </td>
                        </tr>
                        @endif

                        @if($invoice->pppoe_amount > 0)
                        {{-- PPPoE Charges --}}
                        <tr>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-emerald-500/10 flex items-center justify-center">
                                        <x-lucide-router class="h-3.5 w-3.5 text-emerald-600" />
                                    </div>
                                    <span class="font-medium text-foreground">PPPoE Clients</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-right text-muted-foreground">
                                {{ number_format($invoice->pppoe_client_count) }} clients
                                @if($invoice->breakdown && isset($invoice->breakdown['pppoe']))
                                    <br><span class="text-[10px]">{{ $invoice->breakdown['pppoe']['calculation'] ?? '' }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-semibold text-foreground">
                                KSH {{ number_format($invoice->pppoe_amount, 2) }}
                            </td>
                        </tr>
                        @endif

                        @if($invoice->hotspot_amount > 0 || $invoice->hotspot_sales > 0)
                        {{-- Hotspot Commission --}}
                        <tr>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-purple-500/10 flex items-center justify-center">
                                        <x-lucide-wifi class="h-3.5 w-3.5 text-purple-600" />
                                    </div>
                                    <span class="font-medium text-foreground">Hotspot Commission</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-right text-muted-foreground">
                                {{ $invoice->hotspot_percentage }}% of KSH {{ number_format($invoice->hotspot_sales, 2) }}
                                @if($invoice->hotspot_commission < $invoice->hotspot_minimum && $invoice->hotspot_sales > 0)
                                    <br><span class="text-[10px] text-amber-600">(Min KSH {{ number_format($invoice->hotspot_minimum) }} applied)</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-semibold text-foreground">
                                KSH {{ number_format($invoice->hotspot_amount, 2) }}
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Totals --}}
        <div class="border-t border-border pt-4">
            <div class="flex flex-col items-end space-y-1.5">
                <div class="flex justify-between w-full md:w-1/2 lg:w-1/3 text-[11px]">
                    <span class="text-muted-foreground">Subtotal:</span>
                    <span class="font-medium text-foreground">KSH {{ number_format($invoice->subtotal, 2) }}</span>
                </div>
                @if($invoice->tax > 0)
                <div class="flex justify-between w-full md:w-1/2 lg:w-1/3 text-[11px]">
                    <span class="text-muted-foreground">Tax:</span>
                    <span class="font-medium text-foreground">KSH {{ number_format($invoice->tax, 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between w-full md:w-1/2 lg:w-1/3 text-sm border-t border-border pt-2">
                    <span class="font-semibold text-foreground">Total:</span>
                    <span class="font-bold text-primary">KSH {{ number_format($invoice->total_amount, 2) }}</span>
                </div>
                @if($invoice->amount_paid > 0)
                <div class="flex justify-between w-full md:w-1/2 lg:w-1/3 text-[11px] text-emerald-600">
                    <span>Amount Paid:</span>
                    <span class="font-medium">- KSH {{ number_format($invoice->amount_paid, 2) }}</span>
                </div>
                @endif
                @if($invoice->balance > 0)
                <div class="flex justify-between w-full md:w-1/2 lg:w-1/3 text-sm">
                    <span class="font-semibold text-foreground">Balance Due:</span>
                    <span class="font-bold {{ $invoice->isOverdue() ? 'text-destructive' : 'text-amber-600' }}">
                        KSH {{ number_format($invoice->balance, 2) }}
                    </span>
                </div>
                @endif
            </div>
        </div>

        {{-- Payment Info (if paid) --}}
        @if($invoice->status === 'paid')
        <div class="mt-4 p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-full bg-emerald-500/20">
                    <x-lucide-check-circle class="h-5 w-5 text-emerald-600" />
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Payment Received</p>
                    <p class="text-[10px] text-emerald-600 dark:text-emerald-500">
                        Paid on {{ $invoice->paid_date ? $invoice->paid_date->format('M d, Y') : 'N/A' }}
                        via {{ ucfirst($invoice->payment_method ?? 'N/A') }}
                        @if($invoice->payment_reference)
                            (Ref: {{ $invoice->payment_reference }})
                        @endif
                    </p>
                </div>
            </div>
        </div>
        @endif

        {{-- Actions --}}
        <div class="mt-6 flex flex-wrap gap-2">
            @if($invoice->status !== 'paid' && $invoice->status !== 'cancelled')
            <x-button onclick="payInvoice('{{ $encryptedId }}', {{ $invoice->balance }}, '{{ $invoice->invoice_number }}')">
                <x-lucide-credit-card class="h-4 w-4 mr-2" />
                Pay Now - KSH {{ number_format($invoice->balance) }}
            </x-button>
            @endif

            <a href="{{ route('invoices.download', $encryptedId) }}" class="inline-flex items-center justify-center h-9 px-4 text-[11px] font-medium rounded-md border border-input bg-background hover:bg-accent transition-colors">
                <x-lucide-download class="h-4 w-4 mr-2" />
                Download PDF
            </a>

            @if(Auth::user()->type === 'super admin' && $invoice->status !== 'paid' && $invoice->status !== 'cancelled')
            <form action="{{ route('invoices.cancel', $encryptedId) }}" method="POST" class="inline" onsubmit="return confirm('Cancel this invoice?')">
                @csrf
                <x-button type="submit" variant="outline" class="border-destructive text-destructive hover:bg-destructive hover:text-destructive-foreground">
                    <x-lucide-x-circle class="h-4 w-4 mr-2" />
                    Cancel Invoice
                </x-button>
            </form>
            @endif
        </div>

        {{-- Notes --}}
        @if($invoice->notes)
        <div class="mt-4 p-3 bg-muted/50 rounded-lg">
            <h4 class="text-[11px] font-medium text-foreground mb-1 flex items-center gap-1.5">
                <x-lucide-sticky-note class="h-3.5 w-3.5 text-muted-foreground" />
                Notes
            </h4>
            <p class="text-[11px] text-muted-foreground">{{ $invoice->notes }}</p>
        </div>
        @endif
    </x-card>

    {{-- Pricing Info Card --}}
    <x-card class="p-4">
        <div class="flex items-center gap-2 mb-3">
            <x-lucide-info class="h-4 w-4 text-primary" />
            <h3 class="text-sm font-bold text-foreground">Pricing Information</h3>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg">
                <div class="flex items-center gap-1.5 mb-1">
                    <x-lucide-router class="h-3.5 w-3.5 text-emerald-600" />
                    <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">PPPoE Pricing</span>
                </div>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-500">
                    0-100 clients: KSH 23/client<br>
                    100+ clients: KSH 20/client
                </p>
            </div>
            <div class="p-3 bg-purple-500/10 border border-purple-500/20 rounded-lg">
                <div class="flex items-center gap-1.5 mb-1">
                    <x-lucide-wifi class="h-3.5 w-3.5 text-purple-600" />
                    <span class="text-[11px] font-semibold text-purple-700 dark:text-purple-400">Hotspot Commission</span>
                </div>
                <p class="text-[11px] text-purple-600 dark:text-purple-500">
                    {{ $invoice->hotspot_percentage }}% of sales<br>
                    Minimum: KSH 500 (if sales > 0)
                </p>
            </div>
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
function payInvoice(encryptedId, amount, invoiceNumber) {
    Swal.fire({
        title: "Pay Invoice",
        html: `
            <div class="text-left">
                <div class="p-3 rounded-lg bg-primary/10 border border-primary/20 mb-4">
                    <div class="flex justify-between mb-2">
                        <span class="text-xs text-muted-foreground">Invoice:</span>
                        <span class="text-xs font-bold">${invoiceNumber}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-muted-foreground">Amount Due:</span>
                        <span class="text-lg font-bold text-primary">KSH ${amount.toLocaleString()}</span>
                    </div>
                </div>
                <label class="block text-xs font-medium mb-1">M-Pesa Number</label>
                <input id="swal-input-phone" class="w-full h-9 px-3 text-sm border rounded-md" placeholder="07XXXXXXXX">
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: "Pay Now",
        confirmButtonColor: 'hsl(var(--primary))',
        cancelButtonColor: 'hsl(var(--muted))',
        preConfirm: () => {
            const phone = document.getElementById('swal-input-phone').value;
            if (!phone.match(/^07\d{8}$/) && !phone.match(/^01\d{8}$/)) {
                Swal.showValidationMessage('Enter valid phone (07XXXXXXXX)');
                return false;
            }
            return phone;
        }
    }).then((result) => {
        if (result.isConfirmed) initiatePayment(encryptedId, result.value);
    });
}

function initiatePayment(encryptedId, phone) {
    Swal.fire({ title: "Processing...", html: "Initiating M-Pesa payment...", allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    fetch(`/invoices/${encryptedId}/pay-mpesa`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ phone })
    })
    .then(r => r.json())
    .then(response => {
        if (response.success) {
            Swal.fire({
                title: "STK Push Sent!",
                html: `<div class="text-center"><p class="text-sm">Enter M-Pesa PIN on your phone</p><p class="text-xs text-muted-foreground mt-2">Amount: KSH ${response.amount?.toLocaleString() || amount.toLocaleString()}</p></div>`,
                showConfirmButton: false,
                allowOutsideClick: false
            });
            pollPaymentStatus(response.invoice_id, response.checkoutRequestID);
        } else {
            Swal.fire("Error", response.message || "Failed to initiate payment", "error");
        }
    })
    .catch(() => Swal.fire("Error", "Something went wrong", "error"));
}

function pollPaymentStatus(encryptedId, checkoutId) {
    let attempts = 0;
    const interval = setInterval(() => {
        if (++attempts > 12) {
            clearInterval(interval);
            Swal.fire({ icon: "warning", title: "Timeout", text: "Could not verify payment. Check your M-Pesa messages." });
            return;
        }

        fetch(`/invoices/${encryptedId}/verify`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ ref: checkoutId })
        })
        .then(r => r.json())
        .then(response => {
            if (response.status === 'confirmed') {
                clearInterval(interval);
                Swal.fire({ icon: "success", title: "Payment Successful!", text: "Invoice paid. Subscription extended by 30 days." }).then(() => window.location.reload());
            } else if (['cancelled', 'failed', 'insufficient_funds'].includes(response.status)) {
                clearInterval(interval);
                const messages = { cancelled: 'Payment cancelled', failed: 'Payment failed', insufficient_funds: 'Insufficient balance' };
                Swal.fire("Payment Failed", messages[response.status], "error");
            }
        });
    }, 5000);
}
</script>
@endpush