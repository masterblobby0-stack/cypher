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
                <a href="{{ route('nas.index') }}" class="text-muted-foreground hover:text-foreground">Sites</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">{{ $router->name ?? 'Dashboard' }}</li>
        </ol>
    </nav>

    {{-- Router Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center">
                        <x-lucide-server class="h-6 w-6 text-primary" />
                    </div>
                    <span class="absolute bottom-0 right-0 w-3 h-3 border-2 border-background rounded-full" id="status-indicator">
                        <span class="w-full h-full rounded-full bg-slate-400 animate-pulse block"></span>
                    </span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-bold text-foreground" id="router-identity">{{ $router->name ?? 'Loading...' }}</h1>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded font-medium" id="router-status">
                            <x-lucide-loader-2 class="h-2.5 w-2.5 mr-1 animate-spin" />Checking...
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                        <span class="inline-flex items-center text-[11px] text-muted-foreground">
                            <x-lucide-globe class="h-3 w-3 mr-1" />{{ $router->ip_address }}
                        </span>
                        <span class="text-muted-foreground/30">•</span>
                        <span class="text-[11px] text-muted-foreground" id="router-version">--</span>
                    </div>
                </div>
            </div>

            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ $router->webfig_url ?? '#' }}" target="_blank" 
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-all">
                    <x-lucide-external-link class="h-3.5 w-3.5" />WebFig
                </a>
                <a href="winbox://{{ $router->subdomain ?? $router->ip_address }}" 
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-md hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-all">
                    <x-lucide-terminal class="h-3.5 w-3.5" />Winbox
                </a>
                <button onclick="refreshRouterData()" 
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-md hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all">
                    <x-lucide-refresh-cw class="h-3.5 w-3.5" id="refresh-icon" />Refresh
                </button>
            </div>
        </div>
    </x-card>

    {{-- System Overview Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        {{-- CPU Load --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-cpu class="h-4 w-4 text-primary" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">CPU Load</p>
                    <p class="text-sm font-bold text-foreground" id="cpu-load">--</p>
                    <div class="w-full bg-muted rounded-full h-1 mt-1">
                        <div class="bg-primary h-1 rounded-full transition-all duration-500" id="cpu-bar" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Memory Usage --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-memory-stick class="h-4 w-4 text-emerald-500" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Memory</p>
                    <p class="text-sm font-bold text-foreground" id="memory-usage">--</p>
                    <div class="w-full bg-muted rounded-full h-1 mt-1">
                        <div class="bg-emerald-500 h-1 rounded-full transition-all duration-500" id="memory-bar" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Storage --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-hard-drive class="h-4 w-4 text-amber-500" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Storage</p>
                    <p class="text-sm font-bold text-foreground" id="storage-usage">--</p>
                    <div class="w-full bg-muted rounded-full h-1 mt-1">
                        <div class="bg-amber-500 h-1 rounded-full transition-all duration-500" id="storage-bar" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Uptime --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-clock class="h-4 w-4 text-blue-500" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Uptime</p>
                    <p class="text-sm font-bold text-foreground" id="uptime">--</p>
                    <p class="text-[9px] text-muted-foreground">Running</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Active Users Row --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
        {{-- PPPoE Active --}}
        <x-card class="p-2.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-user class="h-4 w-4 text-purple-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">PPPoE Active</p>
                        <p class="text-lg font-bold text-foreground" id="ppp-count">--</p>
                    </div>
                </div>
                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                    <x-lucide-arrow-up class="h-2.5 w-2.5 mr-0.5" />Active
                </span>
            </div>
        </x-card>

        {{-- Hotspot Active --}}
        <x-card class="p-2.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-orange-500/10">
                        <x-lucide-wifi class="h-4 w-4 text-orange-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Hotspot Active</p>
                        <p class="text-lg font-bold text-foreground" id="hotspot-count">--</p>
                    </div>
                </div>
                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                    <x-lucide-arrow-up class="h-2.5 w-2.5 mr-0.5" />Active
                </span>
            </div>
        </x-card>

        {{-- Total Users --}}
        <x-card class="p-2.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-users class="h-4 w-4 text-emerald-500" />
                    </div>
                    <div>
                        <p class="text-[9px] text-muted-foreground uppercase">Total Active</p>
                        <p class="text-lg font-bold text-foreground" id="total-users">--</p>
                    </div>
                </div>
                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700 font-medium">
                    <x-lucide-radio class="h-2.5 w-2.5 mr-0.5" />Sessions
                </span>
            </div>
        </x-card>
    </div>

    {{-- Main Content Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
        {{-- System Information --}}
        <div class="xl:col-span-2">
            <x-card class="h-full">
<div class="p-3">
    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
        {{-- Board Name --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-circuit-board class="h-4 w-4 text-primary flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Board</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="board-name">--</p>
            </div>
        </div>

        {{-- Model --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-package class="h-4 w-4 text-purple-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Model</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="model">--</p>
            </div>
        </div>

        {{-- Architecture --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-settings class="h-4 w-4 text-emerald-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Architecture</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="architecture">--</p>
            </div>
        </div>

        {{-- CPU --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-cpu class="h-4 w-4 text-orange-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">CPU</p>
                <p class="text-[10px] font-medium text-foreground truncate" id="cpu-info">--</p>
            </div>
        </div>

        {{-- CPU Frequency --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-gauge class="h-4 w-4 text-blue-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">CPU Frequency</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="cpu-freq">--</p>
            </div>
        </div>

        {{-- CPU Cores --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-layers class="h-4 w-4 text-amber-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">CPU Cores</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="cpu-count">--</p>
            </div>
        </div>

        {{-- Serial Number --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-hash class="h-4 w-4 text-slate-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Serial Number</p>
                <p class="text-[10px] font-mono font-medium text-foreground truncate" id="serial-number">--</p>
            </div>
        </div>

        {{-- RouterOS Version --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-file-code class="h-4 w-4 text-red-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">RouterOS</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="ros-version">--</p>
            </div>
        </div>

        {{-- Firmware --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-download class="h-4 w-4 text-primary flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Firmware</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="firmware">--</p>
            </div>
        </div>

        {{-- License --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-shield-check class="h-4 w-4 text-emerald-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">License Level</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="license-level">--</p>
            </div>
        </div>

        {{-- Temperature --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50" id="temp-card">
            <x-lucide-thermometer class="h-4 w-4 text-red-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Temperature</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="temperature">--</p>
            </div>
        </div>

        {{-- Interfaces --}}
        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
            <x-lucide-network class="h-4 w-4 text-blue-500 flex-shrink-0" />
            <div class="min-w-0">
                <p class="text-[9px] text-muted-foreground">Interfaces</p>
                <p class="text-[11px] font-medium text-foreground truncate" id="interface-count">--</p>
            </div>
        </div>
    </div>
</div>

            </x-card>
        </div>

        {{-- Resource Gauges & Quick Access --}}
        <div class="xl:col-span-1">
            <x-card class="h-full flex flex-col">
                <div class="p-3 border-b border-border flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-emerald-500/10">
                        <x-lucide-pie-chart class="h-4 w-4 text-emerald-500" />
                    </div>
                    <h5 class="text-sm font-semibold text-foreground">Resource Usage</h5>
                </div>
                
                <div class="p-3 space-y-4 flex-1">
                    {{-- CPU Gauge --}}
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <span class="text-[11px] font-medium text-foreground">CPU Load</span>
                            <span class="text-[11px] text-muted-foreground" id="cpu-percent">0%</span>
                        </div>
                        <div class="w-full bg-muted rounded-full h-2">
                            <div class="h-2 rounded-full transition-all duration-500" id="cpu-gauge" style="width: 0%; background-color: #22c55e;"></div>
                        </div>
                    </div>
                    
                    {{-- Memory Gauge --}}
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <span class="text-[11px] font-medium text-foreground">Memory</span>
                            <span class="text-[11px] text-muted-foreground" id="memory-percent">0%</span>
                        </div>
                        <div class="w-full bg-muted rounded-full h-2">
                            <div class="bg-emerald-500 h-2 rounded-full transition-all duration-500" id="memory-gauge" style="width: 0%"></div>
                        </div>
                        <div class="flex justify-between text-[9px] text-muted-foreground mt-1">
                            <span id="memory-used">0 MB</span>
                            <span id="memory-total">0 MB</span>
                        </div>
                    </div>
                    
                    {{-- Storage Gauge --}}
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <span class="text-[11px] font-medium text-foreground">Storage</span>
                            <span class="text-[11px] text-muted-foreground" id="storage-percent">0%</span>
                        </div>
                        <div class="w-full bg-muted rounded-full h-2">
                            <div class="bg-amber-500 h-2 rounded-full transition-all duration-500" id="storage-gauge" style="width: 0%"></div>
                        </div>
                        <div class="flex justify-between text-[9px] text-muted-foreground mt-1">
                            <span id="storage-used">0 MB</span>
                            <span id="storage-total">0 MB</span>
                        </div>
                    </div>
                </div>
                
                {{-- Quick Access --}}
                <div class="p-3 bg-muted/30 border-t border-border">
                    <h6 class="text-[9px] font-semibold text-muted-foreground uppercase tracking-wider mb-2">Quick Access</h6>
                    <div class="grid grid-cols-2 gap-1.5">
                        <a href="{{ $router->webfig_url ?? '#' }}" target="_blank" 
                            class="flex items-center justify-center gap-1.5 py-2 px-3 bg-background border border-border rounded-md text-[10px] font-medium text-blue-600 hover:border-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all">
                            <x-lucide-globe class="h-3.5 w-3.5" />WebFig
                        </a>
                        <a href="winbox://{{ $router->subdomain ?? $router->ip_address }}" 
                            class="flex items-center justify-center gap-1.5 py-2 px-3 bg-background border border-border rounded-md text-[10px] font-medium text-emerald-600 hover:border-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-all">
                            <x-lucide-terminal class="h-3.5 w-3.5" />Winbox
                        </a>
                        <a href="{{ route('nas.downloadSetupScript', encrypt($nas->id)) }}" 
                            class="flex items-center justify-center gap-1.5 py-2 px-3 bg-background border border-border rounded-md text-[10px] font-medium text-amber-600 hover:border-amber-300 hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-all">
                            <x-lucide-file-down class="h-3.5 w-3.5" />Script
                        </a>
                        <a href="{{ route('nas.show', encrypt($nas->id)) }}" 
                            class="flex items-center justify-center gap-1.5 py-2 px-3 bg-background border border-border rounded-md text-[10px] font-medium text-purple-600 hover:border-purple-300 hover:bg-purple-50 dark:hover:bg-purple-900/20 transition-all">
                            <x-lucide-settings class="h-3.5 w-3.5" />Config
                        </a>
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    {{-- Interfaces Table --}}
    <x-card>
        <div class="p-3 border-b border-border flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-network class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Network Interfaces</h5>
                    <p class="text-[10px] text-muted-foreground">Active network interfaces</p>
                </div>
            </div>
            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1 animate-pulse"></span>Live
            </span>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Interface</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Type</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">RX</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">TX</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border" id="interfaces-table">
                    <tr>
                        <td colspan="5" class="px-3 py-8">
                            <div class="flex flex-col items-center justify-center text-center">
                                <x-lucide-loader-2 class="h-6 w-6 text-muted-foreground animate-spin mb-2" />
                                <p class="text-[11px] text-muted-foreground">Loading interfaces...</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- CPU Load Chart --}}
    <x-card>
        <div class="p-3 border-b border-border flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-activity class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">CPU Load History</h5>
                    <p class="text-[10px] text-muted-foreground">Real-time monitoring</p>
                </div>
            </div>
            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1 animate-pulse"></span>Live
            </span>
        </div>
        <div class="p-3">
            <div id="cpuLoadChart" style="width: 100%; min-height: 250px;"></div>
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
    const routerInfoUrl = '{{ route("nas.router-info", encrypt($nas->id)) }}';
    let cpuChart = null;
    let cpuHistory = [];
    let timeLabels = [];
    const maxDataPoints = 20;

    function formatBytes(bytes, precision = 2) {
        if (bytes === 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        const pow = Math.floor(Math.log(bytes) / Math.log(1024));
        return (bytes / Math.pow(1024, pow)).toFixed(precision) + ' ' + units[pow];
    }

    function getLoadColor(percentage) {
        if (percentage < 50) return '#22c55e';
        if (percentage < 80) return '#eab308';
        return '#ef4444';
    }

    function initCpuChart() {
        const chartEl = document.getElementById('cpuLoadChart');
        if (!chartEl || typeof ApexCharts === 'undefined') return;
        
        const options = {
            chart: {
                type: 'area',
                height: 250,
                toolbar: { show: false },
                parentHeightOffset: 0,
                animations: {
                    enabled: true,
                    easing: 'linear',
                    dynamicAnimation: { speed: 1000 }
                }
            },
            series: [{ name: 'CPU Load', data: [] }],
            stroke: { curve: 'smooth', width: 2 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.05,
                    stops: [0, 90, 100]
                }
            },
            colors: ['#3B82F6'],
            grid: { 
                borderColor: '#E5E7EB', 
                strokeDashArray: 4,
                padding: { left: 10, right: 10 }
            },
            xaxis: {
                categories: [],
                labels: { style: { colors: '#6B7280', fontSize: '9px' } }
            },
            yaxis: {
                min: 0,
                max: 100,
                tickAmount: 5,
                labels: {
                    formatter: val => val + '%',
                    style: { colors: '#6B7280', fontSize: '10px' }
                }
            },
            tooltip: { y: { formatter: val => val + '%' } }
        };

        cpuChart = new ApexCharts(chartEl, options);
        cpuChart.render();
    }

    function updateCpuChart(cpuLoad) {
        if (!cpuChart) return;
        
        const now = new Date().toLocaleTimeString('en-US', { 
            hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' 
        });

        cpuHistory.push(cpuLoad);
        timeLabels.push(now);

        if (cpuHistory.length > maxDataPoints) {
            cpuHistory.shift();
            timeLabels.shift();
        }

        cpuChart.updateSeries([{ name: 'CPU Load', data: cpuHistory }]);
        cpuChart.updateOptions({ xaxis: { categories: timeLabels } });
    }

    function updateDashboard(data) {
        // Status indicator
        const statusIndicator = document.getElementById('status-indicator');
        const statusEl = document.getElementById('router-status');
        
        if (data.status === 'online') {
            if (statusIndicator) {
                statusIndicator.innerHTML = '<span class="w-full h-full rounded-full bg-emerald-500 block"></span>';
            }
            if (statusEl) {
                statusEl.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium';
                statusEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span>Online';
            }
        } else {
            if (statusIndicator) {
                statusIndicator.innerHTML = '<span class="w-full h-full rounded-full bg-red-500 block"></span>';
            }
            if (statusEl) {
                statusEl.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700 font-medium';
                statusEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1"></span>Offline';
            }
        }

        // Identity & Version
        const identityEl = document.getElementById('router-identity');
        if (identityEl) identityEl.textContent = data.identity || '--';
        
        const versionEl = document.getElementById('router-version');
        if (versionEl) versionEl.textContent = 'RouterOS v' + (data.version || '--');

        // CPU
        const cpuLoad = parseInt(data.cpu_load) || 0;
        updateElement('cpu-load', cpuLoad + '%');
        updateElement('cpu-percent', cpuLoad + '%');
        updateBar('cpu-bar', cpuLoad);
        
        const cpuGaugeEl = document.getElementById('cpu-gauge');
        if (cpuGaugeEl) {
            cpuGaugeEl.style.width = cpuLoad + '%';
            cpuGaugeEl.style.backgroundColor = getLoadColor(cpuLoad);
        }
        
        updateElement('cpu-info', data.cpu || '--');
        updateElement('cpu-freq', (data.cpu_frequency || 0) + ' MHz');
        updateElement('cpu-count', data.cpu_count || '--');

        // Memory
        const memPercent = parseFloat(data.memory_percentage) || 0;
        updateElement('memory-usage', memPercent.toFixed(1) + '%');
        updateElement('memory-percent', memPercent.toFixed(1) + '%');
        updateBar('memory-bar', memPercent);
        updateBar('memory-gauge', memPercent);
        updateElement('memory-used', formatBytes(data.used_memory || 0));
        updateElement('memory-total', formatBytes(data.total_memory || 0));

        // Storage
        const storagePercent = parseFloat(data.hdd_percentage) || 0;
        updateElement('storage-usage', storagePercent.toFixed(1) + '%');
        updateElement('storage-percent', storagePercent.toFixed(1) + '%');
        updateBar('storage-bar', storagePercent);
        updateBar('storage-gauge', storagePercent);
        updateElement('storage-used', formatBytes(data.used_hdd || 0));
        updateElement('storage-total', formatBytes(data.total_hdd || 0));

        // Uptime
        updateElement('uptime', data.uptime || '--');

        // Users
        updateElement('ppp-count', data.ppp_active_count || 0);
        updateElement('hotspot-count', data.hotspot_active_count || 0);
        updateElement('total-users', data.total_active_users || 0);

        // System Info
        updateElement('board-name', data.board_name || '--');
        updateElement('model', data.model || '--');
        updateElement('architecture', data.architecture || '--');
        updateElement('serial-number', data.serial_number || '--');
        updateElement('ros-version', data.version || '--');
        updateElement('firmware', data.current_firmware || '--');
        updateElement('license-level', 'Level ' + (data.license_level || '--'));
        updateElement('interface-count', data.interface_count || 0);

        // Temperature
        const tempCard = document.getElementById('temp-card');
        const tempEl = document.getElementById('temperature');
        if (tempCard && tempEl) {
            if (data.temperature !== null && data.temperature !== undefined) {
                tempEl.textContent = data.temperature + '°C';
                tempCard.style.display = 'flex';
            } else {
                tempCard.style.display = 'none';
            }
        }

        // Interfaces
        updateInterfacesTable(data.interfaces || []);

        // Chart
        if (data.status === 'online') {
            updateCpuChart(cpuLoad);
        }
    }

    function updateElement(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    function updateBar(id, percent) {
        const el = document.getElementById(id);
        if (el) el.style.width = percent + '%';
    }

    function updateInterfacesTable(interfaces) {
        const tbody = document.getElementById('interfaces-table');
        if (!tbody) return;
        
        if (!interfaces || interfaces.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="px-3 py-8">
                        <div class="flex flex-col items-center justify-center text-center">
                            <svg class="h-6 w-6 text-muted-foreground mb-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
                            <p class="text-[11px] text-muted-foreground">No interfaces found</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = interfaces.map(iface => `
            <tr class="hover:bg-muted/30">
                <td class="px-3 py-2">
                    <div class="flex items-center gap-2">
                        <div class="p-1 rounded bg-blue-500/10">
                            <svg class="h-3 w-3 text-blue-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
                        </div>
                        <span class="font-medium text-foreground">${iface.name || '--'}</span>
                    </div>
                </td>
                <td class="px-3 py-2">
                    <span class="text-muted-foreground">${iface.type || '--'}</span>
                </td>
                <td class="px-3 py-2">
                    ${iface.disabled ? 
                        '<span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">Disabled</span>' :
                        (iface.running ? 
                            '<span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span>Running</span>' :
                            '<span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700 font-medium">Down</span>'
                        )
                    }
                </td>
                <td class="px-3 py-2">
                    <span class="inline-flex items-center text-[10px] text-emerald-600 font-medium">
                        <svg class="h-3 w-3 mr-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        ${formatBytes(iface.rx_byte || 0)}
                    </span>
                </td>
                <td class="px-3 py-2">
                    <span class="inline-flex items-center text-[10px] text-blue-600 font-medium">
                        <svg class="h-3 w-3 mr-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg>
                        ${formatBytes(iface.tx_byte || 0)}
                    </span>
                </td>
            </tr>
        `).join('');
    }

    async function fetchRouterData() {
        try {
            const response = await fetch(routerInfoUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                credentials: 'same-origin'
            });
            
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            
            const result = await response.json();
            
            if (result.success) {
                updateDashboard(result.data);
            } else {
                updateDashboard(result.data || { status: 'offline', error: result.error });
            }
        } catch (error) {
            console.error('Failed to fetch router data:', error);
            updateDashboard({ status: 'offline', error: error.message });
        }
    }

    function refreshRouterData() {
        const refreshIcon = document.getElementById('refresh-icon');
        if (refreshIcon) refreshIcon.classList.add('animate-spin');
        
        const statusEl = document.getElementById('router-status');
        if (statusEl) {
            statusEl.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium';
            statusEl.innerHTML = '<svg class="h-2.5 w-2.5 mr-1 animate-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>Refreshing...';
        }
        
        fetchRouterData().finally(() => {
            if (refreshIcon) refreshIcon.classList.remove('animate-spin');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (typeof ApexCharts !== 'undefined') {
            initCpuChart();
        }
        
        fetchRouterData();
        setInterval(fetchRouterData, 10000);
    });
</script>
@endpush