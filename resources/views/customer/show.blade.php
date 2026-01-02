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
                <a href="{{ route('customer.index') }}" class="text-muted-foreground hover:text-foreground">Customers</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">{{ Str::limit($customer->fullname, 20) }}</li>
        </ol>
    </nav>

    {{-- Customer Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                {{-- Avatar --}}
                <div class="relative">
                    <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center">
                        <span class="text-lg font-bold text-primary">{{ strtoupper(substr($customer->fullname, 0, 2)) }}</span>
                    </div>
                    @if($online)
                    <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-background rounded-full animate-pulse"></span>
                    @else
                    <span class="absolute bottom-0 right-0 w-3 h-3 bg-slate-400 border-2 border-background rounded-full"></span>
                    @endif
                </div>
                
                {{-- Customer Info --}}
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-bold text-foreground">{{ $customer->fullname }}</h1>
                        
                        {{-- Edit Customer Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="p-1 hover:bg-muted rounded">
                                <x-lucide-pencil class="h-3 w-3 text-muted-foreground hover:text-primary" />
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-xl">
                                <x-dialog.header>
                                    <x-dialog.title>Edit Customer</x-dialog.title>
                                    <x-dialog.description>Update customer information and credentials</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.update', $customer->id) }}" method="POST">
                                    @csrf @method('PUT')
                                    <div class="grid grid-cols-2 gap-3 py-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Full Name</x-label>
                                            <x-input name="fullname" value="{{ $customer->fullname }}" class="h-8 text-[11px]" required />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Phone</x-label>
                                            <x-input name="contact" value="{{ $customer->contact }}" class="h-8 text-[11px]" required />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Email</x-label>
                                            <x-input type="email" name="email" value="{{ $customer->email }}" class="h-8 text-[11px]" />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Username</x-label>
                                            <x-input name="username" value="{{ $customer->username }}" class="h-8 text-[11px]" />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Password</x-label>
                                            <x-input name="password" value="{{ $customer->password }}" class="h-8 text-[11px]" required />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Location</x-label>
                                            <x-input name="location" value="{{ $customer->location }}" class="h-8 text-[11px]" />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Service</x-label>
                                            <select name="service" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                                @foreach ($arrType as $k => $v)
                                                <option value="{{ $k }}" {{ $customer->service === $k ? 'selected' : '' }}>{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Package</x-label>
                                            <select name="package" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                                @foreach ($arrPackage as $package)
                                                <option value="{{ $package->id }}" {{ $customer->package_id === $package->id ? 'selected' : '' }}>{{ $package->name_plan }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm">Save Changes</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>

                        @if($customer->corporate)
                        <span class="text-[8px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 border border-purple-300 font-medium">CORPORATE</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                        <a href="tel:{{ $customer->contact }}" class="inline-flex items-center text-[11px] text-muted-foreground hover:text-primary">
                            <x-lucide-phone class="h-3 w-3 mr-1" />{{ $customer->contact }}
                        </a>
                        <span class="text-muted-foreground/30">•</span>
                        <span class="text-[11px] text-muted-foreground">{{ $customer->account }}</span>
                        <span class="text-muted-foreground/30">•</span>
                        @if($customer->is_active)
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>Active
                            </span>
                        @else
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 font-medium">
                                <span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></span>Inactive
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Badges --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-indigo-100 text-indigo-700 border border-indigo-300 font-medium">
                    <x-lucide-package class="h-3 w-3 mr-1" />{{ $customer->package }}
                </span>
                <span class="inline-flex items-center text-[10px] px-2 py-1 rounded {{ $customer->balance >= 0 ? 'bg-emerald-100 text-emerald-700 border-emerald-300' : 'bg-red-100 text-red-700 border-red-300' }} font-medium">
                    <x-lucide-wallet class="h-3 w-3 mr-1" />KES {{ number_format($customer->balance) }}
                </span>
                @if($customer->charges > 0)
                <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                    <x-lucide-receipt class="h-3 w-3 mr-1" />Debt: KES {{ number_format($customer->charges) }}
                </span>
                @endif
            </div>
        </div>
    </x-card>

    {{-- Pending Charges/Debt Alert --}}
    @if($customer->charges > 0)
    <x-card class="p-3 border-amber-200 bg-amber-50/50 dark:bg-amber-900/10">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="p-2 rounded-lg bg-amber-100 dark:bg-amber-900/30">
                    <x-lucide-receipt class="h-5 w-5 text-amber-600" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5">
                        <x-lucide-alert-circle class="h-4 w-4" />Pending Installation Fee
                    </h3>
                    <p class="text-[11px] text-amber-700/80 dark:text-amber-300/80 mt-0.5">This amount will be deducted from deposits before adding to balance</p>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 font-medium">
                            <x-lucide-banknote class="h-2.5 w-2.5 mr-1" />Amount Due: <strong class="ml-1 text-amber-700">KES {{ number_format($customer->charges) }}</strong>
                        </span>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 font-medium">
                            <x-lucide-wallet class="h-2.5 w-2.5 mr-1" />Available Balance: <strong class="ml-1">KES {{ number_format($customer->balance) }}</strong>
                        </span>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ ($customer->balance - $customer->charges) >= 0 ? 'bg-emerald-100 text-emerald-700 border-emerald-300' : 'bg-red-100 text-red-700 border-red-300' }} border font-medium">
                            <x-lucide-calculator class="h-2.5 w-2.5 mr-1" />Effective: <strong class="ml-1">KES {{ number_format($customer->balance - $customer->charges) }}</strong>
                        </span>
                    </div>
                </div>
            </div>
            
            {{-- Pay Charges Button --}}
            <div class="flex gap-1.5">
                <button 
                    type="button"
                    onclick="initiateSTK({{ $customer->charges }}, '{{ $customer->contact }}', 'charges')"
                    class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-amber-600 text-white hover:bg-amber-700"
                >
                    <x-lucide-smartphone class="h-3 w-3 mr-1" />Pay via M-Pesa
                </button>
            </div>
        </div>
    </x-card>
    @endif

  {{-- Renewal Alert for Expired Customers --}}
@if($customer->status === 'off' || ($customer->expiry && \Carbon\Carbon::parse($customer->expiry)->isPast()))
@php
    $pkg = $customer->package_id ? \App\Models\Package::find($customer->package_id) : \App\Models\Package::where('name_plan', $customer->package)->where('created_by', $customer->created_by)->first();
    $packagePrice = (int)($pkg->price ?? 0);
    $effectiveBalance = (int)($customer->balance ?? 0) - (int)($customer->charges ?? 0);
    $canRenewFromBalance = $effectiveBalance >= $packagePrice;
    $shortfall = max(0, $packagePrice - $effectiveBalance);
@endphp

<x-card class="p-3 border-red-200 bg-red-50/50 dark:bg-red-900/10">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="p-2 rounded-lg bg-red-100 dark:bg-red-900/30">
                <x-lucide-wifi-off class="h-5 w-5 text-red-600" />
            </div>
            <div>
                <h3 class="text-sm font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5">
                    <x-lucide-alert-triangle class="h-4 w-4" />Package Expired
                </h3>
                <p class="text-[11px] text-red-700/80 dark:text-red-300/80 mt-0.5">Internet service has expired and needs renewal</p>
                <div class="flex flex-wrap gap-1.5 mt-2">
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 font-medium">
                        <x-lucide-package class="h-2.5 w-2.5 mr-1" />{{ $customer->package }} - <strong class="ml-1">KES {{ number_format($packagePrice) }}</strong>
                    </span>
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded {{ $effectiveBalance >= 0 ? 'bg-emerald-100 text-emerald-700 border-emerald-300' : 'bg-red-100 text-red-700 border-red-300' }} border font-medium">
                        <x-lucide-wallet class="h-2.5 w-2.5 mr-1" />Effective Balance: <strong class="ml-1">KES {{ number_format($effectiveBalance) }}</strong>
                    </span>
                    @if(!$canRenewFromBalance)
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                        <x-lucide-trending-up class="h-2.5 w-2.5 mr-1" />Need: <strong class="ml-1">KES {{ number_format($shortfall) }}</strong>
                    </span>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="flex flex-wrap gap-1.5">
            @if($canRenewFromBalance)
            <form action="{{ route('customer.renewPackage', $customer->id) }}" method="POST">
                @csrf
                <x-button type="submit" size="sm" class="h-7 text-[11px] bg-emerald-600 hover:bg-emerald-700" onclick="return confirm('Renew for KES {{ number_format($packagePrice) }} from balance?')">
                    <x-lucide-refresh-cw class="h-3 w-3 mr-1" />Renew from Balance
                </x-button>
            </form>
            @endif
            
            {{-- STK Renewal Button - Uses RENEWAL routes --}}
            <button 
                type="button"
                onclick="initiateRenewalSTK({{ $shortfall > 0 ? $shortfall : $packagePrice }}, '{{ $customer->contact }}')"
                class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90"
            >
                <x-lucide-smartphone class="h-3 w-3 mr-1" />Pay via M-Pesa
            </button>
        </div>
    </div>
</x-card>
@endif

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2">
        {{-- Uptime --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-clock class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Uptime</p>
                    <p class="text-sm font-bold {{ $online ? 'text-emerald-600' : 'text-red-600' }}">{{ $displayUptime }}</p>
                    <p class="text-[9px] {{ $online ? 'text-emerald-500' : 'text-red-500' }}">{{ $online ? 'Online' : 'Offline' }}</p>
                </div>
            </div>
        </x-card>

        {{-- Balance --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-wallet class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Balance</p>
                    <p class="text-sm font-bold {{ $customer->balance >= 0 ? 'text-emerald-600' : 'text-red-600' }}">KES {{ number_format($customer->balance) }}</p>
                    <p class="text-[9px] text-muted-foreground">Available</p>
                </div>
            </div>
        </x-card>

        {{-- Pending Charges --}}
        <x-card class="p-2.5 {{ $customer->charges > 0 ? 'border-amber-200 bg-amber-50/30 dark:bg-amber-900/10' : '' }}">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md {{ $customer->charges > 0 ? 'bg-amber-500/10' : 'bg-slate-500/10' }}">
                    <x-lucide-receipt class="h-4 w-4 {{ $customer->charges > 0 ? 'text-amber-500' : 'text-slate-400' }}" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Charges</p>
                    <p class="text-sm font-bold {{ $customer->charges > 0 ? 'text-amber-600' : 'text-slate-400' }}">KES {{ number_format($customer->charges) }}</p>
                    <p class="text-[9px] text-muted-foreground">{{ $customer->charges > 0 ? 'Pending' : 'None' }}</p>
                </div>
            </div>
        </x-card>

        {{-- Package --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-indigo-500/10">
                    <x-lucide-wifi class="h-4 w-4 text-indigo-500" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Package</p>
                    <p class="text-sm font-bold text-foreground truncate">{{ $customer->package }}</p>
                    <p class="text-[9px] text-muted-foreground">Current Plan</p>
                </div>
            </div>
        </x-card>

        {{-- Expiry --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-calendar class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Expiry</p>
                    <p class="text-sm font-bold text-foreground">{{ $expiryStatus }}</p>
                    <p class="text-[9px] text-muted-foreground">Days Left</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Main Content Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
        {{-- Account Details Card --}}
        <div class="xl:col-span-2">
            <x-card>
                {{-- Card Header --}}
                <div class="p-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-primary/10">
                            <x-lucide-shield-check class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Account Details</h5>
                            <p class="text-[10px] text-muted-foreground">{{ $customer->username }}</p>
                        </div>
                    </div>
                    
                    {{-- Actions Dropdown --}}
                    <div class="relative" x-data="{ open: false }">
                        <button 
                            @click="open = !open"
                            @click.outside="open = false"
                            type="button"
                            class="h-7 text-[11px] px-2 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90"
                        >
                            <x-lucide-settings class="h-3 w-3 mr-1" />Actions
                            <x-lucide-chevron-down class="h-3 w-3 ml-1" />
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
                            class="absolute right-0 mt-1 w-48 rounded-md border border-border bg-popover text-popover-foreground shadow-md z-50"
                        >
                            <div class="p-1">
                                <p class="px-2 py-1 text-[10px] font-semibold text-muted-foreground">Account Actions</p>
                                
                                <form action="{{ route('customer.refresh', $customer->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Refresh Account?')" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                        <x-lucide-refresh-cw class="h-3 w-3 mr-2 text-muted-foreground" />Refresh Account
                                    </button>
                                </form>
                                
                                @if($customer->is_suspended)
                                    <a href="{{ route('customer.unsuspend', $customer->id) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-amber-600">
                                        <x-lucide-play class="h-3 w-3 mr-2" />Resume Account
                                    </a>
                                @else
                                    <a href="{{ route('customer.suspend', $customer->id) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-emerald-600">
                                        <x-lucide-pause class="h-3 w-3 mr-2" />Pause Account
                                    </a>
                                @endif
                                
                                <form action="{{ route('customer.deactivate', $customer->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('{{ $customer->is_active ? 'Deactivate' : 'Activate' }}?')" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent {{ $customer->is_active ? 'text-red-600' : 'text-emerald-600' }}">
                                        @if($customer->is_active)
                                            <x-lucide-x-circle class="h-3 w-3 mr-2" />Deactivate
                                        @else
                                            <x-lucide-check-circle class="h-3 w-3 mr-2" />Activate
                                        @endif
                                    </button>
                                </form>
                                
                                <div class="my-1 border-t border-border"></div>
                                
                                <form action="{{ route('customer.corporate', $customer->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Switch to {{ $customer->corporate ? 'Normal' : 'Corporate' }}?')" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                        <x-lucide-building class="h-3 w-3 mr-2 text-muted-foreground" />{{ $customer->corporate ? 'Remove Corporate' : 'Make Corporate' }}
                                    </button>
                                </form>
                                
                                <form action="{{ route('customer.clearmac', $customer->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                        <x-lucide-trash-2 class="h-3 w-3 mr-2 text-muted-foreground" />Clear MAC
                                    </button>
                                </form>
                                
                                <div class="my-1 border-t border-border"></div>
                                
                                <a href="{{ route('invoice.create', $customer->id) }}" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <x-lucide-file-text class="h-3 w-3 mr-2 text-muted-foreground" />Create Invoice
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Account Info Grid --}}
                <div class="p-3">
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                        {{-- IP Address --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-globe class="h-4 w-4 text-primary flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">IP Address</p>
                                <p class="text-[11px] font-medium text-foreground truncate">
                                    {{ ($online && isset($session) && $session && $session->ip) ? $session->ip : 'Offline' }}
                                </p>
                            </div>
                        </div>

                        {{-- Device --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-monitor class="h-4 w-4 text-purple-500 flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Device</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $deviceVendor ?? 'Unknown' }}</p>
                            </div>
                        </div>

                        {{-- Username --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-user class="h-4 w-4 text-orange-500 flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Username</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $customer->username }}</p>
                            </div>
                        </div>

                        {{-- Status --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-shield class="h-4 w-4 text-blue-500 flex-shrink-0" />
                            <div>
                                <p class="text-[9px] text-muted-foreground">Status</p>
                                @if($customer->is_active)
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">Active</span>
                                @else
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">Inactive</span>
                                @endif
                            </div>
                        </div>

                        {{-- Expiry --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-calendar class="h-4 w-4 text-red-500 flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Expiry</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $customer->expiry }}</p>
                            </div>
                        </div>

                        @if($customer->service == "PPPoE")
                        {{-- Location --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-map-pin class="h-4 w-4 text-slate-500 flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Location</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $customer->location ?? 'N/A' }}</p>
                            </div>
                        </div>
                        @endif

                        {{-- Email --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-mail class="h-4 w-4 text-blue-500 flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Email</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $customer->email ?? 'N/A' }}</p>
                            </div>
                        </div>

                        {{-- MAC Address --}}
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-cpu class="h-4 w-4 text-slate-500 flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">MAC Address</p>
                                <p class="text-[10px] font-mono font-medium text-foreground truncate">{{ $customer->mac_address ?? 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <p class="mt-3 text-[9px] text-muted-foreground flex items-center gap-1">
                        <x-lucide-clock class="h-3 w-3" />Created: {{ \Carbon\Carbon::parse($customer->created_at)->format('M d, Y') }}
                    </p>
                </div>

                {{-- Quick Actions --}}
                <div class="p-3 bg-muted/30 border-t border-border">
                    <h6 class="text-[9px] font-semibold text-muted-foreground uppercase tracking-wider mb-2">Quick Actions</h6>
                    <div class="flex flex-wrap gap-1.5">
                        
                        {{-- STK Push Button (AJAX) --}}
                        <button 
                            type="button"
                            onclick="openSTKModal()"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-all"
                        >
                            <x-lucide-smartphone class="h-3.5 w-3.5" />STK Push
                        </button>

                        {{-- Deposit Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-slate-700 dark:text-slate-400 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-700 rounded-md hover:bg-slate-100 dark:hover:bg-slate-900/40 transition-all">
                                <x-lucide-banknote class="h-3.5 w-3.5" />Deposit
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-sm">
                                <x-dialog.header>
                                    <x-dialog.title>Deposit Cash</x-dialog.title>
                                    <x-dialog.description>Add cash to customer balance</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.depositCash', $customer->id) }}" method="POST">
                                    @csrf
                                    <div class="py-3 space-y-3">
                                        @if($customer->charges > 0)
                                        <div class="p-2 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 text-[11px]">
                                            <p class="text-amber-700 dark:text-amber-400">
                                                <strong>Note:</strong> KES {{ number_format($customer->charges) }} will be deducted first for pending charges.
                                            </p>
                                        </div>
                                        @endif
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Amount (KES)</x-label>
                                            <x-input type="number" name="balance" min="1" class="h-8 text-[11px]" required />
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm">Deposit</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>

                        {{-- Extend Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-md hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all">
                                <x-lucide-clock class="h-3.5 w-3.5" />Extend
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-sm">
                                <x-dialog.header>
                                    <x-dialog.title>Extend Subscription</x-dialog.title>
                                    <x-dialog.description>Add extra time to customer's subscription</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.updateExtend', $customer->id) }}" method="POST">
                                    @csrf
                                    <div class="py-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Extension Date & Time</x-label>
                                            <x-input type="datetime-local" name="extend_expiry" class="h-8 text-[11px]" required />
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm" class="bg-amber-500 hover:bg-amber-600">Extend</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>

                        {{-- SMS Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-purple-700 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-md hover:bg-purple-100 dark:hover:bg-purple-900/40 transition-all">
                                <x-lucide-message-square class="h-3.5 w-3.5" />SMS
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-md">
                                <x-dialog.header>
                                    <x-dialog.title>Send Message</x-dialog.title>
                                    <x-dialog.description>Send SMS or WhatsApp to {{ $customer->fullname }}</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.sms', $customer->id) }}" method="POST">
                                    @csrf
                                    <div class="space-y-3 py-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Send Via</x-label>
                                            <select name="sender" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                                <option value="sms" selected>SMS</option>
                                                <option value="whatsapp">WhatsApp</option>
                                                <option value="both">SMS & WhatsApp</option>
                                            </select>
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Message</x-label>
                                            <textarea name="message" id="sms-message" rows="3" class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none" placeholder="Type your message..."></textarea>
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm" class="bg-purple-600 hover:bg-purple-700">Send</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>

                        {{-- Change Plan Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-orange-700 dark:text-orange-400 bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-md hover:bg-orange-100 dark:hover:bg-orange-900/40 transition-all">
                                <x-lucide-arrow-left-right class="h-3.5 w-3.5" />Change Plan
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-sm">
                                <x-dialog.header>
                                    <x-dialog.title>Change Package</x-dialog.title>
                                    <x-dialog.description>Switch to a different internet package</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.changePlan', $customer->id) }}" method="POST">
                                    @csrf
                                    <div class="py-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Select Package</x-label>
                                            <select name="package" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                                @foreach ($arrPackage as $package)
                                                <option value="{{ $package->id }}" {{ $customer->package_id == $package->id ? 'selected' : '' }}>
                                                    {{ $package->name_plan }} - {{ Auth::user()->priceFormat($package->price) }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm" class="bg-orange-500 hover:bg-orange-600">Update</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>

                        {{-- Edit Expiry Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md hover:bg-red-100 dark:hover:bg-red-900/40 transition-all">
                                <x-lucide-calendar class="h-3.5 w-3.5" />Edit Expiry
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-sm">
                                <x-dialog.header>
                                    <x-dialog.title>Change Expiry</x-dialog.title>
                                    <x-dialog.description>Set a new expiry date</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.updateExpiry', $customer->id) }}" method="POST">
                                    @csrf
                                    <div class="py-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">New Expiry Date</x-label>
                                            <x-input type="datetime-local" name="expiry" class="h-8 text-[11px]" required />
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm" class="bg-red-600 hover:bg-red-700">Update</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>



{{-- Checkout Link Button --}}
<x-dialog>
    <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-cyan-700 dark:text-cyan-400 bg-cyan-50 dark:bg-cyan-900/20 border border-cyan-200 dark:border-cyan-800 rounded-md hover:bg-cyan-100 dark:hover:bg-cyan-900/40 transition-all">
        <x-lucide-external-link class="h-3.5 w-3.5" />Checkout Link
    </x-dialog.trigger>
    <x-dialog.content class="sm:max-w-md">
        <x-dialog.header>
            <x-dialog.title>Customer Checkout Link</x-dialog.title>
            <x-dialog.description>Permanent payment link for {{ $customer->fullname }}</x-dialog.description>
        </x-dialog.header>
        <div class="py-4 space-y-4">
            @php
                $checkoutToken = \App\Models\CustomerCheckoutToken::getOrCreateForCustomer($customer);
            @endphp
            
            <div class="p-3 rounded-lg bg-muted">
                <p class="text-[10px] text-muted-foreground mb-1">Checkout URL</p>
                <div class="flex items-center gap-2">
                    <input 
                        type="text" 
                        value="{{ $checkoutToken->getCheckoutUrl() }}" 
                        readonly 
                        class="flex-1 text-xs bg-transparent border-none outline-none text-foreground"
                        id="checkoutUrl"
                    >
                    <button 
                        type="button" 
                        onclick="copyCheckoutUrl()"
                        class="p-1.5 rounded hover:bg-background text-muted-foreground hover:text-primary transition-colors"
                    >
                        <x-lucide-copy class="h-4 w-4" />
                    </button>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-2 text-center text-xs">
                <div class="p-2 rounded-lg bg-muted/50">
                    <p class="text-muted-foreground">Total Payments</p>
                    <p class="font-semibold">{{ $checkoutToken->total_payments }}</p>
                </div>
                <div class="p-2 rounded-lg bg-muted/50">
                    <p class="text-muted-foreground">Total Paid</p>
                    <p class="font-semibold">KES {{ number_format($checkoutToken->total_amount_paid) }}</p>
                </div>
            </div>
            
            <div class="flex gap-2">
                {{-- FIXED: Changed route name from customer.checkout-link.send to customer.checkout.send --}}
                <form action="{{ route('customer.checkout.send', $customer->id) }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="method" value="sms">
                    <button type="submit" class="w-full h-8 text-[11px] rounded-md bg-primary text-primary-foreground hover:bg-primary/90 flex items-center justify-center gap-1">
                        <x-lucide-message-square class="h-3 w-3" />Send via SMS
                    </button>
                </form>
                <form action="{{ route('customer.checkout.send', $customer->id) }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="method" value="whatsapp">
                    <button type="submit" class="w-full h-8 text-[11px] rounded-md bg-emerald-600 text-white hover:bg-emerald-700 flex items-center justify-center gap-1">
                        <x-lucide-message-circle class="h-3 w-3" />WhatsApp
                    </button>
                </form>
            </div>
        </div>
        <x-dialog.footer>
            {{-- FIXED: Changed route name from customer.checkout-link.regenerate to customer.checkout.regenerate --}}
            <form action="{{ route('customer.checkout.regenerate', $customer->id) }}" method="POST">
                @csrf
                <button type="submit" onclick="return confirm('Regenerate link? The old link will stop working.')" class="text-[11px] text-muted-foreground hover:text-red-500">
                    Regenerate Link
                </button>
            </form>
            <x-dialog.close variant="outline">Close</x-dialog.close>
        </x-dialog.footer>
    </x-dialog.content>
</x-dialog>

<script>
function copyCheckoutUrl() {
    const url = document.getElementById('checkoutUrl').value;
    navigator.clipboard.writeText(url).then(() => {
        // Show toast or alert
        if (typeof showToast === 'function') {
            showToast('Link copied to clipboard!', 'success');
        } else {
            alert('Link copied!');
        }
    });
}
</script>

                        {{-- Resolve Payment Dialog --}}
                        <x-dialog>
                            <x-dialog.trigger class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-[10px] font-medium text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-md hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-all">
                                <x-lucide-check-circle class="h-3.5 w-3.5" />Resolve Payment
                            </x-dialog.trigger>
                            <x-dialog.content class="sm:max-w-sm">
                                <x-dialog.header>
                                    <x-dialog.title>Resolve Payment</x-dialog.title>
                                    <x-dialog.description>Manually resolve M-Pesa payment</x-dialog.description>
                                </x-dialog.header>
                                <form action="{{ route('customer.resolvePayment', $customer->id) }}" method="POST">
                                    @csrf
                                    <div class="py-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">M-Pesa Code</x-label>
                                            <x-input type="text" name="mpesacode" class="h-8 text-[11px] uppercase font-mono tracking-wider" placeholder="e.g. SJK1ABCDEF" required />
                                        </div>
                                    </div>
                                    <x-dialog.footer>
                                        <x-dialog.close variant="outline">Cancel</x-dialog.close>
                                        <x-button type="submit" size="sm">Resolve</x-button>
                                    </x-dialog.footer>
                                </form>
                            </x-dialog.content>
                        </x-dialog>

                    </div>
                </div>
            </x-card>
        </div>

        {{-- Child Accounts Card --}}
        <div class="xl:col-span-1">
            <x-card class="h-full flex flex-col">
                <div class="p-3 border-b border-border flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-emerald-500/10">
                            <x-lucide-users class="h-4 w-4 text-emerald-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">{{ $customer->service == "PPPoE" ? 'Child Accounts' : 'Extra Devices' }}</h5>
                            <p class="text-[9px] text-muted-foreground">Linked sub-accounts</p>
                        </div>
                    </div>
                    @if($customer->service == "PPPoE")
                    <a href="{{ route('customer.addChild', $customer->id) }}" class="p-1.5 rounded-md bg-emerald-100 hover:bg-emerald-200 dark:bg-emerald-900/30 dark:hover:bg-emerald-900/50 text-emerald-600 transition-colors">
                        <x-lucide-plus class="h-4 w-4" />
                    </a>
                    @endif
                </div>
                
                <div class="p-3 flex-1 overflow-y-auto max-h-[300px]">
                    @if($customer->children && $customer->children->count() > 0)
                        <div class="space-y-2">
                            @foreach($customer->children as $child)
                            <div class="p-2 rounded-lg bg-muted/50 hover:bg-muted transition-colors">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0">
                                        <a href="{{ route('customer.show', ['customer' => encrypt($child->id)]) }}" class="text-[11px] font-medium text-foreground hover:text-primary">
                                            {{ $child->username }}
                                        </a>
                                        <p class="text-[9px] text-muted-foreground flex items-center gap-1 mt-0.5">
                                            <x-lucide-key class="h-2.5 w-2.5" />{{ $child->password }}
                                        </p>
                                        <p class="text-[9px] text-muted-foreground mt-1 flex items-center gap-1">
                                            <x-lucide-calendar class="h-2.5 w-2.5" />{{ $child->expiry }}
                                        </p>
                                    </div>
                                    @can('delete customer')
                                    <form action="{{ route('customer.destroy', $child->id) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="submit" onclick="return confirm('Delete?')" class="p-1 rounded hover:bg-red-100 dark:hover:bg-red-900/30 text-muted-foreground hover:text-red-500 transition-colors">
                                            <x-lucide-trash-2 class="h-3 w-3" />
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-8 text-center">
                            <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                <x-lucide-user-plus class="h-6 w-6 text-muted-foreground" />
                            </div>
                            <p class="text-[11px] text-muted-foreground">No child accounts</p>
                        </div>
                    @endif
                </div>
            </x-card>
        </div>
    </div>

    {{-- Charts Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        {{-- Realtime Traffic Chart --}}
        <x-card class="overflow-hidden">
            <div class="p-3 border-b border-border">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-blue-500/10">
                            <x-lucide-activity class="h-4 w-4 text-blue-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Realtime Traffic</h5>
                            <p class="text-[9px] text-muted-foreground">Live bandwidth monitoring</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1 animate-pulse"></span>Live
                    </span>
                </div>
            </div>
            <div class="p-3">
                <div id="liveUsageChart" style="width: 100%; min-height: 200px;"></div>
            </div>
        </x-card>

        {{-- Monthly Data Usage Chart --}}
        <x-card class="overflow-hidden">
            <div class="p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-purple-500/10">
                        <x-lucide-bar-chart-3 class="h-4 w-4 text-purple-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Monthly Data Usage</h5>
                        <p class="text-[9px] text-muted-foreground">This year's consumption</p>
                    </div>
                </div>
            </div>
            <div class="p-3">
                <div id="monthlyDatausageChart" style="width: 100%; min-height: 200px;"></div>
            </div>
        </x-card>
    </div>

    {{-- Tabs Section --}}
    <x-card>
        <x-tabs defaultValue="transactions" class="w-full">
            <div class="border-b border-border px-3">
                <x-tabs.list class="bg-transparent">
                    <x-tabs.trigger value="transactions" class="flex items-center gap-1.5 text-[11px]">
                        <x-lucide-credit-card class="h-3 w-3" />Transactions
                    </x-tabs.trigger>
                    <x-tabs.trigger value="invoices" class="flex items-center gap-1.5 text-[11px]">
                        <x-lucide-file-text class="h-3 w-3" />Invoices
                    </x-tabs.trigger>
                    <x-tabs.trigger value="logs" class="flex items-center gap-1.5 text-[11px]">
                        <x-lucide-scroll-text class="h-3 w-3" />Activity Logs
                    </x-tabs.trigger>
                </x-tabs.list>
            </div>

            {{-- Transactions Tab --}}
            <x-tabs.content value="transactions" class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Trans ID</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Amount</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Date</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse($transactions as $transaction)
                            <tr class="hover:bg-muted/30">
                                <td class="px-3 py-2 font-mono">{{ $transaction->mpesa_code ?: $transaction->payment_id ?: '-' }}</td>
                                <td class="px-3 py-2 font-semibold">{{ Auth::user()->priceFormat($transaction->amount) }}</td>
                                <td class="px-3 py-2">{{ Auth::user()->dateFormat($transaction->date) }}</td>
                                <td class="px-3 py-2">
                                    @if($transaction->status == 1)
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">Success</span>
                                    @else
                                        <span class="inline-flex items-center text-[9px] px-1.5 py-0 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">Pending</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-3 py-8 text-center">
                                    <x-lucide-inbox class="h-8 w-8 mx-auto text-muted-foreground mb-2" />
                                    <p class="text-muted-foreground">No transactions found</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-tabs.content>

            {{-- Invoices Tab --}}
            <x-tabs.content value="invoices" class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Invoice #</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Total</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Due Date</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse($invoices as $invoice)
                            <tr class="hover:bg-muted/30">
                                <td class="px-3 py-2">
                                    <a href="{{ route('invoice.show', $invoice->id) }}" class="text-primary hover:underline font-medium">{{ $invoice->invoice_number }}</a>
                                </td>
                                <td class="px-3 py-2 font-semibold">{{ Auth::user()->priceFormat($invoice->total_amount) }}</td>
                                <td class="px-3 py-2">{{ Auth::user()->dateFormat($invoice->due_date) }}</td>
                                <td class="px-3 py-2">
                                    @if($invoice->status == 'paid')
                                        <x-badge class="text-[9px] px-1.5 py-0 bg-emerald-100 text-emerald-700 border border-emerald-300">Paid</x-badge>
                                    @elseif($invoice->status == 'unpaid')
                                        <x-badge class="text-[9px] px-1.5 py-0 bg-blue-100 text-blue-700 border border-blue-300">Unpaid</x-badge>
                                    @else
                                        <x-badge class="text-[9px] px-1.5 py-0 bg-amber-100 text-amber-700 border border-amber-300">{{ ucfirst($invoice->status) }}</x-badge>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-3 py-8 text-center">
                                    <x-lucide-file-x class="h-8 w-8 mx-auto text-muted-foreground mb-2" />
                                    <p class="text-muted-foreground">No invoices found</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-tabs.content>

            {{-- Activity Logs Tab --}}
            <x-tabs.content value="logs" class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-[11px]">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Username</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Site</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Log</th>
                                <th class="px-3 py-2 text-left font-medium text-muted-foreground">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse($authLogs as $session)
                            <tr class="hover:bg-muted/30">
                                <td class="px-3 py-2">{{ $session->username }}</td>
                                <td class="px-3 py-2">{{ $session->nasipaddress }}</td>
                                <td class="px-3 py-2">
                                    <span class="text-muted-foreground">{{ $session->reply }}</span>
                                </td>
                                <td class="px-3 py-2">{{ $session->authdate }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-3 py-8 text-center">
                                    <x-lucide-scroll-text class="h-8 w-8 mx-auto text-muted-foreground mb-2" />
                                    <p class="text-muted-foreground">No activity logs found</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-tabs.content>
        </x-tabs>
    </x-card>

</div>

{{-- STK Push Modal --}}
<div id="stkModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeSTKModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-background rounded-lg shadow-xl w-full max-w-sm relative">
            {{-- Modal Header --}}
            <div class="p-4 border-b border-border">
                <h3 class="text-sm font-semibold text-foreground">M-Pesa STK Push</h3>
                <p class="text-[11px] text-muted-foreground mt-0.5">Send payment request to phone</p>
            </div>
            
            {{-- Modal Body --}}
            <div class="p-4">
                {{-- Initial Form --}}
                <div id="stkForm">
                    <div class="space-y-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">Amount (KES)</label>
                            <input type="number" id="stkAmount" min="1" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-3" required />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">Phone Number</label>
                            <input type="tel" id="stkPhone" value="{{ $customer->contact }}" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-3" required />
                        </div>
                    </div>
                </div>
                
                {{-- Processing State --}}
                <div id="stkProcessing" class="hidden text-center py-6">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                        <svg class="animate-spin h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-foreground">Waiting for payment...</p>
                    <p class="text-[11px] text-muted-foreground mt-1" id="stkStatusText">Check your phone and enter M-Pesa PIN</p>
                    <p class="text-[10px] text-muted-foreground mt-2" id="stkTimer">Checking... <span id="stkCountdown">30</span>s</p>
                </div>
                
                {{-- Success State --}}
                <div id="stkSuccess" class="hidden text-center py-6">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                        <x-lucide-check class="h-6 w-6 text-emerald-600" />
                    </div>
                    <p class="text-sm font-medium text-emerald-600">Payment Successful!</p>
                    <p class="text-[11px] text-muted-foreground mt-1">The page will reload shortly...</p>
                </div>
                
                {{-- Error State --}}
                <div id="stkError" class="hidden text-center py-6">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                        <x-lucide-x class="h-6 w-6 text-red-600" />
                    </div>
                    <p class="text-sm font-medium text-red-600">Payment Failed</p>
                    <p class="text-[11px] text-muted-foreground mt-1" id="stkErrorText">An error occurred</p>
                </div>
            </div>
            
            {{-- Modal Footer --}}
            <div class="p-4 border-t border-border flex justify-end gap-2">
                <button type="button" onclick="closeSTKModal()" class="h-8 px-3 text-[11px] rounded-md border border-input bg-background hover:bg-muted">
                    Cancel
                </button>
                <button type="button" id="stkSubmitBtn" onclick="submitSTK()" class="h-8 px-3 text-[11px] rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                    <x-lucide-send class="h-3 w-3 mr-1 inline" />Send Request
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// ===== STK Push Functions (General Deposit) =====
const customerId = {{ $customer->id }};
let checkoutRequestID = null;
let pollInterval = null;
let pollCount = 0;
const maxPolls = 15; // 75 seconds total (5 second intervals)

// Track which type of STK we're doing
let stkType = 'deposit'; // 'deposit' or 'renewal'

// Result codes
const PENDING_CODES = ['4999', 4999];
const SUCCESS_CODES = ['0', 0];
const FAILURE_CODES = ['1', '1032', '1037', '2001', '1001', 1, 1032, 1037, 2001, 1001];

function openSTKModal() {
    document.getElementById('stkModal').classList.remove('hidden');
    resetSTKModal();
}

function closeSTKModal() {
    document.getElementById('stkModal').classList.add('hidden');
    if (pollInterval) {
        clearInterval(pollInterval);
        pollInterval = null;
    }
    resetSTKModal();
}

function resetSTKModal() {
    document.getElementById('stkForm').classList.remove('hidden');
    document.getElementById('stkProcessing').classList.add('hidden');
    document.getElementById('stkSuccess').classList.add('hidden');
    document.getElementById('stkError').classList.add('hidden');
    document.getElementById('stkSubmitBtn').classList.remove('hidden');
    document.getElementById('stkSubmitBtn').disabled = false;
    document.getElementById('stkSubmitBtn').innerHTML = '<svg class="h-3 w-3 mr-1 inline" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>Send Request';
    pollCount = 0;
    checkoutRequestID = null;
    stkType = 'deposit';
}

// ===== GENERAL DEPOSIT STK =====
function initiateSTK(amount, phone, type) {
    stkType = 'deposit';
    document.getElementById('stkAmount').value = amount;
    document.getElementById('stkPhone').value = phone;
    openSTKModal();
}

// ===== RENEWAL STK (for expired packages) =====
function initiateRenewalSTK(amount, phone) {
    stkType = 'renewal';
    document.getElementById('stkAmount').value = amount;
    document.getElementById('stkPhone').value = phone;
    openSTKModal();
}

async function submitSTK() {
    const amount = document.getElementById('stkAmount').value;
    const phone = document.getElementById('stkPhone').value;
    
    if (!amount || amount < 1) {
        alert('Please enter a valid amount');
        return;
    }
    
    if (!phone) {
        alert('Please enter a phone number');
        return;
    }
    
    // Disable button and show loading
    const submitBtn = document.getElementById('stkSubmitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<svg class="animate-spin h-3 w-3 mr-1 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Sending...';
    
    // Choose the correct initiate route based on type
    const initiateUrl = stkType === 'renewal' 
        ? `{{ route('customer.initiateRenewalStk', $customer->id) }}`
        : `{{ route('customer.initiatestk', $customer->id) }}`;
    
    console.log('STK Type:', stkType, 'URL:', initiateUrl);
    
    try {
        const response = await fetch(initiateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ amount, phone })
        });
        
        const data = await response.json();
        console.log('STK Initiate Response:', data);
        
        const checkoutId = data.checkoutRequestID || data.CheckoutRequestID || null;
        
        if (checkoutId) {
            checkoutRequestID = checkoutId;
            
            // Show processing state
            document.getElementById('stkForm').classList.add('hidden');
            document.getElementById('stkProcessing').classList.remove('hidden');
            submitBtn.classList.add('hidden');
            
            document.getElementById('stkStatusText').textContent = 'Check your phone and enter M-Pesa PIN';
            
            // Start polling after 5 seconds
            setTimeout(() => {
                startPolling();
            }, 5000);
        } else {
            showSTKError(data.message || data.errorMessage || 'Failed to initiate payment');
        }
    } catch (error) {
        console.error('STK Error:', error);
        showSTKError('Network error. Please try again.');
    }
}

function startPolling() {
    pollCount = 0;
    updateCountdown();
    
    // Poll immediately
    //pollForResult();
    
    // Then poll every 5 seconds
    pollInterval = setInterval(() => {
        pollForResult();
    }, 5000);
} 

let isPolling = false; // Add this at the top with other variables

async function pollForResult() {
    // Prevent concurrent polls
    if (isPolling) {
        console.log('Already polling, skipping...');
        return;
    }
    
    isPolling = true;
    pollCount++;
    updateCountdown();
    
    console.log(`Polling attempt ${pollCount}/${maxPolls}, Type: ${stkType}, CheckoutID: ${checkoutRequestID}`);
    
    if (pollCount >= maxPolls) {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
        isPolling = false;
        showSTKError('Payment timeout. If you completed payment, it will be processed automatically.');
        return;
    }
    
    // Choose the correct query route based on type
    const queryUrl = stkType === 'renewal'
        ? `{{ route('customer.queryRenewalStk', $customer->id) }}`
        : `{{ route('customer.queryStk', $customer->id) }}`;
    
    try {
        const response = await fetch(queryUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ checkout_id: checkoutRequestID })
        });
        
        const data = await response.json();
        console.log('STK Query Response:', data);
        
        isPolling = false; // Reset flag
        
        const resultCode = String(data.ResultCode ?? data.resultCode ?? '');
        
        // SUCCESS
        if (resultCode === '0' || data.success === true) {
            console.log('Payment SUCCESS!');
            if (pollInterval) {
                clearInterval(pollInterval);
                pollInterval = null;
            }
            showSTKSuccess(data.message);
            return;
        }
        
        // PENDING
        if (resultCode === '4999' || data.pending === true) {
            console.log('Payment still pending...');
            document.getElementById('stkStatusText').textContent = 'Processing payment... Please wait';
            return;
        }
        
        // FAILURE
        const failureCodes = ['1', '1032', '1037', '2001', '1001'];
        if (failureCodes.includes(resultCode)) {
            console.log('Payment FAILED:', resultCode);
            if (pollInterval) {
                clearInterval(pollInterval);
                pollInterval = null;
            }
            showSTKError(getErrorMessage(resultCode, data.message));
            return;
        }
        
        // No result yet
        if (!resultCode) {
            document.getElementById('stkStatusText').textContent = 'Waiting for confirmation...';
        }
        
    } catch (error) {
        console.error('Query error:', error);
        isPolling = false; // Reset flag on error
        document.getElementById('stkStatusText').textContent = 'Checking payment status...';
    }
}

function resetSTKModal() {
    document.getElementById('stkForm').classList.remove('hidden');
    document.getElementById('stkProcessing').classList.add('hidden');
    document.getElementById('stkSuccess').classList.add('hidden');
    document.getElementById('stkError').classList.add('hidden');
    document.getElementById('stkSubmitBtn').classList.remove('hidden');
    document.getElementById('stkSubmitBtn').disabled = false;
    document.getElementById('stkSubmitBtn').innerHTML = '<svg class="h-3 w-3 mr-1 inline" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>Send Request';
    pollCount = 0;
    checkoutRequestID = null;
    stkType = 'deposit';
    isPolling = false; // Reset this too
}


function getErrorMessage(resultCode, defaultMessage) {
    const errorMessages = {
        '1': 'Insufficient M-Pesa balance',
        '1032': 'Request cancelled by user',
        '1037': 'Timeout - no response received',
        '2001': 'Wrong PIN entered',
        '1001': 'Unable to process request'
    };
    return errorMessages[resultCode] || defaultMessage || 'Payment failed';
}

function updateCountdown() {
    const remaining = Math.max(0, (maxPolls - pollCount) * 5);
    const countdownEl = document.getElementById('stkCountdown');
    if (countdownEl) {
        countdownEl.textContent = remaining;
    }
}

function showSTKSuccess(message) {
    document.getElementById('stkProcessing').classList.add('hidden');
    document.getElementById('stkSuccess').classList.remove('hidden');
    
    const successEl = document.getElementById('stkSuccess');
    if (successEl) {
        successEl.innerHTML = `
            <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                <svg class="h-6 w-6 text-emerald-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
            </div>
            <p class="text-sm font-medium text-emerald-600">Payment Successful!</p>
            <p class="text-[11px] text-muted-foreground mt-1">${message || 'Reloading page...'}</p>
        `;
    }
    
    setTimeout(() => {
        window.location.reload();
    }, 1500);
}

function showSTKError(message) {
    document.getElementById('stkProcessing').classList.add('hidden');
    document.getElementById('stkError').classList.remove('hidden');
    document.getElementById('stkErrorText').textContent = message;
    
    const submitBtn = document.getElementById('stkSubmitBtn');
    submitBtn.classList.remove('hidden');
    submitBtn.disabled = false;
    submitBtn.textContent = 'Try Again';
    submitBtn.onclick = function() {
        resetSTKModal();
        document.getElementById('stkForm').classList.remove('hidden');
    };
}




// ===== Charts =====
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Data Usage Chart
    const monthlyChartEl = document.getElementById("monthlyDatausageChart");
    if (monthlyChartEl && typeof ApexCharts !== 'undefined') {
        const data = @json($monthlyTotals ?? []);
        const currentMonth = new Date().getMonth();
        const chartData = Array.isArray(data) && data.length === 12 ? data : Array(12).fill(0);
        
        const monthlyChart = new ApexCharts(monthlyChartEl, {
            series: [{ name: "Data Used", data: chartData }],
            chart: { type: "bar", height: 200, toolbar: { show: false } },
            colors: chartData.map((_, i) => i === currentMonth ? '#3B82F6' : '#DBEAFE'),
            plotOptions: { bar: { columnWidth: "60%", borderRadius: 4, distributed: true } },
            grid: { borderColor: "#E5E7EB", strokeDashArray: 4 },
            dataLabels: { enabled: false },
            xaxis: {
                categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
                labels: { style: { colors: "#6B7280", fontSize: "9px" } }
            },
            yaxis: {
                labels: {
                    formatter: val => val >= 1024 ? (val / 1024).toFixed(1) + ' GB' : val.toFixed(0) + ' MB',
                    style: { colors: "#6B7280", fontSize: "9px" }
                }
            },
            tooltip: { y: { formatter: val => val >= 1024 ? (val / 1024).toFixed(2) + ' GB' : val.toFixed(2) + ' MB' } },
            legend: { show: false }
        });
        monthlyChart.render();
    }

    // Live Usage Chart
    const liveChartEl = document.getElementById('liveUsageChart');
    if (liveChartEl && typeof ApexCharts !== 'undefined') {
        const username = @json($customer->username);
        let chartData = { labels: [], downloads: [], uploads: [] };
        
        const liveChart = new ApexCharts(liveChartEl, {
            chart: { height: 200, type: 'area', toolbar: { show: false }, animations: { enabled: true, dynamicAnimation: { speed: 1000 } } },
            series: [{ name: 'Download', data: [] }, { name: 'Upload', data: [] }],
            stroke: { curve: 'smooth', width: 2 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.05 } },
            colors: ['#3B82F6', '#8B5CF6'],
            grid: { borderColor: '#E5E7EB', strokeDashArray: 4 },
            xaxis: { categories: [], labels: { style: { fontSize: "8px" } } },
            yaxis: { min: 0, labels: { formatter: val => (val ?? 0).toFixed(1) + ' Mbps', style: { fontSize: "9px" } } },
            tooltip: { shared: true, y: { formatter: val => (val ?? 0).toFixed(2) + ' Mbps' } },
            legend: { show: true, position: 'top', fontSize: '10px' },
            noData: { text: 'Waiting for data...' }
        });
        liveChart.render();

        async function fetchLiveUsage() {
            try {
                const res = await fetch(`/customer/${encodeURIComponent(username)}/live-usage`);
                if (!res.ok) return;
                const data = await res.json();
                if (!data || data.download === undefined) return;

                const timestamp = data.timestamp || new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
                
                chartData.labels.push(timestamp);
                chartData.downloads.push(parseFloat(data.download) || 0);
                chartData.uploads.push(parseFloat(data.upload) || 0);

                if (chartData.labels.length > 10) {
                    chartData.labels.shift();
                    chartData.downloads.shift();
                    chartData.uploads.shift();
                }

                liveChart.updateSeries([
                    { name: 'Download', data: [...chartData.downloads] }, 
                    { name: 'Upload', data: [...chartData.uploads] }
                ]);
                liveChart.updateOptions({ xaxis: { categories: [...chartData.labels] } });
            } catch (err) { 
                console.warn('Live usage fetch error:', err); 
            }
        }

        fetchLiveUsage();
        setInterval(fetchLiveUsage, 5000);
    }
});
</script>
@endpush