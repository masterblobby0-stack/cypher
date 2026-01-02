@extends('layouts.captive')

@php
    $primaryColor = $branding->primary_color ?? '#f97316';
    $secondaryColor = $branding->secondary_color ?? '#ea580c';
    $backgroundImage = $branding->background_image_url ?? '/assets/images/7714.jpg';
    
    // Payment gateways - determined by ISP settings
    $mpesaEnabled = isset($enabledGateways['mpesa']);
    $paystackEnabled = isset($enabledGateways['paystack']) && !empty($paystackPublicKey);
    $zenopayEnabled = isset($enabledGateways['zenopay']);
    
    // Determine if we need payment method selection
    $multipleGateways = (($mpesaEnabled ? 1 : 0) + ($paystackEnabled ? 1 : 0) + ($zenopayEnabled ? 1 : 0)) > 1;
    
    // Default payment method
    $defaultGateway = $mpesaEnabled ? 'mpesa' : ($zenopayEnabled ? 'zenopay' : ($paystackEnabled ? 'paystack' : null));
@endphp

@section('title', ($branding->portal_title ?? $company?->name ?? 'WiFi') . ' - Connect')

@section('favicon')
    @if($branding->favicon_url)
    <link rel="icon" href="{{ $branding->favicon_url }}" type="image/x-icon">
    @else
    <link rel="icon" type="image/png" href="/assets/images/favicon.ico">
    @endif
@endsection

