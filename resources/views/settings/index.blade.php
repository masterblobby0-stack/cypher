@extends('layouts.app')

@php
    $lang = \App\Models\Utility::getValByName('default_language');
    $logo = \App\Models\Utility::get_file('uploads/logo');
    $logo_light = \App\Models\Utility::getValByName('logo_light');
    $logo_dark = \App\Models\Utility::getValByName('logo_dark');
    $company_favicon = \App\Models\Utility::getValByName('company_favicon');
    $setting = \App\Models\Utility::colorset();
    $color = !empty($setting['color']) ? $setting['color'] : 'theme-3';
    $flag = !empty($setting['color_flag']) ? $setting['color_flag'] : '';
    $SITE_RTL = isset($setting['SITE_RTL']) ? $setting['SITE_RTL'] : 'off';
    $meta_image = \App\Models\Utility::get_file('uploads/meta/');
    $google_recaptcha_version = ['v2-checkbox' => __('v2'), 'v3' => __('v3')];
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
            <li class="text-foreground font-medium">Admin Settings</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-settings-2 class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Admin Settings</h1>
                    <p class="text-[11px] text-muted-foreground">Configure system-wide settings for email, payments, and integrations</p>
                </div>
            </div>
        </div>
    </x-card>

    {{-- Settings Tabs --}}
    <x-tabs defaultValue="email" class="w-full">
        <x-card class="mb-3">
            <x-tabs.list class="w-full justify-start gap-0 bg-transparent p-1 overflow-x-auto">
                <x-tabs.trigger value="email" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-mail class="h-3.5 w-3.5" />
                    Email
                </x-tabs.trigger>
                <x-tabs.trigger value="payments" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-credit-card class="h-3.5 w-3.5" />
                    Payments
                </x-tabs.trigger>
                <x-tabs.trigger value="pusher" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-radio class="h-3.5 w-3.5" />
                    Pusher
                </x-tabs.trigger>
                <x-tabs.trigger value="recaptcha" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-shield-check class="h-3.5 w-3.5" />
                    ReCaptcha
                </x-tabs.trigger>
                <x-tabs.trigger value="cache" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-database class="h-3.5 w-3.5" />
                    Cache
                </x-tabs.trigger>
                <x-tabs.trigger value="apps" class="text-[11px] gap-1.5 data-[state=active]:bg-primary/10">
                    <x-lucide-puzzle class="h-3.5 w-3.5" />
                    Apps
                </x-tabs.trigger>
            </x-tabs.list>
        </x-card>

        {{-- Email Settings Tab --}}
        <x-tabs.content value="email">
            <form action="{{ route('email.settings') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-blue-500/10">
                                <x-lucide-mail class="h-4 w-4 text-blue-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('Email Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('This SMTP will be used for system-level email sending. If a company user does not set their SMTP, this will be used.') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail Driver *</x-form.label>
                                <x-input type="text" name="mail_driver" value="{{ $settings['mail_driver'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="smtp" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail Host *</x-form.label>
                                <x-input type="text" name="mail_host" value="{{ $settings['mail_host'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="smtp.gmail.com" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail Port *</x-form.label>
                                <x-input type="text" name="mail_port" value="{{ $settings['mail_port'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="587" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail Username *</x-form.label>
                                <x-input type="text" name="mail_username" value="{{ $settings['mail_username'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="your@email.com" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail Password *</x-form.label>
                                <x-input type="password" name="mail_password" value="{{ $settings['mail_password'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="••••••••" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail Encryption *</x-form.label>
                                <x-select name="mail_encryption" class="h-8 text-[11px]">
                                    <option value="tls" {{ ($settings['mail_encryption'] ?? '') == 'tls' ? 'selected' : '' }}>TLS</option>
                                    <option value="ssl" {{ ($settings['mail_encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail From Address *</x-form.label>
                                <x-input type="email" name="mail_from_address" value="{{ $settings['mail_from_address'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="noreply@example.com" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Mail From Name *</x-form.label>
                                <x-input type="text" name="mail_from_name" value="{{ $settings['mail_from_name'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="Your App Name" />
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

        {{-- Payment Settings Tab --}}
        <x-tabs.content value="payments">
            <form action="{{ route('payment.settings') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-purple-500/10">
                                <x-lucide-credit-card class="h-4 w-4 text-purple-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('Payment Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('These details will be used to collect subscription plan payments.') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        {{-- Currency Settings --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-6">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Currency *</x-form.label>
                                <x-input type="text" name="currency" value="{{ $admin_payment_setting['currency'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="KES" />
                                <p class="text-[10px] text-muted-foreground mt-1">
                                    Add currency code as per three-letter ISO code. 
                                    <a href="https://stripe.com/docs/currencies" target="_blank" class="text-primary hover:underline">Learn more</a>
                                </p>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Currency Symbol</x-form.label>
                                <x-input type="text" name="currency_symbol" value="{{ $admin_payment_setting['currency_symbol'] ?? '' }}" required 
                                    class="h-8 text-[11px]" placeholder="Ksh" />
                            </x-form.item>
                        </div>

                        {{-- Payment Gateways Grid --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            
                            {{-- System Payments (M-Pesa Business) --}}
                            <x-card class="border-emerald-200 dark:border-emerald-800 bg-gradient-to-br from-emerald-50 to-emerald-100/50 dark:from-emerald-950/20 dark:to-emerald-900/10">
                                <x-card.header class="pb-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="p-1.5 rounded-md bg-emerald-500/10">
                                                <x-lucide-landmark class="h-4 w-4 text-emerald-600" />
                                            </div>
                                            <x-card.title class="text-xs">System Payments</x-card.title>
                                        </div>
                                        <x-switch name="is_mpesa_enabled" id="is_mpesa_enabled" 
                                            :checked="($admin_payment_setting['is_mpesa_enabled'] ?? 'off') == 'on'" />
                                    </div>
                                </x-card.header>
                                <x-card.content class="space-y-2">
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Consumer Key</x-form.label>
                                        <x-input type="text" name="mpesa_key" value="{{ $admin_payment_setting['mpesa_key'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Consumer Key" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Consumer Secret</x-form.label>
                                        <x-input type="password" name="mpesa_secret" value="{{ $admin_payment_setting['mpesa_secret'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Consumer Secret" />
                                    </x-form.item>
                                    
                                    <div class="grid grid-cols-2 gap-2">
                                        <x-form.item>
                                            <x-form.label class="text-[10px]">Shortcode</x-form.label>
                                            <x-input type="text" name="mpesa_shortcode" value="{{ $admin_payment_setting['mpesa_shortcode'] ?? '' }}" 
                                                class="h-7 text-[10px]" placeholder="Shortcode" />
                                        </x-form.item>
                                        
                                        <x-form.item>
                                            <x-form.label class="text-[10px]">Type</x-form.label>
                                            <x-select name="mpesa_shortcode_type" class="h-7 text-[10px]">
                                                <option value="paybill" {{ ($admin_payment_setting['mpesa_shortcode_type'] ?? '') == 'paybill' ? 'selected' : '' }}>Paybill</option>
                                                <option value="till" {{ ($admin_payment_setting['mpesa_shortcode_type'] ?? '') == 'till' ? 'selected' : '' }}>Till/Buy Goods</option>
                                            </x-select>
                                        </x-form.item>
                                    </div>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Passkey</x-form.label>
                                        <x-input type="password" name="mpesa_passkey" value="{{ $admin_payment_setting['mpesa_passkey'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Passkey" />
                                    </x-form.item>
                                    
                                    <x-button type="button" variant="outline" size="sm" class="w-full text-[10px] h-7 mt-2">
                                        <x-lucide-webhook class="h-3 w-3 mr-1" />
                                        Register Callback
                                    </x-button>
                                </x-card.content>
                            </x-card>

                            {{-- M-Pesa Paybill & Bank API --}}
                            <x-card class="border-blue-200 dark:border-blue-800 bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-950/20 dark:to-blue-900/10">
                                <x-card.header class="pb-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="p-1.5 rounded-md bg-blue-500/10">
                                                <x-lucide-building-2 class="h-4 w-4 text-blue-600" />
                                            </div>
                                            <x-card.title class="text-xs">Paybill & Bank API</x-card.title>
                                        </div>
                                        <x-switch name="is_paybill_enabled" id="is_paybill_enabled" 
                                            :checked="($admin_payment_setting['is_paybill_enabled'] ?? 'off') == 'on'" />
                                    </div>
                                </x-card.header>
                                <x-card.content class="space-y-2">
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Consumer Key</x-form.label>
                                        <x-input type="text" name="personal_paybill_key" value="{{ $admin_payment_setting['personal_paybill_key'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Consumer Key" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Consumer Secret</x-form.label>
                                        <x-input type="password" name="personal_paybill_secret" value="{{ $admin_payment_setting['personal_paybill_secret'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Consumer Secret" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Shortcode</x-form.label>
                                        <x-input type="text" name="personal_paybill_shortcode" value="{{ $admin_payment_setting['personal_paybill_shortcode'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Shortcode" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Passkey</x-form.label>
                                        <x-input type="password" name="personal_paybill_passkey" value="{{ $admin_payment_setting['personal_paybill_passkey'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Passkey" />
                                    </x-form.item>
                                </x-card.content>
                            </x-card>

                            {{-- M-Pesa Till API --}}
                            <x-card class="border-orange-200 dark:border-orange-800 bg-gradient-to-br from-orange-50 to-orange-100/50 dark:from-orange-950/20 dark:to-orange-900/10">
                                <x-card.header class="pb-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="p-1.5 rounded-md bg-orange-500/10">
                                                <x-lucide-store class="h-4 w-4 text-orange-600" />
                                            </div>
                                            <x-card.title class="text-xs">M-Pesa Till API</x-card.title>
                                        </div>
                                        <x-switch name="is_till_enabled" id="is_till_enabled" 
                                            :checked="($admin_payment_setting['is_till_enabled'] ?? 'off') == 'on'" />
                                    </div>
                                </x-card.header>
                                <x-card.content class="space-y-2">
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Consumer Key</x-form.label>
                                        <x-input type="text" name="personal_till_key" value="{{ $admin_payment_setting['personal_till_key'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Consumer Key" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Consumer Secret</x-form.label>
                                        <x-input type="password" name="personal_till_secret" value="{{ $admin_payment_setting['personal_till_secret'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Consumer Secret" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Shortcode</x-form.label>
                                        <x-input type="text" name="personal_till_shortcode" value="{{ $admin_payment_setting['personal_till_shortcode'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Shortcode" />
                                    </x-form.item>
                                    
                                    <x-form.item>
                                        <x-form.label class="text-[10px]">Passkey</x-form.label>
                                        <x-input type="password" name="personal_till_passkey" value="{{ $admin_payment_setting['personal_till_passkey'] ?? '' }}" 
                                            class="h-7 text-[10px]" placeholder="Enter Passkey" />
                                    </x-form.item>
                                </x-card.content>
                            </x-card>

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

        {{-- Pusher Settings Tab --}}
        <x-tabs.content value="pusher">
            <form action="{{ route('pusher.setting') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-indigo-500/10">
                                <x-lucide-radio class="h-4 w-4 text-indigo-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('Pusher Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('Configure real-time notifications and broadcasting') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Pusher App ID *</x-form.label>
                                <x-input type="text" name="pusher_app_id" value="{{ old('pusher_app_id', $settings->pusher_app_id ?? '') }}" required 
                                    class="h-8 text-[11px]" placeholder="Enter Pusher App ID" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Pusher App Key *</x-form.label>
                                <x-input type="text" name="pusher_app_key" value="{{ old('pusher_app_key', $settings->pusher_app_key ?? '') }}" required 
                                    class="h-8 text-[11px]" placeholder="Enter Pusher App Key" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Pusher App Secret *</x-form.label>
                                <x-input type="password" name="pusher_app_secret" value="{{ old('pusher_app_secret', $settings->pusher_app_secret ?? '') }}" required 
                                    class="h-8 text-[11px]" placeholder="Enter Pusher App Secret" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Pusher App Cluster *</x-form.label>
                                <x-select name="pusher_app_cluster" class="h-8 text-[11px]">
                                    <option value="mt1" {{ ($settings->pusher_app_cluster ?? '') == 'mt1' ? 'selected' : '' }}>mt1 (N. Virginia)</option>
                                    <option value="us2" {{ ($settings->pusher_app_cluster ?? '') == 'us2' ? 'selected' : '' }}>us2 (Ohio)</option>
                                    <option value="us3" {{ ($settings->pusher_app_cluster ?? '') == 'us3' ? 'selected' : '' }}>us3 (Oregon)</option>
                                    <option value="eu" {{ ($settings->pusher_app_cluster ?? '') == 'eu' ? 'selected' : '' }}>eu (Ireland)</option>
                                    <option value="ap1" {{ ($settings->pusher_app_cluster ?? '') == 'ap1' ? 'selected' : '' }}>ap1 (Singapore)</option>
                                    <option value="ap2" {{ ($settings->pusher_app_cluster ?? '') == 'ap2' ? 'selected' : '' }}>ap2 (Mumbai)</option>
                                    <option value="ap3" {{ ($settings->pusher_app_cluster ?? '') == 'ap3' ? 'selected' : '' }}>ap3 (Tokyo)</option>
                                    <option value="ap4" {{ ($settings->pusher_app_cluster ?? '') == 'ap4' ? 'selected' : '' }}>ap4 (Sydney)</option>
                                    <option value="sa1" {{ ($settings->pusher_app_cluster ?? '') == 'sa1' ? 'selected' : '' }}>sa1 (São Paulo)</option>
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

        {{-- ReCaptcha Settings Tab --}}
        <x-tabs.content value="recaptcha">
            <form action="{{ route('recaptcha.settings.store') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="p-2 rounded-lg bg-amber-500/10">
                                    <x-lucide-shield-check class="h-4 w-4 text-amber-500" />
                                </div>
                                <div>
                                    <x-card.title class="text-sm">{{ __('ReCaptcha Settings') }}</x-card.title>
                                    <x-card.description class="text-[11px]">
                                        {{ __('Protect your forms from spam and abuse.') }}
                                        <a href="https://phppot.com/php/how-to-get-google-recaptcha-site-and-secret-key/" 
                                            target="_blank" class="text-primary hover:underline">
                                            {{ __('How to get keys') }}
                                        </a>
                                    </x-card.description>
                                </div>
                            </div>
                            <x-switch name="recaptcha_module" id="recaptcha_module" 
                                :checked="($setting['recaptcha_module'] ?? 'off') == 'on'" />
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <x-form.item>
                                <x-form.label class="text-[11px]">Google ReCaptcha Version *</x-form.label>
                                <x-select name="google_recaptcha_version" class="h-8 text-[11px]">
                                    @foreach($google_recaptcha_version as $key => $label)
                                        <option value="{{ $key }}" {{ ($setting['google_recaptcha_version'] ?? '') == $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </x-select>
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Site Key *</x-form.label>
                                <x-input type="text" name="google_recaptcha_key" value="{{ $setting['google_recaptcha_key'] ?? '' }}" 
                                    class="h-8 text-[11px]" placeholder="Enter Site Key" />
                            </x-form.item>
                            
                            <x-form.item>
                                <x-form.label class="text-[11px]">Secret Key *</x-form.label>
                                <x-input type="password" name="google_recaptcha_secret" value="{{ $setting['google_recaptcha_secret'] ?? '' }}" 
                                    class="h-8 text-[11px]" placeholder="Enter Secret Key" />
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

        {{-- Cache Settings Tab --}}
        <x-tabs.content value="cache">
            <form action="{{ route('cache.settings.store') }}" method="POST">
                @csrf
                <x-card>
                    <x-card.header class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-rose-500/10">
                                <x-lucide-database class="h-4 w-4 text-rose-500" />
                            </div>
                            <div>
                                <x-card.title class="text-sm">{{ __('Cache Settings') }}</x-card.title>
                                <x-card.description class="text-[11px]">{{ __('Manage application cache to improve performance') }}</x-card.description>
                            </div>
                        </div>
                    </x-card.header>
                    <x-card.content>
                        <div class="max-w-md">
                            <x-card class="bg-muted/50 border-dashed">
                                <x-card.content class="p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="p-2 rounded-full bg-rose-100 dark:bg-rose-900/20">
                                                <x-lucide-hard-drive class="h-5 w-5 text-rose-500" />
                                            </div>
                                            <div>
                                                <p class="text-[11px] text-muted-foreground">Current Cache Size</p>
                                                <p class="text-lg font-bold text-foreground">{{ $file_size }} <span class="text-sm font-normal">MB</span></p>
                                            </div>
                                        </div>
                                        <x-button type="submit" variant="destructive" size="sm" class="text-[11px] h-8">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5 mr-1.5" />
                                            Clear Cache
                                        </x-button>
                                    </div>
                                </x-card.content>
                            </x-card>
                            
                            <div class="mt-4 p-3 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20">
                                <div class="flex gap-2">
                                    <x-lucide-alert-triangle class="h-4 w-4 text-amber-500 shrink-0 mt-0.5" />
                                    <div>
                                        <p class="text-[11px] font-medium text-amber-800 dark:text-amber-200">Important</p>
                                        <p class="text-[10px] text-amber-600 dark:text-amber-400">Clearing cache may temporarily slow down the application while it rebuilds cached data.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </x-card.content>
                </x-card>
            </form>
        </x-tabs.content>

        {{-- Apps Settings Tab --}}
        <x-tabs.content value="apps">
            <x-card>
                <x-card.header class="pb-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-cyan-500/10">
                            <x-lucide-puzzle class="h-4 w-4 text-cyan-500" />
                        </div>
                        <div>
                            <x-card.title class="text-sm">{{ __('App Integrations') }}</x-card.title>
                            <x-card.description class="text-[11px]">{{ __('Configure third-party app integrations') }}</x-card.description>
                        </div>
                    </div>
                </x-card.header>
                <x-card.content>
                    <div class="flex flex-col items-center justify-center py-10">
                        <div class="p-4 rounded-full bg-muted mb-4">
                            <x-lucide-puzzle class="h-8 w-8 text-muted-foreground" />
                        </div>
                        <h3 class="text-sm font-medium text-foreground mb-1">No Integrations Yet</h3>
                        <p class="text-[11px] text-muted-foreground text-center max-w-sm">
                            App integrations will appear here. Configure third-party services to extend functionality.
                        </p>
                    </div>
                </x-card.content>
            </x-card>
        </x-tabs.content>
    </x-tabs>
</div>
@endsection

@push('scripts') 
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle visibility of fields based on switch state
    function toggleGatewayFields() {
        const switches = document.querySelectorAll('[type="checkbox"][name$="_enabled"]');
        switches.forEach(function(switchEl) {
            const card = switchEl.closest('[class*="x-card"]');
            if (card) {
                const inputs = card.querySelectorAll('input:not([type="checkbox"]), select');
                inputs.forEach(function(input) {
                    input.disabled = !switchEl.checked;
                    if (!switchEl.checked) {
                        input.classList.add('opacity-50');
                    } else {
                        input.classList.remove('opacity-50');
                    }
                });
            }
        });
    }

    // Initialize on page load
    toggleGatewayFields();

    // Listen for switch changes
    document.querySelectorAll('[type="checkbox"][name$="_enabled"]').forEach(function(switchEl) {
        switchEl.addEventListener('change', toggleGatewayFields);
    });
});
</script>
@endpush