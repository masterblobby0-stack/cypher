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
                    <h1 class="text-base font-bold text-foreground">Invoices</h1>
                    <p class="text-[11px] text-muted-foreground">Manage billing and payments</p>
                </div>
            </div>
            
            @if(Auth::user()->type === 'super admin')
            <div class="flex flex-wrap items-center gap-1.5">
                <x-button variant="outline" size="sm" onclick="showGenerateModal()">
                    <x-lucide-user-plus class="h-3 w-3 mr-1" />
                    Generate for Company
                </x-button>
                
                <form action="{{ route('invoices.generate.all') }}" method="POST" class="inline" onsubmit="return confirm('Generate invoices for all companies?')">
                    @csrf
                    <x-button type="submit" size="sm">
                        <x-lucide-plus class="h-3 w-3 mr-1" />
                        Generate All
                    </x-button>
                </form>
            </div>
            @endif
        </div>
    </x-card>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-file-text class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-blue-600">{{ $invoices->total() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-gray-500/10">
                    <x-lucide-file-edit class="h-4 w-4 text-gray-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Draft</p>
                    <p class="text-sm font-bold text-gray-600">{{ $invoices->where('status', 'draft')->count() }}</p>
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
                    <p class="text-sm font-bold text-amber-600">{{ $invoices->where('status', 'pending')->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-alert-circle class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Overdue</p>
                    <p class="text-sm font-bold text-red-600">{{ $invoices->where('status', 'overdue')->count() }}</p>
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
    </div>

    {{-- Filters (Admin Only) --}}
    @if(Auth::user()->type === 'super admin')
    <x-card class="p-3">
        <form method="GET" action="{{ route('invoices.index') }}" class="flex flex-wrap items-end gap-2">
            <div class="w-32">
                <x-label for="status" class="text-[10px] mb-1">Status</x-label>
                <select name="status" id="status" class="h-8 w-full text-[11px] rounded-md border border-input bg-background px-2 focus:outline-none focus:ring-2 focus:ring-ring">
                    <option value="">All Status</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Overdue</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            
            <div class="w-40">
                <x-label for="company_id" class="text-[10px] mb-1">Company</x-label>
                <select name="company_id" id="company_id" class="h-8 w-full text-[11px] rounded-md border border-input bg-background px-2 focus:outline-none focus:ring-2 focus:ring-ring">
                    <option value="">All Companies</option>
                    @foreach($companies ?? [] as $company)
                        <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <x-button type="submit" variant="outline" size="sm" class="h-8">
                <x-lucide-filter class="h-3 w-3 mr-1" />
                Filter
            </x-button>
            
            @if(request()->hasAny(['status', 'company_id']))
            <a href="{{ route('invoices.index') }}" class="h-8 px-2 text-[11px] inline-flex items-center text-muted-foreground hover:text-foreground">
                <x-lucide-x class="h-3 w-3 mr-1" />
                Clear
            </a>
            @endif
        </form>
    </x-card>
    @endif

    {{-- Invoices Table --}}
    <x-card>
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        @if(Auth::user()->type === 'super admin')
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground w-8">
                            <input type="checkbox" id="selectAll" class="h-3.5 w-3.5 rounded border-input">
                        </th>
                        @endif
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Invoice #</th>
                        @if(Auth::user()->type === 'super admin')
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Company</th>
                        @endif
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Billing Period</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Amount</th>
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Due Date</th>
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($invoices as $invoice)
                    @php $encryptedId = encrypt($invoice->id); @endphp
                    <tr class="hover:bg-muted/30">
                        @if(Auth::user()->type === 'super admin')
                        <td class="px-3 py-2">
                            <input type="checkbox" class="invoice-checkbox h-3.5 w-3.5 rounded border-input" value="{{ $encryptedId }}">
                        </td>
                        @endif
                        <td class="px-3 py-2">
                            <a href="{{ route('invoices.show', $encryptedId) }}" class="text-primary hover:underline font-medium">
                                {{ $invoice->invoice_number }}
                            </a>
                            <p class="text-[10px] text-muted-foreground">{{ $invoice->created_at->format('M d, Y') }}</p>
                        </td>
                        @if(Auth::user()->type === 'super admin')
                        <td class="px-3 py-2">
                            <span class="font-medium text-foreground">{{ $invoice->company->name ?? 'N/A' }}</span>
                            <p class="text-[10px] text-muted-foreground">{{ $invoice->company->company_id ?? '' }}</p>
                        </td>
                        @endif
                        <td class="px-3 py-2">
                            <span class="text-foreground">{{ $invoice->billing_period_start->format('M d') }} - {{ $invoice->billing_period_end->format('M d, Y') }}</span>
                            <p class="text-[10px] text-muted-foreground">30 days</p>
                        </td>
                        <td class="px-3 py-2">
                            <span class="font-bold text-foreground">KSH {{ number_format($invoice->total_amount, 2) }}</span>
                            @if($invoice->balance > 0 && $invoice->balance < $invoice->total_amount)
                                <p class="text-[10px] text-amber-600">Balance: KSH {{ number_format($invoice->balance, 2) }}</p>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @php
                                $statusStyles = [
                                    'draft' => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
                                    'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                    'partially_paid' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                                    'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                    'overdue' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                    'cancelled' => 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-500',
                                ];
                            @endphp
                            <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded font-medium {{ $statusStyles[$invoice->status] ?? $statusStyles['pending'] }}">
                                {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            <span class="{{ $invoice->isOverdue() ? 'text-destructive font-bold' : 'text-foreground' }}">
                                {{ $invoice->due_date->format('M d, Y') }}
                            </span>
                            @if($invoice->isOverdue())
                                <p class="text-[10px] text-destructive">{{ $invoice->due_date->diffForHumans() }}</p>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-center gap-1">
                                {{-- View --}}
                                <a href="{{ route('invoices.show', $encryptedId) }}" 
                                   class="h-6 w-6 inline-flex items-center justify-center rounded bg-primary/10 text-primary hover:bg-primary/20" 
                                   title="View">
                                    <x-lucide-eye class="h-3 w-3" />
                                </a>
                                
                                {{-- Download --}}
                                <a href="{{ route('invoices.download', $encryptedId) }}" 
                                   class="h-6 w-6 inline-flex items-center justify-center rounded bg-muted text-muted-foreground hover:bg-muted/80" 
                                   title="Download">
                                    <x-lucide-download class="h-3 w-3" />
                                </a>
                                
                                {{-- Pay --}}
                                @if($invoice->status !== 'paid' && $invoice->status !== 'cancelled')
                                <button onclick="payInvoice('{{ $encryptedId }}', {{ $invoice->balance }}, '{{ $invoice->invoice_number }}')" 
                                        class="h-6 w-6 inline-flex items-center justify-center rounded bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/20" 
                                        title="Pay">
                                    <x-lucide-credit-card class="h-3 w-3" />
                                </button>
                                @endif
                                
                                @if(Auth::user()->type === 'super admin')
                                    {{-- Cancel --}}
                                    @if($invoice->status !== 'paid')
                                    <button onclick="cancelInvoice('{{ $encryptedId }}', '{{ $invoice->invoice_number }}')" 
                                            class="h-6 w-6 inline-flex items-center justify-center rounded bg-amber-500/10 text-amber-600 hover:bg-amber-500/20" 
                                            title="Cancel">
                                        <x-lucide-ban class="h-3 w-3" />
                                    </button>
                                    @endif
                                    
                                    {{-- Delete --}}
                                    <button onclick="deleteInvoice('{{ $encryptedId }}', '{{ $invoice->invoice_number }}')" 
                                            class="h-6 w-6 inline-flex items-center justify-center rounded bg-red-500/10 text-red-600 hover:bg-red-500/20" 
                                            title="Delete">
                                        <x-lucide-trash-2 class="h-3 w-3" />
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Auth::user()->type === 'super admin' ? 8 : 6 }}" class="px-3 py-8 text-center">
                            <x-lucide-receipt class="h-8 w-8 text-muted-foreground mx-auto mb-2" />
                            <p class="text-sm font-medium text-foreground">No invoices found</p>
                            @if(Auth::user()->type === 'super admin')
                            <p class="text-[11px] text-muted-foreground mt-1">Click "Generate All" to create invoices for all companies</p>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bulk Actions (Admin Only) --}}
        @if(Auth::user()->type === 'super admin' && $invoices->count() > 0)
        <div class="hidden border-t border-border p-3 bg-muted/30" id="bulkActions">
            <div class="flex items-center gap-3">
                <span class="text-[11px] text-muted-foreground">
                    <span id="selectedCount" class="font-bold text-foreground">0</span> selected
                </span>
                <x-button variant="destructive" size="sm" onclick="bulkDelete()">
                    <x-lucide-trash-2 class="h-3 w-3 mr-1" />
                    Delete
                </x-button>
                <x-button variant="outline" size="sm" class="border-amber-500 text-amber-600 hover:bg-amber-50" onclick="bulkCancel()">
                    <x-lucide-ban class="h-3 w-3 mr-1" />
                    Cancel
                </x-button>
            </div>
        </div>
        @endif
    </x-card>

    {{-- Pagination --}}
    @if($invoices->hasPages())
    <div class="flex justify-center">
        {{ $invoices->links() }}
    </div>
    @endif