@push('styles')
<style>
    :root {
        --portal-primary: {{ $primaryColor }};
        --portal-secondary: {{ $secondaryColor }};
    }
    
    .bg-image-container {
        position: fixed;
        inset: 0;
        z-index: -20;
    }
    
    .bg-image-container::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image: url('{{ $backgroundImage }}');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
    }
    
    .bg-image-container::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(to bottom, rgba(0,0,0,0.5) 0%, rgba(0,0,0,0.6) 50%, rgba(0,0,0,0.7) 100%);
    }
    
    /* Glass card - NO border radius */
    .glass-card {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(10px);
        border-radius: 0 !important;
    }
    
    .dark .glass-card {
        background: rgba(0, 0, 0, 0.8) !important;
    }
    
    /* Override input border radius */
    .glass-card input,
    .glass-card textarea,
    .glass-card select,
    .modal-content input,
    .modal-content textarea,
    .modal-content select {
        border-radius: 0 !important;
    }
    
    /* Modal/Dialog - NO border radius */
    .modal-content {
        border-radius: 0 !important;
    }
    
    /* Package cards - KEEP border radius */
    .package-card {
        border-radius: 0.75rem !important;
    }
    
    /* Buttons - KEEP border radius */
    .btn-rounded {
        border-radius: 0.5rem !important;
    }
    
    .payment-method-btn.active {
        border-color: var(--portal-primary) !important;
        background: rgba(249, 115, 22, 0.1) !important;
    }
    
    /* Spinner Animation - FIXED */
    @keyframes spinner-spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    .spinner {
        animation: spinner-spin 1s linear infinite !important;
    }
    
    .modal-hidden { display: none !important; }
    .modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 50; }
    .modal-container { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; padding: 1rem; z-index: 51; }

    /* Ad Styles */
    .ad-banner img, .ad-banner video {
        width: 100%;
        object-fit: cover;
    }
    
    .ad-alert {
        padding: 0.5rem 0.75rem;
        font-size: 0.7rem;
    }
    
    .ad-alert.info { background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.3); color: #3b82f6; }
    .ad-alert.warning { background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); color: #f59e0b; }
    .ad-alert.success { background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.3); color: #22c55e; }
    .ad-alert.danger { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: #ef4444; }

    /* Video ad styles */
    .ad-video-container {
        position: relative;
        width: 100%;
        overflow: hidden;
    }
    
    .ad-video-container video {
        width: 100%;
        display: block;
    }

    {!! $branding->custom_css ?? '' !!}
</style>
@endpush


@section('content')
<div class="min-h-screen">
    <div class="bg-image-container"></div>

    <div class="relative z-10 min-h-screen py-3 px-3">
        <div class="max-w-md mx-auto space-y-2">
            
            {{-- Header Card --}}
            <div class="glass-card p-3 text-center border border-white/10">
                @if(($branding->show_logo ?? true) && $branding->logo_url)
                <img src="{{ $branding->logo_url }}" alt="Logo" class="h-10 mx-auto mb-2 object-contain">
                @endif
                
                @if($branding->show_title ?? true)
                <h1 class="text-base font-bold tracking-wide text-foreground mb-2">
                    {{ strtoupper($company?->name ?? $branding->portal_title ?? 'WIFI') }} 
                    <span class="text-primary">{{ $branding->portal_subtitle ?? 'HOTSPOT' }}</span>
                </h1>
                @endif

{{-- Step Indicators - Fixed colors for glass card --}}
<div class="flex items-center justify-center gap-1 mb-2">
    <div class="flex items-center gap-1 text-[9px] text-foreground/70">
        <span class="w-4 h-4 flex items-center justify-center bg-primary/20 rounded-full">
            <x-lucide-package class="h-2 w-2 text-primary" />
        </span>
        <span>Select package</span>
    </div>
    <div class="w-3 h-px bg-border"></div>
    <div class="flex items-center gap-1 text-[9px] text-foreground/70">
        <span class="w-4 h-4 flex items-center justify-center bg-primary/20 rounded-full">
            <x-lucide-smartphone class="h-2 w-2 text-primary" />
        </span>
        <span>Enter M-Pesa number</span>
    </div>
    <div class="w-3 h-px bg-border"></div>
    <div class="flex items-center gap-1 text-[9px] text-foreground/70">
        <span class="w-4 h-4 flex items-center justify-center bg-primary/20 rounded-full">
            <x-lucide-check-circle class="h-2 w-2 text-primary" />
        </span>
        <span>Complete payment</span>
    </div>
</div>

                @if($branding->show_support_button ?? true)
                <a href="tel:{{ $CustomerCare ?? '#' }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 btn-rounded text-[10px] font-semibold bg-primary/10 text-primary border border-primary/20 hover:bg-primary/20 transition-colors">
                    <x-lucide-headphones class="h-3 w-3" />
                    <span>{{ $branding->support_button_text ?? 'Support' }}: {{ $CustomerCare ?? 'Call Us' }}</span>
                </a>
                @endif
            </div>

            {{-- ========== TOP ADS (Alerts) ========== --}}
            @if(isset($ads) && $ads->has('alert'))
            <div class="space-y-1">
                @foreach($ads->get('alert') as $ad)
                <div class="ad-alert {{ $ad->alert_type ?? 'info' }}">
                    @if($ad->title)
                    <strong class="block mb-0.5">{{ $ad->title }}</strong>
                    @endif
                    <p>{{ $ad->content }}</p>
                </div>
                @endforeach
            </div>
            @endif

            {{-- ========== BANNER ADS ========== --}}
            @if(isset($ads) && $ads->has('banner'))
            <div class="glass-card p-1.5 border border-white/10 overflow-hidden">
                <div class="space-y-1.5">
                    @foreach($ads->get('banner') as $ad)
                    <div class="ad-banner">
                        @if($ad->link_url)
                        <a href="{{ $ad->link_url }}" target="_blank" rel="noopener">
                            <img src="{{ $ad->media_url }}" alt="{{ $ad->title ?? 'Advertisement' }}" loading="lazy">
                        </a>
                        @else
                        <img src="{{ $ad->media_url }}" alt="{{ $ad->title ?? 'Advertisement' }}" loading="lazy">
                        @endif
                        @if($ad->title)
                        <p class="text-[9px] text-muted-foreground text-center mt-0.5">{{ $ad->title }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

{{-- Packages Section - Clean Minimal --}}
<div class="glass-card p-2.5 border border-white/10">
    <div class="flex items-center gap-1.5 mb-2">
        <div class="p-1 btn-rounded bg-primary/10">
            <x-lucide-wifi class="h-3.5 w-3.5 text-primary" />
        </div>
        <div>
            <h2 class="text-xs font-bold text-foreground">{{ $branding->packages_title ?? 'Internet Packages' }}</h2>
            <p class="text-[9px] text-muted-foreground">Select a package to continue</p>
        </div>
    </div>
    
    <div class="grid grid-cols-3 sm:grid-cols-3 md:grid-cols-{{ $branding->packages_per_row ?? 3 }} gap-1.5">
        @foreach ($packages as $package)
        @php
            $validityUnit = strtolower($package->validity_unit);
            $isUnlimited = str_contains(strtolower($package->typebp ?? ''), 'unlimited');
        @endphp
        <button 
            type="button"
            onclick="selectPackage({{ $package->id }}, '{{ addslashes($package->name_plan) }}', {{ (int) $package->price }}, '{{ $package->validity }} {{ $package->validity_unit }}', '{{ $package->typebp ?: 'Unlimited' }}')"
            class="package-card group relative overflow-hidden bg-card hover:bg-card/80 border-2 border-border hover:border-primary p-1.5 cursor-pointer transition-all duration-200 hover:-translate-y-0.5 active:scale-[0.98] flex flex-col items-center justify-center gap-0.5 shadow-md hover:shadow-lg hover:shadow-primary/25"
        >
            {{-- Top Section: Icon + Type --}}
            <div class="flex items-center justify-center w-full overflow-hidden">
                <div class="flex items-center gap-0.5 px-1.5 py-0.5 bg-gradient-to-r from-primary/10 to-orange-500/10 rounded-full border border-primary/20 max-w-full">
                    @if($isUnlimited)
                        <x-lucide-infinity class="h-2 w-2 text-primary flex-shrink-0" />
                    @else
                        <x-lucide-activity class="h-2 w-2 text-primary flex-shrink-0" />
                    @endif
                    <span class="text-[6px] font-bold text-primary uppercase truncate">{{ $package->typebp ?: 'Unlimited' }}</span>
                </div>
            </div>
            
            {{-- Package Name --}}
            <p class="text-[8px] font-semibold text-foreground text-center leading-tight line-clamp-2 w-full px-0.5">
                {{ $package->name_plan }}
            </p>
            
            {{-- Price - Prominent --}}
            <div class="flex items-baseline justify-center gap-0.5">
                <span class="text-[7px] font-semibold text-primary/70">{{ $branding->currency_symbol ?? 'KES' }}</span>
                <span class="text-lg font-black text-primary drop-shadow-sm">{{ (int) $package->price }}</span>
            </div>
            
            {{-- Validity Footer --}}
            <div class="w-full pt-0.5 border-t border-border/50 flex items-center justify-center gap-0.5">
                @if(str_contains($validityUnit, 'hour'))
                    <x-lucide-clock class="h-2 w-2 text-muted-foreground flex-shrink-0" />
                @elseif(str_contains($validityUnit, 'day'))
                    <x-lucide-calendar-days class="h-2 w-2 text-muted-foreground flex-shrink-0" />
                @elseif(str_contains($validityUnit, 'week'))
                    <x-lucide-calendar-range class="h-2 w-2 text-muted-foreground flex-shrink-0" />
                @elseif(str_contains($validityUnit, 'month'))
                    <x-lucide-calendar class="h-2 w-2 text-muted-foreground flex-shrink-0" />
                @else
                    <x-lucide-timer class="h-2 w-2 text-muted-foreground flex-shrink-0" />
                @endif
                <span class="text-[7px] font-medium text-muted-foreground truncate">{{ $package->validity }} {{ $package->validity_unit }}</span>
            </div>
        </button>
        @endforeach
    </div>
</div>
            {{-- ========== VIDEO ADS ========== --}}
            @if(isset($ads) && $ads->has('video'))
            <div class="glass-card p-1.5 border border-white/10 overflow-hidden">
                @foreach($ads->get('video') as $ad)
                <div class="ad-video-container">
                    <video 
                        src="{{ $ad->media_url }}" 
                        autoplay 
                        muted 
                        loop 
                        playsinline
                        poster="{{ $ad->thumbnail_url ?? '' }}"
                    ></video>
                    @if($ad->title)
                    <p class="text-[9px] text-muted-foreground text-center mt-0.5 px-1">{{ $ad->title }}</p>
                    @endif
                </div>
                @endforeach
            </div>
            @endif

            {{-- ========== RECEIPT/M-PESA CODE LOGIN SECTION ========== --}}
            @if($branding->show_receipt_login ?? true)
            <div class="glass-card p-2.5 border border-white/10">
                <div class="flex items-center gap-1.5 mb-2">
                    <div class="p-1 btn-rounded bg-green-500/10">
                        <x-lucide-receipt class="h-3.5 w-3.5 text-green-500" />
                    </div>
                    <div>
                        <h2 class="text-xs font-bold text-foreground">{{ $branding->receipt_login_title ?? 'Already Paid?' }}</h2>
                        <p class="text-[9px] text-muted-foreground">Login with Receipt No. or M-Pesa Code</p>
                    </div>
                </div>
                
                <div class="space-y-2">
                    <input 
                        type="text" 
                        id="receiptCode" 
                        class="uppercase tracking-wider text-center font-mono h-9 w-full border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" 
                        placeholder="{{ $branding->receipt_placeholder ?? 'e.g. SJK4H7G8F9' }}" 
                        maxlength="20"
                    />
                    <button type="button" id="btnReceiptLogin" onclick="loginWithReceipt()" class="w-full h-9 btn-rounded bg-green-500 hover:bg-green-600 text-white text-xs font-medium inline-flex items-center justify-center gap-1.5">
                        <x-lucide-log-in class="h-3.5 w-3.5" />
                        <span id="btnReceiptLoginText">{{ $branding->receipt_button_text ?? 'Connect Now' }}</span>
                    </button>
                    <p class="text-[8px] text-muted-foreground text-center">
                        Enter your M-Pesa confirmation code (e.g., SJK4H7G8F9)
                    </p>
                </div>
            </div>
            @endif

            {{-- ========== VOUCHER SECTION ========== --}}
            @if($branding->show_voucher_section ?? true)
            <div class="glass-card p-2.5 border border-white/10">
                <div class="flex items-center gap-1.5 mb-2">
                    <div class="p-1 btn-rounded bg-amber-500/10">
                        <x-lucide-ticket class="h-3.5 w-3.5 text-amber-500" />
                    </div>
                    <div>
                        <h2 class="text-xs font-bold text-foreground">{{ $branding->voucher_title ?? 'Redeem Voucher' }}</h2>
                        <p class="text-[9px] text-muted-foreground">Have a voucher code? Redeem it here</p>
                    </div>
                </div>
                
                <div class="space-y-2">
                    <input type="text" id="voucherCode" class="uppercase tracking-wider text-center h-9 w-full border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" placeholder="{{ $branding->voucher_placeholder ?? 'Enter voucher code' }}" />
                    <input type="tel" id="voucherPhone" placeholder="Phone Number (07XXXXXXXX)" class="h-9 w-full border border-input bg-background px-3 text-sm text-center placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                    <button type="button" onclick="redeemVoucher()" class="w-full h-9 btn-rounded bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium inline-flex items-center justify-center gap-1.5">
                        <x-lucide-ticket class="h-3.5 w-3.5" />
                        {{ $branding->voucher_button_text ?? 'Redeem Voucher' }}
                    </button>
                </div>
            </div>
            @endif

            {{-- ========== TEXT ADS ========== --}}
            @if(isset($ads) && $ads->has('text'))
            <div class="glass-card p-2 border border-white/10">
                <div class="space-y-1.5">
                    @foreach($ads->get('text') as $ad)
                    <div class="p-1.5 bg-muted/30">
                        @if($ad->title)
                        <p class="text-[10px] font-semibold text-foreground mb-0.5">{{ $ad->title }}</p>
                        @endif
                        <p class="text-[9px] text-muted-foreground">{{ $ad->content }}</p>
                        @if($ad->link_url)
                        <a href="{{ $ad->link_url }}" target="_blank" rel="noopener" class="text-[9px] text-primary hover:underline mt-0.5 inline-block">
                            Learn More ?
                        </a>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Login Section --}}
            @if($branding->show_login_section ?? true)
            <div class="glass-card p-2.5 border border-white/10">
                <div class="flex items-center gap-1.5 mb-2">
                    <div class="p-1 btn-rounded bg-emerald-500/10">
                        <x-lucide-user class="h-3.5 w-3.5 text-emerald-500" />
                    </div>
                    <div>
                        <h2 class="text-xs font-bold text-foreground">{{ $branding->login_title ?? 'Account Login' }}</h2>
                        <p class="text-[9px] text-muted-foreground">Already have an account?</p>
                    </div>
                </div>
                
                <form id="login2" method="POST" action="{{ session('hotspot_login')['loginLink'] ?? '' }}">
                    <input name="dst" type="hidden" value="https://www.google.com">
                    <input name="popup" type="hidden" value="false">
                    
                    <div class="space-y-2">
                        <input type="text" id="username" name="username" placeholder="{{ $branding->username_placeholder ?? 'Username' }}" required 
                            class="flex h-8 w-full border border-input bg-background px-2 py-1 text-xs ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                        <input type="password" id="password" name="password" placeholder="{{ $branding->password_placeholder ?? 'Password' }}" 
                            class="flex h-8 w-full border border-input bg-background px-2 py-1 text-xs ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                        <button type="submit" class="w-full h-8 btn-rounded bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium inline-flex items-center justify-center gap-1.5">
                            <x-lucide-log-in class="h-3 w-3" />
                            {{ $branding->login_button_text ?? 'Connect Now' }}
                        </button>
                    </div>
                </form>
            </div>
            @endif

            {{-- Footer/Branding --}}
            @if($branding->show_footer ?? true)
            <div class="text-center py-1.5">
                <p class="text-[9px] text-white/60">
                    {{ $branding->footer_text ?? 'Powered by Radiax Solutions Limited' }}
                </p>
            </div>
            @endif

        </div>
    </div>

    {{-- Hidden Forms --}}
    <input type="hidden" id="mac" value="{{ session('hotspot_login.mac') }}">
    <form name="sendin" id="login" method="post" action="{{ session('hotspot_login')['loginLink'] ?? '' }}">
        <input name="dst" type="hidden" value="https://www.google.com">
        <input name="popup" type="hidden" value="false">
        <input name="username" type="hidden" value="{{ session('hotspot_login.mac') }}">
        <input name="password" type="hidden" value="{{ session('hotspot_login.mac') }}">
    </form>

    {{-- ========== PAYMENT MODAL ========== --}}
    <div id="packageModal" class="modal-hidden">
        <div class="modal-backdrop" onclick="closePackageModal()"></div>
        <div class="modal-container">
            <div class="modal-content bg-background shadow-xl border border-border w-full max-w-sm relative" onclick="event.stopPropagation()">
                {{-- Modal Header --}}
                <div class="p-3 border-b border-border flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 btn-rounded flex items-center justify-center bg-primary/10">
                            <x-lucide-wifi class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <h3 id="packageModalTitle" class="text-sm font-semibold text-foreground">Complete Payment</h3>
                            <p id="packageModalDesc" class="text-[10px] text-muted-foreground">Enter your details</p>
                        </div>
                    </div>
                    <button onclick="closePackageModal()" class="p-1 hover:bg-muted btn-rounded">
                        <x-lucide-x class="h-4 w-4 text-muted-foreground" />
                    </button>
                </div>
                
                {{-- Modal Body --}}
                <div class="p-3">
                    {{-- Form State --}}
                    <div id="paymentFormState">
                        {{-- Compact Package Summary --}}
                        <div class="flex items-center justify-between p-2 bg-muted/50 mb-3">
                            <div class="flex items-center gap-2">
                                <div>
                                    <span id="pkgName" class="text-xs font-semibold text-foreground block"></span>
                                    <span id="pkgValidity" class="text-[10px] text-muted-foreground"></span>
                                </div>
                            </div>
                            <span id="pkgPrice" class="text-base font-bold text-primary"></span>
                        </div>
                        
                        {{-- Payment Method Selection (only if multiple gateways) --}}
                        @if($multipleGateways)
                        <div class="mb-3">
                            <label class="text-[10px] font-medium text-foreground mb-1.5 block">Payment Method</label>
                            <div class="grid grid-cols-{{ ($mpesaEnabled ? 1 : 0) + ($paystackEnabled ? 1 : 0) + ($zenopayEnabled ? 1 : 0) }} gap-1.5">
                                @if($mpesaEnabled)
                                <button type="button" class="payment-method-btn active p-2 border-2 border-primary bg-primary/5 btn-rounded text-center" data-method="mpesa" onclick="selectPaymentMethod('mpesa')">
                                    <div class="w-6 h-6 mx-auto mb-0.5 btn-rounded bg-green-500/10 flex items-center justify-center">
                                        <x-lucide-smartphone class="h-3 w-3 text-green-600" />
                                    </div>
                                    <span class="text-[10px] font-semibold">M-Pesa</span>
                                </button>
                                @endif
                                
                                @if($zenopayEnabled)
                                <button type="button" class="payment-method-btn {{ !$mpesaEnabled ? 'active border-primary bg-primary/5' : 'border-border' }} p-2 border-2 btn-rounded text-center" data-method="zenopay" onclick="selectPaymentMethod('zenopay')">
                                    <div class="w-6 h-6 mx-auto mb-0.5 btn-rounded bg-purple-500/10 flex items-center justify-center">
                                        <x-lucide-smartphone class="h-3 w-3 text-purple-600" />
                                    </div>
                                    <span class="text-[10px] font-semibold">Mobile Money</span>
                                </button>
                                @endif
                                
                                @if($paystackEnabled)
                                <button type="button" class="payment-method-btn {{ !$mpesaEnabled && !$zenopayEnabled ? 'active border-primary bg-primary/5' : 'border-border' }} p-2 border-2 btn-rounded text-center" data-method="paystack" onclick="selectPaymentMethod('paystack')">
                                    <div class="w-6 h-6 mx-auto mb-0.5 btn-rounded bg-blue-500/10 flex items-center justify-center">
                                        <x-lucide-credit-card class="h-3 w-3 text-blue-600" />
                                    </div>
                                    <span class="text-[10px] font-semibold">Card/Bank</span>
                                </button>
                                @endif
                            </div>
                        </div>
                        @endif
                        
                        {{-- Phone Number Input (M-Pesa & ZenoPay) - PRIORITY --}}
                        @if($mpesaEnabled || $zenopayEnabled)
                        <div id="phoneInputSection" class="{{ $paystackEnabled && !$mpesaEnabled && !$zenopayEnabled ? 'hidden' : '' }}">
                            <label class="text-[10px] font-medium text-foreground mb-1 block">
                                @if($mpesaEnabled)M-Pesa @elseif($zenopayEnabled)Mobile Money @endif Phone Number
                            </label>
                            <input type="tel" id="paymentPhone" placeholder="07XXXXXXXX"
                                class="flex h-11 w-full border-2 border-primary/50 bg-background px-3 py-2 text-base text-center font-semibold ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:border-primary" />
                            <p id="phoneError" class="text-[10px] text-red-500 hidden mt-1"></p>
                        </div>
                        @endif
                        
                        {{-- Paystack Email Input --}}
                        @if($paystackEnabled)
                        <div id="paystackInputSection" class="{{ $mpesaEnabled || $zenopayEnabled ? 'hidden' : '' }}">
                            <label class="text-[10px] font-medium text-foreground mb-1 block">Email Address</label>
                            <input type="email" id="paymentEmail" placeholder="your@email.com"
                                class="flex h-10 w-full border border-input bg-background px-3 py-2 text-sm text-center ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            <p id="emailError" class="text-[10px] text-red-500 hidden mt-1"></p>
                            <p class="text-[9px] text-muted-foreground text-center mt-1">Pay with Card, Bank Transfer, or Mobile Money</p>
                        </div>
                        @endif
                    </div>
                    
