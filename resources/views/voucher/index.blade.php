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
            <li class="text-foreground font-medium">Access Codes</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-key-round class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Access Codes</h1>
                    <p class="text-[11px] text-muted-foreground">Manage WiFi access codes for hotspot packages</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @can('create voucher')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1" />
                        Create Access Code
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-xl">
                        <x-dialog.header>
                            <x-dialog.title>Create Access Codes</x-dialog.title>
                            <x-dialog.description>Generate new access codes for WiFi authentication</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('voucher.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan

                @can('delete voucher')
                @if($stats['used'] > 0)
                <form action="{{ route('vouchers.massDeleteUsedDirect') }}" method="POST" class="inline" onsubmit="return confirm('Delete all {{ $stats['used'] }} used access codes? This cannot be undone.')">
                    @csrf
                    <button type="submit" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-destructive text-destructive hover:bg-destructive hover:text-destructive-foreground transition-colors">
                        <x-lucide-trash-2 class="h-3 w-3 mr-1" />
                        Delete Used ({{ $stats['used'] }})
                    </button>
                </form>
                @endif
                @endcan
            </div>
        </div>
    </x-card>

    {{-- Main Card --}}
    <x-card>
        {{-- Filter Tabs --}}
        <div class="border-b border-border">
            <div class="flex items-center gap-1 p-2 overflow-x-auto">
                {{-- All Tab --}}
                <a href="{{ route('voucher.index') }}" 
                   class="inline-flex items-center gap-2 px-3 py-2 text-[11px] font-medium rounded-md transition-colors
                          {{ !request('status') ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground hover:bg-muted' }}">
                    <x-lucide-list class="h-3.5 w-3.5" />
                    All
                    <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-[10px] font-semibold rounded-full
                                {{ !request('status') ? 'bg-primary-foreground/20 text-primary-foreground' : 'bg-muted text-muted-foreground' }}">
                        {{ $stats['total'] }}
                    </span>
                </a>

                {{-- Available Tab --}}
                <a href="{{ route('voucher.index', ['status' => 'unused']) }}" 
                   class="inline-flex items-center gap-2 px-3 py-2 text-[11px] font-medium rounded-md transition-colors
                          {{ request('status') === 'unused' ? 'bg-emerald-500 text-white' : 'text-muted-foreground hover:text-foreground hover:bg-muted' }}">
                    <x-lucide-check-circle class="h-3.5 w-3.5" />
                    Available
                    <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-[10px] font-semibold rounded-full
                                {{ request('status') === 'unused' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' }}">
                        {{ $stats['unused'] }}
                    </span>
                </a>

                {{-- Used Tab --}}
                <a href="{{ route('voucher.index', ['status' => 'used']) }}" 
                   class="inline-flex items-center gap-2 px-3 py-2 text-[11px] font-medium rounded-md transition-colors
                          {{ request('status') === 'used' ? 'bg-amber-500 text-white' : 'text-muted-foreground hover:text-foreground hover:bg-muted' }}">
                    <x-lucide-circle-check class="h-3.5 w-3.5" />
                    Used
                    <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-[10px] font-semibold rounded-full
                                {{ request('status') === 'used' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                        {{ $stats['used'] }}
                    </span>
                </a>

                {{-- Divider --}}
                <div class="h-6 w-px bg-border mx-2"></div>

                {{-- Search & Package Filter --}}
                <form method="GET" action="{{ route('voucher.index') }}" class="flex items-center gap-2 ml-auto">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    
                    {{-- Package Filter --}}
                    <select name="package" onchange="this.form.submit()" 
                            class="h-8 text-[11px] rounded-md border border-input bg-background px-2 focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">All Packages</option>
                        @foreach ($arrPackage as $pkg)
                            <option value="{{ $pkg }}" {{ request('package') === $pkg ? 'selected' : '' }}>{{ $pkg }}</option>
                        @endforeach
                    </select>

                    {{-- Search --}}
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                        <input type="text" name="search" value="{{ request('search') }}" 
                               class="h-8 w-40 pl-8 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-1 focus:ring-primary" 
                               placeholder="Search codes..." />
                    </div>

                    @if(request('search') || request('package'))
                        <a href="{{ route('voucher.index', request('status') ? ['status' => request('status')] : []) }}" 
                           class="h-8 px-2 inline-flex items-center justify-center rounded-md text-[11px] text-muted-foreground hover:text-foreground hover:bg-muted">
                            <x-lucide-x class="h-3 w-3" />
                        </a>
                    @endif
                </form>
            </div>
        </div>

        {{-- Results Info --}}
        <div class="px-3 py-2 bg-muted/30 border-b border-border">
            <div class="flex items-center justify-between">
                <p class="text-[11px] text-muted-foreground">
                    @if(request('status') === 'unused')
                        Showing {{ $vouchers->count() }} available access code{{ $vouchers->count() != 1 ? 's' : '' }}
                    @elseif(request('status') === 'used')
                        Showing {{ $vouchers->count() }} used access code{{ $vouchers->count() != 1 ? 's' : '' }}
                    @else
                        Showing {{ $vouchers->firstItem() ?? 0 }}-{{ $vouchers->lastItem() ?? 0 }} of {{ $vouchers->total() }} access codes
                    @endif
                    @if(request('search'))
                        for "<span class="font-medium text-foreground">{{ request('search') }}</span>"
                    @endif
                    @if(request('package'))
                        in <span class="font-medium text-foreground">{{ request('package') }}</span>
                    @endif
                </p>
                
                {{-- Quick Stats --}}
                <div class="flex items-center gap-3 text-[10px]">
                    <span class="flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="text-muted-foreground">{{ $stats['unused'] }} available</span>
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        <span class="text-muted-foreground">{{ $stats['used'] }} used</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Access Code') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Package') }}</th>
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">{{ __('Type') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Used By') }}</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">{{ __('Created') }}</th>
                        @if (Gate::check('edit voucher') || Gate::check('delete voucher'))
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($vouchers as $voucher)
                    <tr class="hover:bg-muted/30">
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <code class="px-2 py-1 rounded bg-muted font-mono text-[11px] text-foreground select-all">{{ $voucher->code }}</code>
                                <button type="button" 
                                    onclick="copyToClipboard('{{ $voucher->code }}', this)"
                                    class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-foreground transition-colors"
                                    title="Copy code">
                                    <x-lucide-copy class="h-3 w-3" />
                                </button>
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <div class="h-6 w-6 rounded bg-primary/10 flex items-center justify-center">
                                    <x-lucide-wifi class="h-3 w-3 text-primary" />
                                </div>
                                <div>
                                    <span class="font-medium text-foreground">{{ $voucher->package->name_plan ?? 'N/A' }}</span>
                                    <p class="text-[9px] text-muted-foreground">{{ \Auth::user()->priceFormat($voucher->package->price ?? 0) }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if($voucher->status)
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 font-medium">
                                    <x-lucide-circle-check class="h-3 w-3 mr-1" />
                                    Used
                                </span>
                            @else
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-check-circle class="h-3 w-3 mr-1" />
                                    Available
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if($voucher->is_compensation)
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 font-medium">
                                    <x-lucide-gift class="h-3 w-3 mr-1" />
                                    Comp
                                </span>
                            @else
                                <span class="text-[10px] text-muted-foreground">Standard</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if($voucher->used_by)
                                <div class="flex items-center gap-1.5">
                                    <div class="h-5 w-5 rounded-full bg-primary/10 flex items-center justify-center">
                                        <x-lucide-user class="h-3 w-3 text-primary" />
                                    </div>
                                    <span class="text-foreground">{{ $voucher->used_by }}</span>
                                </div>
                            @else
                                <span class="text-muted-foreground">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <span class="text-muted-foreground" title="{{ $voucher->created_at->format('Y-m-d H:i:s') }}">
                                {{ $voucher->created_at->diffForHumans() }}
                            </span>
                        </td>
                        @if (Gate::check('edit voucher') || Gate::check('delete voucher'))
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-center gap-1">
                                {{-- Send SMS Button (only for unused) --}}
                                @if(!$voucher->status)
                                <x-dialog>
                                    <x-dialog.trigger class="p-1.5 rounded text-blue-500 hover:bg-blue-500/10 transition-colors" title="Send via SMS">
                                        <x-lucide-send class="h-3.5 w-3.5" />
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-md">
                                        <x-dialog.header>
                                            <x-dialog.title>Send Access Code via SMS</x-dialog.title>
                                            <x-dialog.description>Send this access code to a phone number</x-dialog.description>
                                        </x-dialog.header>
                                        <form action="{{ route('voucher.resend-sms', $voucher->id) }}" method="POST" class="space-y-4 py-3">
                                            @csrf
                                            <div>
                                                <x-label for="phone_{{ $voucher->id }}" class="mb-1.5">Phone Number</x-label>
                                                <x-input type="text" name="phone_number" id="phone_{{ $voucher->id }}" 
                                                    placeholder="e.g., 254712345678" required />
                                                <p class="text-[10px] text-muted-foreground mt-1">Enter phone number with country code</p>
                                            </div>
                                            <div class="p-3 rounded-lg bg-muted/50">
                                                <p class="text-[11px] text-muted-foreground">Access Code:</p>
                                                <code class="text-sm font-bold text-foreground">{{ $voucher->code }}</code>
                                                <p class="text-[10px] text-muted-foreground mt-1">Package: {{ $voucher->package->name_plan ?? 'N/A' }}</p>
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
                                @endif

                                @can('delete voucher')
                                <form action="{{ route('voucher.destroy', $voucher->id) }}" method="POST" onsubmit="return confirm('Delete this access code?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded text-destructive hover:bg-destructive/10 transition-colors" title="Delete">
                                        <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Gate::check('edit voucher') || Gate::check('delete voucher') ? 7 : 6 }}" class="px-3 py-8">
                            <div class="flex flex-col items-center justify-center text-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    @if(request('status') === 'unused')
                                        <x-lucide-check-circle class="h-6 w-6 text-muted-foreground" />
                                    @elseif(request('status') === 'used')
                                        <x-lucide-circle-check class="h-6 w-6 text-muted-foreground" />
                                    @else
                                        <x-lucide-key-round class="h-6 w-6 text-muted-foreground" />
                                    @endif
                                </div>
                                <h3 class="text-sm font-medium text-foreground mb-1">
                                    @if(request('status') === 'unused')
                                        No available access codes
                                    @elseif(request('status') === 'used')
                                        No used access codes
                                    @else
                                        No access codes found
                                    @endif
                                </h3>
                                <p class="text-[11px] text-muted-foreground mb-3">
                                    @if(request('search'))
                                        No results for "{{ request('search') }}"
                                    @elseif(request('status') === 'unused')
                                        All access codes have been used
                                    @elseif(request('status') === 'used')
                                        No access codes have been used yet
                                    @else
                                        Get started by creating access codes
                                    @endif
                                </p>
                                @if(!request('status') && !request('search'))
                                @can('create voucher')
                                <x-dialog>
                                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                                        <x-lucide-plus class="h-3 w-3 mr-1" />
                                        Create Access Code
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-xl">
                                        <x-dialog.header>
                                            <x-dialog.title>Create Access Codes</x-dialog.title>
                                            <x-dialog.description>Generate new access codes for WiFi authentication</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            @include('voucher.create')
                                        </div>
                                    </x-dialog.content>
                                </x-dialog>
                                @endcan
                                @else
                                <a href="{{ route('voucher.index') }}" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                                    <x-lucide-arrow-left class="h-3 w-3 mr-1" />
                                    View All Codes
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($vouchers->hasPages())
        <div class="p-3 border-t border-border">
            {{ $vouchers->links() }}
        </div>
        @endif
    </x-card>

    {{-- Quick Info Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-blue-500/10">
                <x-lucide-info class="h-4 w-4 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-1">Access Code Management</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-2">
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Create Codes</p>
                        <p class="text-[11px] text-muted-foreground">Generate single or batch access codes</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Send via SMS</p>
                        <p class="text-[11px] text-muted-foreground">Deliver codes directly to customers</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Track Usage</p>
                        <p class="text-[11px] text-muted-foreground">Monitor used vs available codes</p>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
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
    }).catch(err => {
        console.error('Failed to copy:', err);
    });
}
</script>
@endpush
@endsection