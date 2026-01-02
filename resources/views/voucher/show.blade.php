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
                <a href="{{ route('voucher.index') }}" class="text-muted-foreground hover:text-foreground">Access Codes</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">{{ $voucher->code }}</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-key-round class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground font-mono">{{ $voucher->code }}</h1>
                    <p class="text-[11px] text-muted-foreground">Access Code Details</p>
                </div>
            </div>
            
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('voucher.index') }}" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                    <x-lucide-arrow-left class="h-3 w-3 mr-1" />
                    Back to Access Codes
                </a>
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        {{-- Code Details --}}
        <x-card class="p-4">
            <h3 class="text-sm font-semibold text-foreground mb-4">Code Information</h3>
            
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Access Code</span>
                    <div class="flex items-center gap-2">
                        <code class="text-sm font-bold font-mono text-foreground">{{ $voucher->code }}</code>
                        <button type="button" onclick="copyToClipboard('{{ $voucher->code }}', this)" class="p-1 rounded hover:bg-muted">
                            <x-lucide-copy class="h-3 w-3 text-muted-foreground" />
                        </button>
                    </div>
                </div>
                
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Status</span>
                    @if($voucher->status)
                        <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 font-medium">
                            Used
                        </span>
                    @else
                        <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                            Available
                        </span>
                    @endif
                </div>
                
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Type</span>
                    @if($voucher->is_compensation)
                        <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 font-medium">
                            Compensation
                        </span>
                    @else
                        <span class="text-[11px] text-foreground">Standard</span>
                    @endif
                </div>
                
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Created</span>
                    <span class="text-[11px] text-foreground">{{ $voucher->created_at->format('M d, Y H:i') }}</span>
                </div>
                
                @if($voucher->used_by)
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Used By</span>
                    <span class="text-[11px] text-foreground">{{ $voucher->used_by }}</span>
                </div>
                @endif
            </div>
        </x-card>

        {{-- Package Details --}}
        <x-card class="p-4">
            <h3 class="text-sm font-semibold text-foreground mb-4">Package Information</h3>
            
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Package Name</span>
                    <span class="text-[11px] font-semibold text-foreground">{{ $voucher->package->name_plan ?? 'N/A' }}</span>
                </div>
                
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Price</span>
                    <span class="text-[11px] font-semibold text-foreground">{{ \Auth::user()->priceFormat($voucher->package->price ?? 0) }}</span>
                </div>
                
                <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                    <span class="text-[11px] text-muted-foreground">Validity</span>
                    <span class="text-[11px] text-foreground">{{ $voucher->package->validity ?? 'N/A' }} {{ $voucher->package->validity_unit ?? '' }}</span>
                </div>
            </div>

            {{-- Actions --}}
            @if(!$voucher->status)
            <div class="mt-4 pt-4 border-t border-border">
                <x-dialog>
                    <x-dialog.trigger class="w-full h-8 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-blue-500 text-white hover:bg-blue-600">
                        <x-lucide-send class="h-3 w-3 mr-1.5" />
                        Send via SMS
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-md">
                        <x-dialog.header>
                            <x-dialog.title>Send Access Code via SMS</x-dialog.title>
                            <x-dialog.description>Send this access code to a customer</x-dialog.description>
                        </x-dialog.header>
                        <form action="{{ route('voucher.resend-sms', $voucher->id) }}" method="POST" class="space-y-4 py-3">
                            @csrf
                            <div>
                                <x-label for="phone_number" class="mb-1.5">Phone Number</x-label>
                                <x-input type="text" name="phone_number" id="phone_number" 
                                    placeholder="e.g., 254712345678" required />
                            </div>
                            <div class="flex justify-end gap-2">
                                <x-button type="button" variant="outline" x-on:click="$dispatch('close-dialog')">Cancel</x-button>
                                <x-button type="submit">
                                    <x-lucide-send class="h-4 w-4 mr-1.5" />
                                    Send SMS
                                </x-button>
                            </div>
                        </form>
                    </x-dialog.content>
                </x-dialog>
            </div>
            @endif
        </x-card>
    </div>
</div>

@push('scripts')
<script>
function copyToClipboard(text, button) {
    navigator.clipboard.writeText(text).then(() => {
        const icon = button.querySelector('svg');
        icon.innerHTML = '<path d="M20 6 9 17l-5-5"/>';
        button.classList.add('text-emerald-500');
        setTimeout(() => {
            icon.innerHTML = '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>';
            button.classList.remove('text-emerald-500');
        }, 2000);
    });
}
</script>
@endpush
@endsection