{{-- Processing State - SVG Spinner --}}
<div id="paymentProcessingState" class="hidden text-center py-8">
    <div class="w-16 h-16 mx-auto mb-4">
        <svg class="w-full h-full text-orange-500" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <style>
                .spinner-circle { animation: spinner-spin 1s linear infinite; transform-origin: center; }
                @keyframes spinner-spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            </style>
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none"/>
            <path class="spinner-circle" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
        </svg>
    </div>
    <p class="text-sm font-medium text-foreground">Initiating Payment</p>
    <p id="processingMsg" class="text-xs text-muted-foreground mt-1">Sending request to M-Pesa...</p>
</div>

{{-- Waiting State (M-Pesa PIN) - Bigger Green SVG Spinner --}}
<div id="paymentWaitingState" class="hidden text-center py-8">
    <div class="w-20 h-20 mx-auto mb-4">
        <svg class="w-full h-full text-green-500" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <style>
                .spinner-circle-green { animation: spinner-spin-green 1s linear infinite; transform-origin: center; }
                @keyframes spinner-spin-green { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            </style>
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none"/>
            <path class="spinner-circle-green" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
        </svg>
    </div>
    <p class="text-base font-semibold text-foreground">Enter M-Pesa PIN</p>
    <p id="paymentStatusMsg" class="text-sm text-muted-foreground mt-1">Check your phone for the prompt</p>
</div>
                    
                    {{-- Success State --}}
                    <div id="paymentSuccessState" class="hidden text-center py-8">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                            <x-lucide-check class="h-8 w-8 text-emerald-600" />
                        </div>
                        <p class="text-base font-semibold text-emerald-600">Payment Successful!</p>
                        <p class="text-xs text-muted-foreground mt-1">Connecting you to the internet...</p>
                    </div>
                    
                    {{-- Error State --}}
                    <div id="paymentErrorState" class="hidden text-center py-8">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                            <x-lucide-x class="h-8 w-8 text-red-600" />
                        </div>
                        <p class="text-base font-semibold text-red-600">Payment Failed</p>
                        <p id="paymentErrorMsg" class="text-xs text-muted-foreground mt-1"></p>
                    </div>
                </div>
                
                {{-- Modal Footer --}}
                <div class="p-3 border-t border-border flex justify-end gap-2">
                    <button type="button" id="btnCancelPayment" onclick="closePackageModal()"
                        class="inline-flex items-center justify-center btn-rounded text-xs font-medium h-8 px-3 border border-input bg-background hover:bg-accent">
                        Cancel
                    </button>
                    <button type="button" id="btnPayNow" onclick="processPayment()"
                        class="inline-flex items-center justify-center btn-rounded text-xs font-medium h-8 px-4 bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-smartphone class="h-3.5 w-3.5 mr-1" id="payBtnIcon" />
                        <span id="btnPayNowText">Pay Now</span>
                    </button>
                    <button type="button" id="btnTryAgain" onclick="resetPaymentForm()"
                        class="hidden inline-flex items-center justify-center btn-rounded text-xs font-medium h-8 px-4 bg-primary text-primary-foreground hover:bg-primary/90">
                        Try Again
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Alert Modal --}}
    <div id="alertModal" class="modal-hidden">
        <div class="modal-backdrop" onclick="closeAlertModal()"></div>
        <div class="modal-container">
            <div class="modal-content bg-background shadow-xl border border-border w-full max-w-sm relative" onclick="event.stopPropagation()">
                <div class="p-5 text-center">
                    <div id="alertIconContainer" class="w-14 h-14 mx-auto mb-3 rounded-full flex items-center justify-center"></div>
                    <h3 id="alertTitle" class="text-base font-semibold mb-1.5"></h3>
                    <p id="alertMessage" class="text-xs text-muted-foreground"></p>
                </div>
                <div class="p-3 border-t border-border flex justify-center">
                    <button type="button" onclick="closeAlertModal()"
                        class="inline-flex items-center justify-center btn-rounded text-xs font-medium h-8 px-4 bg-primary text-primary-foreground hover:bg-primary/90">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
