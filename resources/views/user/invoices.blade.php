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
                <a href="{{ route('users.index') }}" class="text-muted-foreground hover:text-foreground">Companies</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Invoices</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-receipt class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">{{ $company->name }} - Invoices</h1>
                    <p class="text-[11px] text-muted-foreground">{{ $company->company_id }} • {{ $company->email }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <a href="{{ route('users.index') }}" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
                    <x-lucide-arrow-left class="h-3 w-3 mr-1" />
                    Back
                </a>
                <button onclick="createCustomInvoice({{ $company->id }}, '{{ addslashes($company->name) }}')" 
                    class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                    <x-lucide-plus class="h-3 w-3 mr-1" />
                    Create Invoice
                </button>
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-2">
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                <p class="text-lg font-bold text-foreground">{{ $stats['total'] ?? 0 }}</p>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Pending</p>
                <p class="text-lg font-bold text-amber-600">{{ $stats['pending'] ?? 0 }}</p>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Overdue</p>
                <p class="text-lg font-bold text-red-600">{{ $stats['overdue'] ?? 0 }}</p>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Paid</p>
                <p class="text-lg font-bold text-emerald-600">{{ $stats['paid'] ?? 0 }}</p>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Total Billed</p>
                <p class="text-sm font-bold text-foreground">{{ number_format($stats['total_billed'] ?? 0) }}</p>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Total Paid</p>
                <p class="text-sm font-bold text-emerald-600">{{ number_format($stats['total_paid'] ?? 0) }}</p>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="text-center">
                <p class="text-[9px] text-muted-foreground uppercase">Outstanding</p>
                <p class="text-sm font-bold text-red-600">{{ number_format($stats['outstanding'] ?? 0) }}</p>
            </div>
        </x-card>
    </div>

    {{-- Invoices Table --}}
    <x-card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Invoice #</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Type</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Period</th>
                        <th class="px-3 py-2 text-right font-medium text-muted-foreground">Amount</th>
                        <th class="px-3 py-2 text-right font-medium text-muted-foreground">Paid</th>
                        <th class="px-3 py-2 text-right font-medium text-muted-foreground">Balance</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Due Date</th>
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($invoices as $invoice)
                    @php
                        $statusColors = [
                            'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                            'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                            'partial' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                            'overdue' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                            'cancelled' => 'bg-gray-100 text-gray-700 dark:bg-gray-900/30 dark:text-gray-400',
                        ];
                        $typeLabels = [
                            'initial' => 'Initial',
                            'recurring' => 'Recurring',
                            'custom' => 'Custom',
                            'adjustment' => 'Adjustment',
                        ];
                    @endphp
                    <tr class="hover:bg-muted/30">
                        <td class="px-3 py-2 font-mono font-medium">{{ $invoice->invoice_number }}</td>
                        <td class="px-3 py-2">
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-muted font-medium">
                                {{ $typeLabels[$invoice->invoice_type] ?? ucfirst($invoice->invoice_type) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-muted-foreground">
                            {{ \Carbon\Carbon::parse($invoice->billing_period_start)->format('M d') }} - 
                            {{ \Carbon\Carbon::parse($invoice->billing_period_end)->format('M d, Y') }}
                        </td>
                        <td class="px-3 py-2 text-right font-medium">KSH {{ number_format($invoice->total_amount, 2) }}</td>
                        <td class="px-3 py-2 text-right text-emerald-600">KSH {{ number_format($invoice->amount_paid, 2) }}</td>
                        <td class="px-3 py-2 text-right font-medium {{ $invoice->balance > 0 ? 'text-red-600' : 'text-foreground' }}">
                            KSH {{ number_format($invoice->balance, 2) }}
                        </td>
                        <td class="px-3 py-2">
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ $statusColors[$invoice->status] ?? $statusColors['pending'] }} font-medium">
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 {{ \Carbon\Carbon::parse($invoice->due_date)->isPast() && $invoice->status !== 'paid' ? 'text-red-600' : 'text-muted-foreground' }}">
                            {{ \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') }}
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-center gap-1">
                                @if($invoice->status !== 'paid' && $invoice->status !== 'cancelled')
                                <button onclick="recordPayment({{ $invoice->id }}, {{ $invoice->balance }})" 
                                    class="p-1 rounded hover:bg-emerald-100 text-emerald-600" title="Record Payment">
                                    <x-lucide-credit-card class="h-3.5 w-3.5" />
                                </button>
                                <button onclick="sendReminder({{ $invoice->id }})" 
                                    class="p-1 rounded hover:bg-blue-100 text-blue-600" title="Send Reminder">
                                    <x-lucide-bell class="h-3.5 w-3.5" />
                                </button>
                                @endif
                                <button onclick="viewInvoice({{ $invoice->id }})" 
                                    class="p-1 rounded hover:bg-muted text-muted-foreground" title="View Details">
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                </button>
                                @if($invoice->status !== 'paid')
                                <button onclick="cancelInvoice({{ $invoice->id }})" 
                                    class="p-1 rounded hover:bg-red-100 text-red-600" title="Cancel Invoice">
                                    <x-lucide-x class="h-3.5 w-3.5" />
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-3 py-8 text-center text-muted-foreground">
                            <x-lucide-receipt class="h-8 w-8 mx-auto mb-2 opacity-50" />
                            <p>No invoices found</p>
                            <button onclick="createCustomInvoice({{ $company->id }}, '{{ addslashes($company->name) }}')" 
                                class="mt-2 text-[11px] text-primary hover:underline">
                                Create first invoice
                            </button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($invoices->hasPages())
        <div class="px-3 py-2 border-t border-border">
            {{ $invoices->links() }}
        </div>
        @endif
    </x-card>
</div>

@push('scripts')
<script>
// Create Custom Invoice
function createCustomInvoice(id, name) {
    Swal.fire({
        title: 'Create Custom Invoice',
        html: `
            <p class="mb-3 text-sm">Create invoice for <strong>${name}</strong></p>
            <div class="text-left space-y-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <input id="invoice-description" class="swal2-input text-sm" placeholder="e.g., Additional services">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Item Description</label>
                    <input id="invoice-item" class="swal2-input text-sm" placeholder="e.g., Consultation fee">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-sm font-medium mb-1">Quantity</label>
                        <input id="invoice-qty" type="number" class="swal2-input text-sm" value="1" min="1">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Unit Price (KSH)</label>
                        <input id="invoice-price" type="number" class="swal2-input text-sm" placeholder="0.00" min="0" step="0.01">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Due in (days)</label>
                    <input id="invoice-due" type="number" class="swal2-input text-sm" value="7" min="1" max="90">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonColor: '#6366f1',
        confirmButtonText: 'Create Invoice',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            const item = document.getElementById('invoice-item').value;
            const qty = document.getElementById('invoice-qty').value;
            const price = document.getElementById('invoice-price').value;
            
            if (!item || !price) {
                Swal.showValidationMessage('Item description and price are required');
                return false;
            }
            
            return {
                description: document.getElementById('invoice-description').value,
                items: [{ description: item, quantity: parseInt(qty), unit_price: parseFloat(price) }],
                due_days: parseInt(document.getElementById('invoice-due').value)
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/company/${id}/custom-invoice`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(result.value)
            })
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Invoice Created',
                        text: `Invoice ${response.invoice.invoice_number} has been created.`,
                        confirmButtonColor: '#10b981'
                    }).then(() => window.location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to create invoice', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Something went wrong', 'error'));
        }
    });
}

