@php
    $user = Auth::user();
    $pendingInvoices = collect();
    
    if ($user && $user->type === 'company') {
        $pendingInvoices = \App\Models\PlanInvoice::where('company_id', $user->id)
            ->whereIn('status', ['pending', 'overdue'])
            ->orderBy('due_date', 'asc')
            ->get();
    }
@endphp

@if($user && $user->type === 'company' && $pendingInvoices->count() > 0)
    @php
        $hasOverdue = $pendingInvoices->where('status', 'overdue')->count() > 0;
        $count = $pendingInvoices->count();
    @endphp
    
    <div id="invoice-alert" class="mb-3 p-3 rounded-lg flex items-center justify-between gap-3 {{ $hasOverdue ? 'bg-destructive/10 border border-destructive/20' : 'bg-amber-500/10 border border-amber-500/20' }}">
        <p class="text-sm {{ $hasOverdue ? 'text-destructive' : 'text-amber-700 dark:text-amber-400' }}">
            <x-lucide-alert-triangle class="h-4 w-4 inline mr-1" />
            You have <strong>{{ $count }} unpaid invoice{{ $count > 1 ? 's' : '' }}</strong>. Please pay to avoid service disconnection.
        </p>
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="{{ route('invoices.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-md {{ $hasOverdue ? 'bg-destructive text-destructive-foreground hover:bg-destructive/90' : 'bg-amber-500 text-white hover:bg-amber-600' }} transition-colors">
                <x-lucide-receipt class="h-3.5 w-3.5" />
                View Invoices
            </a>
            <button type="button" onclick="this.closest('#invoice-alert').remove()" class="p-1 rounded {{ $hasOverdue ? 'hover:bg-destructive/20 text-destructive' : 'hover:bg-amber-500/20 text-amber-600 dark:text-amber-400' }}">
                <x-lucide-x class="h-4 w-4" />
            </button>
        </div>
    </div>
@endif