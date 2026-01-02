@extends('layouts.app')

@section('content')
<div class="space-y-3" x-data="bulkActions()">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Customers</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-users class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Customers</h1>
                    <p class="text-[11px] text-muted-foreground">Manage your PPPoE and Hotspot customers</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @can('create customer')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1" />New Customer
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-2xl">
                        <x-dialog.header>
                            <x-dialog.title>Create Customer</x-dialog.title>
                            <x-dialog.description>Add a new PPPoE or Hotspot customer</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('customer.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan

                {{-- More Actions Dropdown --}}
                <div class="relative" x-data="{ open: false }">
                    <button 
                        @click="open = !open"
                        @click.outside="open = false"
                        type="button"
                        class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                    >
                        <x-lucide-more-vertical class="h-3 w-3" />
                    </button>
                    
                    <div 
                        x-show="open"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        x-cloak
                        class="absolute right-0 mt-1 w-44 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                    >
                        <div class="p-1">
                            <p class="px-2 py-1 text-[10px] font-semibold text-muted-foreground">Actions</p>
                            
                            @can('create customer')
                            <x-dialog>
                                <x-dialog.trigger class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <x-lucide-upload class="h-3 w-3 mr-2 text-muted-foreground" />Import Customers
                                </x-dialog.trigger>
                                <x-dialog.content class="sm:max-w-lg">
                                    <x-dialog.header>
                                        <x-dialog.title>Import Customers</x-dialog.title>
                                        <x-dialog.description>Upload a CSV file to import customers</x-dialog.description>
                                    </x-dialog.header>
                                    <div class="py-3">
                                        @include('customer.import')
                                    </div>
                                </x-dialog.content>
                            </x-dialog>
                            @endcan
                            
                            <a href="{{ route('customer.export') }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                <x-lucide-download class="h-3 w-3 mr-2 text-muted-foreground" />Export Customers
                            </a>
                            
                            <div class="my-1 border-t border-border"></div>
                            
                            <form action="{{ route('customers.refreshRadius') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-amber-600">
                                    <x-lucide-refresh-cw class="h-3 w-3 mr-2" />Sync Radius
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-users class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $customersC->count() }}</p>
                    <p class="text-[9px] text-muted-foreground">Customers</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-wifi class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Online</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $onlineCustomers->count() }}</p>
                    <p class="text-[9px] text-emerald-500">Connected</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active</p>
                    <p class="text-sm font-bold text-blue-600">{{ $actcustomers->count() }}</p>
                    <p class="text-[9px] text-blue-500">Subscribed</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-clock class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Expired</p>
                    <p class="text-sm font-bold text-amber-600">{{ $expcustomers->count() }}</p>
                    <p class="text-[9px] text-amber-500">Need Renewal</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-gauge class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">FUP Throttled</p>
                    <p class="text-sm font-bold text-red-600">{{ $fupStats['currently_throttled'] ?? 0 }}</p>
                    <p class="text-[9px] text-red-500">Limited</p>
                </div>
            </div>
        </x-card>
    </div>

    <x-card> 
        {{-- Card Header with Filters --}}
        <div class="p-3 border-b border-border">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                {{-- Search --}}
                <form method="GET" action="{{ route('customer.index') }}" class="flex-1 max-w-xs">
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                        <x-input type="text" name="search" value="{{ request('search') }}" 
                            class="pl-8 h-8 text-[11px]" placeholder="Search name, phone, account..." />
                    </div>
                </form>

                {{-- Filter Dropdowns --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    {{-- Status Filter --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                        >
                            <x-lucide-filter class="h-3 w-3 mr-1" />
                            {{ request('status') ? ucfirst(request('status')) : 'Status' }}
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute left-0 mt-1 w-36 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ route('customer.index', array_merge(request()->except('status', 'page'), [])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All Status</a>
                                <div class="my-1 border-t border-border"></div>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['status' => 'active'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-emerald-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>Active
                                </a>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['status' => 'expired'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-amber-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>Expired
                                </a>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['status' => 'disabled'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-red-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></span>Disabled
                                </a>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['status' => 'paused'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-orange-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500 mr-1.5"></span>Paused
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Connection Filter --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                        >
                            <span class="w-1.5 h-1.5 rounded-full mr-1 {{ request('connection')=='online' ? 'bg-emerald-500' : 'bg-muted-foreground' }}"></span>
                            {{ request('connection') ? ucfirst(request('connection')) : 'Connection' }}
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute left-0 mt-1 w-36 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ route('customer.index', array_merge(request()->except('connection', 'page'), [])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All</a>
                                <div class="my-1 border-t border-border"></div>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['connection' => 'online'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>Online
                                </a>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['connection' => 'offline'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5"></span>Offline
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Package Filter --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                        >
                            <x-lucide-package class="h-3 w-3 mr-1" />
                            {{ request('package') ? ($packages->find(request('package'))?->name_plan ?? 'Package') : 'Package' }}
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute left-0 mt-1 w-48 max-h-48 overflow-y-auto rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ route('customer.index', array_merge(request()->except('package', 'page'), [])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All Packages</a>
                                <div class="my-1 border-t border-border"></div>
                                @foreach ($packages as $p)
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['package' => $p->id])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">{{ $p->name_plan }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- FUP Filter --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent"
                        >
                            <x-lucide-gauge class="h-3 w-3 mr-1" />
                            {{ request('fup_status') ? ucfirst(request('fup_status')) : 'FUP' }}
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute left-0 mt-1 w-36 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ route('customer.index', array_merge(request()->except('fup_status', 'page'), [])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All</a>
                                <div class="my-1 border-t border-border"></div>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['fup_status' => 'throttled'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-red-600">
                                    <x-lucide-alert-triangle class="h-3 w-3 mr-1.5" />Throttled
                                </a>
                                <a href="{{ route('customer.index', array_merge(request()->except('page'), ['fup_status' => 'normal'])) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-emerald-600">
                                    <x-lucide-check class="h-3 w-3 mr-1.5" />Normal
                                </a>
                            </div>
                        </div>
                    </div>

                    @if(request()->hasAny(['search', 'status', 'package', 'connection', 'fup_status']))
                    <a href="{{ route('customer.index') }}" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors" title="Clear Filters">
                        <x-lucide-x class="h-3.5 w-3.5" />
                    </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bulk Actions Bar --}}
        <div x-show="selectedIds.length > 0" x-cloak x-transition 
            class="px-3 py-2 bg-primary/5 border-b border-border">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center text-[11px] font-medium text-foreground">
                    <x-lucide-check-square class="h-3.5 w-3.5 mr-1.5 text-primary" />
                    <span x-text="selectedIds.length"></span> customers selected
                </span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button @click="bulkSuspend()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-orange-700 dark:text-orange-400 bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-md hover:bg-orange-100 dark:hover:bg-orange-900/40 transition-all">
                        <x-lucide-pause-circle class="h-3.5 w-3.5" />Suspend
                    </button>
                    <button @click="bulkActivate()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-md hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-all">
                        <x-lucide-play-circle class="h-3.5 w-3.5" />Activate
                    </button>
                    <button @click="openBulkExpiry()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-cyan-700 dark:text-cyan-400 bg-cyan-50 dark:bg-cyan-900/20 border border-cyan-200 dark:border-cyan-800 rounded-md hover:bg-cyan-100 dark:hover:bg-cyan-900/40 transition-all">
                        <x-lucide-calendar class="h-3.5 w-3.5" />Edit Expiry
                    </button>
                    <button @click="openBulkExtend()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-teal-700 dark:text-teal-400 bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800 rounded-md hover:bg-teal-100 dark:hover:bg-teal-900/40 transition-all">
                        <x-lucide-clock class="h-3.5 w-3.5" />Extend
                    </button>
                    <button @click="openBulkSMS()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-purple-700 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-md hover:bg-purple-100 dark:hover:bg-purple-900/40 transition-all">
                        <x-lucide-message-square class="h-3.5 w-3.5" />SMS
                    </button>
                    <button @click="openBulkPlan()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-all">
                        <x-lucide-arrow-left-right class="h-3.5 w-3.5" />Change Plan
                    </button>
                    @can('delete customer')
                    <button @click="bulkDelete()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md hover:bg-red-100 dark:hover:bg-red-900/40 transition-all">
                        <x-lucide-trash-2 class="h-3.5 w-3.5" />Delete
                    </button>
                    @endcan
                    <button @click="clearSelection()" class="p-1.5 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground transition-colors">
                        <x-lucide-x class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        {{-- Tabs --}}
        <x-tabs defaultValue="pppoe" class="w-full min-w-0">
            {{-- Tab Headers --}}
            <div class="border-b border-border px-3">
                <x-tabs.list class="bg-transparent">
                    <x-tabs.trigger value="pppoe" class="flex items-center gap-1.5 text-[11px]">
                        <x-lucide-cpu class="h-3 w-3" />PPPoE
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-slate-100 text-slate-600 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700 font-medium">{{ $customersC->where('service', 'PPPoE')->count() }}</span>
                    </x-tabs.trigger>
                    <x-tabs.trigger value="hotspot" class="flex items-center gap-1.5 text-[11px]">
                        <x-lucide-wifi class="h-3 w-3" />Hotspot
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-slate-100 text-slate-600 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700 font-medium">{{ $customersC->where('service', 'Hotspot')->count() }}</span>
                    </x-tabs.trigger>
                </x-tabs.list>
            </div>

            {{-- PPPoE Tab --}}
            <x-tabs.content value="pppoe" class="p-0 min-w-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="w-8 p-2">
                                    <input type="checkbox" @change="toggleAllPppoe($event)" class="rounded border-input h-3.5 w-3.5">
                                </th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Customer</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Contact</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Expiry</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Last Seen</th>
                                <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($pppoeCustomers as $c)
                            <tr class="hover:bg-muted/30" :class="{ 'bg-primary/5': selectedIds.includes({{ $c->id }}) }">
                                <td class="p-2">
                                    <input type="checkbox" value="{{ $c->id }}" 
                                        @change="toggleSelection({{ $c->id }})" 
                                        :checked="selectedIds.includes({{ $c->id }})"
                                        class="pppoe-checkbox rounded border-input h-3.5 w-3.5">
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="relative">
                                            <div class="h-8 w-8 rounded-full bg-primary/10 flex items-center justify-center">
                                                <span class="text-[10px] font-bold text-primary">{{ strtoupper(substr($c->fullname, 0, 2)) }}</span>
                                            </div>
                                            @if($c->is_online)
                                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border-2 border-background rounded-full animate-pulse"></span>
                                            @else
                                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-slate-400 border-2 border-background rounded-full"></span>
                                            @endif
                                        </div>
                                        <div>
                                            <a href="{{ route('customer.show', \Crypt::encrypt($c->id)) }}" class="font-medium text-foreground hover:text-primary">
                                                {{ $c->fullname }}
                                            </a>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="text-[9px] text-muted-foreground">{{ $c->account }}</span>
                                                @if($c->corporate)
                                                <span class="text-[8px] px-1 py-0 rounded bg-purple-100 text-purple-700 border border-purple-300 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-700 font-medium">CORP</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <a href="tel:{{ $c->contact }}" class="text-foreground hover:text-primary flex items-center gap-1">
                                        <x-lucide-phone class="h-3 w-3 text-muted-foreground" />{{ $c->contact }}
                                    </a>
                                    @if($c->location)
                                    <div class="flex items-center gap-1 text-[9px] text-muted-foreground mt-0.5">
                                        <x-lucide-map-pin class="h-2.5 w-2.5" />{{ $c->location }}
                                    </div>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-indigo-100 text-indigo-700 border border-indigo-300 dark:bg-indigo-900/30 dark:text-indigo-400 dark:border-indigo-700 font-medium">
                                        <x-lucide-package class="h-3 w-3 mr-1" />{{ $c->package }}
                                    </span>
                                    @if($c->fup_triggered)
                                    <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium ml-1">
                                        <x-lucide-alert-triangle class="h-2.5 w-2.5 mr-0.5" />FUP
                                    </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="space-y-1">
                                        {{-- Connection Status --}}
                                        @if($c->is_online)
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>Online
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">
                                                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mr-1"></span>Offline
                                            </span>
                                        @endif
                                        
                                        {{-- Account Status --}}
                                        <div>
                                            @if($c->is_suspended)
                                                <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-orange-100 text-orange-700 border border-orange-300 dark:bg-orange-900/30 dark:text-orange-400 dark:border-orange-700 font-medium">
                                                    <x-lucide-pause class="h-2.5 w-2.5 mr-0.5" />Paused
                                                </span>
                                            @elseif(!$c->is_active)
                                                <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium">
                                                    <x-lucide-x-circle class="h-2.5 w-2.5 mr-0.5" />Disabled
                                                </span>
                                            @elseif($c->status === 'on')
                                                <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700 font-medium">
                                                    <x-lucide-check class="h-2.5 w-2.5 mr-0.5" />Active
                                                </span>
                                            @else
                                                <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-amber-100 text-amber-700 border border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700 font-medium">
                                                    <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />Expired
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    @if($c->expiry)
                                        @php 
                                            $exp = \Carbon\Carbon::parse($c->expiry);
                                            $isExpired = $exp->isPast();
                                            $isExpiringSoon = !$isExpired && $exp->diffInDays(now()) <= 3;
                                        @endphp
                                        <span class="text-[11px] font-medium {{ $isExpired ? 'text-red-600' : ($isExpiringSoon ? 'text-amber-600' : 'text-foreground') }}">
                                            {{ $exp->format('M d, H:i') }}
                                        </span>
                                        @if($isExpired)
                                        <div class="text-[9px] text-red-500 flex items-center gap-0.5 mt-0.5">
                                            <x-lucide-alert-circle class="h-2.5 w-2.5" />{{ $exp->diffForHumans() }}
                                        </div>
                                        @elseif($isExpiringSoon)
                                        <div class="text-[9px] text-amber-500 flex items-center gap-0.5 mt-0.5">
                                            <x-lucide-clock class="h-2.5 w-2.5" />{{ $exp->diffForHumans() }}
                                        </div>
                                        @endif
                                    @else
                                        <span class="text-muted-foreground">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @if($c->is_online)
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                            <x-lucide-radio class="h-2.5 w-2.5 mr-0.5 animate-pulse" />Now
                                        </span>
                                    @elseif($c->last_seen)
                                        @php
                                            $lastSeen = \Carbon\Carbon::parse($c->last_seen);
                                            $hoursSince = $lastSeen->diffInHours(now());
                                        @endphp
                                        @if($hoursSince < 24)
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 border border-sky-300 dark:bg-sky-900/30 dark:text-sky-400 dark:border-sky-700 font-medium">
                                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $lastSeen->diffForHumans() }}
                                            </span>
                                        @elseif($hoursSince < 72)
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700 font-medium">
                                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $lastSeen->diffForHumans() }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium">
                                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $lastSeen->diffForHumans() }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-500 dark:border-slate-600 font-medium">
                                            <x-lucide-help-circle class="h-2.5 w-2.5 mr-0.5" />Never
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center justify-center gap-0.5">
                                        <a href="{{ route('customer.show', \Crypt::encrypt($c->id)) }}" class="p-1.5 rounded-md hover:bg-primary/10 text-primary transition-colors" title="View">
                                            <x-lucide-eye class="h-3.5 w-3.5" />
                                        </a>
                                        @can('delete customer')
                                        <form action="{{ route('customer.destroy', $c->id) }}" method="POST" onsubmit="return confirm('Delete {{ $c->fullname }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors" title="Delete">
                                                <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                            <x-lucide-users class="h-6 w-6 text-muted-foreground" />
                                        </div>
                                        <h3 class="text-sm font-medium text-foreground mb-1">No PPPoE customers</h3>
                                        <p class="text-[11px] text-muted-foreground">Create a new customer to get started.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-t border-border">
                    {{ $pppoeCustomers->appends(request()->query())->links() }}
                </div>
            </x-tabs.content>

            {{-- Hotspot Tab --}}
            <x-tabs.content value="hotspot" class="p-0 min-w-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="w-8 p-2">
                                    <input type="checkbox" @change="toggleAllHotspot($event)" class="rounded border-input h-3.5 w-3.5">
                                </th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Customer</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Contact</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Expiry</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Last Seen</th>
                                <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($hotspotCustomers as $c)
                            <tr class="hover:bg-muted/30" :class="{ 'bg-primary/5': selectedIds.includes({{ $c->id }}) }">
                                <td class="p-2">
                                    <input type="checkbox" value="{{ $c->id }}" 
                                        @change="toggleSelection({{ $c->id }})" 
                                        :checked="selectedIds.includes({{ $c->id }})"
                                        class="hotspot-checkbox rounded border-input h-3.5 w-3.5">
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="relative">
                                            <div class="h-8 w-8 rounded-full bg-cyan-500/10 flex items-center justify-center">
                                                <span class="text-[10px] font-bold text-cyan-600">{{ strtoupper(substr($c->fullname, 0, 2)) }}</span>
                                            </div>
                                            @if($c->is_online)
                                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border-2 border-background rounded-full animate-pulse"></span>
                                            @else
                                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-slate-400 border-2 border-background rounded-full"></span>
                                            @endif
                                        </div>
                                        <div>
                                            <a href="{{ route('customer.show', \Crypt::encrypt($c->id)) }}" class="font-medium text-foreground hover:text-primary">
                                                {{ $c->fullname }}
                                            </a>
                                            <div class="text-[9px] text-muted-foreground">{{ $c->account }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <a href="tel:{{ $c->contact }}" class="text-foreground hover:text-primary flex items-center gap-1">
                                        <x-lucide-phone class="h-3 w-3 text-muted-foreground" />{{ $c->contact }}
                                    </a>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-cyan-100 text-cyan-700 border border-cyan-300 dark:bg-cyan-900/30 dark:text-cyan-400 dark:border-cyan-700 font-medium">
                                        <x-lucide-wifi class="h-3 w-3 mr-1" />{{ $c->package }}
                                    </span>
                                    @if($c->fup_triggered)
                                    <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium ml-1">
                                        <x-lucide-alert-triangle class="h-2.5 w-2.5 mr-0.5" />FUP
                                    </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="space-y-1">
                                        {{-- Connection Status --}}
                                        @if($c->is_online)
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>Online
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">
                                                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mr-1"></span>Offline
                                            </span>
                                        @endif
                                        
                                        {{-- Account Status --}}
                                        <div>
                                            @if($c->status === 'on')
                                                <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700 font-medium">
                                                    <x-lucide-check class="h-2.5 w-2.5 mr-0.5" />Active
                                                </span>
                                            @else
                                                <span class="inline-flex items-center text-[8px] px-1 py-0 rounded bg-amber-100 text-amber-700 border border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700 font-medium">
                                                    <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />Expired
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    @if($c->expiry)
                                        @php 
                                            $exp = \Carbon\Carbon::parse($c->expiry);
                                            $isExpired = $exp->isPast();
                                            $isExpiringSoon = !$isExpired && $exp->diffInDays(now()) <= 3;
                                        @endphp
                                        <span class="text-[11px] font-medium {{ $isExpired ? 'text-red-600' : ($isExpiringSoon ? 'text-amber-600' : 'text-foreground') }}">
                                            {{ $exp->format('M d, H:i') }}
                                        </span>
                                        @if($isExpired)
                                        <div class="text-[9px] text-red-500 flex items-center gap-0.5 mt-0.5">
                                            <x-lucide-alert-circle class="h-2.5 w-2.5" />{{ $exp->diffForHumans() }}
                                        </div>
                                        @elseif($isExpiringSoon)
                                        <div class="text-[9px] text-amber-500 flex items-center gap-0.5 mt-0.5">
                                            <x-lucide-clock class="h-2.5 w-2.5" />{{ $exp->diffForHumans() }}
                                        </div>
                                        @endif
                                    @else
                                        <span class="text-muted-foreground">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @if($c->is_online)
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                            <x-lucide-radio class="h-2.5 w-2.5 mr-0.5 animate-pulse" />Now
                                        </span>
                                    @elseif($c->last_seen)
                                        @php
                                            $lastSeen = \Carbon\Carbon::parse($c->last_seen);
                                            $hoursSince = $lastSeen->diffInHours(now());
                                        @endphp
                                        @if($hoursSince < 24)
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 border border-sky-300 dark:bg-sky-900/30 dark:text-sky-400 dark:border-sky-700 font-medium">
                                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $lastSeen->diffForHumans() }}
                                            </span>
                                        @elseif($hoursSince < 72)
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700 font-medium">
                                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $lastSeen->diffForHumans() }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium">
                                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $lastSeen->diffForHumans() }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-500 dark:border-slate-600 font-medium">
                                            <x-lucide-help-circle class="h-2.5 w-2.5 mr-0.5" />Never
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center justify-center gap-0.5">
                                        <a href="{{ route('customer.show', \Crypt::encrypt($c->id)) }}" class="p-1.5 rounded-md hover:bg-primary/10 text-primary transition-colors" title="View">
                                            <x-lucide-eye class="h-3.5 w-3.5" />
                                        </a>
                                        @can('delete customer')
                                        <form action="{{ route('customer.destroy', $c->id) }}" method="POST" onsubmit="return confirm('Delete {{ $c->fullname }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors" title="Delete">
                                                <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                            <x-lucide-wifi class="h-6 w-6 text-muted-foreground" />
                                        </div>
                                        <h3 class="text-sm font-medium text-foreground mb-1">No Hotspot customers</h3>
                                        <p class="text-[11px] text-muted-foreground">Create a new customer to get started.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-t border-border">
                    {{ $hotspotCustomers->appends(request()->query())->links() }}
                </div>
            </x-tabs.content>
        </x-tabs>
    </x-card>

    {{-- Bulk SMS Dialog --}}
    <div x-show="showBulkSMS" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showBulkSMS = false">
        <x-card class="w-full max-w-md mx-4">
            <div class="p-3 border-b border-border flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-message-square class="h-4 w-4 text-purple-600" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">Send Bulk SMS</h3>
                        <p class="text-[10px] text-muted-foreground"><span x-text="selectedIds.length"></span> customers selected</p>
                    </div>
                </div>
                <button @click="showBulkSMS = false" class="p-1 rounded-md hover:bg-muted text-muted-foreground">
                    <x-lucide-x class="h-4 w-4" />
                </button>
            </div>
            <div class="p-3 space-y-3">
                <div class="space-y-1">
                    <x-label class="text-[10px]">Placeholders</x-label>
                    <div class="flex flex-wrap gap-1">
                        @foreach(['{fullname}', '{account}', '{balance}', '{package}', '{expiry}'] as $p)
                        <button type="button" @click="bulkSMSMessage += '{{ $p }}'" class="px-1.5 py-0.5 text-[9px] bg-muted hover:bg-muted/80 rounded">{{ $p }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="space-y-1">
                    <x-label class="text-[10px]">Message</x-label>
                    <textarea x-model="bulkSMSMessage" rows="4" class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none" placeholder="Type your message..."></textarea>
                    <p class="text-[9px] text-muted-foreground"><span x-text="bulkSMSMessage.length"></span>/500 characters</p>
                </div>
            </div>
            <div class="p-3 bg-muted/30 border-t border-border flex gap-2">
                <x-button @click="showBulkSMS = false" variant="outline" class="flex-1 h-8 text-[11px]">Cancel</x-button>
                <x-button @click="sendBulkSMS()" x-bind:disabled="!bulkSMSMessage || bulkSending" class="flex-1 h-8 text-[11px] bg-purple-600 hover:bg-purple-700">
                    <x-lucide-loader-2 x-show="bulkSending" class="h-3 w-3 mr-1 animate-spin" />
                    <x-lucide-send x-show="!bulkSending" class="h-3 w-3 mr-1" />
                    <span x-text="bulkSending ? 'Sending...' : 'Send SMS'"></span>
                </x-button>
            </div>
        </x-card>
    </div>

    {{-- Bulk Plan Dialog --}}
    <div x-show="showBulkPlan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showBulkPlan = false">
        <x-card class="w-full max-w-md mx-4">
            <div class="p-3 border-b border-border flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-arrow-left-right class="h-4 w-4 text-blue-600" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">Change Plan</h3>
                        <p class="text-[10px] text-muted-foreground"><span x-text="selectedIds.length"></span> customers selected</p>
                    </div>
                </div>
                <button @click="showBulkPlan = false" class="p-1 rounded-md hover:bg-muted text-muted-foreground">
                    <x-lucide-x class="h-4 w-4" />
                </button>
            </div>
            <div class="p-3 space-y-3">
                <div class="space-y-1">
                    <x-label class="text-[10px]">Select Package</x-label>
                    <select x-model="bulkPlanId" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        <option value="">Choose a package...</option>
                        @foreach ($packages as $package)
                        <option value="{{ $package->id }}">{{ $package->name_plan }} - {{ Auth::user()->priceFormat($package->price) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                    <p class="text-[10px] text-amber-700 dark:text-amber-400 flex items-start gap-1.5">
                        <x-lucide-alert-triangle class="h-3.5 w-3.5 flex-shrink-0 mt-0.5" />
                        <span>Active customers will have their RADIUS profile updated immediately. This may briefly disconnect online users.</span>
                    </p>
                </div>
            </div>
            <div class="p-3 bg-muted/30 border-t border-border flex gap-2">
                <x-button @click="showBulkPlan = false" variant="outline" class="flex-1 h-8 text-[11px]">Cancel</x-button>
                <x-button @click="changeBulkPlan()" x-bind:disabled="!bulkPlanId || bulkSending" class="flex-1 h-8 text-[11px]">
                    <x-lucide-loader-2 x-show="bulkSending" class="h-3 w-3 mr-1 animate-spin" />
                    <x-lucide-check x-show="!bulkSending" class="h-3 w-3 mr-1" />
                    <span x-text="bulkSending ? 'Applying...' : 'Apply Changes'"></span>
                </x-button>
            </div>
        </x-card>
    </div>

    {{-- Bulk Edit Expiry Dialog --}}
    <div x-show="showBulkExpiry" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showBulkExpiry = false">
        <x-card class="w-full max-w-md mx-4">
            <div class="p-3 border-b border-border flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-cyan-500/10">
                        <x-lucide-calendar class="h-4 w-4 text-cyan-600" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">Edit Expiry Date</h3>
                        <p class="text-[10px] text-muted-foreground"><span x-text="selectedIds.length"></span> customers selected</p>
                    </div>
                </div>
                <button @click="showBulkExpiry = false" class="p-1 rounded-md hover:bg-muted text-muted-foreground">
                    <x-lucide-x class="h-4 w-4" />
                </button>
            </div>
            <div class="p-3 space-y-3">
                <div class="space-y-1">
                    <x-label class="text-[10px]">New Expiry Date & Time</x-label>
                    <input type="datetime-local" x-model="bulkExpiryDate" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                </div>
                <div class="p-2.5 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800">
                    <p class="text-[10px] text-blue-700 dark:text-blue-400 flex items-start gap-1.5">
                        <x-lucide-info class="h-3.5 w-3.5 flex-shrink-0 mt-0.5" />
                        <span>All selected customers will have their expiry date updated to this value. Customers with future dates will be marked as active, past dates as expired.</span>
                    </p>
                </div>
            </div>
            <div class="p-3 bg-muted/30 border-t border-border flex gap-2">
                <x-button @click="showBulkExpiry = false" variant="outline" class="flex-1 h-8 text-[11px]">Cancel</x-button>
                <x-button @click="updateBulkExpiry()" x-bind:disabled="!bulkExpiryDate || bulkSending" class="flex-1 h-8 text-[11px] bg-cyan-600 hover:bg-cyan-700">
                    <x-lucide-loader-2 x-show="bulkSending" class="h-3 w-3 mr-1 animate-spin" />
                    <x-lucide-check x-show="!bulkSending" class="h-3 w-3 mr-1" />
                    <span x-text="bulkSending ? 'Updating...' : 'Update Expiry'"></span>
                </x-button>
            </div>
        </x-card>
    </div>

    {{-- Bulk Extend Dialog --}}
    <div x-show="showBulkExtend" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showBulkExtend = false">
        <x-card class="w-full max-w-md mx-4">
            <div class="p-3 border-b border-border flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-teal-500/10">
                        <x-lucide-clock class="h-4 w-4 text-teal-600" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">Extend Subscription</h3>
                        <p class="text-[10px] text-muted-foreground"><span x-text="selectedIds.length"></span> customers selected</p>
                    </div>
                </div>
                <button @click="showBulkExtend = false" class="p-1 rounded-md hover:bg-muted text-muted-foreground">
                    <x-lucide-x class="h-4 w-4" />
                </button>
            </div>
            <div class="p-3 space-y-3">
                <div class="grid grid-cols-2 gap-2">
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Duration</x-label>
                        <input type="number" x-model="bulkExtendValue" min="1" max="365" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" placeholder="e.g. 7">
                    </div>
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Unit</x-label>
                        <select x-model="bulkExtendUnit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            <option value="hours">Hours</option>
                            <option value="days" selected>Days</option>
                            <option value="weeks">Weeks</option>
                            <option value="months">Months</option>
                        </select>
                    </div>
                </div>
                <div class="p-2.5 rounded-lg bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800">
                    <p class="text-[10px] text-teal-700 dark:text-teal-400 flex items-start gap-1.5">
                        <x-lucide-info class="h-3.5 w-3.5 flex-shrink-0 mt-0.5" />
                        <span>This will add the specified duration to each customer's current expiry date. Expired customers will have the duration added from now.</span>
                    </p>
                </div>
            </div>
            <div class="p-3 bg-muted/30 border-t border-border flex gap-2">
                <x-button @click="showBulkExtend = false" variant="outline" class="flex-1 h-8 text-[11px]">Cancel</x-button>
                <x-button @click="extendBulkSubscription()" x-bind:disabled="!bulkExtendValue || bulkSending" class="flex-1 h-8 text-[11px] bg-teal-600 hover:bg-teal-700">
                    <x-lucide-loader-2 x-show="bulkSending" class="h-3 w-3 mr-1 animate-spin" />
                    <x-lucide-check x-show="!bulkSending" class="h-3 w-3 mr-1" />
                    <span x-text="bulkSending ? 'Extending...' : 'Extend'"></span>
                </x-button>
            </div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bulkActions() {
    return {
        selectedIds: [],
        showBulkSMS: false,
        showBulkPlan: false,
        showBulkExpiry: false,
        showBulkExtend: false,
        bulkSMSMessage: '',
        bulkPlanId: '',
        bulkExpiryDate: '',
        bulkExtendValue: '',
        bulkExtendUnit: 'days',
        bulkSending: false,

        toggleSelection(id) {
            const i = this.selectedIds.indexOf(id);
            i === -1 ? this.selectedIds.push(id) : this.selectedIds.splice(i, 1);
        },

        toggleAllPppoe(e) {
            document.querySelectorAll('.pppoe-checkbox').forEach(cb => {
                const id = parseInt(cb.value);
                if(e.target.checked) {
                    if(!this.selectedIds.includes(id)) this.selectedIds.push(id);
                    cb.checked = true;
                } else {
                    const i = this.selectedIds.indexOf(id);
                    if(i !== -1) this.selectedIds.splice(i, 1);
                    cb.checked = false;
                }
            });
        },

        toggleAllHotspot(e) {
            document.querySelectorAll('.hotspot-checkbox').forEach(cb => {
                const id = parseInt(cb.value);
                if(e.target.checked) {
                    if(!this.selectedIds.includes(id)) this.selectedIds.push(id);
                    cb.checked = true;
                } else {
                    const i = this.selectedIds.indexOf(id);
                    if(i !== -1) this.selectedIds.splice(i, 1);
                    cb.checked = false;
                }
            });
        },

        clearSelection() {
            this.selectedIds = [];
            document.querySelectorAll('.pppoe-checkbox, .hotspot-checkbox').forEach(cb => cb.checked = false);
            document.querySelectorAll('thead input[type="checkbox"]').forEach(cb => cb.checked = false);
        },

        async bulkDelete() {
            if(!confirm('Delete ' + this.selectedIds.length + ' customers? This action cannot be undone.')) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ customer_ids: this.selectedIds })
                });
                const d = await r.json();
                if(d.success) location.reload();
                else alert(d.message || 'Failed to delete customers');
            } catch(e) { alert('An error occurred'); }
            finally { this.bulkSending = false; }
        },

        async bulkSuspend() {
            if(!confirm('Suspend ' + this.selectedIds.length + ' customers?')) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-suspend', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ customer_ids: this.selectedIds })
                });
                const d = await r.json();
                if(d.success) location.reload();
                else alert(d.message || 'Failed to suspend customers');
            } catch(e) { alert('An error occurred'); }
            finally { this.bulkSending = false; }
        },

        async bulkActivate() {
            if(!confirm('Activate ' + this.selectedIds.length + ' customers?')) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-activate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ customer_ids: this.selectedIds })
                });
                const d = await r.json();
                if(d.success) location.reload();
                else alert(d.message || 'Failed to activate customers');
            } catch(e) { alert('An error occurred'); }
            finally { this.bulkSending = false; }
        },

        openBulkSMS() { 
            this.bulkSMSMessage = ''; 
            this.showBulkSMS = true; 
        },
        
        openBulkPlan() { 
            this.bulkPlanId = ''; 
            this.showBulkPlan = true; 
        },

        openBulkExpiry() { 
            this.bulkExpiryDate = ''; 
            this.showBulkExpiry = true; 
        },

        openBulkExtend() { 
            this.bulkExtendValue = ''; 
            this.bulkExtendUnit = 'days';
            this.showBulkExtend = true; 
        },

        async sendBulkSMS() {
            if(!this.bulkSMSMessage.trim()) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-sms', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ customer_ids: this.selectedIds, message: this.bulkSMSMessage })
                });
                const d = await r.json();
                if(d.success) { 
                    this.showBulkSMS = false; 
                    this.clearSelection(); 
                    alert('SMS sent successfully!'); 
                }
                else alert(d.message || 'Failed to send SMS');
            } catch(e) { alert('An error occurred'); }
            finally { this.bulkSending = false; }
        },

        async changeBulkPlan() {
            if(!this.bulkPlanId) return;
            if(!confirm('Change plan for ' + this.selectedIds.length + ' customers?')) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-change-plan', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ customer_ids: this.selectedIds, package_id: this.bulkPlanId })
                });
                const d = await r.json();
                if(d.success) location.reload();
                else alert(d.message || 'Failed to change plans');
            } catch(e) { alert('An error occurred'); }
            finally { this.bulkSending = false; }
        },

        async updateBulkExpiry() {
            if(!this.bulkExpiryDate) return;
            if(!confirm('Update expiry date for ' + this.selectedIds.length + ' customers?')) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-edit-expiry', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ customer_ids: this.selectedIds, expiry_date: this.bulkExpiryDate })
                });
                const d = await r.json();
                if(d.success) {
                    this.showBulkExpiry = false;
                    location.reload();
                }
                else alert(d.message || 'Failed to update expiry dates');
            } catch(e) { 
                console.error(e);
                alert('An error occurred'); 
            }
            finally { this.bulkSending = false; }
        },

        async extendBulkSubscription() {
            if(!this.bulkExtendValue) return;
            if(!confirm('Extend subscription for ' + this.selectedIds.length + ' customers by ' + this.bulkExtendValue + ' ' + this.bulkExtendUnit + '?')) return;
            this.bulkSending = true;
            try {
                const r = await fetch('/customers/bulk-extend', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ 
                        customer_ids: this.selectedIds, 
                        extend_value: this.bulkExtendValue,
                        extend_unit: this.bulkExtendUnit 
                    })
                });
                const d = await r.json();
                if(d.success) {
                    this.showBulkExtend = false;
                    location.reload();
                }
                else alert(d.message || 'Failed to extend subscriptions');
            } catch(e) { 
                console.error(e);
                alert('An error occurred'); 
            }
            finally { this.bulkSending = false; }
        }
    };
}
</script>
@endpush