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
            <li class="text-foreground font-medium">{{ $nas->shortname }}</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="p-2.5 rounded-lg bg-primary/10">
                <x-lucide-router class="h-6 w-6 text-primary" />
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-bold text-foreground">{{ $nas->shortname }}</h1>
                    @if ($nas->status == 'Online')
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800 font-medium">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1 animate-pulse"></span>
                            Online
                        </span>
                    @else
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800 font-medium">
                            <span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></span>
                            Offline
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-muted-foreground">VPN IP: {{ $nas->nasname }}</p>
            </div>
        </div>
        <a href="{{ route('nas.index') }}" class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-medium rounded-md border border-input bg-background hover:bg-muted transition-colors">
            <x-lucide-arrow-left class="h-3.5 w-3.5" />
            Back to Sites
        </a>
    </div>

    {{-- Main Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-3">
        {{-- Left Sidebar --}}
        <div class="lg:col-span-1 space-y-3">
            {{-- Site Details Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-primary/10">
                            <x-lucide-info class="h-4 w-4 text-primary" />
                        </div>
                        <h5 class="text-sm font-semibold text-foreground">Site Details</h5>
                    </div>
                </div>
                <div class="p-3 space-y-2">
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">VPN IP</span>
                        <code class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-background border border-border">{{ $nas->nasname }}</code>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">Site Name</span>
                        <span class="text-[11px] font-medium text-foreground">{{ $nas->shortname }}</span>
                    </div>
                    @if($router && $router->subdomain)
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">Subdomain</span>
                        <a href="https://{{ $router->subdomain }}" target="_blank" class="text-[11px] text-primary hover:underline flex items-center gap-1">
                            {{ $router->subdomain }}
                            <x-lucide-external-link class="h-2.5 w-2.5" />
                        </a>
                    </div>
                    @endif
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">VPN Type</span>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 font-medium">
                            <x-lucide-shield class="h-2.5 w-2.5 mr-1" />
                            WireGuard
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">API Port</span>
                        <span class="text-[11px] font-medium text-foreground">{{ $nas->api_port ?? 8728 }}</span>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="p-3 border-t border-border space-y-2">
                    <x-dialog>
                        <x-dialog.trigger class="w-full h-8 text-[11px] inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                            <x-lucide-package class="h-3.5 w-3.5 mr-1.5" />
                            Assign Packages
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-lg">
                            <x-dialog.header>
                                <x-dialog.title>Assign Packages</x-dialog.title>
                                <x-dialog.description>Select packages to assign to this site</x-dialog.description>
                            </x-dialog.header>
                            @include('nas.assign')
                        </x-dialog.content>
                    </x-dialog>

                    <form action="{{ route('nas.downloadHotspot', ['nas_ip' => $nas->nasname]) }}" method="GET">
                        <button type="submit" class="w-full h-8 text-[11px] inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-muted transition-colors">
                            <x-lucide-download class="h-3.5 w-3.5 mr-1.5" />
                            Download Hotspot Page
                        </button>
                    </form>
                </div>
            </x-card>

            {{-- Quick Access Card --}}
            @if($router && $router->subdomain)
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-blue-500/10">
                                <x-lucide-link class="h-4 w-4 text-blue-500" />
                            </div>
                            <h5 class="text-sm font-semibold text-foreground">Quick Access</h5>
                        </div>
                        @if($nas->status == 'Online')
                            <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                        @endif
                    </div>
                </div>
                <div class="p-3 space-y-1.5">
                    {{-- WebFig --}}
                    <a href="https://{{ $router->subdomain }}" target="_blank" class="flex items-center justify-between p-2 rounded-lg bg-muted/50 hover:bg-muted border border-transparent hover:border-primary/20 transition-all group">
                        <span class="flex items-center gap-2">
                            <x-lucide-globe class="h-3.5 w-3.5 text-primary" />
                            <span class="text-[11px] font-medium">WebFig</span>
                        </span>
                        <x-lucide-external-link class="h-3 w-3 text-muted-foreground group-hover:text-primary transition-colors" />
                    </a>

                    {{-- Winbox --}}
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="flex items-center gap-2">
                            <x-lucide-monitor class="h-3.5 w-3.5 text-emerald-500" />
                            <span class="text-[11px] font-medium">Winbox</span>
                        </span>
                        <code class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-background border border-border">{{ $router->subdomain }}:8291</code>
                    </div>

                    {{-- SSH --}}
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="flex items-center gap-2">
                            <x-lucide-terminal class="h-3.5 w-3.5 text-amber-500" />
                            <span class="text-[11px] font-medium">SSH</span>
                        </span>
                        <code class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-background border border-border">{{ $router->subdomain }}:22</code>
                    </div>

                    {{-- API --}}
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="flex items-center gap-2">
                            <x-lucide-code class="h-3.5 w-3.5 text-purple-500" />
                            <span class="text-[11px] font-medium">API</span>
                        </span>
                        <code class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-background border border-border">{{ $router->subdomain }}:{{ $nas->api_port ?? 8728 }}</code>
                    </div>
                </div>
            </x-card>
            @endif

            {{-- Router Credentials Card --}}
            <x-card x-data="{ showCredentials: false }">
                <div class="p-3 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-amber-500/10">
                                <x-lucide-key class="h-4 w-4 text-amber-500" />
                            </div>
                            <h5 class="text-sm font-semibold text-foreground">Credentials</h5>
                        </div>
                        <button @click="showCredentials = !showCredentials" class="text-[10px] text-primary hover:underline flex items-center gap-1">
                            <x-lucide-eye class="h-3 w-3" x-show="!showCredentials" />
                            <x-lucide-eye-off class="h-3 w-3" x-show="showCredentials" x-cloak />
                            <span x-text="showCredentials ? 'Hide' : 'Show'"></span>
                        </button>
                    </div>
                </div>
                <div class="p-3 space-y-2">
                    {{-- Username --}}
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">Username</span>
                        <code class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-background border border-border">{{ $router->username ?? 'Radiax' }}</code>
                    </div>

                    {{-- Password --}}
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">Password</span>
                        <div class="flex items-center gap-1.5">
                            <code 
                                class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-background border border-border transition-all"
                                :class="showCredentials ? '' : 'blur-sm select-none'"
                            >{{ $router->password ?? 'N/A' }}</code>
                            <button 
                                @click="navigator.clipboard.writeText('{{ $router->password ?? '' }}')" 
                                class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-primary transition-colors"
                                title="Copy"
                            >
                                <x-lucide-copy class="h-3 w-3" />
                            </button>
                        </div>
                    </div>

                    {{-- RADIUS Secret --}}
                    <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                        <span class="text-[10px] text-muted-foreground">RADIUS Secret</span>
                        <div class="flex items-center gap-1.5">
                            <code 
                                class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-background border border-border transition-all"
                                :class="showCredentials ? '' : 'blur-sm select-none'"
                            >{{ $nas->secret }}</code>
                            <button 
                                @click="navigator.clipboard.writeText('{{ $nas->secret }}')" 
                                class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-primary transition-colors"
                                title="Copy"
                            >
                                <x-lucide-copy class="h-3 w-3" />
                            </button>
                        </div>
                    </div>
                </div>
                <div class="px-3 pb-3">
                    <p class="text-[9px] text-muted-foreground flex items-start gap-1">
                        <x-lucide-info class="h-3 w-3 flex-shrink-0 mt-0.5" />
                        Use these credentials to access your MikroTik router via WebFig, Winbox, or SSH.
                    </p>
                </div>
            </x-card>

            {{-- WireGuard Info Card --}}
            @if($router && $router->wg_client_address)
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-indigo-500/10">
                            <x-lucide-shield class="h-4 w-4 text-indigo-500" />
                        </div>
                        <h5 class="text-sm font-semibold text-foreground">WireGuard Info</h5>
                    </div>
                </div>
                <div class="p-3 space-y-2">
                    <div class="space-y-1">
                        <span class="text-[9px] text-muted-foreground">Client Address</span>
                        <code class="block text-[10px] font-mono px-2 py-1.5 rounded bg-muted/50 border border-border">{{ $router->wg_client_address }}/24</code>
                    </div>
                    <div class="space-y-1">
                        <span class="text-[9px] text-muted-foreground">Endpoint</span>
                        <code class="block text-[10px] font-mono px-2 py-1.5 rounded bg-muted/50 border border-border">{{ $router->wg_endpoint ?? 'vpn.radiaxisp.com:9000' }}</code>
                    </div>
                    <div class="space-y-1">
                        <span class="text-[9px] text-muted-foreground">Listen Port</span>
                        <code class="block text-[10px] font-mono px-2 py-1.5 rounded bg-muted/50 border border-border">13231</code>
                    </div>
                </div>
            </x-card>
            @endif
        </div>

        {{-- Main Content --}}
        <div class="lg:col-span-3 space-y-3">
            {{-- Configuration Scripts Card --}}
            <x-card x-data="{ activeTab: 'wireguard' }">
                <div class="p-3 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-slate-500/10">
                                <x-lucide-terminal class="h-4 w-4 text-slate-500" />
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-foreground">Configuration Scripts</h5>
                                <p class="text-[9px] text-muted-foreground">Copy and paste into MikroTik terminal</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tabs --}}
                <div class="border-b border-border px-3">
                    <div class="flex gap-1 overflow-x-auto">
                        <button 
                            @click="activeTab = 'wireguard'" 
                            :class="activeTab === 'wireguard' ? 'text-primary border-primary' : 'text-muted-foreground border-transparent hover:text-foreground'"
                            class="flex items-center gap-1.5 px-3 py-2 text-[11px] font-medium border-b-2 transition-colors whitespace-nowrap"
                        >
                            <x-lucide-shield class="h-3.5 w-3.5" />
                            WireGuard & RADIUS
                        </button>
                        <button 
                            @click="activeTab = 'hotspot'" 
                            :class="activeTab === 'hotspot' ? 'text-primary border-primary' : 'text-muted-foreground border-transparent hover:text-foreground'"
                            class="flex items-center gap-1.5 px-3 py-2 text-[11px] font-medium border-b-2 transition-colors whitespace-nowrap"
                        >
                            <x-lucide-wifi class="h-3.5 w-3.5" />
                            Hotspot
                        </button>
                        <button 
                            @click="activeTab = 'pppoe'" 
                            :class="activeTab === 'pppoe' ? 'text-primary border-primary' : 'text-muted-foreground border-transparent hover:text-foreground'"
                            class="flex items-center gap-1.5 px-3 py-2 text-[11px] font-medium border-b-2 transition-colors whitespace-nowrap"
                        >
                            <x-lucide-link class="h-3.5 w-3.5" />
                            PPPoE
                        </button>
                        <button 
                            @click="activeTab = 'expiry'" 
                            :class="activeTab === 'expiry' ? 'text-primary border-primary' : 'text-muted-foreground border-transparent hover:text-foreground'"
                            class="flex items-center gap-1.5 px-3 py-2 text-[11px] font-medium border-b-2 transition-colors whitespace-nowrap"
                        >
                            <x-lucide-clock class="h-3.5 w-3.5" />
                            Expiry Rules
                        </button>
                    </div>
                </div>

                <div class="p-3">
                    {{-- WireGuard Tab --}}
                    <div x-show="activeTab === 'wireguard'" x-cloak>
                        {{-- Instructions --}}
                        <div class="p-2.5 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 mb-3">
                            <div class="flex items-start gap-2">
                                <x-lucide-info class="h-4 w-4 text-blue-600 flex-shrink-0 mt-0.5" />
                                <div class="text-[10px] text-blue-700 dark:text-blue-300">
                                    <p class="font-medium mb-1">Setup Instructions:</p>
                                    <ol class="list-decimal list-inside space-y-0.5">
                                        <li>Reset your MikroTik router to default (optional but recommended)</li>
                                        <li>Connect to your router via Winbox, WebFig, or SSH</li>
                                        <li>Open the Terminal</li>
                                        <li>Copy the script below and paste it</li>
                                        <li>Press Enter and wait for completion</li>
                                    </ol>
                                </div>
                            </div>
                        </div>

                        @if($router && $router->wg_client_private_key)
                        <div class="relative rounded-lg overflow-hidden border border-border">
                            <div class="absolute right-2 top-2 z-10">
                                <button 
                                    onclick="copyScript('wireguardCode')"
                                    class="h-7 px-2.5 text-[10px] inline-flex items-center gap-1 rounded-md bg-background border border-border hover:bg-muted transition-colors"
                                >
                                    <x-lucide-copy class="h-3 w-3" />
                                    Copy Script
                                </button>
                            </div>
                            <pre id="wireguardCode" class="p-3 pt-10 text-[10px] font-mono bg-slate-950 text-slate-300 overflow-x-auto leading-relaxed max-h-[400px]"><code># ============================================
# MikroTik WireGuard + RADIUS Setup Script
# Site: {{ $nas->shortname }}
# VPN IP: {{ $nas->nasname }}
@if($router->subdomain)# Access: https://{{ $router->subdomain }}
@endif# Generated: {{ now()->format('Y-m-d H:i:s') }}
# ============================================

# Step 1: Create Management User
/user add name=Radiax password="{{ $router->password ?? 'CHANGE_ME' }}" group=full comment="Radiax Management - DO NOT DELETE"

# Step 2: Set Router Identity
/system identity set name="{{ $nas->shortname }}"

# Step 3: Configure DNS
/ip dns set servers=8.8.8.8,8.8.4.4 allow-remote-requests=yes

# Step 4: Create WireGuard Interface
/interface wireguard add name=wg-radiax listen-port=13231 private-key="{{ $router->wg_client_private_key }}" comment="Radiax VPN Tunnel"

# Step 5: Add WireGuard Peer (VPN Server)
/interface wireguard peers add interface=wg-radiax \
    public-key="{{ $router->wg_server_public_key }}" \
    preshared-key="{{ $router->wg_preshared_key }}" \
    endpoint-address={{ explode(':', $router->wg_endpoint ?? 'vpn.radiaxisp.com:9000')[0] }} \
    endpoint-port={{ explode(':', $router->wg_endpoint ?? 'vpn.radiaxisp.com:9000')[1] ?? '9000' }} \
    allowed-address=0.0.0.0/0 \
    persistent-keepalive=25s \
    comment="Radiax VPN Server"

# Step 6: Assign IP Address to WireGuard Interface
/ip address add address={{ $router->wg_client_address }}/24 interface=wg-radiax comment="Radiax VPN Address"

# Step 7: Add Route to VPN Network
/ip route add dst-address=10.7.0.0/24 gateway=wg-radiax comment="Radiax VPN Route"

# Step 8: Firewall Rules for WireGuard
/ip firewall filter add chain=input action=accept protocol=udp dst-port=13231 comment="Allow WireGuard UDP"
/ip firewall filter add chain=forward action=accept in-interface=wg-radiax comment="Allow VPN Forward Traffic"

# Step 9: Configure RADIUS Server
/radius add address=10.7.0.1 secret={{ $nas->secret }} service=ppp,hotspot src-address={{ $router->wg_client_address }} timeout=3s comment="Radiax RADIUS"

# Step 10: Enable RADIUS Incoming (CoA/DM)
/radius incoming set accept=yes port=3799

# Step 11: Set Timezone
/system clock set time-zone-name=Africa/Nairobi

# ============================================
# SETUP COMPLETE!
# ============================================</code></pre>
                        </div>
                        @else
                        <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                            <div class="flex items-center gap-2">
                                <x-lucide-alert-triangle class="h-4 w-4 text-amber-600" />
                                <div class="text-[11px] text-amber-700 dark:text-amber-300">
                                    <p class="font-medium">WireGuard configuration not available</p>
                                    <p class="text-[10px]">The WireGuard keys were not generated for this site. Please contact support.</p>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- Hotspot Tab --}}
                    <div x-show="activeTab === 'hotspot'" x-cloak>
                        <div class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 mb-3">
                            <div class="flex items-start gap-2">
                                <x-lucide-info class="h-4 w-4 text-emerald-600 flex-shrink-0 mt-0.5" />
                                <div class="text-[10px] text-emerald-700 dark:text-emerald-300">
                                    <p class="font-medium">Hotspot Setup</p>
                                    <p>Run this script after the WireGuard setup to configure Hotspot with RADIUS authentication.</p>
                                </div>
                            </div>
                        </div>

                        <div class="relative rounded-lg overflow-hidden border border-border">
                            <div class="absolute right-2 top-2 z-10">
                                <button 
                                    onclick="copyScript('hotspotCode')"
                                    class="h-7 px-2.5 text-[10px] inline-flex items-center gap-1 rounded-md bg-background border border-border hover:bg-muted transition-colors"
                                >
                                    <x-lucide-copy class="h-3 w-3" />
                                    Copy Script
                                </button>
                            </div>
                            <pre id="hotspotCode" class="p-3 pt-10 text-[10px] font-mono bg-slate-950 text-slate-300 overflow-x-auto leading-relaxed max-h-[400px]"><code># ============================================