// Record Payment
function recordPayment(invoiceId, balance) {
    Swal.fire({
        title: 'Record Payment',
        html: `
            <div class="text-left space-y-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Amount (KSH)</label>
                    <input id="payment-amount" type="number" class="swal2-input text-sm" value="${balance}" min="0" max="${balance}" step="0.01">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Payment Method</label>
                    <select id="payment-method" class="swal2-input text-sm">
                        <option value="mpesa">M-Pesa</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="cash">Cash</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Reference/Receipt #</label>
                    <input id="payment-ref" class="swal2-input text-sm" placeholder="e.g., MPESA code">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        confirmButtonText: 'Record Payment',
        preConfirm: () => {
            const amount = parseFloat(document.getElementById('payment-amount').value);
            if (!amount || amount <= 0) {
                Swal.showValidationMessage('Please enter a valid amount');
                return false;
            }
            return {
                amount: amount,
                method: document.getElementById('payment-method').value,
                reference: document.getElementById('payment-ref').value
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/invoices/${invoiceId}/record-payment`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(result.value)
            })
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    Swal.fire('Success', 'Payment recorded successfully', 'success')
                        .then(() => window.location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to record payment', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Something went wrong', 'error'));
        }
    });
}

// Send Reminder
function sendReminder(invoiceId) {
    Swal.fire({
        title: 'Send Payment Reminder?',
        text: 'An SMS/email reminder will be sent to the company.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        confirmButtonText: 'Send Reminder'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/invoices/${invoiceId}/reminder`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    Swal.fire('Sent!', 'Payment reminder has been sent.', 'success');
                } else {
                    Swal.fire('Error', response.message || 'Failed to send reminder', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Something went wrong', 'error'));
        }
    });
}

// View Invoice Details
function viewInvoice(invoiceId) {
    window.location.href = `/invoices/${invoiceId}`;
}

// Cancel Invoice
function cancelInvoice(invoiceId) {
    Swal.fire({
        title: 'Cancel Invoice?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Cancel It'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/invoices/${invoiceId}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    Swal.fire('Cancelled', 'Invoice has been cancelled.', 'success')
                        .then(() => window.location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to cancel invoice', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Something went wrong', 'error'));
        }
    });
}
</script>
@endpush
@endsection