@if($paystackEnabled)
<script src="https://js.paystack.co/v2/inline.js"></script>
@endif

<script>
// Configuration
const CONFIG = {
    csrf: '{{ csrf_token() }}',
    nasIp: '{{ $nas_ip ?? '' }}',
    mac: '{{ session("hotspot_login.mac") ?? '' }}',
    currency: '{{ $branding->currency_symbol ?? "KES" }}',
    cookieValue: '{{ $cookieValue ?? '' }}',
    
    // Payment gateways
    mpesaEnabled: {{ $mpesaEnabled ? 'true' : 'false' }},
    paystackEnabled: {{ $paystackEnabled ? 'true' : 'false' }},
    zenopayEnabled: {{ $zenopayEnabled ? 'true' : 'false' }},
    paystackPublicKey: '{{ $paystackPublicKey ?? '' }}',
    paystackCurrency: '{{ $paystackCurrency ?? "KES" }}',
    defaultGateway: '{{ $defaultGateway }}',
    
    routes: {
        checkPaid: '{{ route("checkPaid") }}',
        processCustomer: '{{ route("processCustomer") }}',
        queryMpesa: '{{ route("processQueryMpesa") }}',
        redeemVoucher: '{{ route("reedemVoucher") }}',
        loginWithReceipt: '{{ route("captive.loginWithReceipt") }}',
        @if($paystackEnabled)
        paystackInit: '{{ route("captive.paystack.initialize") }}',
        paystackVerify: '{{ route("captive.paystack.verify") }}',
        @endif
        @if($zenopayEnabled)
        zenopayInit: '{{ route("captive.zenopay.initialize") ?? "" }}',
        zenopayVerify: '{{ route("captive.zenopay.verify") ?? "" }}',
        @endif
    }
};

// State
let selectedPackage = { id: null, name: '', price: 0, validity: '', type: '' };
let currentPaymentMethod = CONFIG.defaultGateway;
let checkoutRequestID = null;
let cID = null;
let paymentInterval = null;
let pollAttempts = 0;
const maxPollAttempts = 12;

// ==========================================
// UTILITIES
// ==========================================

function setCookie(name, value, days) {
    const expires = new Date(Date.now() + days * 864e5).toUTCString();
    document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + expires + '; path=/';
}

function getCookie(name) {
    const value = '; ' + document.cookie;
    const parts = value.split('; ' + name + '=');
    if (parts.length === 2) return decodeURIComponent(parts.pop().split(';').shift());
    return null;
}

function submitLogin() {
    const form = document.getElementById('login');
    if (form) form.submit();
}

function showElement(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('hidden');
}

function hideElement(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('hidden');
}

function openModal(id) {
    document.getElementById(id).classList.remove('modal-hidden');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    document.getElementById(id).classList.add('modal-hidden');
    document.body.style.overflow = '';
}

// ==========================================
// ALERT MODAL
// ==========================================

function showAlert(type, title, message) {
    const iconContainer = document.getElementById('alertIconContainer');
    const titleEl = document.getElementById('alertTitle');
    const messageEl = document.getElementById('alertMessage');
    
    const configs = {
        success: { bg: 'bg-emerald-100 dark:bg-emerald-900/30', color: 'text-emerald-600', icon: '?' },
        error: { bg: 'bg-red-100 dark:bg-red-900/30', color: 'text-red-600', icon: '?' },
        warning: { bg: 'bg-amber-100 dark:bg-amber-900/30', color: 'text-amber-600', icon: '!' },
        info: { bg: 'bg-blue-100 dark:bg-blue-900/30', color: 'text-blue-600', icon: 'i' }
    };
    
    const config = configs[type] || configs.info;
    
    iconContainer.className = `w-14 h-14 mx-auto mb-3 rounded-full flex items-center justify-center ${config.bg}`;
    iconContainer.innerHTML = `<span class="text-2xl font-bold ${config.color}">${config.icon}</span>`;
    
    titleEl.className = `text-base font-semibold mb-1.5 ${config.color}`;
    titleEl.textContent = title;
    messageEl.textContent = message;
    
    openModal('alertModal');
}

function closeAlertModal() {
    closeModal('alertModal');
}

// ==========================================
// CHECK PAID (Cookie-based)
// ==========================================

async function checkPaid() {
    try {
        const response = await fetch(CONFIG.routes.checkPaid, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ nas_ip: CONFIG.nasIp, cookie: getCookie('unique_cookie'), mac_address: CONFIG.mac })
        });
        const data = await response.json();
        
        if (data.code === '1' || data.code === '2') {
            showAlert('success', 'Welcome Back!', 'Connecting you to the internet...');
            setTimeout(() => submitLogin(), 2000);
        }
    } catch (e) {
        console.log('CheckPaid error:', e);
    }
}

// ==========================================
// LOGIN WITH RECEIPT/M-PESA CODE
// ==========================================

async function loginWithReceipt() {
    const receiptInput = document.getElementById('receiptCode');
    const receiptCode = receiptInput ? receiptInput.value.trim().toUpperCase() : '';
    
    if (!receiptCode || receiptCode.length < 8) {
        showAlert('warning', 'Invalid Code', 'Please enter a valid receipt or M-Pesa code (at least 8 characters)');
        return;
    }
    
    // Update button state
    const btn = document.getElementById('btnReceiptLogin');
    const btnText = document.getElementById('btnReceiptLoginText');
    const originalText = btnText.textContent;
    
    btn.disabled = true;
    btnText.textContent = 'Verifying...';
    
    try {
        const response = await fetch(CONFIG.routes.loginWithReceipt, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json', 
                'X-CSRF-TOKEN': CONFIG.csrf, 
                'Accept': 'application/json' 
            },
            body: JSON.stringify({
                receipt_code: receiptCode,
                mac_address: CONFIG.mac,
                nas_ip: CONFIG.nasIp
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', 'Login Successful!', `Connecting... Package: ${data.package || 'N/A'}, Expires: ${data.expiry || 'N/A'}`);
            setTimeout(() => submitLogin(), 2000);
        } else {
            showAlert('error', 'Login Failed', data.message || 'Invalid receipt code or expired subscription');
            btn.disabled = false;
            btnText.textContent = originalText;
        }
    } catch (e) {
        console.error('Receipt login error:', e);
        showAlert('error', 'Error', 'Failed to verify receipt code. Please try again.');
        btn.disabled = false;
        btnText.textContent = originalText;
    }
}

// ==========================================
// PAYMENT METHOD SELECTION
// ==========================================

function selectPaymentMethod(method) {
    currentPaymentMethod = method;
    
    // Update buttons
    document.querySelectorAll('.payment-method-btn').forEach(btn => {
        if (btn.dataset.method === method) {
            btn.classList.add('active', 'border-primary', 'bg-primary/5');
            btn.classList.remove('border-border');
        } else {
            btn.classList.remove('active', 'border-primary', 'bg-primary/5');
            btn.classList.add('border-border');
        }
    });
    
    // Show/hide input sections
    const phoneSection = document.getElementById('phoneInputSection');
    const paystackSection = document.getElementById('paystackInputSection');
    const btnText = document.getElementById('btnPayNowText');
    
    if (method === 'mpesa' || method === 'zenopay') {
        if (phoneSection) phoneSection.classList.remove('hidden');
        if (paystackSection) paystackSection.classList.add('hidden');
        if (btnText) btnText.textContent = method === 'mpesa' ? 'Pay with M-Pesa' : 'Pay with Mobile Money';
    } else if (method === 'paystack') {
        if (phoneSection) phoneSection.classList.add('hidden');
        if (paystackSection) paystackSection.classList.remove('hidden');
        if (btnText) btnText.textContent = 'Pay with Card';
    }
}

// ==========================================
// PACKAGE SELECTION & MODAL
// ==========================================

function selectPackage(id, name, price, validity, type) {
    selectedPackage = { id, name, price, validity, type };
    
    document.getElementById('pkgName').textContent = name;
    document.getElementById('pkgValidity').textContent = validity;
    document.getElementById('pkgPrice').textContent = price + ' ' + CONFIG.currency;
    
    // Clear inputs
    const phoneInput = document.getElementById('paymentPhone');
    const emailInput = document.getElementById('paymentEmail');
    if (phoneInput) phoneInput.value = '';
    if (emailInput) emailInput.value = '';
    
    resetPaymentForm();
    openModal('packageModal');
    
    // Focus on phone input after modal opens
    setTimeout(() => {
        if (phoneInput && !phoneInput.classList.contains('hidden')) {
            phoneInput.focus();
        }
    }, 100);
}

function closePackageModal() {
    closeModal('packageModal');
    cancelPaymentPolling();
}

function resetPaymentForm() {
    showElement('paymentFormState');
    hideElement('paymentProcessingState');
    hideElement('paymentWaitingState');
    hideElement('paymentSuccessState');
    hideElement('paymentErrorState');
    
    showElement('btnCancelPayment');
    showElement('btnPayNow');
    hideElement('btnTryAgain');
    
    const phoneError = document.getElementById('phoneError');
    const emailError = document.getElementById('emailError');
    if (phoneError) phoneError.classList.add('hidden');
    if (emailError) emailError.classList.add('hidden');
    
    document.getElementById('packageModalTitle').textContent = 'Complete Payment';
    document.getElementById('packageModalDesc').textContent = 'Enter your details';
    
    // Set default payment method
    selectPaymentMethod(CONFIG.defaultGateway);
}

// ==========================================
// VALIDATION
// ==========================================

function validatePhone(phone) {
    return /^0[17]\d{8}$/.test(phone);
}

function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// ==========================================
// PROCESS PAYMENT
// ==========================================

async function processPayment() {
    if (!currentPaymentMethod) {
        showAlert('error', 'Error', 'No payment method available');
        return;
    }
    
    if (currentPaymentMethod === 'mpesa') {
        await processMpesaPayment();
    } else if (currentPaymentMethod === 'zenopay') {
        await processZenopayPayment();
    } else if (currentPaymentMethod === 'paystack') {
        await processPaystackPayment();
    }
}

// ==========================================
// M-PESA PAYMENT
// ==========================================

async function processMpesaPayment() {
    const phoneInput = document.getElementById('paymentPhone');
    if (!phoneInput) return;
    
    const phone = phoneInput.value.trim();
    
    if (!validatePhone(phone)) {
        const errorEl = document.getElementById('phoneError');
        if (errorEl) {
            errorEl.textContent = 'Enter valid phone (07XXXXXXXX)';
            errorEl.classList.remove('hidden');
        }
        return;
    }
    
    document.getElementById('phoneError')?.classList.add('hidden');
    
    // Show processing with big spinner
    hideElement('paymentFormState');
    showElement('paymentProcessingState');
    hideElement('btnPayNow');
    hideElement('btnCancelPayment');
    
    document.getElementById('packageModalTitle').textContent = 'Initiating Payment';
    document.getElementById('processingMsg').textContent = 'Sending request to M-Pesa...';
    
    try {
        const response = await fetch(CONFIG.routes.processCustomer, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                nas_ip: CONFIG.nasIp,
                package_id: selectedPackage.id,
                phone_number: phone,
                mac_address: CONFIG.mac,
                cookie: getCookie('unique_cookie')
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            checkoutRequestID = data.checkoutRequestID;
            cID = data.cID;
            
            hideElement('paymentProcessingState');
            showElement('paymentWaitingState');
            
            document.getElementById('packageModalTitle').textContent = 'Waiting for Payment';
            document.getElementById('paymentStatusMsg').textContent = 'Check your phone for the M-Pesa prompt';
            
            pollAttempts = 0;
            startPaymentPolling(phone);
        } else {
            showPaymentError(data.message || 'Failed to initiate payment');
        }
    } catch (e) {
        console.error('M-Pesa error:', e);
        showPaymentError('Connection error. Please try again.');
    }
}

// ==========================================
// ZENOPAY PAYMENT
// ==========================================

async function processZenopayPayment() {
    const phoneInput = document.getElementById('paymentPhone');
    if (!phoneInput) return;
    
    const phone = phoneInput.value.trim();
    
    if (!validatePhone(phone)) {
        const errorEl = document.getElementById('phoneError');
        if (errorEl) {
            errorEl.textContent = 'Enter valid phone number';
            errorEl.classList.remove('hidden');
        }
        return;
    }
    
    document.getElementById('phoneError')?.classList.add('hidden');
    
    hideElement('paymentFormState');
    showElement('paymentProcessingState');
    hideElement('btnPayNow');
    hideElement('btnCancelPayment');
    
    document.getElementById('packageModalTitle').textContent = 'Initiating Payment';
    document.getElementById('processingMsg').textContent = 'Connecting to payment gateway...';
    
    try {
        const response = await fetch(CONFIG.routes.zenopayInit, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                nas_ip: CONFIG.nasIp,
                package_id: selectedPackage.id,
                phone_number: phone,
                mac_address: CONFIG.mac
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            checkoutRequestID = data.reference;
            
            hideElement('paymentProcessingState');
            showElement('paymentWaitingState');
            
            document.getElementById('packageModalTitle').textContent = 'Waiting for Payment';
            document.getElementById('paymentStatusMsg').textContent = 'Check your phone for the payment prompt';
            
            pollAttempts = 0;
            startZenopayPolling(phone);
        } else {
            showPaymentError(data.message || 'Failed to initiate payment');
        }
    } catch (e) {
        console.error('ZenoPay error:', e);
        showPaymentError('Connection error. Please try again.');
    }
}

// ==========================================
// PAYMENT POLLING
// ==========================================

function startPaymentPolling(phone) {
    paymentInterval = setInterval(async () => {
        pollAttempts++;
        
        // Update status message
        document.getElementById('paymentStatusMsg').textContent = 'Verifying payment status...';
        
        if (pollAttempts >= maxPollAttempts) {
            cancelPaymentPolling();
            showPaymentError('Payment timeout. Please try again.');
            return;
        }
        
        try {
            const response = await fetch(CONFIG.routes.queryMpesa, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    ref: checkoutRequestID,
                    cID: cID,
                    nas_ip: CONFIG.nasIp,
                    package_id: selectedPackage.id,
                    phone_number: phone,
                    mac_address: CONFIG.mac
                })
            });
            
            const data = await response.json();
            const resultCode = String(data.ResultCode);
            
            if (resultCode === '0') {
                cancelPaymentPolling();
                showPaymentSuccess();
            } else if (['1', '1032', '1037', '2001'].includes(resultCode)) {
                cancelPaymentPolling();
                showPaymentError(data.ResultDesc || 'Transaction cancelled or failed.');
            } else {
                // Still waiting - reset message
                document.getElementById('paymentStatusMsg').textContent = 'Enter your M-Pesa PIN on your phone';
            }
        } catch (e) {
            console.log('Query error:', e);
            document.getElementById('paymentStatusMsg').textContent = 'Enter your M-Pesa PIN on your phone';
        }
    }, 5000);
}