# Hotspot Configuration Script
# Site: {{ $nas->shortname }}
# ============================================

# Step 1: Create Bridge for Hotspot
/interface bridge add name={{ $bridge }} comment="Hotspot Bridge"

# Step 2: Add your LAN interfaces to bridge
# /interface bridge port add bridge={{ $bridge }} interface=ether2

# Step 3: Create Hotspot Profile
/ip hotspot profile add \
    name=RADIAX \
    dns-name=hotspot.local \
    hotspot-address=10.201.0.1 \
    login-by=mac,http-chap,http-pap \
    mac-auth-mode=mac-as-username-and-password \
    use-radius=yes \
    radius-interim-update=5m

# Step 4: Create IP Pool
/ip pool add name=hotspot-pool ranges=10.201.0.2-10.201.255.254

# Step 5: Add IP Address to Bridge
/ip address add address=10.201.0.1/16 interface={{ $bridge }} network=10.201.0.0 comment="Hotspot Gateway"

# Step 6: Configure DHCP Server
/ip dhcp-server add \
    name=HOTSPOT_DHCP \
    address-pool=hotspot-pool \
    interface={{ $bridge }} \
    lease-time=1h \
    disabled=no \
    conflict-detection=no \
    add-arp=yes

/ip dhcp-server network add address=10.201.0.0/16 gateway=10.201.0.1 dns-server=8.8.8.8,8.8.4.4 comment="Hotspot Network"