</div>

{{-- Generate Invoice Modal --}}
@if(Auth::user()->type === 'super admin')
<div id="generateModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-50 p-4">
    <x-card class="max-w-md w-full p-0">
        <div class="flex items-center justify-between p-4 border-b border-border">
            <div class="flex items-center gap-2">
                <x-lucide-file-plus class="h-5 w-5 text-primary" />
                <h3 class="text-sm font-bold text-foreground">Generate Invoice for Company</h3>
            </div>
            <button onclick="closeGenerateModal()" class="h-6 w-6 rounded-full flex items-center justify-center hover:bg-muted">
                <x-lucide-x class="h-4 w-4 text-muted-foreground" />
            </button>
        </div>
        
        <form action="{{ route('invoices.generate') }}" method="POST" class="p-4">
            @csrf
            <div class="space-y-3">
                <div>
                    <x-label for="company_id_modal" class="text-[11px] mb-1">Select Company</x-label>
                    <select name="company_id" id="company_id_modal" required class="h-9 w-full text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring">
                        <option value="">-- Select Company --</option>
                        @foreach($companies ?? [] as $company)
                            <option value="{{ $company->id }}">{{ $company->name }} ({{ $company->company_id }})</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="p-3 bg-blue-500/10 border border-blue-500/20 rounded-lg">
                    <div class="flex items-start gap-2">
                        <x-lucide-info class="h-4 w-4 text-blue-600 mt-0.5" />
                        <p class="text-[11px] text-blue-700 dark:text-blue-400">
                            Invoice will be generated for the last 30-day period
                        </p>
                    </div>
                </div>
                
                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="outline" onclick="closeGenerateModal()">
                        Cancel
                    </x-button>
                    <x-button type="submit">
                        <x-lucide-file-plus class="h-4 w-4 mr-1" />
                        Generate
                    </x-button>
                </div>
            </div>
        </form>
    </x-card>
