@extends('layouts.app')

@section('content')
<div class="space-y-3 max-w-4xl mx-auto">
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
            <li>
                <a href="{{ route('nas.show', encrypt($nas->id)) }}" class="text-muted-foreground hover:text-foreground">{{ $router->name }}</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Auto Configure</li>
        </ol>
    </nav>

    {{-- Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center">
                        <x-lucide-wand-2 class="h-6 w-6 text-primary" />
                    </div>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-bold text-foreground">{{ $router->name }}</h1>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded font-medium" id="connection-status">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1"></span>
                            <span class="text-slate-500">Checking...</span>
                        </span>
                    </div>
                    <p class="text-[11px] text-muted-foreground flex items-center gap-1">
                        <x-lucide-globe class="h-3 w-3" />{{ $router->ip_address }}
                    </p>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <span class="text-[9px] text-muted-foreground" id="last-seen-text"></span>
                <a href="{{ route('nas.show', encrypt($nas->id)) }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-medium text-muted-foreground bg-muted/50 border border-border rounded-md hover:bg-muted transition-all">
                    <x-lucide-arrow-left class="h-3.5 w-3.5" />Back to Site
                </a>
            </div>
        </div>
    </x-card>

    {{-- Progress Steps --}}
    <div class="flex items-center justify-center gap-2 md:gap-4 py-2">
        @foreach([['num' => 1, 'label' => 'Download & Import', 'icon' => 'download'], ['num' => 2, 'label' => 'Configure', 'icon' => 'settings'], ['num' => 3, 'label' => 'Complete', 'icon' => 'check-circle']] as $step)
        <div class="flex items-center">
            <div class="flex flex-col items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold transition-all border-2
                    {{ $step['num'] === 1 ? 'bg-primary text-primary-foreground border-primary' : 'bg-muted text-muted-foreground border-border' }}" 
                    id="step-dot-{{ $step['num'] }}">
                    {{ $step['num'] }}
                </div>
                <span class="text-[9px] mt-1 text-muted-foreground hidden md:block">{{ $step['label'] }}</span>
            </div>
            @if($step['num'] < 3)
            <div class="w-12 md:w-16 h-0.5 mx-2 rounded bg-border" id="step-line-{{ $step['num'] }}"></div>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Step 1: Download & Import RSC Script --}}
    <div class="wizard-step" id="step-1">
        <x-card>
            <div class="p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-download class="h-4 w-4 text-blue-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Step 1: Download & Import Setup Script</h5>
                        <p class="text-[10px] text-muted-foreground">Download the RSC file and import it into your MikroTik router</p>
                    </div>
                </div>
            </div>
            
            <div class="p-3 space-y-4">
                {{-- Download Section --}}
                <div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                    <div class="flex flex-col md:flex-row md:items-center gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <x-lucide-file-code class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                                <h6 class="text-[12px] font-semibold text-blue-800 dark:text-blue-300">Radiax Setup Script</h6>
                            </div>
                            <p class="text-[10px] text-blue-700 dark:text-blue-400 mb-1">
                                This script will configure VPN connection and the task system that allows automatic configuration.
                            </p>
                            <p class="text-[9px] text-blue-600 dark:text-blue-500">
                                File: <code class="bg-blue-100 dark:bg-blue-900/50 px-1 rounded">radiax-setup-{{ $router->id }}.rsc</code>
                            </p>
                        </div>
                        <a href="{{ route('nas.wizard.download-setup', encrypt($nas->id)) }}" 
                           class="inline-flex items-center justify-center gap-2 px-6 py-3 text-[12px] font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors shadow-lg shadow-blue-500/25">
                            <x-lucide-download class="h-5 w-5" />
                            Download RSC Script
                        </a>
                    </div>
                </div>

                {{-- Instructions --}}
                <div class="space-y-3">
                    <h6 class="text-[11px] font-semibold text-foreground flex items-center gap-2">
                        <x-lucide-list-ordered class="h-4 w-4 text-muted-foreground" />
                        How to Import the Script
                    </h6>
                    
                    <div class="grid gap-2">
                        <div class="flex gap-3 p-3 bg-muted/30 rounded-lg">
                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-[10px] font-bold">1</span>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Download the RSC file</p>
                                <p class="text-[10px] text-muted-foreground">Click the download button above to save the script file</p>
                            </div>
                        </div>
                        
                        <div class="flex gap-3 p-3 bg-muted/30 rounded-lg">
                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-[10px] font-bold">2</span>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Upload to MikroTik</p>
                                <p class="text-[10px] text-muted-foreground">Open Winbox ? Files menu ? Drag & drop the .rsc file</p>
                            </div>
                        </div>
                        
                        <div class="flex gap-3 p-3 bg-muted/30 rounded-lg">
                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-[10px] font-bold">3</span>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Import the script</p>
                                <p class="text-[10px] text-muted-foreground">Open Terminal and run:</p>
                                <code class="block mt-1 p-2 bg-slate-900 text-emerald-400 rounded text-[10px] font-mono">/import file-name=radiax-setup-{{ $router->id }}.rsc</code>
                            </div>
                        </div>
                        
                        <div class="flex gap-3 p-3 bg-muted/30 rounded-lg">
                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-[10px] font-bold">4</span>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Wait for connection</p>
                                <p class="text-[10px] text-muted-foreground">The router will connect to Radiax automatically. This may take up to 30 seconds.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Alternative: Manual Scripts --}}
                <details class="border border-border rounded-lg group">
                    <summary class="p-2.5 bg-muted/50 cursor-pointer flex items-center justify-between hover:bg-muted transition-colors rounded-t-lg">
                        <span class="text-[11px] font-medium text-foreground flex items-center gap-2">
                            <x-lucide-code class="h-3.5 w-3.5 text-muted-foreground" />
                            Alternative: Copy Scripts Manually
                        </span>
                        <span class="text-[9px] text-muted-foreground flex items-center gap-1">
                            Click to expand
                            <x-lucide-chevron-down class="h-3 w-3 transition-transform group-open:rotate-180" />
                        </span>
                    </summary>
                    <div class="p-3 space-y-3 border-t border-border">
                        <p class="text-[10px] text-muted-foreground">If you prefer, you can copy and paste these scripts manually in the MikroTik terminal:</p>
                        
                        {{-- VPN Script --}}
                        <div class="border border-border rounded-lg overflow-hidden">
                            <div class="flex items-center justify-between p-2 bg-blue-50 dark:bg-blue-900/20 border-b border-blue-200 dark:border-blue-800">
                                <span class="text-[10px] font-medium text-foreground">VPN Connection</span>
                                <button onclick="copyScript('vpn-script')" class="inline-flex items-center gap-1 px-2 py-1 text-[9px] font-medium text-white bg-blue-500 rounded hover:bg-blue-600 transition-colors">
                                    <x-lucide-copy class="h-2.5 w-2.5" />Copy
                                </button>
                            </div>
                            <pre id="vpn-script" class="bg-slate-900 text-emerald-400 p-2 text-[9px] overflow-x-auto max-h-24 overflow-y-auto font-mono m-0">{{ $scripts['vpn'] ?? '# VPN script not available' }}</pre>
                        </div>

                        {{-- RADIUS Script --}}
                        <div class="border border-border rounded-lg overflow-hidden">
                            <div class="flex items-center justify-between p-2 bg-emerald-50 dark:bg-emerald-900/20 border-b border-emerald-200 dark:border-emerald-800">
                                <span class="text-[10px] font-medium text-foreground">RADIUS Configuration</span>
                                <button onclick="copyScript('radius-script')" class="inline-flex items-center gap-1 px-2 py-1 text-[9px] font-medium text-white bg-emerald-500 rounded hover:bg-emerald-600 transition-colors">
                                    <x-lucide-copy class="h-2.5 w-2.5" />Copy
                                </button>
                            </div>
                            <pre id="radius-script" class="bg-slate-900 text-emerald-400 p-2 text-[9px] overflow-x-auto max-h-20 overflow-y-auto font-mono m-0">{{ $scripts['radius'] ?? '# RADIUS script not available' }}</pre>
                        </div>
                    </div>
                </details>

                {{-- Quick Access Info --}}
                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                    <div class="flex items-start gap-2">
                        <x-lucide-info class="h-4 w-4 text-amber-500 flex-shrink-0 mt-0.5" />
                        <div class="flex-1">
                            <p class="text-[11px] font-medium text-amber-800 dark:text-amber-300 mb-2">Router Access Details</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[10px]">
                                <div class="flex items-center gap-1">
                                    <span class="text-amber-600 dark:text-amber-400">WebFig:</span>
                                    <a href="{{ $router->webfig_url ?? '#' }}" target="_blank" class="text-amber-700 dark:text-amber-300 hover:underline font-mono truncate">{{ $router->subdomain ?? $router->ip_address }}</a>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-amber-600 dark:text-amber-400">User:</span>
                                    <code class="text-amber-700 dark:text-amber-300 font-mono">{{ $router->username ?? 'admin' }}</code>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-amber-600 dark:text-amber-400">Pass:</span>
                                    <code class="text-amber-700 dark:text-amber-300 font-mono">{{ $router->password ?? '••••••' }}</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-muted/30 border-t border-border">
                <button onclick="checkRouterOnline()" id="verify-btn" class="w-full h-10 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                    <x-lucide-wifi class="h-4 w-4 mr-2" />
                    <span>I've Imported the Script - Check Connection</span>
                    <x-lucide-arrow-right class="h-4 w-4 ml-2" />
                </button>
            </div>
        </x-card>
    </div>

    {{-- Step 2: Configure --}}
    <div class="wizard-step hidden" id="step-2">
        <x-card>
            <div class="p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-amber-500/10">
                        <x-lucide-settings class="h-4 w-4 text-amber-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Step 2: Configure Your Router</h5>
                        <p class="text-[10px] text-muted-foreground">Select your network ports and services to enable</p>
                    </div>
                </div>
            </div>
            
            <div class="p-3 space-y-4">
                {{-- Router Info --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 p-3 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-lg">
                    <div class="text-center">
                        <span class="block text-[9px] text-muted-foreground mb-0.5">Router</span>
                        <span class="text-[11px] font-semibold text-foreground" id="router-identity">--</span>
                    </div>
                    <div class="text-center">
                        <span class="block text-[9px] text-muted-foreground mb-0.5">Version</span>
                        <span class="text-[11px] font-semibold text-foreground" id="router-version">--</span>
                    </div>
                    <div class="text-center">
                        <span class="block text-[9px] text-muted-foreground mb-0.5">Board</span>
                        <span class="text-[11px] font-semibold text-foreground" id="router-board">--</span>
                    </div>
                    <div class="text-center">
                        <span class="block text-[9px] text-muted-foreground mb-0.5">Architecture</span>
                        <span class="text-[11px] font-semibold text-foreground" id="router-arch">--</span>
                    </div>
                </div>

                {{-- WAN Port --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
                        <x-lucide-globe class="h-3.5 w-3.5 text-red-500" />
                        WAN Port
                        <span class="text-[9px] text-muted-foreground font-normal">(Your internet/uplink connection)</span>
                    </label>
                    <select id="wan-port" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3">
                        <option value="">Select WAN port...</option>
                    </select>
                </div>

                {{-- LAN Ports --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
                        <x-lucide-git-merge class="h-3.5 w-3.5 text-emerald-500" />
                        LAN Ports
                        <span class="text-[9px] text-muted-foreground font-normal">(Click to select for bridge: <strong class="text-primary">{{ $bridgeName }}</strong>)</span>
                    </label>
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-2" id="bridge-ports-container">
                        <div class="col-span-full flex flex-col items-center justify-center py-6 text-muted-foreground">
                            <x-lucide-loader-2 class="h-6 w-6 animate-spin mb-2" />
                            <p class="text-[11px]">Loading ports...</p>
                        </div>
                    </div>
                </div>

                {{-- Services --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
                        <x-lucide-server class="h-3.5 w-3.5 text-blue-500" />
                        Services to Enable
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="flex items-center gap-3 cursor-pointer p-3 rounded-lg bg-muted/50 hover:bg-muted border-2 border-transparent has-[:checked]:border-primary has-[:checked]:bg-primary/5 transition-all">
                            <input type="checkbox" id="enable-pppoe" checked class="w-4 h-4 rounded text-primary focus:ring-primary">
                            <div>
                                <span class="block text-[11px] font-medium text-foreground">PPPoE Server</span>
                                <span class="text-[9px] text-muted-foreground">For home/fiber connections</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer p-3 rounded-lg bg-muted/50 hover:bg-muted border-2 border-transparent has-[:checked]:border-primary has-[:checked]:bg-primary/5 transition-all">
                            <input type="checkbox" id="enable-hotspot" class="w-4 h-4 rounded text-primary focus:ring-primary">
                            <div>
                                <span class="block text-[11px] font-medium text-foreground">Hotspot Server</span>
                                <span class="text-[9px] text-muted-foreground">For WiFi voucher systems</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Summary --}}
                <div class="p-3 bg-muted/50 rounded-lg">
                    <span class="text-[9px] font-semibold text-muted-foreground uppercase tracking-wider mb-2 block">Configuration Summary</span>
                    <div class="grid grid-cols-2 gap-3 text-[11px]">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">WAN Port:</span>
                            <span class="font-medium text-foreground" id="summary-wan">Not selected</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">LAN Ports:</span>
                            <span class="font-medium text-foreground" id="summary-lan">0 selected</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-muted/30 border-t border-border flex flex-col sm:flex-row gap-2">
                <button onclick="goToStep(1)" class="h-9 px-4 text-[11px] font-medium border border-input bg-background rounded-md hover:bg-accent transition-colors inline-flex items-center justify-center">
                    <x-lucide-arrow-left class="h-3.5 w-3.5 mr-1.5" />Back
                </button>
                <button onclick="queueConfiguration()" id="start-config-btn" class="flex-1 h-10 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-emerald-600 text-white hover:bg-emerald-700 font-medium">
                    <x-lucide-send class="h-4 w-4 mr-2" />
                    <span>Queue Configuration Task</span>
                    <x-lucide-arrow-right class="h-4 w-4 ml-2" />
                </button>
            </div>
        </x-card>
    </div>

    {{-- Step 3: Progress & Results --}}
    <div class="wizard-step hidden" id="step-3">
        <x-card>
            <div class="p-3 border-b border-border">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-blue-500/10" id="config-icon-box">
                            <x-lucide-loader-2 class="h-5 w-5 text-blue-500 animate-spin" id="config-icon" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground" id="config-title">Waiting for Router...</h5>
                            <p class="text-[10px] text-muted-foreground" id="config-subtitle">The router will pick up the task within 30 seconds</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="block text-[9px] text-muted-foreground">Router Status</span>
                        <span class="text-[11px] font-semibold" id="router-status-badge">
                            <span class="inline-flex items-center gap-1 text-amber-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Waiting
                            </span>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="p-3">
                {{-- Progress Log --}}
                <div class="bg-slate-900 rounded-lg p-3 h-56 md:h-72 overflow-y-auto mb-3" id="config-log">
                    <div class="font-mono text-[10px] space-y-1" id="log-content">
                        <p class="text-blue-400">Initializing...</p>
                    </div>
                </div>

                {{-- Task Status --}}
                <div class="p-3 bg-muted/50 rounded-lg mb-3" id="task-status-box">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[9px] text-muted-foreground">Task ID</span>
                            <span class="block text-[11px] font-mono font-medium text-foreground" id="task-id-display">--</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[9px] text-muted-foreground">Status</span>
                            <span class="block text-[11px] font-semibold" id="task-status-display">Pending</span>
                        </div>
                    </div>
                </div>

                {{-- Results --}}
                <div class="hidden space-y-3" id="config-results">
                    <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800" id="success-box">
                        <div class="flex items-center gap-2 text-emerald-700 dark:text-emerald-400 font-medium text-[11px] mb-2">
                            <x-lucide-check-circle class="h-4 w-4" />Successfully Configured
                        </div>
                        <p class="text-[10px] text-emerald-700 dark:text-emerald-300">
                            Your router has been configured automatically. All services are now ready to use.
                        </p>
                    </div>
                    
                    <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 hidden" id="error-box">
                        <div class="flex items-center gap-2 text-red-700 dark:text-red-400 font-medium text-[11px] mb-2">
                            <x-lucide-alert-circle class="h-4 w-4" />Configuration Failed
                        </div>
                        <p class="text-[10px] text-red-700 dark:text-red-300" id="error-message">An error occurred during configuration.</p>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-muted/30 border-t border-border flex flex-col sm:flex-row gap-2">
                <button onclick="goToStep(2)" class="h-9 px-4 text-[11px] font-medium border border-input bg-background rounded-md hover:bg-accent transition-colors inline-flex items-center justify-center hidden" id="retry-btn">
                    <x-lucide-refresh-cw class="h-3.5 w-3.5 mr-1.5" />Try Again
                </button>
                <div class="flex-1"></div>
                <a href="{{ route('nas.dashboard', encrypt($nas->id)) }}" class="h-10 px-6 text-[11px] inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium hidden" id="finish-btn">
                    <x-lucide-layout-dashboard class="h-4 w-4 mr-2" />
                    <span>Go to Dashboard</span>
                    <x-lucide-arrow-right class="h-4 w-4 ml-2" />
                </a>
            </div>
        </x-card>
    </div>
</div>

{{-- Loading Overlay --}}
<div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden" id="loading-overlay">
    <x-card class="p-4 flex items-center gap-3 shadow-2xl mx-4 min-w-[200px]">
        <x-lucide-loader-2 class="h-6 w-6 text-primary animate-spin" />
        <span class="text-sm font-medium text-foreground" id="loading-text">Loading...</span>
    </x-card>
</div>

{{-- Toast Container --}}
<div id="toast-container" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
@endsection

@push('scripts')
<script>
    const nasId = '{{ encrypt($nas->id) }}';
    const bridgeName = '{{ $bridgeName }}';
    
    let currentStep = 1;
    let routerInterfaces = [];
    let selectedPorts = new Set();
    let currentTaskId = null;
    let pollInterval = null;
    let statusCheckInterval = null;

    // ============================================
    // UTILITY FUNCTIONS
    // ============================================

    function copyScript(id) {
        const el = document.getElementById(id);
        if (!el) return;
        const text = el.textContent || el.innerText;
        
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => showToast('Copied to clipboard!', 'success'));
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                showToast('Copied to clipboard!', 'success');
            } catch (e) {
                showToast('Copy failed', 'error');
            }
            document.body.removeChild(ta);
        }
    }

    function showToast(msg, type = 'info') {
        const colors = {
            success: 'bg-emerald-100 text-emerald-700 border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700',
            error: 'bg-red-100 text-red-700 border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700',
            info: 'bg-blue-100 text-blue-700 border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700',
            warning: 'bg-amber-100 text-amber-700 border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700'
        };
        const icons = {
            success: '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
            error: '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
            info: '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
            warning: '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
        };
        
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `flex items-center gap-2 px-4 py-2.5 rounded-lg border shadow-lg text-[11px] font-medium animate-fade-in ${colors[type]}`;
        toast.innerHTML = `${icons[type]} ${msg}`;
        container.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    function showLoading(text) {
        document.getElementById('loading-text').textContent = text;
        document.getElementById('loading-overlay').classList.remove('hidden');
    }
    
    function hideLoading() {
        document.getElementById('loading-overlay').classList.add('hidden');
    }

    function goToStep(step) {
        // Stop any existing polling
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
        
        document.querySelectorAll('.wizard-step').forEach(el => el.classList.add('hidden'));
        document.getElementById(`step-${step}`).classList.remove('hidden');
        
        for (let i = 1; i <= 3; i++) {
            const dot = document.getElementById(`step-dot-${i}`);
            const line = document.getElementById(`step-line-${i}`);
            
            if (i < step) {
                dot.className = 'w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold bg-emerald-500 text-white border-2 border-emerald-500';
                dot.innerHTML = '<svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>';
                if (line) line.className = 'w-12 md:w-16 h-0.5 mx-2 rounded bg-emerald-500';
            } else if (i === step) {
                dot.className = 'w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold bg-primary text-primary-foreground border-2 border-primary';
                dot.textContent = i;
            } else {
                dot.className = 'w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold bg-muted text-muted-foreground border-2 border-border';
                dot.textContent = i;
                if (line) line.className = 'w-12 md:w-16 h-0.5 mx-2 rounded bg-border';
            }
        }
        
        currentStep = step;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function addLog(msg, type = 'info') {
        const log = document.getElementById('log-content');
        const colors = { 
            info: 'text-blue-400', 
            success: 'text-emerald-400', 
            error: 'text-red-400', 
            warning: 'text-amber-400',
            dim: 'text-slate-500'
        };
        const timestamp = new Date().toLocaleTimeString();
        log.innerHTML += `<p class="${colors[type]}"><span class="text-slate-600">[${timestamp}]</span> ${msg}</p>`;
        document.getElementById('config-log').scrollTop = document.getElementById('config-log').scrollHeight;
    }

    // ============================================
    // STEP 1: CHECK ROUTER ONLINE STATUS
    // ============================================

    async function checkRouterOnline() {
        const btn = document.getElementById('verify-btn');
        btn.disabled = true;
        btn.innerHTML = '<svg class="h-4 w-4 mr-2 animate-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>Checking connection...';
        
        showLoading('Checking if router is online...');
        
        try {
            const res = await fetch(`/nas/${nasId}/wizard/task-status`);
            const data = await res.json();
            
            if (data.success && data.data.router_online) {
                // Router is online - update status
                updateConnectionStatus(true, data.data.last_seen);
                
                // Try to get router info via API
                await loadRouterInfo();
                await loadInterfaces();
                
                hideLoading();
                showToast('Router is connected!', 'success');
                goToStep(2);
            } else {
                hideLoading();
                updateConnectionStatus(false, data.data?.last_seen);
                showToast('Router is not online yet. Please import the setup script first.', 'warning');
                resetVerifyButton();
            }
        } catch (e) {
            hideLoading();
            showToast('Error checking connection: ' + e.message, 'error');
            resetVerifyButton();
        }
    }

    function updateConnectionStatus(online, lastSeen) {
        const statusEl = document.getElementById('connection-status');
        const lastSeenEl = document.getElementById('last-seen-text');
        
        if (online) {
            statusEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span><span class="text-emerald-600 dark:text-emerald-400">Online</span>';
            statusEl.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/30 border border-emerald-300 dark:border-emerald-700 font-medium';
        } else {
            statusEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1"></span><span class="text-slate-500">Offline</span>';
            statusEl.className = 'inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-600 font-medium';
        }
        
        if (lastSeenEl && lastSeen) {
            lastSeenEl.textContent = `Last seen: ${lastSeen}`;
        }
    }

    function resetVerifyButton() {
        const btn = document.getElementById('verify-btn');
        btn.disabled = false;
        btn.innerHTML = '<svg class="h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg><span>I\'ve Imported the Script - Check Connection</span><svg class="h-4 w-4 ml-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
    }

    // ============================================
    // STEP 2: LOAD ROUTER INFO & INTERFACES
    // ============================================

    async function loadRouterInfo() {
        try {
            const res = await fetch(`/nas/${nasId}/wizard/check-connection`);
            const data = await res.json();
            
            if (data.success) {
                document.getElementById('router-identity').textContent = data.data.identity || '--';
                document.getElementById('router-version').textContent = data.data.version || '--';
                document.getElementById('router-board').textContent = data.data.board || '--';
                document.getElementById('router-arch').textContent = data.data.architecture || '--';
            }
        } catch (e) {
            console.error('Load router info failed:', e);
        }
    }

    async function loadInterfaces() {
        try {
            const res = await fetch(`/nas/${nasId}/wizard/interfaces`);
            const data = await res.json();
            
            if (data.success) {
                routerInterfaces = data.data.interfaces;
                selectedPorts.clear();
                
                const wan = document.getElementById('wan-port');
                wan.innerHTML = '<option value="">Select WAN port...</option>';
                routerInterfaces.forEach(i => {
                    const status = i.running ? '??' : '?';
                    wan.innerHTML += `<option value="${i.name}">${status} ${i.name}</option>`;
                });
                
                // Auto-select ether1 as WAN if it exists
                if (routerInterfaces.find(i => i.name === 'ether1')) {
                    wan.value = 'ether1';
                }
                
                // Auto-select other ports as LAN
                routerInterfaces.forEach(i => {
                    if (i.name !== 'ether1' && i.name.startsWith('ether')) {
                        selectedPorts.add(i.name);
                    }
                });
                
                renderPorts();
                wan.onchange = () => { renderPorts(); updateSummary(); };
                updateSummary();
            }
        } catch (e) {
            console.error('Load interfaces failed:', e);
            document.getElementById('bridge-ports-container').innerHTML = 
                '<div class="col-span-full text-center py-4 text-muted-foreground text-[11px]">Could not load interfaces. Router may be offline.</div>';
        }
    }

    function renderPorts() {
        const wanPort = document.getElementById('wan-port').value;
        const container = document.getElementById('bridge-ports-container');
        container.innerHTML = '';
        
        if (routerInterfaces.length === 0) {
            container.innerHTML = '<div class="col-span-full flex flex-col items-center justify-center py-6 text-muted-foreground"><svg class="h-6 w-6 mb-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><p class="text-[11px]">No interfaces found</p></div>';
            return;
        }
        
        routerInterfaces.forEach(iface => {
            const isWan = iface.name === wanPort;
            const isSelected = selectedPorts.has(iface.name) && !isWan;
            
            if (isWan && selectedPorts.has(iface.name)) {
                selectedPorts.delete(iface.name);
            }
            
            const div = document.createElement('div');
            div.innerHTML = `
                <div onclick="${isWan ? '' : `togglePort('${iface.name}')`}" 
                     class="p-2.5 rounded-lg border-2 text-center cursor-pointer transition-all select-none
                            ${isWan ? 'opacity-40 cursor-not-allowed border-border bg-muted' : 
                              isSelected ? 'border-primary bg-primary/5 shadow-md scale-105' : 
                              'border-border bg-background hover:border-primary/50 hover:shadow-sm'}">
                    <div class="text-lg mb-0.5">${iface.running ? '??' : '?'}</div>
                    <div class="font-semibold text-[11px] text-foreground">${iface.name}</div>
                    <div class="text-[9px] mt-0.5 ${iface.running ? 'text-emerald-500' : 'text-muted-foreground'}">${iface.running ? 'Active' : 'Inactive'}</div>
                    ${isWan ? '<div class="text-[8px] text-amber-600 mt-1 font-bold">WAN</div>' : ''}
                    ${isSelected ? '<div class="text-[8px] text-primary mt-1 font-bold">? LAN</div>' : ''}
                </div>
            `;
            container.appendChild(div);
        });
    }

    function togglePort(name) {
        if (selectedPorts.has(name)) {
            selectedPorts.delete(name);
        } else {
            selectedPorts.add(name);
        }
        renderPorts();
        updateSummary();
    }

    function updateSummary() {
        const wanPort = document.getElementById('wan-port').value;
        document.getElementById('summary-wan').textContent = wanPort || 'Not selected';
        document.getElementById('summary-lan').textContent = selectedPorts.size > 0 ? `${selectedPorts.size} port${selectedPorts.size > 1 ? 's' : ''}` : '0 selected';
    }

    // ============================================
    // STEP 3: QUEUE CONFIGURATION & POLL STATUS
    // ============================================

    async function queueConfiguration() {
        const wanPort = document.getElementById('wan-port').value;
        const bridgePorts = Array.from(selectedPorts).filter(p => p !== wanPort);
        const enablePppoe = document.getElementById('enable-pppoe').checked;
        const enableHotspot = document.getElementById('enable-hotspot').checked;
        
        if (!wanPort) { 
            showToast('Please select a WAN port', 'error'); 
            return; 
        }
        if (bridgePorts.length === 0) { 
            showToast('Please select at least one LAN port', 'error'); 
            return; 
        }
        
        goToStep(3);
        resetStep3UI();
        
        addLog('?? Queueing configuration task...', 'info');
        addLog(`   Bridge: ${bridgeName}`, 'dim');
        addLog(`   WAN: ${wanPort}`, 'dim');
        addLog(`   LAN: ${bridgePorts.join(', ')}`, 'dim');
        addLog(`   PPPoE: ${enablePppoe ? 'Yes' : 'No'} | Hotspot: ${enableHotspot ? 'Yes' : 'No'}`, 'dim');
        addLog('', 'info');
        
        try {
            const res = await fetch(`/nas/${nasId}/wizard/queue-config`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    bridge_name: bridgeName,
                    bridge_ports: bridgePorts,
                    wan_port: wanPort,
                    enable_pppoe: enablePppoe,
                    enable_hotspot: enableHotspot
                })
            });
            
            const data = await res.json();
            
            if (data.success) {
                currentTaskId = data.task_id;
                document.getElementById('task-id-display').textContent = `#${currentTaskId}`;
                
                addLog('? Configuration task queued successfully!', 'success');
                addLog(`   Task ID: #${currentTaskId}`, 'dim');
                addLog('', 'info');
                addLog('? Waiting for router to pick up task...', 'warning');
                addLog('   The router checks for tasks every 30 seconds.', 'dim');
                
                // Start polling for task status
                startTaskPolling();
            } else {
                addLog('? Failed to queue task: ' + (data.message || 'Unknown error'), 'error');
                showConfigError(data.message || 'Failed to queue configuration task');
            }
        } catch (e) {
            addLog('? Error: ' + e.message, 'error');
            showConfigError(e.message);
        }
    }

    function resetStep3UI() {
        const log = document.getElementById('log-content');
        log.innerHTML = '';
        
        document.getElementById('config-results').classList.add('hidden');
        document.getElementById('success-box').classList.remove('hidden');
        document.getElementById('error-box').classList.add('hidden');
        document.getElementById('finish-btn').classList.add('hidden');
        document.getElementById('retry-btn').classList.add('hidden');
        
        document.getElementById('config-icon-box').className = 'p-2 rounded-lg bg-blue-500/10';
        document.getElementById('config-icon-box').innerHTML = '<svg class="h-5 w-5 text-blue-500 animate-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>';
        document.getElementById('config-title').textContent = 'Waiting for Router...';
        document.getElementById('config-subtitle').textContent = 'The router will pick up the task within 30 seconds';
        
        document.getElementById('task-status-display').textContent = 'Pending';
        document.getElementById('task-status-display').className = 'block text-[11px] font-semibold text-amber-600';
        
        document.getElementById('router-status-badge').innerHTML = '<span class="inline-flex items-center gap-1 text-amber-600"><span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>Waiting</span>';
    }

    function startTaskPolling() {
        let pollCount = 0;
        const maxPolls = 120; // 2 minutes at 1s intervals
        
        pollInterval = setInterval(async () => {
            pollCount++;
            
            if (pollCount > maxPolls) {
                clearInterval(pollInterval);
                addLog('', 'info');
                addLog('?? Timeout waiting for task completion', 'warning');
                addLog('   The task may still be running. Check the router logs.', 'dim');
                showConfigError('Timeout waiting for task completion. The router may still be processing.');
                return;
            }
            
            try {
                const res = await fetch(`/nas/${nasId}/wizard/task-status`);
                const data = await res.json();
                
                if (data.success) {
                    // Update router online status
                    updateRouterStatusBadge(data.data.router_online, data.data.last_seen);
                    
                    // Find our task
                    const task = data.data.tasks?.find(t => t.id === currentTaskId);
                    
                    if (task) {
                        updateTaskStatus(task);
                        
                        if (task.status === 'completed') {
                            clearInterval(pollInterval);
                            handleTaskCompleted();
                        } else if (task.status === 'failed') {
                            clearInterval(pollInterval);
                            handleTaskFailed(task.error);
                        } else if (task.status === 'processing') {
                            // Task is being processed
                            if (document.getElementById('config-title').textContent !== 'Configuring Router...') {
                                addLog('', 'info');
                                addLog('?? Router is processing the configuration...', 'info');
                                document.getElementById('config-title').textContent = 'Configuring Router...';
                                document.getElementById('config-subtitle').textContent = 'This may take 1-2 minutes';
                            }
                        }
                    }
                }
            } catch (e) {
                console.error('Poll error:', e);
            }
        }, 1000);
    }

    function updateRouterStatusBadge(online, lastSeen) {
        const badge = document.getElementById('router-status-badge');
        if (online) {
            badge.innerHTML = '<span class="inline-flex items-center gap-1 text-emerald-600"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Online</span>';
        } else {
            badge.innerHTML = '<span class="inline-flex items-center gap-1 text-slate-500"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Offline</span>';
        }
    }

    function updateTaskStatus(task) {
        const statusEl = document.getElementById('task-status-display');
        const statusColors = {
            pending: 'text-amber-600',
            processing: 'text-blue-600',
            completed: 'text-emerald-600',
            failed: 'text-red-600'
        };
        
        statusEl.textContent = task.status.charAt(0).toUpperCase() + task.status.slice(1);
        statusEl.className = `block text-[11px] font-semibold ${statusColors[task.status] || 'text-slate-600'}`;
    }

    function handleTaskCompleted() {
        addLog('', 'info');
        addLog('? Configuration completed successfully!', 'success');
        addLog('   All services have been configured on the router.', 'dim');
        
        document.getElementById('config-icon-box').className = 'p-2 rounded-lg bg-emerald-500/10';
        document.getElementById('config-icon-box').innerHTML = '<svg class="h-5 w-5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
        document.getElementById('config-title').textContent = '? Configuration Complete!';
        document.getElementById('config-subtitle').textContent = 'Your router is ready to use';
        
        document.getElementById('config-results').classList.remove('hidden');
        document.getElementById('success-box').classList.remove('hidden');
        document.getElementById('error-box').classList.add('hidden');
        document.getElementById('finish-btn').classList.remove('hidden');
        
        showToast('Router configured successfully!', 'success');
    }

    function handleTaskFailed(errorMessage) {
        addLog('', 'info');
        addLog('? Configuration failed!', 'error');
        if (errorMessage) {
            addLog(`   Error: ${errorMessage}`, 'error');
        }
        
        showConfigError(errorMessage || 'Configuration task failed');
    }

    function showConfigError(message) {
        document.getElementById('config-icon-box').className = 'p-2 rounded-lg bg-red-500/10';
        document.getElementById('config-icon-box').innerHTML = '<svg class="h-5 w-5 text-red-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
        document.getElementById('config-title').textContent = '? Configuration Failed';
        document.getElementById('config-subtitle').textContent = message;
        
        document.getElementById('config-results').classList.remove('hidden');
        document.getElementById('success-box').classList.add('hidden');
        document.getElementById('error-box').classList.remove('hidden');
        document.getElementById('error-message').textContent = message;
        document.getElementById('retry-btn').classList.remove('hidden');
        document.getElementById('finish-btn').classList.remove('hidden');
        
        showToast('Configuration failed', 'error');
    }

    // ============================================
    // INITIALIZATION
    // ============================================

    document.addEventListener('DOMContentLoaded', () => {
        goToStep(1);
        
        // Start checking router status periodically
        checkInitialStatus();
        statusCheckInterval = setInterval(checkInitialStatus, 10000);
        
        // Add animation styles
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
            .animate-fade-in { animation: fadeIn 0.3s ease-out; }
        `;
        document.head.appendChild(style);
    });

    async function checkInitialStatus() {
        try {
            const res = await fetch(`/nas/${nasId}/wizard/task-status`);
            const data = await res.json();
            
            if (data.success) {
                updateConnectionStatus(data.data.router_online, data.data.last_seen);
            }
        } catch (e) {
            console.error('Status check failed:', e);
        }
    }

    // Cleanup on page unload
    window.addEventListener('beforeunload', () => {
        if (pollInterval) clearInterval(pollInterval);
        if (statusCheckInterval) clearInterval(statusCheckInterval);
    });
</script>
@endpush