# Step 7: Create Hotspot Server
/ip hotspot add \
    name=hotspot \
    address-pool=hotspot-pool \
    interface={{ $bridge }} \
    profile=RADIAX \
    disabled=no

# Step 8: IP Bindings
/ip hotspot ip-binding add address=10.201.0.1/16 server=hotspot type=bypassed comment="Gateway Bypass"

# Step 9: Firewall & NAT
/ip firewall address-list add list=ALLOWED_USERS address=10.201.0.0/16
/ip firewall nat add action=masquerade chain=srcnat src-address-list=ALLOWED_USERS comment="Hotspot NAT"

# Step 10: Walled Garden
/ip hotspot walled-garden add dst-host=*.radiaxisp.com comment="Radiax Portal"
/ip hotspot walled-garden add dst-host=*.mpesa.co.ke comment="M-Pesa"

# ============================================
# HOTSPOT SETUP COMPLETE!
# ============================================</code></pre>
                        </div>
                    </div>

                    {{-- PPPoE Tab --}}
                    <div x-show="activeTab === 'pppoe'" x-cloak>
                        <div class="p-2.5 rounded-lg bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 mb-3">
                            <div class="flex items-start gap-2">
                                <x-lucide-info class="h-4 w-4 text-purple-600 flex-shrink-0 mt-0.5" />
                                <div class="text-[10px] text-purple-700 dark:text-purple-300">
                                    <p class="font-medium">PPPoE Setup</p>
                                    <p>Run this script after the WireGuard setup to configure PPPoE server with RADIUS authentication.</p>
                                </div>
                            </div>
                        </div>

                        <div class="relative rounded-lg overflow-hidden border border-border">
                            <div class="absolute right-2 top-2 z-10">
                                <button 
                                    onclick="copyScript('pppoeCode')"
                                    class="h-7 px-2.5 text-[10px] inline-flex items-center gap-1 rounded-md bg-background border border-border hover:bg-muted transition-colors"
                                >
                                    <x-lucide-copy class="h-3 w-3" />
                                    Copy Script
                                </button>
                            </div>
                            <pre id="pppoeCode" class="p-3 pt-10 text-[10px] font-mono bg-slate-950 text-slate-300 overflow-x-auto leading-relaxed max-h-[400px]"><code># ============================================