function startZenopayPolling(phone) {
    paymentInterval = setInterval(async () => {
        pollAttempts++;
        
        document.getElementById('paymentStatusMsg').textContent = 'Verifying payment status...';
        
        if (pollAttempts >= maxPollAttempts) {
            cancelPaymentPolling();
            showPaymentError('Payment timeout. Please try again.');
            return;
        }
        
        try {
            const response = await fetch(CONFIG.routes.zenopayVerify, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    reference: checkoutRequestID,
                    nas_ip: CONFIG.nasIp,
                    mac_address: CONFIG.mac
                })
            });
            
            const data = await response.json();
            
            if (data.success && data.status === 'success') {
                cancelPaymentPolling();
                showPaymentSuccess();
            } else if (data.status === 'failed') {
                cancelPaymentPolling();
                showPaymentError(data.message || 'Payment failed.');
            } else {
                document.getElementById('paymentStatusMsg').textContent = 'Complete the payment on your phone';
            }
        } catch (e) {
            console.log('ZenoPay query error:', e);
            document.getElementById('paymentStatusMsg').textContent = 'Complete the payment on your phone';
        }
    }, 5000);
}

function cancelPaymentPolling() {
    if (paymentInterval) {
        clearInterval(paymentInterval);
        paymentInterval = null;
    }
}

