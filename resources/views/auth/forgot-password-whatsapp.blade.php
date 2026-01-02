<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password - {{ config('variables.templateName') }}</title>
    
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
    </style>
</head>
<body class="min-h-screen bg-background font-sans antialiased">
    
    <div x-data="{ 
        darkMode: localStorage.getItem('darkMode') === 'true',
        loading: false
    }" x-init="
        $watch('darkMode', val => {
            localStorage.setItem('darkMode', val);
            document.documentElement.classList.toggle('dark', val);
        });
        if (darkMode) document.documentElement.classList.add('dark');
    " class="min-h-screen">
    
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

                {{-- Forgot Password Card --}}
                <x-card>
                    <x-card.header class="text-center pb-2">
                        <div class="mx-auto w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mb-4">
                            <x-lucide-key-round class="h-6 w-6 text-primary" />
                        </div>
                        <x-card.title class="text-xl">Forgot Password?</x-card.title>
                        <x-card.description>Enter your email and we'll send a verification code to your WhatsApp</x-card.description>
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

                        {{-- Info Box --}}
                        <div class="mb-6 p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-smartphone class="h-4 w-4 text-blue-500 mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-blue-500">
                                    We'll send a 6-digit verification code to the WhatsApp number linked to your account.
                                </div>
                            </div>
                        </div>

                        {{-- Forgot Password Form --}}
                        <form action="{{ route('auth.password.email') }}" method="POST" x-on:submit="loading = true">
                            @csrf
                            
                            {{-- Email Field --}}
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-foreground mb-1.5">Email address</label>
                                <div class="relative">
                                    <x-lucide-mail class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                                    <x-input 
                                        type="email" 
                                        name="email" 
                                        value="{{ old('email') }}" 
                                        class="pl-10 h-10"
                                        placeholder="you@example.com"
                                        required
                                        autofocus
                                    />
                                </div>
                            </div>

                            {{-- Submit Button --}}
                            <x-button type="submit" class="w-full h-10" x-bind:disabled="loading">
                                <template x-if="!loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-send class="h-4 w-4" />
                                        Send Verification Code
                                    </span>
                                </template>
                                <template x-if="loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                                        Sending...
                                    </span>
                                </template>
                            </x-button>
                        </form>
                    </x-card.content>

                    <x-card.footer class="flex-col gap-4 pt-0">
                        {{-- Back to Login Link --}}
                        <a href="{{ route('auth.login') }}" class="flex items-center justify-center gap-2 text-sm text-muted-foreground hover:text-foreground transition-colors">
                            <x-lucide-arrow-left class="h-4 w-4" />
                            Back to Sign In
                        </a>
                    </x-card.footer>
                </x-card>

                {{-- Help Text --}}
                <p class="text-center text-xs text-muted-foreground mt-6 px-4">
                    Don't have access to your WhatsApp? 
                    <a href="/contact" class="underline hover:text-foreground">Contact Support</a>
                </p>
            </div>
        </main>

    </div>
</body>
</html>