# PPPoE Server Configuration Script
# Site: {{ $nas->shortname }}
# ============================================

# Step 1: Create Bridge for PPPoE
/interface bridge add name={{ $bridge }} comment="PPPoE Bridge"

# Step 2: Add your interfaces to bridge
# /interface bridge port add bridge={{ $bridge }} interface=ether2

# Step 3: Create Address Lists
/ip firewall address-list add list=ALLOWED_USERS address=172.16.0.0/16 comment="Active PPPoE Users"
/ip firewall address-list add list=DISABLED_USERS address=90.90.0.0/16 comment="Expired Users"
/ip firewall address-list add list=DISABLED_USERS address=64.64.0.0/16 comment="Disabled Users"

# Step 4: NAT for Allowed Users
/ip firewall nat add action=masquerade chain=srcnat src-address-list=ALLOWED_USERS comment="PPPoE NAT"

# Step 5: Create IP Pools
/ip pool add name=PPPoE-Pool ranges=172.16.0.2-172.16.255.254
/ip pool add name=EXPIRED_POOL ranges=90.90.0.2-90.90.255.254
/ip pool add name=DISABLED_POOL ranges=64.64.0.2-64.64.255.254

# Step 6: Create PPP Profile
/ppp profile add \
    name=ppp \
    local-address=172.16.0.1 \
    remote-address=PPPoE-Pool \
    dns-server=8.8.8.8,8.8.4.4 \
    change-tcp-mss=yes \
    use-mpls=no \
    use-compression=no \
    use-encryption=no

