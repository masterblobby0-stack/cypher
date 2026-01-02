<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Register - {{ config('variables.templateName') }}</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/assets/images/favicon.ico">
    
    @vite(['resources/css/luvi-ui.css', 'resources/css/app.css'])
    
    <style>
        [x-cloak] { display: none !important; }
        .otp-input:focus { border-color: hsl(var(--primary)); }
    </style>
</head>
<body class="min-h-screen bg-background font-sans antialiased">
    
    @php
        $appBaseUrl = 'https://app.radiaxisp.com';
    @endphp
    
    <div id="app" class="min-h-screen">
        {{-- Background --}}
        <div class="fixed inset-0 -z-10">
            <div class="absolute inset-0 bg-gradient-to-br from-primary/5 via-background to-background"></div>
        </div>

        {{-- Theme Toggle --}}
        <button 
            type="button"
            id="theme-toggle"
            class="fixed top-4 right-4 z-50 p-2 rounded-lg bg-card border border-border hover:bg-accent transition-colors"
        >
            <svg id="sun-icon" class="h-5 w-5 text-foreground hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            <svg id="moon-icon" class="h-5 w-5 text-foreground" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>

        {{-- Main Content --}}
        <main class="min-h-screen flex items-center justify-center p-4 pb-20">
            <div class="w-full max-w-2xl">
                
                {{-- Logo --}}
                <div class="text-center mb-6">
                    <a href="/" class="inline-flex items-center gap-2">
                        <span class="text-2xl font-bold text-foreground">Radiax Billing</span>
                    </a>
                </div>

                {{-- Registration Card --}}
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6 text-center border-b border-border">
                        <h1 class="text-xl font-semibold">Create your company account</h1>
                        <p class="text-sm text-muted-foreground mt-1">Start your free trial today</p>
                    </div>
                    
                    <div class="p-6">
                        {{-- Step Indicator --}}
                        <div class="flex items-center justify-center mb-8 max-w-xs mx-auto">
                            <div class="flex flex-col items-center">
                                <div id="step-1-circle" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold bg-primary text-primary-foreground">1</div>
                                <span id="step-1-label" class="text-[10px] mt-1.5 font-medium text-primary">Verify</span>
                            </div>
                            <div id="line-1" class="w-12 h-px mx-2 bg-border"></div>
                            <div class="flex flex-col items-center">
                                <div id="step-2-circle" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold bg-muted text-muted-foreground">2</div>
                                <span id="step-2-label" class="text-[10px] mt-1.5 font-medium text-muted-foreground">Company</span>
                            </div>
                            <div id="line-2" class="w-12 h-px mx-2 bg-border"></div>
                            <div class="flex flex-col items-center">
                                <div id="step-3-circle" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold bg-muted text-muted-foreground">3</div>
                                <span id="step-3-label" class="text-[10px] mt-1.5 font-medium text-muted-foreground">Account</span>
                            </div>
                        </div>

                        {{-- Messages --}}
                        <div id="error-message" class="hidden mb-4 p-3 rounded-lg bg-destructive/10 border border-destructive/20">
                            <div class="flex items-start gap-2">
                                <svg class="h-4 w-4 text-destructive mt-0.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                <p class="text-sm text-destructive" id="error-text"></p>
                            </div>
                        </div>

                        <div id="success-message" class="hidden mb-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/20">
                            <div class="flex items-start gap-2">
                                <svg class="h-4 w-4 text-emerald-500 mt-0.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                                <p class="text-sm text-emerald-600 dark:text-emerald-400" id="success-text"></p>
                            </div>
                        </div>

                        {{-- Form --}}
                        <form id="registration-form" method="POST" action="{{ route('auth.company.register.store') }}">
                            @csrf
                            <input type="hidden" name="verification_token" id="verification_token">
                            <input type="hidden" name="phone" id="phone_hidden">
                            
                            {{-- Step 1: Phone Verification --}}
                            <div id="step-1" class="step-content">
                                <div class="text-center mb-6">
                                    <div class="w-14 h-14 bg-emerald-500/10 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <svg class="w-7 h-7 text-emerald-600" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-semibold text-foreground">Verify your WhatsApp number</h3>
                                    <p class="text-xs text-muted-foreground mt-1">We'll send a 6-digit code to verify your number</p>
                                </div>
                                
                                <div class="max-w-sm mx-auto">
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Phone Number</label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground text-sm font-medium">+254</span>
                                            <input 
                                                type="tel" 
                                                id="phone_input"
                                                maxlength="9"
                                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring pl-14"
                                                placeholder="712345678"
                                            >
                                        </div>
                                        <p class="mt-1 text-[10px] text-muted-foreground">Enter your number without the leading 0</p>
                                    </div>
                                    
                                    <div id="otp-section" class="hidden mb-4">
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Verification Code</label>
                                        <div class="flex gap-2">
                                            <input type="text" maxlength="1" class="otp-input w-full h-11 text-center text-lg font-bold rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring" data-index="0">
                                            <input type="text" maxlength="1" class="otp-input w-full h-11 text-center text-lg font-bold rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring" data-index="1">
                                            <input type="text" maxlength="1" class="otp-input w-full h-11 text-center text-lg font-bold rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring" data-index="2">
                                            <input type="text" maxlength="1" class="otp-input w-full h-11 text-center text-lg font-bold rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring" data-index="3">
                                            <input type="text" maxlength="1" class="otp-input w-full h-11 text-center text-lg font-bold rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring" data-index="4">
                                            <input type="text" maxlength="1" class="otp-input w-full h-11 text-center text-lg font-bold rounded-md border border-input bg-background focus:outline-none focus:ring-2 focus:ring-ring" data-index="5">
                                        </div>
                                        
                                        <p class="text-xs text-center text-muted-foreground mt-4">
                                            Didn't receive the code? 
                                            <button type="button" id="resend-btn" disabled class="text-primary hover:text-primary/80 font-medium disabled:opacity-50 disabled:cursor-not-allowed">
                                                Resend <span id="resend-timer"></span>
                                            </button>
                                        </p>
                                    </div>
                                    
                                    <button type="button" id="send-otp-btn" class="w-full h-10 rounded-md text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 transition-colors flex items-center justify-center gap-2">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                                        <span>Send verification code</span>
                                    </button>
                                    
                                    <button type="button" id="verify-otp-btn" class="hidden w-full h-10 rounded-md text-sm font-medium text-primary-foreground bg-primary hover:bg-primary/90 transition-colors flex items-center justify-center gap-2">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                                        <span>Verify & continue</span>
                                    </button>
                                </div>
                            </div>
                            
                            {{-- Step 2: Company Details --}}
                            <div id="step-2" class="step-content hidden">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Company Name</label>
                                        <input 
                                            type="text" 
                                            name="company_name"
                                            id="company_name"
                                            required
                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                                            placeholder="e.g., NetWave Solutions"
                                        >
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Location / City</label>
                                        <input 
                                            type="text" 
                                            name="location"
                                            id="location"
                                            required
                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                                            placeholder="Nairobi, Kenya"
                                        >
                                    </div>
                                </div>
                                
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-foreground mb-1.5">
                                        Referral Code <span class="text-muted-foreground font-normal">(optional)</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="referral_code"
                                        id="referral_code"
                                        value="{{ request('ref') }}"
                                        class="flex h-10 w-full max-w-sm rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                                        placeholder="Enter code if you have one"
                                    >
                                </div>
                                
                                <div class="flex gap-3 max-w-sm">
                                    <button type="button" onclick="goToStep(1)" class="flex-1 h-10 rounded-md text-sm font-medium border border-input bg-background hover:bg-accent transition-colors flex items-center justify-center gap-2">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                                        Back
                                    </button>
                                    <button type="button" onclick="goToStep(3)" class="flex-1 h-10 rounded-md text-sm font-medium text-primary-foreground bg-primary hover:bg-primary/90 transition-colors flex items-center justify-center gap-2">
                                        Continue
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                                    </button>
                                </div>
                            </div>
                            
                            {{-- Step 3: User Details --}}
                            <div id="step-3" class="step-content hidden">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Your full name</label>
                                        <input 
                                            type="text" 
                                            name="owner_name"
                                            id="owner_name"
                                            required
                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                                            placeholder="John Kamau"
                                        >
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Email address</label>
                                        <input 
                                            type="email" 
                                            name="email"
                                            id="email"
                                            required
                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                                            placeholder="you@example.com"
                                        >
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Password</label>
                                        <div class="relative">
                                            <input 
                                                type="password"
                                                name="password"
                                                id="password"
                                                required
                                                minlength="8"
                                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring pr-10"
                                                placeholder="Minimum 8 characters"
                                            >
                                            <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground">
                                                <svg class="h-4 w-4 eye-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg class="h-4 w-4 eye-off-icon hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-foreground mb-1.5">Confirm password</label>
                                        <div class="relative">
                                            <input 
                                                type="password"
                                                name="password_confirmation"
                                                id="password_confirmation"
                                                required
                                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring pr-10"
                                                placeholder="Re-enter your password"
                                            >
                                            <button type="button" onclick="togglePassword('password_confirmation')" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground">
                                                <svg class="h-4 w-4 eye-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg class="h-4 w-4 eye-off-icon hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex items-start gap-2 mb-6">
                                    <input type="checkbox" id="terms" name="terms" required class="h-4 w-4 mt-0.5 rounded border-input">
                                    <label for="terms" class="text-sm text-muted-foreground cursor-pointer">
                                        I agree to the <a href="/terms" target="_blank" class="text-primary hover:underline">Terms of Service</a> and <a href="/privacy" target="_blank" class="text-primary hover:underline">Privacy Policy</a>
                                    </label>
                                </div>
                                
                                <div class="flex gap-3 max-w-sm">
                                    <button type="button" onclick="goToStep(2)" class="flex-1 h-10 rounded-md text-sm font-medium border border-input bg-background hover:bg-accent transition-colors flex items-center justify-center gap-2">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                                        Back
                                    </button>
                                    <button type="submit" id="submit-btn" class="flex-1 h-10 rounded-md text-sm font-medium text-primary-foreground bg-primary hover:bg-primary/90 transition-colors flex items-center justify-center gap-2">
                                        <span id="submit-text">Create account</span>
                                        <svg id="submit-icon" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                                        <svg id="submit-spinner" class="h-4 w-4 animate-spin hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="p-6 pt-0 border-t border-border mt-4">
                        <p class="text-center text-sm text-muted-foreground">
                            Already have an account? 
                            <a href="{{ route('auth.login') }}" class="font-medium text-primary hover:underline">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </main>

        {{-- Success Modal --}}
        <div id="success-modal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="rounded-lg border bg-card shadow-lg max-w-sm w-full p-6 text-center">
                <div class="w-16 h-16 bg-emerald-500/10 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="h-8 w-8 text-emerald-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                </div>
                <h2 class="text-xl font-bold text-foreground mb-2">Welcome aboard! ??</h2>
                <p class="text-sm text-muted-foreground mb-6" id="welcome-message">Your account has been created successfully.</p>
                <a href="{{ $appBaseUrl }}/home" id="dashboard-link" class="inline-flex w-full h-10 rounded-md text-sm font-medium text-primary-foreground bg-primary hover:bg-primary/90 transition-colors items-center justify-center gap-2">
                    Go to Dashboard
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
                <p class="text-xs text-muted-foreground mt-3">Redirecting automatically...</p>
            </div>
        </div>

        {{-- Footer --}}
        <footer class="fixed bottom-0 left-0 right-0 border-t border-border bg-background/95 backdrop-blur">
            <div class="max-w-7xl mx-auto px-4 py-3">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span>© {{ date('Y') }} Radiax - ISP Billing Platform</span>
                    <div class="flex items-center gap-4">
                        <a href="/docs" class="hover:text-foreground">Docs</a>
                        <a href="/support" class="hover:text-foreground">Support</a>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <script>
        // Configuration
        const APP_BASE_URL = '{{ $appBaseUrl }}';
        
        // State
        let currentStep = 1;
        let verifiedPhone = null;
        let verificationToken = null;
        let resendTimerInterval = null;

        // DOM Ready
        document.addEventListener('DOMContentLoaded', function() {
            // Theme toggle
            const themeToggle = document.getElementById('theme-toggle');
            const sunIcon = document.getElementById('sun-icon');
            const moonIcon = document.getElementById('moon-icon');
            
            if (localStorage.getItem('darkMode') === 'true') {
                document.documentElement.classList.add('dark');
                sunIcon.classList.remove('hidden');
                moonIcon.classList.add('hidden');
            }
            
            themeToggle.addEventListener('click', function() {
                document.documentElement.classList.toggle('dark');
                const isDark = document.documentElement.classList.contains('dark');
                localStorage.setItem('darkMode', isDark);
                sunIcon.classList.toggle('hidden', !isDark);
                moonIcon.classList.toggle('hidden', isDark);
            });

            // Send OTP button
            document.getElementById('send-otp-btn').addEventListener('click', sendOtp);
            
            // Verify OTP button
            document.getElementById('verify-otp-btn').addEventListener('click', verifyOtp);
            
            // Resend button
            document.getElementById('resend-btn').addEventListener('click', function() {
                if (!this.disabled) {
                    document.getElementById('otp-section').classList.add('hidden');
                    document.getElementById('send-otp-btn').classList.remove('hidden');
                    document.getElementById('verify-otp-btn').classList.add('hidden');
                    document.getElementById('phone_input').disabled = false;
                    clearOtpInputs();
                }
            });

            // OTP inputs
            const otpInputs = document.querySelectorAll('.otp-input');
            otpInputs.forEach((input, index) => {
                input.addEventListener('input', function(e) {
                    const value = e.target.value.replace(/[^0-9]/g, '');
                    e.target.value = value;
                    if (value && index < 5) {
                        otpInputs[index + 1].focus();
                    }
                });
                
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Backspace' && !e.target.value && index > 0) {
                        otpInputs[index - 1].focus();
                    }
                });
                
                input.addEventListener('paste', function(e) {
                    e.preventDefault();
                    const paste = e.clipboardData.getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                    paste.split('').forEach((char, i) => {
                        if (otpInputs[i]) otpInputs[i].value = char;
                    });
                });
            });

            // Form submission
            document.getElementById('registration-form').addEventListener('submit', submitForm);
        });

        function showError(message) {
            const el = document.getElementById('error-message');
            document.getElementById('error-text').textContent = message;
            el.classList.remove('hidden');
            document.getElementById('success-message').classList.add('hidden');
            setTimeout(() => el.classList.add('hidden'), 5000);
        }

        function showSuccess(message) {
            const el = document.getElementById('success-message');
            document.getElementById('success-text').textContent = message;
            el.classList.remove('hidden');
            document.getElementById('error-message').classList.add('hidden');
            setTimeout(() => el.classList.add('hidden'), 5000);
        }

        function hideMessages() {
            document.getElementById('error-message').classList.add('hidden');
            document.getElementById('success-message').classList.add('hidden');
        }

        async function sendOtp() {
            const phoneInput = document.getElementById('phone_input').value;
            const btn = document.getElementById('send-otp-btn');
            
            if (phoneInput.length !== 9) {
                showError('Please enter a valid 9-digit phone number');
                return;
            }
            
            const phone = '254' + phoneInput;
            btn.disabled = true;
            btn.innerHTML = '<svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Sending...';
            
            try {
                const response = await fetch('{{ route("auth.company.register.send-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ phone: phone })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    verifiedPhone = data.phone;
                    document.getElementById('phone_input').disabled = true;
                    document.getElementById('otp-section').classList.remove('hidden');
                    btn.classList.add('hidden');
                    document.getElementById('verify-otp-btn').classList.remove('hidden');
                    startResendTimer();
                    showSuccess('Verification code sent to your WhatsApp');
                    document.querySelector('.otp-input').focus();
                } else {
                    showError(data.message || 'Failed to send verification code');
                }
            } catch (error) {
                console.error(error);
                showError('Failed to send verification code');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg> Send verification code';
            }
        }

        async function verifyOtp() {
            const otpInputs = document.querySelectorAll('.otp-input');
            let otp = '';
            otpInputs.forEach(input => otp += input.value);
            
            if (otp.length !== 6) {
                showError('Please enter the complete 6-digit code');
                return;
            }
            
            const btn = document.getElementById('verify-otp-btn');
            btn.disabled = true;
            btn.innerHTML = '<svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Verifying...';
            
            try {
                const response = await fetch('{{ route("auth.company.register.verify-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ phone: verifiedPhone, otp: otp })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    verificationToken = data.verification_token;
                    document.getElementById('verification_token').value = verificationToken;
                    document.getElementById('phone_hidden').value = verifiedPhone;
                    showSuccess('Phone verified successfully');
                    setTimeout(() => goToStep(2), 500);
                } else {
                    showError(data.message || 'Verification failed');
                }
            } catch (error) {
                console.error(error);
                showError('Verification failed');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg> Verify & continue';
            }
        }

        function startResendTimer() {
            let seconds = 60;
            const btn = document.getElementById('resend-btn');
            const timer = document.getElementById('resend-timer');
            btn.disabled = true;
            
            if (resendTimerInterval) clearInterval(resendTimerInterval);
            
            resendTimerInterval = setInterval(() => {
                seconds--;
                timer.textContent = `(${seconds}s)`;
                if (seconds <= 0) {
                    clearInterval(resendTimerInterval);
                    btn.disabled = false;
                    timer.textContent = '';
                }
            }, 1000);
        }

        function clearOtpInputs() {
            document.querySelectorAll('.otp-input').forEach(input => input.value = '');
        }

        function goToStep(step) {
            // Validation
            if (step > currentStep) {
                if (currentStep === 1 && !verificationToken) {
                    showError('Please verify your phone number first');
                    return;
                }
                if (currentStep === 2) {
                    const companyName = document.getElementById('company_name').value.trim();
                    const location = document.getElementById('location').value.trim();
                    if (!companyName || !location) {
                        showError('Please fill in all required fields');
                        return;
                    }
                }
            }
            
            hideMessages();
            
            // Hide all steps
            document.querySelectorAll('.step-content').forEach(el => el.classList.add('hidden'));
            
            // Show target step
            document.getElementById('step-' + step).classList.remove('hidden');
            
            // Update indicators
            updateStepIndicators(step);
            
            currentStep = step;
        }

        function updateStepIndicators(step) {
            for (let i = 1; i <= 3; i++) {
                const circle = document.getElementById('step-' + i + '-circle');
                const label = document.getElementById('step-' + i + '-label');
                const line = document.getElementById('line-' + i);
                
                if (i < step) {
                    circle.className = 'w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold bg-emerald-500 text-white';
                    circle.innerHTML = '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>';
                    label.className = 'text-[10px] mt-1.5 font-medium text-emerald-500';
                    if (line) line.className = 'w-12 h-px mx-2 bg-emerald-500';
                } else if (i === step) {
                    circle.className = 'w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold bg-primary text-primary-foreground';
                    circle.textContent = i;
                    label.className = 'text-[10px] mt-1.5 font-medium text-primary';
                } else {
                    circle.className = 'w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold bg-muted text-muted-foreground';
                    circle.textContent = i;
                    label.className = 'text-[10px] mt-1.5 font-medium text-muted-foreground';
                    if (line) line.className = 'w-12 h-px mx-2 bg-border';
                }
            }
        }

        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const btn = input.nextElementSibling;
            const eyeIcon = btn.querySelector('.eye-icon');
            const eyeOffIcon = btn.querySelector('.eye-off-icon');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeOffIcon.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('hidden');
                eyeOffIcon.classList.add('hidden');
            }
        }

        async function submitForm(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirmation').value;
            const terms = document.getElementById('terms').checked;
            
            if (password !== passwordConfirm) {
                showError('Passwords do not match');
                return;
            }
            
            if (password.length < 8) {
                showError('Password must be at least 8 characters');
                return;
            }
            
            if (!terms) {
                showError('Please accept the terms and conditions');
                return;
            }
            
            const btn = document.getElementById('submit-btn');
            const btnText = document.getElementById('submit-text');
            const btnIcon = document.getElementById('submit-icon');
            const btnSpinner = document.getElementById('submit-spinner');
            
            btn.disabled = true;
            btnText.textContent = 'Creating...';
            btnIcon.classList.add('hidden');
            btnSpinner.classList.remove('hidden');
            
            try {
                const formData = new FormData(document.getElementById('registration-form'));
                
                const response = await fetch('{{ route("auth.company.register.store") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('welcome-message').textContent = 'Welcome to Radiax, ' + data.company_name + '! Your account is ready.';
                    
                    // Update dashboard link with redirect URL from response
                    const dashboardLink = document.getElementById('dashboard-link');
                    if (data.redirect) {
                        dashboardLink.href = data.redirect;
                    }
                    
                    document.getElementById('success-modal').classList.remove('hidden');
                    
                    // Auto redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = data.redirect || APP_BASE_URL + '/home';
                    }, 2000);
                } else {
                    if (data.errors) {
                        const firstError = Object.values(data.errors)[0][0];
                        showError(firstError);
                    } else {
                        showError(data.message || 'Registration failed');
                    }
                }
            } catch (error) {
                console.error(error);
                showError('An error occurred. Please try again.');
            } finally {
                btn.disabled = false;
                btnText.textContent = 'Create account';
                btnIcon.classList.remove('hidden');
                btnSpinner.classList.add('hidden');
            }
        }
    </script>
</body>
</html>