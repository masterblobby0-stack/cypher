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
            <li class="text-foreground font-medium">Packages</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-package class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Packages</h1>
                    <p class="text-[11px] text-muted-foreground">Manage your internet packages and pricing</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <form action="{{ route('packages.refreshRadius') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-md hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all">
                        <x-lucide-refresh-cw class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Sync Radius</span>
                    </button>
                </form>
                
                @can('create package')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                        <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />New Package
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-hidden">
                        <x-dialog.header>
                            <x-dialog.title>Create Package</x-dialog.title>
                            <x-dialog.description>Add a new internet package for your customers</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('package.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        {{-- Total Packages --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-tags class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $pppoePackages->count() + $hotspotPackages->count() }}</p>
                    <p class="text-[9px] text-muted-foreground">Packages</p>
                </div>
            </div>
        </x-card>

        {{-- PPPoE Packages --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-cpu class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">PPPoE</p>
                    <p class="text-sm font-bold text-blue-600">{{ $pppoePackages->count() }}</p>
                    <p class="text-[9px] text-blue-500">Fiber Plans</p>
                </div>
            </div>
        </x-card>

        {{-- Hotspot Packages --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-wifi class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Hotspot</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $hotspotPackages->count() }}</p>
                    <p class="text-[9px] text-emerald-500">WiFi Plans</p>
                </div>
            </div>
        </x-card>

        {{-- Active Packages --}}
        @php
            $activeCount = $pppoePackages->where('status', 'Active')->count() + $hotspotPackages->where('status', 'Active')->count();
        @endphp
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active</p>
                    <p class="text-sm font-bold text-amber-600">{{ $activeCount }}</p>
                    <p class="text-[9px] text-amber-500">Enabled</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Packages Table Card --}}
    <x-card>
        <x-tabs defaultValue="pppoe" class="p-0 min-w-0">
            {{-- Tab Headers with Search --}}
            <div class="p-3 border-b border-border">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-tabs.list class="bg-transparent">
                        <x-tabs.trigger value="pppoe" class="flex items-center gap-1.5 text-[11px]">
                            <x-lucide-cpu class="h-3 w-3" />PPPoE
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700 font-medium">{{ $pppoePackages->count() }}</span>
                        </x-tabs.trigger>
                        <x-tabs.trigger value="hotspot" class="flex items-center gap-1.5 text-[11px]">
                            <x-lucide-wifi class="h-3 w-3" />Hotspot
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">{{ $hotspotPackages->count() }}</span>
                        </x-tabs.trigger>
                    </x-tabs.list>
                    
                    {{-- Search --}}
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                        <x-input type="text" id="packageSearch" placeholder="Search packages..." class="pl-8 h-8 text-[11px] w-[180px]" />
                    </div>
                </div>
            </div>

            {{-- PPPoE Tab Content --}}
            <x-tabs.content value="pppoe" class="p-0 min-w-0">
                @if($pppoePackages->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Speed</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Price</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Validity</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Sites</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                                <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($pppoePackages as $package)
                            <tr class="hover:bg-muted/30 package-row">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="p-1.5 rounded-md bg-blue-500/10">
                                            <x-lucide-package class="h-3.5 w-3.5 text-blue-500" />
                                        </div>
                                        <div>
                                            <span class="font-medium text-foreground">{{ $package->name_plan }}</span>
                                            @if($package->typebp === 'Limited')
                                            <span class="block text-[9px] text-muted-foreground">{{ $package->data_limit }}{{ $package->data_unit }} cap</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600 font-mono">
                                        <x-lucide-arrow-down class="h-2.5 w-2.5 mr-0.5 text-emerald-500" />{{ $package->bandwidth->rate_down ?? 0 }}{{ $package->bandwidth->rate_down_unit ?? 'M' }}
                                        <span class="mx-1 text-muted-foreground">/</span>
                                        <x-lucide-arrow-up class="h-2.5 w-2.5 mr-0.5 text-blue-500" />{{ $package->bandwidth->rate_up ?? 0 }}{{ $package->bandwidth->rate_up_unit ?? 'M' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-semibold">
                                        {{ $admin_payment_setting['currency_symbol'] ?? 'KES' }} {{ number_format($package->price) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="text-foreground">{{ $package->validity }} {{ Str::lower($package->validity_unit) }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ ($package->assigned_sites_count ?? 0) > 0 ? 'bg-primary/10 text-primary border border-primary/30' : 'bg-muted text-muted-foreground border border-border' }} font-medium">
                                        <x-lucide-server class="h-2.5 w-2.5 mr-1" />{{ $package->assigned_sites_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    @if($package->status == 'Active')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mr-1"></span>Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center justify-center gap-0.5">
                                        @can('edit package')
                                        <x-dialog>
                                            <x-dialog.trigger class="p-1.5 rounded-md hover:bg-primary/10 text-primary transition-colors">
                                                <x-lucide-pencil class="h-3.5 w-3.5" />
                                            </x-dialog.trigger>
                                            <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-hidden">
                                                <x-dialog.header>
                                                    <x-dialog.title>Edit {{ $package->name_plan }}</x-dialog.title>
                                                    <x-dialog.description>Update package settings and pricing</x-dialog.description>
                                                </x-dialog.header>
                                                <div class="py-3">
                                                    @include('package.edit', [
                                                        'package' => $package,
                                                        'arrDevices' => $arrDevices,
                                                        'arrValidity' => $arrValidity,
                                                        'arrSpeed' => $arrSpeed,
                                                        'arrType' => $arrType,
                                                        'arrTax' => $arrTax,
                                                        'arrfup' => $arrfup,
                                                        'arrdata' => $arrdata,
                                                        'routers' => $routers,
                                                        'netpointsSettings' => $netpointsSettings ?? null,
                                                        'offPeakSettings' => $offPeakSettings ?? null
                                                    ])
                                                </div>
                                            </x-dialog.content>
                                        </x-dialog>
                                        @endcan
                                        
                                        @can('delete package')
                                        <button type="button" 
                                            onclick="if(confirm('Delete this package?')) { document.getElementById('deletePackage_{{ $package->id }}').submit(); }"
                                            class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                        <form id="deletePackage_{{ $package->id }}" action="{{ route('packages.destroy', $package->id) }}" method="POST" class="hidden">
                                            @csrf @method('DELETE')
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="flex flex-col items-center justify-center py-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-3">
                        <x-lucide-cpu class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <h3 class="text-sm font-medium text-foreground mb-1">No PPPoE packages yet</h3>
                    <p class="text-[11px] text-muted-foreground mb-4">Create your first package to get started</p>
                    @can('create package')
                    <x-dialog>
                        <x-dialog.trigger class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />Create Package
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-hidden">
                            <x-dialog.header>
                                <x-dialog.title>Create Package</x-dialog.title>
                                <x-dialog.description>Add a new internet package for your customers</x-dialog.description>
                            </x-dialog.header>
                            <div class="py-3">
                                @include('package.create')
                            </div>
                        </x-dialog.content>
                    </x-dialog>
                    @endcan
                </div>
                @endif
            </x-tabs.content>

            {{-- Hotspot Tab Content --}}
            <x-tabs.content value="hotspot" class="p-0 min-w-0">
                @if($hotspotPackages->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Speed</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Price</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Validity</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Sites</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                                <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($hotspotPackages as $package)
                            <tr class="hover:bg-muted/30 package-row">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="p-1.5 rounded-md bg-emerald-500/10">
                                            <x-lucide-wifi class="h-3.5 w-3.5 text-emerald-500" />
                                        </div>
                                        <div>
                                            <span class="font-medium text-foreground">{{ $package->name_plan }}</span>
                                            @if($package->typebp === 'Limited')
                                            <span class="block text-[9px] text-muted-foreground">{{ $package->data_limit }}{{ $package->data_unit }} cap</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600 font-mono">
                                        <x-lucide-arrow-down class="h-2.5 w-2.5 mr-0.5 text-emerald-500" />{{ $package->bandwidth->rate_down ?? 0 }}{{ $package->bandwidth->rate_down_unit ?? 'M' }}
                                        <span class="mx-1 text-muted-foreground">/</span>
                                        <x-lucide-arrow-up class="h-2.5 w-2.5 mr-0.5 text-blue-500" />{{ $package->bandwidth->rate_up ?? 0 }}{{ $package->bandwidth->rate_up_unit ?? 'M' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-semibold">
                                        {{ $admin_payment_setting['currency_symbol'] ?? 'KES' }} {{ number_format($package->price) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="text-foreground">{{ $package->validity }} {{ Str::lower($package->validity_unit) }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ ($package->assigned_sites_count ?? 0) > 0 ? 'bg-primary/10 text-primary border border-primary/30' : 'bg-muted text-muted-foreground border border-border' }} font-medium">
                                        <x-lucide-server class="h-2.5 w-2.5 mr-1" />{{ $package->assigned_sites_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    @if($package->status == 'Active')
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mr-1"></span>Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center justify-center gap-0.5">
                                        @can('edit package')
                                        <x-dialog>
                                            <x-dialog.trigger class="p-1.5 rounded-md hover:bg-primary/10 text-primary transition-colors">
                                                <x-lucide-pencil class="h-3.5 w-3.5" />
                                            </x-dialog.trigger>
                                            <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-hidden">
                                                <x-dialog.header>
                                                    <x-dialog.title>Edit {{ $package->name_plan }}</x-dialog.title>
                                                    <x-dialog.description>Update package settings and pricing</x-dialog.description>
                                                </x-dialog.header>
                                                <div class="py-3">
                                                    @include('package.edit', [
                                                        'package' => $package,
                                                        'arrDevices' => $arrDevices,
                                                        'arrValidity' => $arrValidity,
                                                        'arrSpeed' => $arrSpeed,
                                                        'arrType' => $arrType,
                                                        'arrTax' => $arrTax,
                                                        'arrfup' => $arrfup,
                                                        'arrdata' => $arrdata,
                                                        'routers' => $routers,
                                                        'netpointsSettings' => $netpointsSettings ?? null,
                                                        'offPeakSettings' => $offPeakSettings ?? null
                                                    ])
                                                </div>
                                            </x-dialog.content>
                                        </x-dialog>
                                        @endcan
                                        
                                        @can('delete package')
                                        <button type="button" 
                                            onclick="if(confirm('Delete this package?')) { document.getElementById('deletePackageHotspot_{{ $package->id }}').submit(); }"
                                            class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                        <form id="deletePackageHotspot_{{ $package->id }}" action="{{ route('packages.destroy', $package->id) }}" method="POST" class="hidden">
                                            @csrf @method('DELETE')
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="flex flex-col items-center justify-center py-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-3">
                        <x-lucide-wifi class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <h3 class="text-sm font-medium text-foreground mb-1">No Hotspot packages yet</h3>
                    <p class="text-[11px] text-muted-foreground mb-4">Create your first hotspot package to get started</p>
                    @can('create package')
                    <x-dialog>
                        <x-dialog.trigger class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />Create Package
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-2xl max-h-[90vh] overflow-hidden">
                            <x-dialog.header>
                                <x-dialog.title>Create Package</x-dialog.title>
                                <x-dialog.description>Add a new internet package for your customers</x-dialog.description>
                            </x-dialog.header>
                            <div class="py-3">
                                @include('package.create')
                            </div>
                        </x-dialog.content>
                    </x-dialog>
                    @endcan
                </div>
                @endif
            </x-tabs.content>
        </x-tabs>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('packageSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            document.querySelectorAll('.package-row').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush