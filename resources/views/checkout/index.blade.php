{{-- resources/views/checkout/index.blade.php --}}
@extends('layouts.captive')

@section('title', 'Checkout - ' . ($branding['company_name'] ?? 'Internet Service'))

@section('favicon')
@if(!empty($branding['company_favicon']))
<link rel="icon" href="{{ asset('storage/' . $branding['company_favicon']) }}">
@endif
@endsection

@push('styles')
<style>
    .checkout-pattern {
        background-color: hsl(var(--muted) / 0.3);
        background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%239C92AC' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
</style>
@endpush

@section('content')
<div class="min-h-screen bg-background">
    {{-- Mobile Header --}}
    <header class="lg:hidden border-b border-border bg-card sticky top-0 z-10">
        <div class="px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                @if(!empty($branding['company_logo']))
                    <img src="{{ asset('storage/' . $branding['company_logo']) }}" alt="Logo" class="h-7 w-auto">
                @else
                    <div class="w-7 h-7 rounded-lg bg-primary/10 flex items-center justify-center">
                        <svg class="h-4 w-4 text-primary" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" x2="12.01" y1="20" y2="20"/></svg>
                    </div>
                @endif
                <span class="font-semibold text-sm text-foreground">{{ $branding['company_name'] ?? 'Internet Service' }}</span>
            </div>
            <div class="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                <svg class="h-3 w-3 text-emerald-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Secure</span>
            </div>
        </div>
    </header>

    {{-- Main Grid - Two Columns on Desktop --}}
    <div class="lg:grid lg:grid-cols-2 min-h-screen">
        
        {{-- LEFT COLUMN - Order Summary (Desktop Only) --}}
        <div class="hidden lg:flex flex-col checkout-pattern border-r border-border min-h-screen">
            <div class="flex-1 flex flex-col justify-center px-8 xl:px-16 py-12 max-w-xl mx-auto w-full">
                
                {{-- Logo & Company --}}
                <div class="mb-8">
                    @if(!empty($branding['company_logo']))
                        <img src="{{ asset('storage/' . $branding['company_logo']) }}" alt="Logo" class="h-10 w-auto mb-4">
                    @else
                        <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center mb-4">
                            <svg class="h-6 w-6 text-primary" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" x2="12.01" y1="20" y2="20"/></svg>
                        </div>
                    @endif
                    <h1 class="text-2xl font-bold text-foreground">{{ $branding['company_name'] ?? 'Internet Service' }}</h1>
                    <p class="text-sm text-muted-foreground mt-1">Secure Payment Checkout</p>
                </div>

                {{-- Customer Info Card --}}
                <div class="rounded-xl border border-border bg-card p-5 mb-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="relative flex-shrink-0">
                            <div class="w-14 h-14 rounded-full bg-gradient-to-br from-primary/20 to-primary/5 flex items-center justify-center">
                                <span class="text-xl font-bold text-primary">{{ strtoupper(substr($customer->fullname, 0, 2)) }}</span>
                            </div>
                            @if(!$isExpired)
                            <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 bg-emerald-500 border-2 border-card rounded-full flex items-center justify-center">
                                <svg class="h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            @else
                            <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 bg-destructive border-2 border-card rounded-full flex items-center justify-center">
                                <svg class="h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </span>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-semibold text-foreground">{{ $customer->fullname }}</h3>
                            <p class="text-sm text-muted-foreground">{{ $customer->account }}</p>
                            <div class="flex items-center gap-2 mt-2">
                                @if($isExpired)
                                    <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-destructive/10 text-destructive font-medium">
                                        <span class="w-1.5 h-1.5 bg-destructive rounded-full mr-1.5"></span>Service Expired
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 font-medium">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span>Active
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Order Summary --}}
                <div class="space-y-1">
                    <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wider mb-4">Order Summary</h4>
                    
                    {{-- Package --}}
                    <div class="flex items-center justify-between py-3 border-b border-border">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center">
                                <svg class="h-5 w-5 text-primary" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-foreground">{{ $customer->package }}</p>
                                <p class="text-xs text-muted-foreground">Internet Package</p>
                            </div>
                        </div>
                        <p class="text-sm font-semibold text-foreground">KES {{ number_format($packagePrice) }}</p>
                    </div>

                    {{-- Balance --}}
                    <div class="flex items-center justify-between py-3 border-b border-border">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg {{ $balance >= 0 ? 'bg-emerald-500/10' : 'bg-destructive/10' }} flex items-center justify-center">
                                <svg class="h-5 w-5 {{ $balance >= 0 ? 'text-emerald-500' : 'text-destructive' }}" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-foreground">Account Balance</p>
                                <p class="text-xs text-muted-foreground">Available credit</p>
                            </div>
                        </div>
                        <p class="text-sm font-semibold {{ $balance >= 0 ? 'text-emerald-600' : 'text-destructive' }}">KES {{ number_format($balance) }}</p>
                    </div>

                    @if($charges > 0)
                    {{-- Pending Charges --}}
                    <div class="flex items-center justify-between py-3 border-b border-border">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-amber-500/10 flex items-center justify-center">
                                <svg class="h-5 w-5 text-amber-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/></svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-foreground">Pending Charges</p>
                                <p class="text-xs text-muted-foreground">Outstanding fees</p>
                            </div>
                        </div>
                        <p class="text-sm font-semibold text-amber-600">- KES {{ number_format($charges) }}</p>
                    </div>
                    @endif

                    {{-- Expiry --}}
                    <div class="flex items-center justify-between py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-muted flex items-center justify-center">
                                <svg class="h-5 w-5 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-foreground">Current Expiry</p>
                                <p class="text-xs text-muted-foreground">Service end date</p>
                            </div>
                        </div>
                        <p class="text-sm font-medium {{ $isExpired ? 'text-destructive' : 'text-foreground' }}">
                            {{ $customer->expiry ? \Carbon\Carbon::parse($customer->expiry)->format('M d, Y H:i') : 'N/A' }}
                        </p>
                    </div>
                </div>

                {{-- Total Amount --}}
                @if($isExpired || $renewalAmount > 0)
                <div class="mt-6 p-5 rounded-xl bg-primary/5 border border-primary/10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-foreground">{{ $isExpired ? 'Amount Due' : 'Top-up Required' }}</p>
                            <p class="text-xs text-muted-foreground mt-0.5">To renew your service</p>
                        </div>
                        <p class="text-3xl font-bold text-primary">KES {{ number_format($renewalAmount > 0 ? $renewalAmount : $packagePrice) }}</p>
                    </div>
                </div>
                @endif

                {{-- Security Badges --}}
                <div class="mt-8 flex items-center gap-3 text-xs text-muted-foreground">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-card border border-border">
                        <svg class="h-3.5 w-3.5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>SSL Secured</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-card border border-border">
                        <svg class="h-3.5 w-3.5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Encrypted</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-card border border-border">
                        <svg class="h-3.5 w-3.5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/></svg>
                        <span>Safe & Secure</span>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-8 xl:px-16 py-4 border-t border-border">
                @if(!empty($branding['company_telephone']))
                <p class="text-xs text-muted-foreground">
                    Need help? Call <a href="tel:{{ $branding['company_telephone'] }}" class="text-primary hover:underline font-medium">{{ $branding['company_telephone'] }}</a>
                </p>
                @endif
            </div>
        </div>

        {{-- RIGHT COLUMN - Payment Form --}}
        <div class="flex flex-col bg-background min-h-screen lg:min-h-0">
            <div class="flex-1 flex flex-col justify-center px-4 lg:px-8 xl:px-16 py-6 lg:py-12 max-w-xl mx-auto w-full">
                
                {{-- Mobile Order Summary (Collapsible) --}}
                <div class="lg:hidden mb-6" x-data="{ open: false }">
                    <button 
                        @click="open = !open" 
                        class="w-full flex items-center justify-between p-4 rounded-xl bg-muted/50 border border-border"
                        type="button"
                    >
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center">
                                <span class="text-sm font-bold text-primary">{{ strtoupper(substr($customer->fullname, 0, 2)) }}</span>
                            </div>
                            <div class="text-left">
                                <p class="text-sm font-medium text-foreground">{{ $customer->fullname }}</p>
                                <p class="text-xs text-muted-foreground">{{ $customer->package }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold text-primary">KES {{ number_format($renewalAmount > 0 ? $renewalAmount : $packagePrice) }}</span>
                            <svg class="h-4 w-4 text-muted-foreground transition-transform" x-bind:class="open ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </div>
                    </button>
                    
                    <div x-show="open" x-collapse class="mt-3 p-4 rounded-xl border border-border bg-card space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground">Package Price</span>
                            <span class="font-medium">KES {{ number_format($packagePrice) }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground">Balance</span>
                            <span class="font-medium {{ $balance >= 0 ? 'text-emerald-600' : 'text-destructive' }}">KES {{ number_format($balance) }}</span>
                        </div>
                        @if($charges > 0)
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground">Pending Charges</span>
                            <span class="font-medium text-amber-600">- KES {{ number_format($charges) }}</span>
                        </div>
                        @endif
                        <div class="pt-3 border-t border-border flex justify-between">
                            <span class="text-sm font-medium text-foreground">Amount Due</span>
                            <span class="text-base font-bold text-primary">KES {{ number_format($renewalAmount > 0 ? $renewalAmount : $packagePrice) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Payment Section --}}
                <div id="paymentSection">
                    {{-- Section Header --}}
                    <div class="mb-6">
                        <h2 class="text-xl font-bold text-foreground">Payment Details</h2>
                        <p class="text-sm text-muted-foreground mt-1">Complete your payment securely</p>
                    </div>

                    {{-- Payment Form --}}
                    <div class="space-y-5">
                        {{-- Amount --}}
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-foreground">Amount (KES)</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-muted-foreground font-medium">KES</span>
                                <input 
                                    type="number" 
                                    id="paymentAmount"
                                    value="{{ $renewalAmount > 0 ? $renewalAmount : $packagePrice }}"
                                    min="1"
                                    class="flex h-12 w-full rounded-lg border border-input bg-background pl-14 pr-4 text-lg font-semibold ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                />
                            </div>
                            {{-- Quick Amount Buttons --}}
                            <div class="flex flex-wrap gap-2 mt-2">
                                @if($charges > 0)
                                <button 
                                    type="button" 
                                    onclick="setAmount({{ $charges }})" 
                                    class="text-xs px-3 py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 transition-colors dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400"
                                >
                                    Clear Charges • {{ number_format($charges) }}
                                </button>
                                @endif
                                @if($renewalAmount > 0 && $renewalAmount != $packagePrice)
                                <button 
                                    type="button" 
                                    onclick="setAmount({{ $renewalAmount }})" 
                                    class="text-xs px-3 py-1.5 rounded-lg border border-primary/20 bg-primary/5 text-primary hover:bg-primary/10 transition-colors"
                                >
                                    Top-up • {{ number_format($renewalAmount) }}
                                </button>
                                @endif
                                <button 
                                    type="button" 
                                    onclick="setAmount({{ $packagePrice }})" 
                                    class="text-xs px-3 py-1.5 rounded-lg border border-border bg-muted/50 text-foreground hover:bg-muted transition-colors"
                                >
                                    Full Package • {{ number_format($packagePrice) }}
                                </button>
                            </div>
                        </div>

                        {{-- Phone Number --}}
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-foreground">M-Pesa Phone Number</label>
                            <div class="relative">
                                <div class="absolute left-4 top-1/2 -translate-y-1/2 flex items-center gap-2">
                                    <div class="w-6 h-4 rounded-sm bg-gradient-to-r from-green-600 to-green-500 flex items-center justify-center">
                                        <span class="text-[8px] font-bold text-white">M</span>
                                    </div>
                                </div>
                                <input 
                                    type="tel" 
                                    id="phoneNumber"
                                    value="{{ $customer->contact }}"
                                    placeholder="254712345678"
                                    class="flex h-12 w-full rounded-lg border border-input bg-background pl-14 pr-4 text-base ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground">You'll receive an M-Pesa prompt on this number</p>
                        </div>

                        {{-- Pay Button --}}
                        @if(isset($enabledGateways['mpesa']))
                        <button 
                            type="button"
                            id="payButton"
                            onclick="initiatePayment()"
                            class="inline-flex items-center justify-center w-full h-14 text-base font-semibold mt-2 rounded-lg bg-primary text-primary-foreground hover:bg-primary/90 transition-colors"
                        >
                            <svg class="h-5 w-5 mr-2" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                            </svg>
                            Pay KES {{ number_format($renewalAmount > 0 ? $renewalAmount : $packagePrice) }} with M-Pesa
                        </button>
                        @endif

                        {{-- Divider --}}
                        @if(isset($enabledGateways['paystack']))
                        <div class="relative my-6">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-border"></div>
                            </div>
                            <div class="relative flex justify-center text-xs uppercase">
                                <span class="bg-background px-3 text-muted-foreground">or pay with</span>
                            </div>
                        </div>

                        {{-- Card Payment --}}
                        <button 
                            type="button"
                            onclick="initiatePaystack()"
                            class="inline-flex items-center justify-center w-full h-12 rounded-lg border border-input bg-background text-foreground hover:bg-muted transition-colors"
                        >
                            <svg class="h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                            Pay with Card
                        </button>
                        @endif
                    </div>

                    {{-- Security Note --}}
                    <div class="mt-6 p-4 rounded-xl bg-muted/30 border border-border">
                        <div class="flex gap-3">
                            <svg class="h-5 w-5 text-emerald-500 flex-shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                            <div>
                                <p class="text-sm font-medium text-foreground">Secure Payment</p>
                                <p class="text-xs text-muted-foreground mt-0.5">Your payment is encrypted and processed securely through M-Pesa. We never store your PIN or sensitive data.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Processing State --}}
                <div class="hidden" id="processingState">
                    <div class="text-center py-8">
                        {{-- Animated Phone --}}
                        <div class="relative w-24 h-24 mx-auto mb-6">
                            <div class="absolute inset-0 bg-primary/20 rounded-full animate-ping"></div>
                            <div class="absolute inset-2 bg-primary/30 rounded-full animate-pulse"></div>
                            <div class="relative w-24 h-24 bg-primary rounded-full flex items-center justify-center shadow-lg shadow-primary/20">
                                <svg class="h-10 w-10 text-primary-foreground" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
                            </div>
                        </div>
                        
                        <h3 class="text-xl font-bold text-foreground mb-2">Check Your Phone</h3>
                        <p class="text-sm text-muted-foreground mb-6" id="processingText">Enter your M-Pesa PIN to complete the payment</p>
                        
                        {{-- Progress indicator --}}
                        <div class="max-w-xs mx-auto mb-6">
                            <div class="flex items-center justify-between text-xs text-muted-foreground mb-2">
                                <span>Waiting for confirmation</span>
                                <span><span id="countdown">60</span>s</span>
                            </div>
                            <div class="h-1.5 bg-muted rounded-full overflow-hidden">
                                <div class="h-full bg-primary rounded-full animate-pulse" style="width: 60%"></div>
                            </div>
                        </div>

                        {{-- Steps --}}
                        <div class="max-w-sm mx-auto space-y-3 text-left">
                            <div class="flex items-center gap-3 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/20">
                                <div class="w-6 h-6 rounded-full bg-emerald-500 flex items-center justify-center flex-shrink-0">
                                    <svg class="h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                </div>
                                <span class="text-sm text-emerald-700 dark:text-emerald-400">Payment request sent</span>
                            </div>
                            <div class="flex items-center gap-3 p-3 rounded-lg bg-primary/10 border border-primary/20">
                                <div class="w-6 h-6 rounded-full bg-primary flex items-center justify-center flex-shrink-0">
                                    <div class="w-2 h-2 bg-primary-foreground rounded-full animate-pulse"></div>
                                </div>
                                <span class="text-sm text-primary">Waiting for PIN entry...</span>
                            </div>
                            <div class="flex items-center gap-3 p-3 rounded-lg bg-muted/50 border border-border">
                                <div class="w-6 h-6 rounded-full bg-muted flex items-center justify-center flex-shrink-0">
                                    <span class="text-xs text-muted-foreground">3</span>
                                </div>
                                <span class="text-sm text-muted-foreground">Complete payment</span>
                            </div>
                        </div>

                        <button 
                            type="button" 
                            onclick="cancelPayment()" 
                            class="mt-6 text-sm text-muted-foreground hover:text-foreground underline underline-offset-4"
                        >
                            Cancel payment
                        </button>
                    </div>
                </div>

                {{-- Success State --}}
                <div class="hidden" id="successState">
                    <div class="text-center py-8">
                        <div class="w-20 h-20 mx-auto mb-6 bg-emerald-500 rounded-full flex items-center justify-center shadow-lg shadow-emerald-500/30">
                            <svg class="h-10 w-10 text-white" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        
                        <h3 class="text-2xl font-bold text-emerald-600 mb-2">Payment Successful!</h3>
                        <p class="text-sm text-muted-foreground mb-6">Your internet service has been activated</p>
                        
                        <div class="max-w-sm mx-auto rounded-xl border border-border bg-card p-4 text-left">
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-sm text-muted-foreground">Status</span>
                                    <span class="inline-flex items-center text-xs px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 font-medium">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5"></span>Active
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-sm text-muted-foreground">New Expiry</span>
                                    <span class="text-sm font-medium text-foreground" id="newExpiry">-</span>
                                </div>
                            </div>
                        </div>

                        <button 
                            type="button" 
                            onclick="location.reload()" 
                            class="inline-flex items-center justify-center mt-6 h-11 px-8 rounded-lg bg-primary text-primary-foreground hover:bg-primary/90 transition-colors font-medium"
                        >
                            <svg class="h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            Done
                        </button>
                    </div>
                </div>

                {{-- Error State --}}
                <div class="hidden" id="errorState">
                    <div class="text-center py-8">
                        <div class="w-20 h-20 mx-auto mb-6 bg-destructive rounded-full flex items-center justify-center shadow-lg shadow-destructive/30">
                            <svg class="h-10 w-10 text-white" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </div>
                        
                        <h3 class="text-2xl font-bold text-destructive mb-2">Payment Failed</h3>
                        <p class="text-sm text-muted-foreground mb-6" id="errorText">An error occurred while processing your payment</p>
                        
                        <div class="flex flex-col sm:flex-row gap-3 justify-center">
                            <button 
                                type="button"
                                onclick="resetForm()"
                                class="inline-flex items-center justify-center h-11 px-6 rounded-lg bg-primary text-primary-foreground hover:bg-primary/90 transition-colors font-medium"
                            >
                                <svg class="h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                                Try Again
                            </button>
                            @if(!empty($branding['company_telephone']))
                            <a 
                                href="tel:{{ $branding['company_telephone'] }}"
                                class="inline-flex items-center justify-center h-11 px-6 rounded-lg border border-input bg-background text-foreground hover:bg-muted transition-colors font-medium"
                            >
                                <svg class="h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                Contact Support
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

            {{-- Mobile Footer --}}
            <div class="lg:hidden px-4 py-4 border-t border-border bg-card mt-auto">
                <div class="flex items-center justify-center gap-4 text-xs text-muted-foreground">
                    <div class="flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Secure</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Encrypted</span>
                    </div>
                    @if(!empty($branding['company_telephone']))
                    <a href="tel:{{ $branding['company_telephone'] }}" class="flex items-center gap-1.5 text-primary">
                        <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span>Help</span>
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const token = '{{ $checkoutToken->token }}';
const defaultAmount = {{ $renewalAmount > 0 ? $renewalAmount : $packagePrice }};
let checkoutRequestID = null;
let pollInterval = null;
let pollCount = 0;
const maxPolls = 12;

function setAmount(amount) {
    document.getElementById('paymentAmount').value = amount;
    updatePayButtonText(amount);
}

function updatePayButtonText(amount) {
    const btn = document.getElementById('payButton');
    if (btn) {
        btn.innerHTML = `<svg class="h-5 w-5 mr-2" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>Pay KES ${amount.toLocaleString()} with M-Pesa`;
    }
}

document.getElementById('paymentAmount')?.addEventListener('input', function(e) {
    const amount = parseInt(e.target.value) || 0;
    updatePayButtonText(amount);
});

async function initiatePayment() {
    const phone = document.getElementById('phoneNumber').value.trim();
    const amount = parseInt(document.getElementById('paymentAmount').value);
    
    if (!phone || phone.length < 9) {
        alert('Please enter a valid phone number');
        return;
    }
    
    if (!amount || amount < 1) {
        alert('Please enter a valid amount');
        return;
    }
    
    document.getElementById('paymentSection').classList.add('hidden');
    document.getElementById('processingState').classList.remove('hidden');
    
    try {
        const response = await fetch('/api/mpesa/initiate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ 
                token, 
                phone, 
                amount,
                purpose: '{{ $isExpired ? "renewal" : "deposit" }}'
            })
        });
        
        const data = await response.json();
        
        if (data.checkoutRequestID) {
            checkoutRequestID = data.checkoutRequestID;
            document.getElementById('processingText').textContent = data.message || 'Enter your M-Pesa PIN to complete the payment';
            setTimeout(startPolling, 5000);
        } else {
            showError(data.message || 'Failed to initiate payment. Please try again.');
        }
    } catch (error) {
        console.error(error);
        showError('Network error. Please check your connection and try again.');
    }
}

function startPolling() {
    pollCount = 0;
    updateCountdown();
    pollInterval = setInterval(pollForResult, 5000);
}

async function pollForResult() {
    pollCount++;
    updateCountdown();
    
    if (pollCount >= maxPolls) {
        clearInterval(pollInterval);
        showError('Payment timeout. If you completed the payment, your account will be updated shortly.');
        return;
    }
    
    try {
        const response = await fetch('/api/mpesa/query', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ 
                token, 
                checkout_id: checkoutRequestID,
                purpose: '{{ $isExpired ? "renewal" : "deposit" }}'
            })
        });
        
        const data = await response.json();
        
        if (data.completed || data.ResultCode === '0') {
            clearInterval(pollInterval);
            showSuccess();
            return;
        }
        
        if (data.pending) {
            document.getElementById('processingText').textContent = 'Processing your payment...';
            return;
        }
        
        if (data.ResultCode && !['4999', ''].includes(data.ResultCode)) {
            clearInterval(pollInterval);
            showError(data.message || 'Payment was not completed');
        }
    } catch (error) {
        console.error(error);
    }
}

function updateCountdown() {
    const remaining = Math.max(0, (maxPolls - pollCount) * 5);
    const el = document.getElementById('countdown');
    if (el) el.textContent = remaining;
}

function showSuccess() {
    document.getElementById('processingState').classList.add('hidden');
    document.getElementById('successState').classList.remove('hidden');
    fetchCustomerStatus();
}

async function fetchCustomerStatus() {
    try {
        const response = await fetch('/api/status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ token })
        });
        const data = await response.json();
        if (data.success && data.customer.expiry) {
            document.getElementById('newExpiry').textContent = data.customer.expiry;
        }
    } catch (e) {
        console.error(e);
    }
}

function showError(message) {
    document.getElementById('processingState').classList.add('hidden');
    document.getElementById('paymentSection').classList.add('hidden');
    document.getElementById('errorState').classList.remove('hidden');
    document.getElementById('errorText').textContent = message;
}

function resetForm() {
    document.getElementById('errorState').classList.add('hidden');
    document.getElementById('processingState').classList.add('hidden');
    document.getElementById('successState').classList.add('hidden');
    document.getElementById('paymentSection').classList.remove('hidden');
    pollCount = 0;
    checkoutRequestID = null;
    if (pollInterval) clearInterval(pollInterval);
}

function cancelPayment() {
    if (pollInterval) clearInterval(pollInterval);
    resetForm();
}
</script>
@endpush