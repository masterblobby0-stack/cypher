@extends('layouts.app')

@php
    use App\Models\Utility;
    use App\Helpers\OtpHelper;
    $logo = Utility::get_file('uploads/logo');
    $logo_light = !empty($setting['company_logo_light']) ? $setting['company_logo_light'] : '';
    $logo_dark = !empty($setting['company_logo_dark']) ? $setting['company_logo_dark'] : '';
    $company_favicon = !empty($setting['company_favicon']) ? $setting['company_favicon'] : '';
    $color = !empty($setting['color']) ? $setting['color'] : 'theme-3';
    $SITE_RTL = isset($setting['SITE_RTL']) ? $setting['SITE_RTL'] : 'off';
@endphp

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
            <li class="text-foreground font-medium">Settings</li>
        </ol>
    </nav>

    {{-- First Login Setup Banner --}}
    @if(session('setup_required') || session('first_login') || (Auth::user()->is_first_login ?? false))
    <x-card class="bg-gradient-to-r from-primary to-primary/80 border-0">
        <x-card.content class="p-4">
            <div class="flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center">
                    <x-lucide-rocket class="h-7 w-7 text-primary-foreground mr-3 animate-bounce" />
                    <div>
                        <h3 class="text-base font-bold text-primary-foreground">{{ __('Welcome! Let\'s set up your account') }}</h3>
                        <p class="text-primary-foreground/70 text-[11px]">{{ __('Complete the settings below to get started.') }}</p>
                    </div>
                </div>
            </div>
        </x-card.content>
    </x-card>
    @endif

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-settings class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Settings</h1>
                    <p class="text-[11px] text-muted-foreground">Configure your system, company, and payment settings</p>
                </div>
            </div>
            
            @if($requiresPaymentOtp ?? false)
            <div class="flex items-center gap-1.5 text-[11px] text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 px-3 py-1.5 rounded-full border border-amber-200 dark:border-amber-800">
                <x-lucide-shield class="h-3.5 w-3.5" />
                <span>OTP Required for Payment Settings</span>
            </div>
            @endif
        </div>
    </x-card>

    {{-- Settings Tabs --}}
    <x-tabs defaultValue="system" class="w-full">
        <x-card class="mb-3">
            <x-tabs.list class="w-full justify-start gap-0 bg-transparent p-1 overflow-x-auto">
                <x-tabs.trigger value="system" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-sliders-horizontal class="h-3.5 w-3.5" />
                    System
                </x-tabs.trigger>
                <x-tabs.trigger value="company" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-building-2 class="h-3.5 w-3.5" />
                    Company
                </x-tabs.trigger>
                <x-tabs.trigger value="payments" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-credit-card class="h-3.5 w-3.5" />
                    Payments
                </x-tabs.trigger>
                <x-tabs.trigger value="sms" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-message-square class="h-3.5 w-3.5" />
                    SMS
                </x-tabs.trigger>
                <x-tabs.trigger value="whatsapp" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-message-circle class="h-3.5 w-3.5" />
                    WhatsApp
                </x-tabs.trigger>
{{-- Add this tab trigger --}}
<x-tabs.trigger value="notifications" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
    <x-lucide-bell class="h-3.5 w-3.5" />
    Notifications