# Step 7: Create PPPoE Server
/interface pppoe-server server add \
    service-name=PPPoE-Server \
    interface={{ $bridge }} \
    default-profile=ppp \
    authentication=pap,chap,mschap1,mschap2 \
    disabled=no \
    max-mtu=1480 \
    max-mru=1480 \
    mrru=1600 \
    one-session-per-host=yes \
    keepalive-timeout=60

# Step 8: Enable RADIUS for PPP
/ppp aaa set use-radius=yes accounting=yes interim-update=5m

# ============================================
# PPPoE SETUP COMPLETE!
# ============================================</code></pre>
                        </div>
                    </div>

                    {{-- Expiry Tab --}}
                    <div x-show="activeTab === 'expiry'" x-cloak>
                        <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 mb-3">
                            <div class="flex items-start gap-2">
                                <x-lucide-info class="h-4 w-4 text-amber-600 flex-shrink-0 mt-0.5" />
                                <div class="text-[10px] text-amber-700 dark:text-amber-300">
                                    <p class="font-medium">Expiry Redirect Rules</p>
                                    <p>These rules redirect expired/disabled users to a payment page. Run after PPPoE or Hotspot setup.</p>
                                </div>
                            </div>
                        </div>

                        <div class="relative rounded-lg overflow-hidden border border-border">
                            <div class="absolute right-2 top-2 z-10">
                                <button 
                                    onclick="copyScript('expiryCode')"
                                    class="h-7 px-2.5 text-[10px] inline-flex items-center gap-1 rounded-md bg-background border border-border hover:bg-muted transition-colors"
                                >
                                    <x-lucide-copy class="h-3 w-3" />
                                    Copy Script
                                </button>
                            </div>
                            <pre id="expiryCode" class="p-3 pt-10 text-[10px] font-mono bg-slate-950 text-slate-300 overflow-x-auto leading-relaxed max-h-[400px]"><code># ============================================
