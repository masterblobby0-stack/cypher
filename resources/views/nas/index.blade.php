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
            <li class="text-foreground font-medium">Sites</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-server class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">NAS / Sites</h1>
                    <p class="text-[11px] text-muted-foreground">Manage your RADIUS Network Access Servers</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @can('create nas')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1" />New Site
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-xl">
                        <x-dialog.header>
                            <x-dialog.title>Create Site</x-dialog.title>
                            <x-dialog.description>Add a new NAS/Router to your RADIUS server</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('nas.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-server class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Sites</p>
                    <p class="text-sm font-bold text-foreground">{{ $nases->total() }}</p>
                    <p class="text-[9px] text-muted-foreground">NAS Devices</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-wifi class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Online</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $nases->where('status', 'Online')->count() }}</p>
                    <p class="text-[9px] text-emerald-500">Connected</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-wifi-off class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Offline</p>
                    <p class="text-sm font-bold text-red-600">{{ $nases->where('status', '!=', 'Online')->count() }}</p>
                    <p class="text-[9px] text-red-500">Disconnected</p>
                </div>
            </div>
        </x-card>
        
    </div>

    {{-- Main Card --}}
    <x-card>
        {{-- Card Header with Search --}}
        <div class="p-3 border-b border-border">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                {{-- Search --}}
                <form method="GET" action="{{ route('nas.index') }}" class="flex-1 max-w-xs">
                    <div class="relative">
                        <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                        <x-input type="text" name="search" value="{{ request('search') }}" 
                            class="pl-8 h-8 text-[11px]" placeholder="Search sites..." />
                    </div>
                </form>

                {{-- Filter Actions --}}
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
                            Status
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
                        </button>
                        
                        <div 
                            x-show="open"
                            x-transition
                            x-cloak
                            class="absolute right-0 mt-1 w-36 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <a href="{{ route('nas.index') }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">All Status</a>
                                <div class="my-1 border-t border-border"></div>
                                <a href="{{ route('nas.index', ['status' => 'online']) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>Online
                                </a>
                                <a href="{{ route('nas.index', ['status' => 'offline']) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></span>Offline
                                </a>
                            </div>
                        </div>
                    </div>

                    @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('nas.index') }}" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors" title="Clear Filters">
                        <x-lucide-x class="h-3.5 w-3.5" />
                    </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Site Name</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">IP Address</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Secret</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Type</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                        @if (Gate::check('edit nas') || Gate::check('delete nas') || Gate::check('show nas'))
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($nases as $nas)
                    <tr class="hover:bg-muted/30" data-ip="{{ $nas->nasname }}">
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <div class="h-8 w-8 rounded-full bg-primary/10 flex items-center justify-center">
                                        <x-lucide-server class="h-4 w-4 text-primary" />
                                    </div>
                                    @if($nas->status == "Online")
                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border-2 border-background rounded-full animate-pulse"></span>
                                    @else
                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-red-500 border-2 border-background rounded-full"></span>
                                    @endif
                                </div>
                                <div>
                                    <span class="font-medium text-foreground">{{ $nas->shortname }}</span>
                                    <p class="text-[9px] text-muted-foreground">NAS ID: {{ $nas->id }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1">
                                <x-lucide-globe class="h-3 w-3 text-muted-foreground" />
                                <span class="font-mono text-foreground">{{ $nas->nasname }}</span>
                            </div>
                        </td>
<td class="px-3 py-2">
    <div class="flex items-center gap-1.5" x-data="{ show: false }">
        <template x-if="!show">
            <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-slate-100 text-slate-500 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700 font-mono">
                <x-lucide-lock class="h-3 w-3 mr-1" />
                Hidden
            </span>
        </template>
        <template x-if="show">
            <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-mono">
                <x-lucide-key class="h-3 w-3 mr-1" />{{ $nas->secret }}
            </span>
        </template>
        <button @click="show = !show" class="p-1 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground transition-colors">
            <x-lucide-eye x-show="!show" class="h-3.5 w-3.5" />
            <x-lucide-eye-off x-show="show" x-cloak class="h-3.5 w-3.5" />
        </button>
    </div>
</td>                        <td class="px-3 py-2">
                            <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700 font-medium">
                                <x-lucide-radio class="h-3 w-3 mr-1" />RADIUS
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            @if ($nas->status == "Online")
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>Online
                                </span>
                            @else
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium">
                                    <span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></span>Offline
                                </span>
                            @endif
                        </td>
                        @if (Gate::check('edit nas') || Gate::check('delete nas') || Gate::check('show nas'))
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-center gap-1">
                                @can('show nas')
                                {{-- Dashboard --}}
                                <a href="{{ route('nas.dashboard', \Crypt::encrypt($nas->id)) }}" 
                                    class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-md hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-all"
                                    title="Dashboard">
                                    <x-lucide-layout-dashboard class="h-3 w-3" />
                                    <span class="hidden lg:inline">Dashboard</span>
                                </a>
                                
                                {{-- Auto Configure --}}
                                <a href="{{ route('nas.wizard', encrypt($nas->id)) }}" 
                                    class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-medium text-purple-700 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-md hover:bg-purple-100 dark:hover:bg-purple-900/40 transition-all"
                                    title="Auto Configure">
                                    <x-lucide-wand-2 class="h-3 w-3" />
                                    <span class="hidden lg:inline">Configure</span>
                                </a>
                                
                                {{-- View Configs --}}
                                <a href="{{ route('nas.show', \Crypt::encrypt($nas->id)) }}" 
                                    class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-medium text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-all"
                                    title="View Configs">
                                    <x-lucide-settings class="h-3 w-3" />
                                    <span class="hidden lg:inline">Configs</span>
                                </a>
                                @endcan


                                @can('delete nas')
                                {{-- Delete --}}
                                <form action="{{ route('nas.destroy', $nas->id) }}" method="POST" onsubmit="return confirm('Delete {{ $nas->shortname }}? This cannot be undone.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-medium text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md hover:bg-red-100 dark:hover:bg-red-900/40 transition-all">
                                        <x-lucide-trash-2 class="h-3 w-3" />
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8">
                            <div class="flex flex-col items-center justify-center text-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-server class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <h3 class="text-sm font-medium text-foreground mb-1">No sites found</h3>
                                <p class="text-[11px] text-muted-foreground mb-3">Get started by adding your first NAS/Router</p>
                                @can('create nas')
                                <x-dialog>
                                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                                        <x-lucide-plus class="h-3 w-3 mr-1" />Add Site
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-xl">
                                        <x-dialog.header>
                                            <x-dialog.title>Create Site</x-dialog.title>
                                            <x-dialog.description>Add a new NAS/Router to your RADIUS server</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            @include('nas.create')
                                        </div>
                                    </x-dialog.content>
                                </x-dialog>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="p-3 border-t border-border">
            {{ $nases->links() }}
        </div>
    </x-card>

    {{-- Quick Reference Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-blue-500/10">
                <x-lucide-info class="h-4 w-4 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-1">Quick Reference</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-2">
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">RADIUS Port</p>
                        <p class="text-[11px] text-muted-foreground font-mono">1812 (Auth) / 1813 (Acct)</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Server IP</p>
                        <p class="text-[11px] text-muted-foreground font-mono">{{ request()->getHost() }}</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-[10px] font-medium text-foreground mb-1">Documentation</p>
                        <a href="#" class="text-[11px] text-primary hover:underline flex items-center gap-1">
                            <x-lucide-external-link class="h-3 w-3" />Setup Guide
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
</div>
@endsection