</x-tabs.trigger>

            </x-tabs.list>
        </x-card>

        {{-- System Settings Tab --}}
        <x-tabs.content value="system">
            <form action="{{ route('system.settings') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-blue-500/10">
                                <x-lucide-sliders-horizontal class="h-4 w-4 text-blue-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('System Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('Configure currency, date format and prefixes') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Currency</x-form.label>
                                <x-input type="text" name="site_currency" value="{{ $setting['site_currency'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="KES" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Symbol</x-form.label>
                                <x-input type="text" name="site_currency_symbol" value="{{ $setting['site_currency_symbol'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="Ksh" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Date Format</x-form.label>
                                <x-select name="site_date_format" class="h-8 text-[11px]">
                                    <option value="M j, Y" {{ ($setting['site_date_format'] ?? '') == 'M j, Y' ? 'selected' : '' }}>Jan 1, 2025</option>
                                    <option value="d-m-Y" {{ ($setting['site_date_format'] ?? '') == 'd-m-Y' ? 'selected' : '' }}>dd-mm-yyyy</option>
                                    <option value="m-d-Y" {{ ($setting['site_date_format'] ?? '') == 'm-d-Y' ? 'selected' : '' }}>mm-dd-yyyy</option>
                                    <option value="Y-m-d" {{ ($setting['site_date_format'] ?? '') == 'Y-m-d' ? 'selected' : '' }}>yyyy-mm-dd</option>
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Time Format</x-form.label>
                                <x-select name="site_time_format" class="h-8 text-[11px]">
                                    <option value="g:i A" {{ ($setting['site_time_format'] ?? '') == 'g:i A' ? 'selected' : '' }}>10:30 PM</option>
                                    <option value="g:i a" {{ ($setting['site_time_format'] ?? '') == 'g:i a' ? 'selected' : '' }}>10:30 pm</option>
                                    <option value="H:i" {{ ($setting['site_time_format'] ?? '') == 'H:i' ? 'selected' : '' }}>22:30</option>
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Customer Prefix</x-form.label>
                                <x-input type="text" name="customer_prefix" value="{{ $setting['customer_prefix'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="CUS" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Invoice Prefix</x-form.label>
                                <x-input type="text" name="invoice_prefix" value="{{ $setting['invoice_prefix'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="INV" />
                            </x-form.item>
                        </div>
                    </x-card.content>
                    <x-card.footer class="flex justify-end border-t pt-4">
                        <x-button type="submit" size="sm" class="text-[11px] h-8">
                            <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                            Save Changes
                        </x-button>
                    </x-card.footer>
                </x-card>
            </form>
        </x-tabs.content>

        {{-- Company Settings Tab --}}
        <x-tabs.content value="company">
            <form action="{{ route('company.settings') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-emerald-500/10">
                                <x-lucide-building-2 class="h-4 w-4 text-emerald-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('Company Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('Your business information') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Company Name *</x-form.label>
                                <x-input type="text" name="company_name" value="{{ $setting['company_name'] ?? '' }}" required 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Address</x-form.label>
                                <x-input type="text" name="company_address" value="{{ $setting['company_address'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">City</x-form.label>
                                <x-input type="text" name="company_city" value="{{ $setting['company_city'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Country</x-form.label>
                                <x-input type="text" name="company_country" value="{{ $setting['company_country'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Phone Number</x-form.label>
                                <x-input type="text" name="company_telephone" value="{{ $setting['company_telephone'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Timezone</x-form.label>
                                <x-select name="timezone" class="h-8 text-[11px]">
                                    <option value="">Select Timezone</option>
                                    @foreach ($timezones as $k => $timezone)
                                        <option value="{{ $k }}" {{ ($setting['timezone'] ?? '') == $k ? 'selected' : '' }}>{{ $timezone }}</option>
                                    @endforeach
                                </x-select>
                            </x-form.item>
                        </div>
                    </x-card.content>
                    <x-card.footer class="flex justify-end border-t pt-4">
                        <x-button type="submit" size="sm" class="text-[11px] h-8">
                            <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                            Save Changes
                        </x-button>
                    </x-card.footer>
                </x-card>
            </form>
        </x-tabs.content>

        {{-- Payment Settings Tab - COMPACT WITH CHECKBOXES --}}
        <x-tabs.content value="payments">
            {{-- OTP Verification Modal --}}
            <div id="otp-modal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <x-card class="max-w-md w-full">
                    <x-card.header class="text-center pb-2">
                        <div class="w-14 h-14 rounded-full bg-blue-500/10 flex items-center justify-center mx-auto mb-3">
                            <x-lucide-shield-check class="h-7 w-7 text-blue-500" />
                        </div>
                        <x-card.title>Verify Your Identity</x-card.title>
                        <x-card.description>We'll send a code to your WhatsApp</x-card.description>
                    </x-card.header>
                    <x-card.content>
                        <div id="otp-send-section">
                            <x-button type="button" id="send-otp-btn" class="w-full">
                                <x-lucide-send class="h-4 w-4 mr-2" />
                                <span id="send-otp-text">Send Verification Code</span>
                            </x-button>
                        </div>

                        <div id="otp-input-section" class="hidden">
                            <div class="flex justify-center gap-2 mb-4">
                                @for($i = 0; $i < 6; $i++)
                                <input type="text" maxlength="1" data-index="{{ $i }}" 
                                    class="otp-digit w-10 h-11 text-center text-lg font-bold p-0 rounded-md border border-input bg-background" />
                                @endfor
                            </div>
                            <input type="hidden" id="otp-combined" name="otp">
                            
                            <x-button type="button" id="verify-otp-btn" variant="default" class="w-full bg-emerald-500 hover:bg-emerald-600 mb-3">
                                <x-lucide-check-circle class="h-4 w-4 mr-2" />
                                <span id="verify-otp-text">Verify Code</span>
                            </x-button>
                            
                            <div class="flex items-center justify-between text-[11px]">
                                <button type="button" id="resend-otp-btn" class="text-primary hover:text-primary/80 disabled:text-muted-foreground" disabled>
                                    Resend Code <span id="resend-timer">(60s)</span>
                                </button>
                                <button type="button" id="cancel-otp-btn" class="text-muted-foreground hover:text-foreground">Cancel</button>
                            </div>
                        </div>
                    </x-card.content>
                </x-card>
            </div>

            <form id="payment-settings-form" action="{{ route('company.payment.settings') }}" method="POST">
                @csrf
                <input type="hidden" name="verification_token" id="verification-token">
                
                {{-- Verification Success Banner --}}
                <div id="otp-verified-banner" class="hidden mb-3">
                    <div class="flex items-center gap-2 p-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20">
                        <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                        <p class="text-[11px] text-emerald-700 dark:text-emerald-300">Verified. Expires in <span id="verify-countdown">5:00</span></p>
                    </div>
                </div>

                <div class="space-y-3">
                    
                    {{-- ==================== M-PESA SECTION (COMPACT) ==================== --}}
                    <x-card>
                        <x-card.header class="py-3">
                            <div class="flex items-center gap-2">
                                <x-lucide-smartphone class="h-5 w-5 text-emerald-500" />
                                <x-card.title class="text-sm">M-Pesa (Kenya)</x-card.title>
                            </div>
                        </x-card.header>
                        <x-card.content class="pt-0 space-y-3">
                            
                            {{-- M-Pesa Business (Own API) --}}
                            <div class="border rounded-lg p-3">
                                <div class="flex items-center gap-3 mb-3">
                                    <input type="checkbox" 
                                           id="is_mpesa_enabled" 
                                           name="is_mpesa_enabled" 
                                           value="on"
                                           class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                           {{ ($company_payment_setting['is_mpesa_enabled'] ?? 'off') == 'on' ? 'checked' : '' }}
                                           onchange="toggleFields('mpesa-business-fields', this.checked)">
                                    <label for="is_mpesa_enabled" class="text-sm font-medium cursor-pointer flex items-center gap-2">
                                        <x-lucide-landmark class="h-4 w-4 text-emerald-600" />
                                        Business Till/Paybill (Own API)
                                        <span class="text-[9px] bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded">Recommended</span>
                                    </label>
                                </div>
                                
                                <div id="mpesa-business-fields" class="{{ ($company_payment_setting['is_mpesa_enabled'] ?? 'off') == 'on' ? '' : 'hidden' }}">
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Use For</label>
                                            <select name="mpesa_mode" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="Both" {{ ($company_payment_setting['mpesa_mode'] ?? '') == 'Both' ? 'selected' : '' }}>Both</option>
                                                <option value="Hotspot" {{ ($company_payment_setting['mpesa_mode'] ?? '') == 'Hotspot' ? 'selected' : '' }}>Hotspot</option>
                                                <option value="PPPoE" {{ ($company_payment_setting['mpesa_mode'] ?? '') == 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Consumer Key</label>
                                            <input type="text" name="mpesa_key" value="{{ $company_payment_setting['mpesa_key'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Key">
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Consumer Secret</label>
                                            <input type="password" name="mpesa_secret" value="{{ $company_payment_setting['mpesa_secret'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Secret">
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Shortcode</label>
                                            <input type="text" name="mpesa_shortcode" value="{{ $company_payment_setting['mpesa_shortcode'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="174379">
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Type</label>
                                            <select name="mpesa_shortcode_type" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="paybill" {{ ($company_payment_setting['mpesa_shortcode_type'] ?? '') == 'paybill' ? 'selected' : '' }}>Paybill</option>
                                                <option value="till" {{ ($company_payment_setting['mpesa_shortcode_type'] ?? '') == 'till' ? 'selected' : '' }}>Till</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Passkey</label>
                                            <input type="password" name="mpesa_passkey" value="{{ $company_payment_setting['mpesa_passkey'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Passkey">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            {{-- M-Pesa Personal Paybill (System API) --}}
                            <div class="border rounded-lg p-3">
                                <div class="flex items-center gap-3 mb-3">
                                    <input type="checkbox" 
                                           id="is_mpesa_paybill_enabled" 
                                           name="is_mpesa_paybill_enabled" 
                                           value="on"
                                           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                           {{ ($company_payment_setting['is_mpesa_paybill_enabled'] ?? 'off') == 'on' ? 'checked' : '' }}
                                           onchange="toggleFields('mpesa-paybill-fields', this.checked)">
                                    <label for="is_mpesa_paybill_enabled" class="text-sm font-medium cursor-pointer flex items-center gap-2">
                                        <x-lucide-receipt class="h-4 w-4 text-blue-600" />
                                        Personal Paybill (System API)
                                        <span class="text-[9px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded">Easy</span>
                                    </label>
                                </div>
                                
                                <div id="mpesa-paybill-fields" class="{{ ($company_payment_setting['is_mpesa_paybill_enabled'] ?? 'off') == 'on' ? '' : 'hidden' }}">
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">System API</label>
                                            <select name="is_system_mpesa_paybill_api_enabled" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="on" {{ ($company_payment_setting['is_system_mpesa_paybill_api_enabled'] ?? '') == 'on' ? 'selected' : '' }}>Yes</option>
                                                <option value="off" {{ ($company_payment_setting['is_system_mpesa_paybill_api_enabled'] ?? '') == 'off' ? 'selected' : '' }}>No</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Use For</label>
                                            <select name="mpesa_paybill_mode" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="Both" {{ ($company_payment_setting['mpesa_paybill_mode'] ?? '') == 'Both' ? 'selected' : '' }}>Both</option>
                                                <option value="Hotspot" {{ ($company_payment_setting['mpesa_paybill_mode'] ?? '') == 'Hotspot' ? 'selected' : '' }}>Hotspot</option>
                                                <option value="PPPoE" {{ ($company_payment_setting['mpesa_paybill_mode'] ?? '') == 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Paybill Number</label>
                                            <input type="text" name="mpesa_paybill" value="{{ $company_payment_setting['mpesa_paybill'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="522522">
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Account Name</label>
                                            <input type="text" name="mpesa_paybill_account" value="{{ $company_payment_setting['mpesa_paybill_account'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Account">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            {{-- M-Pesa Bank STK --}}
                            <div class="border rounded-lg p-3">
                                <div class="flex items-center gap-3 mb-3">
                                    <input type="checkbox" 
                                           id="is_mpesa_bank_enabled" 
                                           name="is_mpesa_bank_enabled" 
                                           value="on"
                                           class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                           {{ ($company_payment_setting['is_mpesa_bank_enabled'] ?? 'off') == 'on' ? 'checked' : '' }}
                                           onchange="toggleFields('mpesa-bank-fields', this.checked)">
                                    <label for="is_mpesa_bank_enabled" class="text-sm font-medium cursor-pointer flex items-center gap-2">
                                        <x-lucide-wallet class="h-4 w-4 text-indigo-600" />
                                        Bank STK Push
                                    </label>
                                </div>
                                
                                <div id="mpesa-bank-fields" class="{{ ($company_payment_setting['is_mpesa_bank_enabled'] ?? 'off') == 'on' ? '' : 'hidden' }}">
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">System API</label>
                                            <select name="is_system_mpesa_api_enabled" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="on" {{ ($company_payment_setting['is_system_mpesa_api_enabled'] ?? '') == 'on' ? 'selected' : '' }}>Yes</option>
                                                <option value="off" {{ ($company_payment_setting['is_system_mpesa_api_enabled'] ?? '') == 'off' ? 'selected' : '' }}>No</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Use For</label>
                                            <select name="mpesa_bank_mode" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="Both" {{ ($company_payment_setting['mpesa_bank_mode'] ?? '') == 'Both' ? 'selected' : '' }}>Both</option>
                                                <option value="Hotspot" {{ ($company_payment_setting['mpesa_bank_mode'] ?? '') == 'Hotspot' ? 'selected' : '' }}>Hotspot</option>
                                                <option value="PPPoE" {{ ($company_payment_setting['mpesa_bank_mode'] ?? '') == 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Bank Paybill</label>
                                            <input type="text" name="mpesa_bank_paybill" value="{{ $company_payment_setting['mpesa_bank_paybill'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Paybill">
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Bank Account</label>
                                            <input type="text" name="mpesa_bank_account" value="{{ $company_payment_setting['mpesa_bank_account'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Account">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            {{-- M-Pesa Personal Till --}}
                            <div class="border rounded-lg p-3">
                                <div class="flex items-center gap-3 mb-3">
                                    <input type="checkbox" 
                                           id="is_mpesa_till_enabled" 
                                           name="is_mpesa_till_enabled" 
                                           value="on"
                                           class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                                           {{ ($company_payment_setting['is_mpesa_till_enabled'] ?? 'off') == 'on' ? 'checked' : '' }}
                                           onchange="toggleFields('mpesa-till-fields', this.checked)">
                                    <label for="is_mpesa_till_enabled" class="text-sm font-medium cursor-pointer flex items-center gap-2">
                                        <x-lucide-store class="h-4 w-4 text-orange-600" />
                                        Personal Till (Buy Goods)
                                    </label>
                                </div>
                                
                                <div id="mpesa-till-fields" class="{{ ($company_payment_setting['is_mpesa_till_enabled'] ?? 'off') == 'on' ? '' : 'hidden' }}">
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">System API</label>
                                            <select name="is_system_mpesa_till_api_enabled" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="on" {{ ($company_payment_setting['is_system_mpesa_till_api_enabled'] ?? '') == 'on' ? 'selected' : '' }}>Yes</option>
                                                <option value="off" {{ ($company_payment_setting['is_system_mpesa_till_api_enabled'] ?? '') == 'off' ? 'selected' : '' }}>No</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Use For</label>
                                            <select name="mpesa_till_mode" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                                <option value="Both" {{ ($company_payment_setting['mpesa_till_mode'] ?? '') == 'Both' ? 'selected' : '' }}>Both</option>
                                                <option value="Hotspot" {{ ($company_payment_setting['mpesa_till_mode'] ?? '') == 'Hotspot' ? 'selected' : '' }}>Hotspot</option>
                                                <option value="PPPoE" {{ ($company_payment_setting['mpesa_till_mode'] ?? '') == 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Till Number</label>
                                            <input type="text" name="mpesa_till" value="{{ $company_payment_setting['mpesa_till'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Till">
                                        </div>
                                        <div>
                                            <label class="text-[10px] text-muted-foreground">Till Name</label>
                                            <input type="text" name="mpesa_till_account" value="{{ $company_payment_setting['mpesa_till_account'] ?? '' }}" 
                                                class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Name">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                        </x-card.content>
                    </x-card>
                    
                    {{-- ==================== PAYSTACK SECTION ==================== --}}
                    <x-card>
                        <x-card.content class="py-3">
                            <div class="flex items-center gap-3 mb-3">
                                <input type="checkbox" 
                                       id="is_paystack_enabled" 
                                       name="is_paystack_enabled" 
                                       value="on"
                                       class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                       {{ ($company_payment_setting['is_paystack_enabled'] ?? 'off') == 'on' ? 'checked' : '' }}
                                       onchange="toggleFields('paystack-fields', this.checked)">
                                <label for="is_paystack_enabled" class="text-sm font-medium cursor-pointer flex items-center gap-2">
                                    <x-lucide-credit-card class="h-5 w-5 text-blue-500" />
                                    Paystack
                                    <span class="text-[10px] text-muted-foreground">(Card, Bank, Mobile Money)</span>
                                </label>
                            </div>
                            
                            <div id="paystack-fields" class="{{ ($company_payment_setting['is_paystack_enabled'] ?? 'off') == 'on' ? '' : 'hidden' }}">
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">Use For</label>
                                        <select name="paystack_mode" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                            <option value="Both" {{ ($company_payment_setting['paystack_mode'] ?? '') == 'Both' ? 'selected' : '' }}>Both</option>
                                            <option value="Hotspot" {{ ($company_payment_setting['paystack_mode'] ?? '') == 'Hotspot' ? 'selected' : '' }}>Hotspot</option>
                                            <option value="PPPoE" {{ ($company_payment_setting['paystack_mode'] ?? '') == 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">Public Key</label>
                                        <input type="text" name="paystack_public_key" value="{{ $company_payment_setting['paystack_public_key'] ?? '' }}" 
                                            class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="pk_live_xxx">
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">Secret Key</label>
                                        <input type="password" name="paystack_secret_key" value="{{ $company_payment_setting['paystack_secret_key'] ?? '' }}" 
                                            class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="sk_live_xxx">
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">Currency</label>
                                        <select name="paystack_currency" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                            <option value="KES" {{ ($company_payment_setting['paystack_currency'] ?? '') == 'KES' ? 'selected' : '' }}>KES</option>
                                            <option value="NGN" {{ ($company_payment_setting['paystack_currency'] ?? '') == 'NGN' ? 'selected' : '' }}>NGN</option>
                                            <option value="GHS" {{ ($company_payment_setting['paystack_currency'] ?? '') == 'GHS' ? 'selected' : '' }}>GHS</option>
                                            <option value="ZAR" {{ ($company_payment_setting['paystack_currency'] ?? '') == 'ZAR' ? 'selected' : '' }}>ZAR</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </x-card.content>
                    </x-card>
                    
                    {{-- ==================== ZENOPAY SECTION ==================== --}}
                    <x-card>
                        <x-card.content class="py-3">
                            <div class="flex items-center gap-3 mb-3">
                                <input type="checkbox" 
                                       id="is_zenopay_enabled" 
                                       name="is_zenopay_enabled" 
                                       value="on"
                                       class="h-4 w-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500"
                                       {{ ($company_payment_setting['is_zenopay_enabled'] ?? 'off') == 'on' ? 'checked' : '' }}
                                       onchange="toggleFields('zenopay-fields', this.checked)">
                                <label for="is_zenopay_enabled" class="text-sm font-medium cursor-pointer flex items-center gap-2">
                                    <x-lucide-smartphone class="h-5 w-5 text-purple-500" />
                                    ZenoPay (Tanzania)
                                    <span class="text-[10px] text-muted-foreground">(M-Pesa TZ, Tigo, Airtel)</span>
                                </label>
                            </div>
                            
                            <div id="zenopay-fields" class="{{ ($company_payment_setting['is_zenopay_enabled'] ?? 'off') == 'on' ? '' : 'hidden' }}">
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">Use For</label>
                                        <select name="zenopay_mode" class="w-full h-7 text-[11px] rounded border-input bg-background px-2">
                                            <option value="Both" {{ ($company_payment_setting['zenopay_mode'] ?? '') == 'Both' ? 'selected' : '' }}>Both</option>
                                            <option value="Hotspot" {{ ($company_payment_setting['zenopay_mode'] ?? '') == 'Hotspot' ? 'selected' : '' }}>Hotspot</option>
                                            <option value="PPPoE" {{ ($company_payment_setting['zenopay_mode'] ?? '') == 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">API Key</label>
                                        <input type="password" name="zenopay_api_key" value="{{ $company_payment_setting['zenopay_api_key'] ?? '' }}" 
                                            class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="API Key">
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-muted-foreground">Account ID</label>
                                        <input type="text" name="zenopay_account_id" value="{{ $company_payment_setting['zenopay_account_id'] ?? '' }}" 
                                            class="w-full h-7 text-[11px] rounded border border-input bg-background px-2" placeholder="Account ID">
                                    </div>
                                </div>
                            </div>
                        </x-card.content>
                    </x-card>
                    
                </div>
                
                {{-- Save Button --}}
                <div class="flex justify-end mt-3">
                    <x-button type="submit" id="save-payment-btn" size="sm" class="h-8">
                        <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                        <span id="save-payment-text">Save Payment Settings</span>
                    </x-button>
                </div>
            </form>
        </x-tabs.content>

        {{-- SMS Settings Tab --}}
        <x-tabs.content value="sms">
            <form action="{{ route('sms.setting') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-cyan-500/10">
                                <x-lucide-message-square class="h-4 w-4 text-cyan-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('SMS Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('Configure SMS notifications') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Notifications For</x-form.label>
                                <x-select name="sms_notify_type" class="h-8 text-[11px]">
                                    <option value="both" {{ ($comSetting['sms_notify_type'] ?? '') == 'both' ? 'selected' : '' }}>Hotspot & PPPoE</option>
                                    <option value="hotspot" {{ ($comSetting['sms_notify_type'] ?? '') == 'hotspot' ? 'selected' : '' }}>Hotspot Only</option>
                                    <option value="pppoe" {{ ($comSetting['sms_notify_type'] ?? '') == 'pppoe' ? 'selected' : '' }}>PPPoE Only</option>
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">SMS Provider</x-form.label>
                                <x-select name="sms_url" class="h-8 text-[11px]">
                                    <option value="https://blessedtexts.com/api/sms/v1/sendsms?api_key=[apikey]&sender_id=[senderid]&message=[text]&phone=[number]" {{ strpos($comSetting['sms_url'] ?? '', 'blessedtexts') !== false ? 'selected' : '' }}>Blessed TEXT</option>
                                    <option value="https://sms.textsms.co.ke/api/services/sendsms/?apikey=[apikey]&partnerID=[patnerid]&message=[text]&shortcode=[senderid]&mobile=[number]" {{ strpos($comSetting['sms_url'] ?? '', 'textsms') !== false ? 'selected' : '' }}>TextSMS</option>
                                    <option value="https://quicksms.advantasms.com/api/services/sendsms/?apikey=[apikey]&partnerID=[patnerid]&message=[text]&shortcode=[senderid]&mobile=[number]" {{ strpos($comSetting['sms_url'] ?? '', 'advantasms') !== false ? 'selected' : '' }}>AdvantaSMS</option>
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">API Key</x-form.label>
                                <x-input type="text" name="sms_apitoken" value="{{ $comSetting['sms_apitoken'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Sender ID</x-form.label>
                                <x-input type="text" name="sms_senderid" value="{{ $comSetting['sms_senderid'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Partner ID</x-form.label>
                                <x-input type="text" name="sms_patnerid" value="{{ $comSetting['sms_patnerid'] ?? '' }}" 
                                    class="h-8 text-[11px]" />
                            </x-form.item>
                        </div>
                    </x-card.content>
                    <x-card.footer class="flex justify-end border-t pt-4">
                        <x-button type="submit" size="sm" class="text-[11px] h-8">
                            <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                            Save Changes
                        </x-button>
                    </x-card.footer>
                </x-card>
            </form>
        </x-tabs.content>

        {{-- WhatsApp Settings Tab --}}
        <x-tabs.content value="whatsapp">
            <form action="{{ route('whatsapp.setting') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-emerald-500/10">
                                <x-lucide-message-circle class="h-4 w-4 text-emerald-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('WhatsApp Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('Configure WhatsApp notifications') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Notifications For</x-form.label>
                                <x-select name="wa_notify_type" class="h-8 text-[11px]">
                                    <option value="both" {{ ($comSetting['wa_notify_type'] ?? '') == 'both' ? 'selected' : '' }}>Hotspot & PPPoE</option>
                                    <option value="hotspot" {{ ($comSetting['wa_notify_type'] ?? '') == 'hotspot' ? 'selected' : '' }}>Hotspot Only</option>
                                    <option value="pppoe" {{ ($comSetting['wa_notify_type'] ?? '') == 'pppoe' ? 'selected' : '' }}>PPPoE Only</option>
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">API URL</x-form.label>
                                <x-input type="text" name="whatsapp_url" value="{{ $comSetting['whatsapp_url'] ?? '' }}" 
                                    placeholder="https://api.whatsapp.com/..." class="h-8 text-[11px]" />
                            </x-form.item>
                        </div>
                    </x-card.content>
                    <x-card.footer class="flex justify-end border-t pt-4">
                        <x-button type="submit" size="sm" class="text-[11px] h-8">
                            <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                            Save Changes
                        </x-button>
                    </x-card.footer>
                </x-card>
            </form>
        </x-tabs.content>

{{-- Add this tab content --}}
<x-tabs.content value="notifications">
    <x-card>
        <x-card.header class="pb-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-amber-500/10">
                        <x-lucide-bell class="h-4 w-4 text-amber-500" />
                    </div>
                    <div>
                        <x-card.title class="text-sm">{{ __('Notification Settings') }}</x-card.title>
                        <x-card.description class="text-[11px]">{{ __('Control which messages are sent to customers') }}</x-card.description>
                    </div>
                </div>
                <a href="{{ route('settings.notifications') }}" class="inline-flex items-center text-[11px] text-primary hover:text-primary/80">
                    <x-lucide-settings class="h-3.5 w-3.5 mr-1" />
                    Full Settings
                </a>
            </div>
        </x-card.header>
        <x-card.content>
            {{-- Quick Overview --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                @php
                    $notificationTypes = \App\Models\NotificationSetting::$notificationTypes;
                    $enabledCount = 0;
                    $createdBy = Auth::user()->creatorId();
                    foreach ($notificationTypes as $type => $config) {
                        $setting = \App\Models\NotificationSetting::getSettings($createdBy, $type);
                        if ($setting->is_enabled) $enabledCount++;
                    }
                @endphp
                
                <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20">
                    <div class="flex items-center gap-2">
                        <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                        <span class="text-lg font-bold text-emerald-700 dark:text-emerald-300">{{ $enabledCount }}</span>
                    </div>
                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1">Active Notifications</p>
                </div>
                
                <div class="p-3 rounded-lg bg-muted/50 border border-border">
                    <div class="flex items-center gap-2">
                        <x-lucide-x-circle class="h-4 w-4 text-muted-foreground" />
                        <span class="text-lg font-bold">{{ count($notificationTypes) - $enabledCount }}</span>
                    </div>
                    <p class="text-[10px] text-muted-foreground mt-1">Disabled Notifications</p>
                </div>
                
                <div class="p-3 rounded-lg bg-cyan-50 dark:bg-cyan-500/10 border border-cyan-200 dark:border-cyan-500/20">
                    <div class="flex items-center gap-2">
                        <x-lucide-message-square class="h-4 w-4 text-cyan-500" />
                        <span class="text-lg font-bold text-cyan-700 dark:text-cyan-300">SMS</span>
                    </div>
                    <p class="text-[10px] text-cyan-600 dark:text-cyan-400 mt-1">{{ !empty($comSetting['sms_url'] ?? '') ? 'Configured' : 'Not Set' }}</p>
                </div>
                
                <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20">
                    <div class="flex items-center gap-2">
                        <x-lucide-message-circle class="h-4 w-4 text-emerald-500" />
                        <span class="text-lg font-bold text-emerald-700 dark:text-emerald-300">WhatsApp</span>
                    </div>
                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1">{{ !empty($comSetting['whatsapp_url'] ?? '') ? 'Configured' : 'Not Set' }}</p>
                </div>
            </div>
            
            <div class="mt-4 p-3 rounded-lg bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20">
                <div class="flex items-start gap-2">
                    <x-lucide-info class="h-4 w-4 text-blue-500 mt-0.5" />
                    <div class="text-[11px] text-blue-700 dark:text-blue-300">
                        <p class="font-medium">Notification Types Available:</p>
                        <p class="mt-1">Welcome Messages, Deposits, Payments, Renewals, Expiry Notices, FUP Alerts, and more.</p>
                        <a href="{{ route('settings.notifications') }}" class="inline-flex items-center mt-2 text-blue-600 hover:text-blue-700 font-medium">
                            Configure All Notifications
                            <x-lucide-arrow-right class="h-3 w-3 ml-1" />
                        </a>
                    </div>
                </div>
            </div>
        </x-card.content>
    </x-card>
</x-tabs.content>
    </x-tabs>

    {{-- Complete Setup Button (Fixed at bottom for first login) --}}
    @if(Auth::user()->is_first_login ?? false)
    <div class="fixed bottom-0 left-0 right-0 bg-background border-t border-border p-3 shadow-lg z-40">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <div class="flex items-center text-[11px] text-muted-foreground">
                <x-lucide-info class="h-4 w-4 text-primary mr-2" />
                Complete at least Company & Payment settings to continue
            </div>
            <form action="{{ route('company.settings.complete') }}" method="POST">
                @csrf
                <x-button type="submit" class="bg-emerald-500 hover:bg-emerald-600">
                    <x-lucide-check-circle class="h-4 w-4 mr-2" />
                    Complete Setup
                </x-button>
            </form>
        </div>
    </div>
    <div class="h-16"></div>
    @endif
</div>
@endsection

@push('scripts')
<script>
// Toggle fields visibility
function toggleFields(targetId, show) {
    const target = document.getElementById(targetId);
    if (target) {
        if (show) {
            target.classList.remove('hidden');
        } else {
            target.classList.add('hidden');
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // OTP Handling
    const requiresOtp = {{ ($requiresPaymentOtp ?? false) ? 'true' : 'false' }};
    let verificationToken = null;
    let resendTimer = null;
    let countdownTimer = null;

    const otpModal = document.getElementById('otp-modal');
    const otpSendSection = document.getElementById('otp-send-section');
    const otpInputSection = document.getElementById('otp-input-section');
    const otpVerifiedBanner = document.getElementById('otp-verified-banner');
    const verificationTokenInput = document.getElementById('verification-token');
    const otpDigits = document.querySelectorAll('.otp-digit');
    const otpCombined = document.getElementById('otp-combined');

    // OTP Input Navigation
    otpDigits.forEach((digit, index) => {
        digit.addEventListener('input', (e) => {
            const value = e.target.value.replace(/[^0-9]/g, '');
            e.target.value = value;
            if (value && index < otpDigits.length - 1) {
                otpDigits[index + 1].focus();
            }
            updateOtpCombined();
        });
        
        digit.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                otpDigits[index - 1].focus();
            }
        });

        digit.addEventListener('paste', (e) => {
            e.preventDefault();
            const paste = e.clipboardData.getData('text').replace(/[^0-9]/g, '').slice(0, 6);
            paste.split('').forEach((char, i) => {
                if (otpDigits[i]) otpDigits[i].value = char;
            });
            updateOtpCombined();
        });
    });

    function updateOtpCombined() {
        let otp = '';
        otpDigits.forEach(d => otp += d.value);
        if (otpCombined) otpCombined.value = otp;
    }

    // Form Submit Handler
    const paymentForm = document.getElementById('payment-settings-form');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            if (requiresOtp && !verificationToken) {
                e.preventDefault();
                if (otpModal) otpModal.classList.remove('hidden');
                return false;
            }
            if (verificationTokenInput) verificationTokenInput.value = verificationToken || '';
            const saveText = document.getElementById('save-payment-text');
            const saveBtn = document.getElementById('save-payment-btn');
            if (saveText) saveText.textContent = 'Saving...';
            if (saveBtn) saveBtn.disabled = true;
        });
    }

    // Send OTP
    const sendOtpBtn = document.getElementById('send-otp-btn');
    if (sendOtpBtn) {
        sendOtpBtn.addEventListener('click', async function() {
            const btn = this;
            const text = document.getElementById('send-otp-text');
            btn.disabled = true;
            if (text) text.textContent = 'Sending...';

            try {
                const response = await fetch('{{ route("settings.payment.send-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();

                if (data.success) {
                    if (otpSendSection) otpSendSection.classList.add('hidden');
                    if (otpInputSection) otpInputSection.classList.remove('hidden');
                    startResendTimer();
                    if (otpDigits[0]) otpDigits[0].focus();
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                    btn.disabled = false;
                    if (text) text.textContent = 'Send Verification Code';
                }
            } catch (error) {
                showToast('Failed to send code', 'error');
                btn.disabled = false;
                if (text) text.textContent = 'Send Verification Code';
            }
        });
    }

    // Verify OTP
    const verifyOtpBtn = document.getElementById('verify-otp-btn');
    if (verifyOtpBtn) {
        verifyOtpBtn.addEventListener('click', async function() {
            const otp = otpCombined ? otpCombined.value : '';
            if (otp.length !== 6) {
                showToast('Please enter complete 6-digit code', 'error');
                return;
            }

            const btn = this;
            const text = document.getElementById('verify-otp-text');
            btn.disabled = true;
            if (text) text.textContent = 'Verifying...';

            try {
                const response = await fetch('{{ route("settings.payment.verify-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ otp: otp })
                });
                const data = await response.json();

                if (data.success) {
                    verificationToken = data.verification_token;
                    if (verificationTokenInput) verificationTokenInput.value = verificationToken;
                    if (otpModal) otpModal.classList.add('hidden');
                    if (otpVerifiedBanner) otpVerifiedBanner.classList.remove('hidden');
                    startVerificationCountdown(data.expires_in);
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                    btn.disabled = false;
                    if (text) text.textContent = 'Verify Code';
                }
            } catch (error) {
                showToast('Verification failed', 'error');
                btn.disabled = false;
                if (text) text.textContent = 'Verify Code';
            }
        });
    }

    // Resend OTP
    const resendOtpBtn = document.getElementById('resend-otp-btn');
    if (resendOtpBtn) {
        resendOtpBtn.addEventListener('click', function() {
            if (!this.disabled && sendOtpBtn) {
                otpDigits.forEach(d => d.value = '');
                if (otpCombined) otpCombined.value = '';
                sendOtpBtn.click();
            }
        });
    }

    // Cancel OTP
    const cancelOtpBtn = document.getElementById('cancel-otp-btn');
    if (cancelOtpBtn) {
        cancelOtpBtn.addEventListener('click', function() {
            if (otpModal) otpModal.classList.add('hidden');
            if (otpSendSection) otpSendSection.classList.remove('hidden');
            if (otpInputSection) otpInputSection.classList.add('hidden');
            otpDigits.forEach(d => d.value = '');
            clearInterval(resendTimer);
        });
    }

    function startResendTimer() {
        let seconds = 60;
        const btn = document.getElementById('resend-otp-btn');
        const timer = document.getElementById('resend-timer');
        if (btn) btn.disabled = true;

        if (resendTimer) clearInterval(resendTimer);
        resendTimer = setInterval(() => {
            seconds--;
            if (timer) timer.textContent = `(${seconds}s)`;
            if (seconds <= 0) {
                clearInterval(resendTimer);
                if (btn) btn.disabled = false;
                if (timer) timer.textContent = '';
            }
        }, 1000);
    }

    function startVerificationCountdown(seconds) {
        const countdown = document.getElementById('verify-countdown');
        if (countdownTimer) clearInterval(countdownTimer);

        countdownTimer = setInterval(() => {
            seconds--;
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            if (countdown) countdown.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;

            if (seconds <= 0) {
                clearInterval(countdownTimer);
                verificationToken = null;
                if (otpVerifiedBanner) otpVerifiedBanner.classList.add('hidden');
                showToast('Verification expired. Please verify again.', 'warning');
            }
        }, 1000);
    }

    function showToast(message, type = 'info') {
        if (typeof toastr !== 'undefined') {
            toastr[type](message);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: type === 'error' ? 'error' : type === 'success' ? 'success' : 'info',
                title: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            console.log(`[${type.toUpperCase()}] ${message}`);
            if (type === 'error') alert('Error: ' + message);
        }
    }
});
</script>
@endpush