# Expiry Redirect Configuration
# Site: {{ $nas->shortname }}
# ============================================

# Step 1: Add Redirect Server to Address List
/ip firewall address-list add address=redirect.radiaxisp.com list="RADIAX_REDIRECT_IP" comment="Redirect Server"

# Step 2: Allow DNS for Disabled Users
/ip firewall filter add chain=forward action=accept protocol=tcp dst-port=53 src-address-list=DISABLED_USERS comment="Allow DNS TCP"
/ip firewall filter add chain=forward action=accept protocol=udp dst-port=53 src-address-list=DISABLED_USERS comment="Allow DNS UDP"

# Step 3: Allow HTTP to Redirect Server
/ip firewall filter add chain=forward action=accept protocol=tcp dst-port=80,443 dst-address-list=RADIAX_REDIRECT_IP src-address-list=DISABLED_USERS comment="Allow Redirect Server"

# Step 4: Block Other Traffic for Disabled Users
/ip firewall filter add action=reject chain=forward dst-port=!80,443,53 protocol=tcp reject-with=icmp-network-unreachable src-address-list=DISABLED_USERS comment="Block TCP"
/ip firewall filter add action=drop chain=forward src-address-list=DISABLED_USERS comment="Drop All Other"

# Step 5: NAT for DNS Resolution
/ip firewall nat add action=masquerade chain=srcnat dst-address=8.8.8.8 src-address-list=DISABLED_USERS comment="DNS NAT 1"
/ip firewall nat add action=masquerade chain=srcnat dst-address=8.8.4.4 src-address-list=DISABLED_USERS comment="DNS NAT 2"

# Step 6: Redirect HTTP to Proxy
/ip firewall nat add action=redirect chain=dstnat dst-port=80 protocol=tcp src-address-list=DISABLED_USERS to-ports=3346 comment="HTTP Redirect"

# Step 7: Configure Web Proxy
/ip proxy set enabled=yes port=3346 max-cache-size=none
/ip proxy access add action=deny dst-host=!*.radiaxisp.com redirect-to=redirect.radiaxisp.com/api/expired/{{ $nas->nasname }} comment="Redirect Expired Users"

# ============================================
# EXPIRY RULES COMPLETE!
# ============================================</code></pre>
                        </div>
                    </div>
                </div>
            </x-card>

            {{-- Assigned Packages Card --}}
            @if($router)
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-emerald-500/10">
                                <x-lucide-package class="h-4 w-4 text-emerald-500" />
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-foreground">Assigned Packages</h5>
                                <p class="text-[9px] text-muted-foreground">{{ $router->packages->count() }} package(s) assigned</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if($router->packages->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Bandwidth</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Price</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Validity</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach($router->packages as $package)
                            <tr class="hover:bg-muted/30 transition-colors">
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="p-1 rounded bg-indigo-500/10">
                                            <x-lucide-wifi class="h-3 w-3 text-indigo-500" />
                                        </div>
                                        <span class="font-medium text-foreground">{{ $package->name }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-muted-foreground">
                                    {{ $package->bandwidth->name ?? 'N/A' }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="font-semibold text-emerald-600">KES {{ number_format($package->price, 2) }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-muted-foreground">
                                    {{ $package->validity }} {{ $package->validity_unit ?? 'days' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="p-8 text-center">
                    <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mx-auto mb-3">
                        <x-lucide-package class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <p class="text-[11px] text-muted-foreground">No packages assigned yet</p>
                    <p class="text-[10px] text-muted-foreground mt-1">Click "Assign Packages" to add packages to this site</p>
                </div>
                @endif
            </x-card>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyScript(elementId) {
    const codeElement = document.getElementById(elementId);
    const text = codeElement.innerText || codeElement.textContent;
    
    navigator.clipboard.writeText(text).then(function() {
        // Show toast notification
        showToast('Script copied to clipboard!', 'success');
    }).catch(function(err) {
        console.error('Failed to copy:', err);
        showToast('Failed to copy. Please try again.', 'error');
    });
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 z-50 flex items-center gap-2 px-4 py-2 rounded-lg shadow-lg text-[11px] font-medium transition-all transform translate-y-2 opacity-0 ${
        type === 'success' 
            ? 'bg-emerald-500 text-white' 
            : 'bg-red-500 text-white'
    }`;
    toast.innerHTML = `
        ${type === 'success' 
            ? '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
            : '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>'
        }
        ${message}
    `;
    document.body.appendChild(toast);
    
    // Animate in
    requestAnimationFrame(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
    });
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}
</script>
@endpush