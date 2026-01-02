<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Code - {{ config('variables.templateName') }}</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="icon" type="image/png" href="/assets/images/favicon.ico">
    
    @vite(['resources/css/luvi-ui.css', 'resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        [x-cloak] { display: none !important; }
        
        /* OTP Input styling */
        .otp-input {
            letter-spacing: 1em;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 600;
            font-family: ui-monospace, SFMono-Regular, "SF Mono", Menlo, Monaco, Consolas, monospace;
        }
        
        .otp-input::placeholder {
            letter-spacing: 0.5em;
        }
    </style>
</head>
<body class="min-h-screen bg-background font-sans antialiased">
    
    <div x-data="{ 
        darkMode: localStorage.getItem('darkMode') === 'true',
        loading: false,
        resendLoading: false,
        cooldown: 0,
        otp: '',
        init() {
            // Start cooldown timer if needed
            this.startCooldownFromStorage();
        },
        startCooldownFromStorage() {
            const savedCooldown = localStorage.getItem('otpCooldown');
            if (savedCooldown) {
                const remaining = Math.floor((parseInt(savedCooldown) - Date.now()) / 1000);
                if (remaining > 0) {
                    this.startCooldown(remaining);
                } else {
                    localStorage.removeItem('otpCooldown');
                }
            }
        },
        startCooldown(seconds) {
            this.cooldown = seconds;
            localStorage.setItem('otpCooldown', Date.now() + (seconds * 1000));
            
            const interval = setInterval(() => {
                this.cooldown--;
                if (this.cooldown <= 0) {
                    clearInterval(interval);
                    localStorage.removeItem('otpCooldown');
                }
            }, 1000);
        },
        formatOtp(value) {
            return value.replace(/\D/g, '').substring(0, 6);
        },
        async resendOtp() {
            if (this.cooldown > 0 || this.resendLoading) return;
            
            this.resendLoading = true;
            
            try {
                const response = await fetch('{{ route('auth.password.resend-otp') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.startCooldown(60);
                    // Show success notification
                    this.showNotification('success', data.message);
                } else {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        this.showNotification('error', data.message);
                        if (data.retry_after) {
                            this.startCooldown(data.retry_after);
                        }
                    }
                }
            } catch (error) {
                this.showNotification('error', 'Failed to resend code. Please try again.');
            } finally {
                this.resendLoading = false;
            }
        },
        showNotification(type, message) {
            // Simple alert for now - you can replace with toast
            alert(message);
        }
    }" x-init="init()" class="min-h-screen">
    
        {{-- Background Pattern --}}
        <div class="fixed inset-0 -z-10">
            <div class="absolute inset-0 bg-gradient-to-br from-primary/5 via-background to-background"></div>
            <div class="absolute top-0 right-0 w-1/2 h-1/2 bg-gradient-to-bl from-primary/10 to-transparent rounded-full blur-3xl"></div>
            <div class="absolute bottom-0 left-0 w-1/3 h-1/3 bg-gradient-to-tr from-primary/10 to-transparent rounded-full blur-3xl"></div>
        </div>

        {{-- Theme Toggle --}}
        <button 
            type="button"
            x-on:click="darkMode = !darkMode"
            class="fixed top-4 right-4 z-50 p-2 rounded-lg bg-card border border-border hover:bg-accent transition-colors"
        >
            <template x-if="darkMode">
                <x-lucide-sun class="h-5 w-5 text-foreground" />
            </template>
            <template x-if="!darkMode">
                <x-lucide-moon class="h-5 w-5 text-foreground" />
            </template>
        </button>

        {{-- Main Content --}}
        <main class="min-h-screen flex items-center justify-center p-4 pb-20">
            <div class="w-full max-w-md">

                {{-- Verify OTP Card --}}
                <x-card>
                    <x-card.header class="text-center pb-2">
                        <div class="mx-auto w-12 h-12 bg-green-500/10 rounded-full flex items-center justify-center mb-4">
                            <x-lucide-smartphone class="h-6 w-6 text-green-500" />
                        </div>
                        <x-card.title class="text-xl">Check your WhatsApp</x-card.title>
                        <x-card.description>
                            We sent a 6-digit code to<br>
                            <span class="font-medium text-foreground">{{ $maskedPhone ?? '****' }}</span>
                        </x-card.description>
                    </x-card.header>
                    
                    <x-card.content class="pt-4">
                        {{-- Success Message --}}
                        @if (session('status'))
                        <div class="mb-4 p-3 rounded-lg bg-green-500/10 border border-green-500/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-check-circle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-green-500">
                                    {{ session('status') }}
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- Error Messages --}}
                        @if ($errors->any())
                        <div class="mb-4 p-3 rounded-lg bg-destructive/10 border border-destructive/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-alert-circle class="h-4 w-4 text-destructive mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-destructive">
                                    @foreach ($errors->all() as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- OTP Form --}}
                        <form action="{{ route('auth.password.verify-otp.submit') }}" method="POST" x-on:submit="loading = true" id="otpForm">
                            @csrf
                            
                            {{-- OTP Input --}}
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-foreground mb-1.5 text-center">Verification Code</label>
                                <div class="relative">
                                    <input 
                                        type="text"
                                        name="otp" 
                                        x-model="otp"
                                        x-on:input="otp = formatOtp($event.target.value); if(otp.length === 6) { loading = true; $el.closest('form').submit(); }"
                                        class="flex h-14 w-full rounded-md border border-input bg-background px-3 py-2 ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 otp-input"
                                        placeholder="000000"
                                        maxlength="6"
                                        inputmode="numeric"
                                        autocomplete="one-time-code"
                                        required
                                        autofocus
                                    />
                                </div>
                                <p class="text-xs text-muted-foreground text-center mt-2">Enter the 6-digit code from WhatsApp</p>
                            </div>

                            {{-- Submit Button --}}
                            <x-button type="submit" class="w-full h-10" x-bind:disabled="loading || otp.length < 6">
                                <template x-if="!loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-shield-check class="h-4 w-4" />
                                        Verify Code
                                    </span>
                                </template>
                                <template x-if="loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                                        Verifying...
                                    </span>
                                </template>
                            </x-button>
                        </form>

                        {{-- Resend Section --}}
                        <div class="mt-6 text-center">
                            <p class="text-sm text-muted-foreground mb-2">Didn't receive the code?</p>
                            
                            {{-- Resend Button --}}
                            <button 
                                type="button"
                                x-on:click="resendOtp()"
                                x-bind:disabled="cooldown > 0 || resendLoading"
                                class="inline-flex items-center justify-center gap-2 text-sm font-medium text-primary hover:text-primary/80 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <template x-if="resendLoading">
                                    <span class="flex items-center gap-2">
                                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                                        Sending...
                                    </span>
                                </template>
                                <template x-if="!resendLoading && cooldown > 0">
                                    <span class="flex items-center gap-2">
                                        <x-lucide-clock class="h-4 w-4" />
                                        Resend in <span x-text="cooldown"></span>s
                                    </span>
                                </template>
                                <template x-if="!resendLoading && cooldown <= 0">
                                    <span class="flex items-center gap-2">
                                        <x-lucide-refresh-cw class="h-4 w-4" />
                                        Resend Code
                                    </span>
                                </template>
                            </button>
                        </div>
                    </x-card.content>

                    <x-card.footer class="flex-col gap-4 pt-0">
                        {{-- Change Email Link --}}
                        <a href="{{ route('auth.password.request') }}" class="flex items-center justify-center gap-2 text-sm text-muted-foreground hover:text-foreground transition-colors">
                            <x-lucide-arrow-left class="h-4 w-4" />
                            Use different email
                        </a>
                    </x-card.footer>
                </x-card>

                {{-- Help Text --}}
                <p class="text-center text-xs text-muted-foreground mt-6 px-4">
                    Make sure to check your WhatsApp messages. The code expires in 15 minutes.
                </p>
            </div>
        </main>

    </div>
</body>
</html>