</div>
@endif
@endsection

@push('scripts')
<script>
// Generate Modal
function showGenerateModal() {
    document.getElementById('generateModal').classList.remove('hidden');
    document.getElementById('generateModal').classList.add('flex');
}

function closeGenerateModal() {
    document.getElementById('generateModal').classList.add('hidden');
    document.getElementById('generateModal').classList.remove('flex');
}

// Delete Invoice
function deleteInvoice(encryptedId, invoiceNumber) {
    Swal.fire({
        title: 'Delete Invoice?',
        html: `<p class="text-sm">Delete invoice <strong>${invoiceNumber}</strong>?</p><p class="text-xs text-destructive mt-2">This cannot be undone.</p>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'hsl(var(--destructive))',
        cancelButtonColor: 'hsl(var(--muted))',
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/invoices/${encryptedId}/delete`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ _method: 'DELETE' })
            })
            .then(r => r.json())
            .then(response => {
                if (response.success) {
                    Swal.fire('Deleted!', 'Invoice deleted.', 'success').then(() => window.location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to delete', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Failed to delete invoice', 'error'));
        }
    });
}

// Cancel Invoice
function cancelInvoice(encryptedId, invoiceNumber) {
    Swal.fire({
        title: 'Cancel Invoice?',
        html: `<p class="text-sm">Cancel invoice <strong>${invoiceNumber}</strong>?</p>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'hsl(var(--warning))',
        cancelButtonColor: 'hsl(var(--muted))',
        confirmButtonText: 'Yes, Cancel',
        cancelButtonText: 'No'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/invoices/${encryptedId}/cancel`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(r => r.json())
            .then(() => {
                Swal.fire('Cancelled!', 'Invoice cancelled.', 'success').then(() => window.location.reload());
            })
            .catch(() => Swal.fire('Error', 'Failed to cancel', 'error'));
        }
    });
}

// Pay Invoice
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
                <div class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/20 mb-4">
                    <p class="text-xs text-amber-700">Minimum hotspot commission is KSH 500</p>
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
                html: `<div class="text-center"><p class="text-sm">Enter M-Pesa PIN on your phone</p><p class="text-xs text-muted-foreground mt-2">Amount: KSH ${response.amount?.toLocaleString() || ''}</p></div>`,
                showConfirmButton: false,
                allowOutsideClick: false
            });
            pollPaymentStatus(response.invoice_id, response.checkoutRequestID);
        } else {
            Swal.fire("Error", response.message || "Failed to initiate", "error");
        }
    })
    .catch(() => Swal.fire("Error", "Failed to initiate payment", "error"));
}

function pollPaymentStatus(encryptedId, checkoutId) {
    let attempts = 0;
    const interval = setInterval(() => {
        if (++attempts > 12) { clearInterval(interval); Swal.fire("Timeout", "Could not verify payment.", "warning"); return; }

        fetch(`/invoices/${encryptedId}/verify`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ ref: checkoutId })
        })
        .then(r => r.json())
        .then(response => {
            if (response.status === 'confirmed') {
                clearInterval(interval);
                Swal.fire({ title: "Payment Successful!", text: "Invoice paid. Plan extended by 30 days.", icon: "success" }).then(() => window.location.reload());
            } else if (['cancelled', 'failed', 'insufficient_funds'].includes(response.status)) {
                clearInterval(interval);
                Swal.fire("Payment Failed", response.status.replace('_', ' '), "error");
            }
        });
    }, 5000);
}

// Bulk Actions
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.invoice-checkbox').forEach(cb => cb.checked = this.checked);
            updateBulkActions();
        });
    }

    document.querySelectorAll('.invoice-checkbox').forEach(cb => {
        cb.addEventListener('change', updateBulkActions);
    });
});

function updateBulkActions() {
    const count = document.querySelectorAll('.invoice-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = count;
    document.getElementById('bulkActions').classList.toggle('hidden', count === 0);
}

function getSelectedIds() {
    return Array.from(document.querySelectorAll('.invoice-checkbox:checked')).map(cb => cb.value);
}

function bulkDelete() {
    const ids = getSelectedIds();
    if (!ids.length) { Swal.fire('No Selection', 'Select invoices to delete.', 'warning'); return; }

    Swal.fire({
        title: `Delete ${ids.length} Invoice(s)?`,
        text: 'This cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'hsl(var(--destructive))',
        confirmButtonText: 'Delete All'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('{{ route("invoices.bulk-delete") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ ids })
            })
            .then(r => r.json())
            .then(response => {
                Swal.fire('Deleted!', `${response.deleted} invoices deleted.`, 'success').then(() => window.location.reload());
            })
            .catch(() => Swal.fire('Error', 'Failed to delete', 'error'));
        }
    });
}

function bulkCancel() {
    const ids = getSelectedIds();
    if (!ids.length) { Swal.fire('No Selection', 'Select invoices to cancel.', 'warning'); return; }

    Swal.fire({
        title: `Cancel ${ids.length} Invoice(s)?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'hsl(var(--warning))',
        confirmButtonText: 'Cancel All'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('{{ route("invoices.bulk-cancel") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ ids })
            })
            .then(r => r.json())
            .then(response => {
                Swal.fire('Cancelled!', `${response.cancelled} invoices cancelled.`, 'success').then(() => window.location.reload());
            })
            .catch(() => Swal.fire('Error', 'Failed to cancel', 'error'));
        }
    });
}
</script>
@endpush