// ==========================================
// PAYSTACK PAYMENT
// ==========================================

async function processPaystackPayment() {
    const email = document.getElementById('paymentEmail').value.trim();
    
    if (!validateEmail(email)) {
        const errorEl = document.getElementById('emailError');
        if (errorEl) {
            errorEl.textContent = 'Enter a valid email address';
            errorEl.classList.remove('hidden');
        }
        return;
    }
    
    document.getElementById('emailError')?.classList.add('hidden');
    
    hideElement('paymentFormState');
    showElement('paymentProcessingState');
    hideElement('btnPayNow');
    hideElement('btnCancelPayment');
    
    document.getElementById('packageModalTitle').textContent = 'Initializing Payment';
    document.getElementById('processingMsg').textContent = 'Connecting to payment gateway...';
    
    try {
        const response = await fetch(CONFIG.routes.paystackInit, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                nas_ip: CONFIG.nasIp,
                package_id: selectedPackage.id,
                email: email,
                mac_address: CONFIG.mac
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            hideElement('paymentProcessingState');
            
            const popup = new PaystackPop();
            popup.resumeTransaction(data.access_code, {
                onSuccess: function(transaction) {
                    verifyPaystackPayment(transaction.reference || data.reference);
                },
                onCancel: function() {
                    showPaymentError('Payment was cancelled.');
                },
                onError: function(error) {
                    showPaymentError('Payment failed. Please try again.');
                }
            });
        } else {
            showPaymentError(data.message || 'Failed to initialize payment.');
        }
    } catch (e) {
        console.error('Paystack error:', e);
        showPaymentError('Connection error. Please try again.');
    }
}

async function verifyPaystackPayment(reference) {
    showElement('paymentProcessingState');
    document.getElementById('processingMsg').textContent = 'Verifying payment...';
    
    try {
        const response = await fetch(CONFIG.routes.paystackVerify, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                reference: reference,
                nas_ip: CONFIG.nasIp,
                mac_address: CONFIG.mac
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showPaymentSuccess();
        } else {
            showPaymentError(data.message || 'Payment verification failed.');
        }
    } catch (e) {
        console.error('Verify error:', e);
        showPaymentError('Could not verify payment.');
    }
}

// ==========================================
// PAYMENT UI STATES
// ==========================================

function showPaymentSuccess() {
    hideElement('paymentProcessingState');
    hideElement('paymentWaitingState');
    showElement('paymentSuccessState');
    hideElement('btnCancelPayment');
    hideElement('btnPayNow');
    
    document.getElementById('packageModalTitle').textContent = 'Payment Successful';
    
    setTimeout(() => submitLogin(), 2000);
}

function showPaymentError(message) {
    hideElement('paymentProcessingState');
    hideElement('paymentWaitingState');
    showElement('paymentErrorState');
    
    document.getElementById('paymentErrorMsg').textContent = message;
    document.getElementById('packageModalTitle').textContent = 'Payment Failed';
    
    showElement('btnCancelPayment');
    showElement('btnTryAgain');
}

// ==========================================
// VOUCHER REDEMPTION
// ==========================================

async function redeemVoucher() {
    const code = document.getElementById('voucherCode').value.trim();
    const phone = document.getElementById('voucherPhone').value.trim();
    
    if (!code) {
        showAlert('warning', 'Missing Code', 'Please enter a voucher code');
        return;
    }
    
    if (!validatePhone(phone)) {
        showAlert('warning', 'Invalid Phone', 'Please enter a valid phone number');
        return;
    }
    
    showAlert('info', 'Validating Voucher', 'Please wait...');
    
    try {
        const response = await fetch(CONFIG.routes.redeemVoucher, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                code: code,
                phone_number: phone,
                mac_address: CONFIG.mac,
                nas_ip: CONFIG.nasIp,
                cookie: getCookie('unique_cookie')
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', 'Voucher Redeemed!', data.message || 'Connecting...');
            setTimeout(() => submitLogin(), 2000);
        } else {
            showAlert('error', 'Invalid Voucher', data.message || 'Voucher is invalid or expired');
        }
    } catch (e) {
        console.log('Voucher error:', e);
        showAlert('error', 'Error', 'Failed to redeem voucher');
    }
}

// ==========================================
// INITIALIZE
// ==========================================

document.addEventListener('DOMContentLoaded', function() {
    setCookie('unique_cookie', CONFIG.cookieValue, 365);
    checkPaid();
    
    // Auto-uppercase receipt code input
    const receiptInput = document.getElementById('receiptCode');
    if (receiptInput) {
        receiptInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
    
    // Auto-uppercase voucher code input
    const voucherInput = document.getElementById('voucherCode');
    if (voucherInput) {
        voucherInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
});
</script>

{!! $branding->custom_js ?? '' !!}
@endpush