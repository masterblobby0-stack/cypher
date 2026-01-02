<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In - {{ config('variables.templateName') }}</title>
    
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
        showPassword: false,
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
                
                {{-- Login Card --}}
                <x-card>
                    <x-card.header class="text-center pb-2">
                        <x-card.title class="text-xl">Welcome back</x-card.title>
                        <x-card.description>Enter your credentials to sign in to your account</x-card.description>
                    </x-card.header>
                    
                    <x-card.content class="pt-4">
                        
                        {{-- Success Messages --}}
                        @if (session('success'))
                        <div class="mb-4 p-3 rounded-lg bg-green-500/10 border border-green-500/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-check-circle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-green-500">
                                    {{ session('success') }}
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- Status Messages --}}
                        @if (session('status'))
                        <div class="mb-4 p-3 rounded-lg {{ str_contains(session('status'), 'success') || str_contains(session('status'), 'reset') ? 'bg-green-500/10 border-green-500/20' : 'bg-destructive/10 border-destructive/20' }} border">
                            <div class="flex items-start gap-2">
                                @if (str_contains(session('status'), 'success') || str_contains(session('status'), 'reset'))
                                    <x-lucide-check-circle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                    <div class="text-sm text-green-500">
                                        {{ session('status') }}
                                    </div>
                                @else
                                    <x-lucide-alert-circle class="h-4 w-4 text-destructive mt-0.5 flex-shrink-0" />
                                    <div class="text-sm text-destructive">
                                        {{ session('status') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- Error Messages from validation --}}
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

                        {{-- Generic Error Message --}}
                        @if (session('error'))
                        <div class="mb-4 p-3 rounded-lg bg-destructive/10 border border-destructive/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-alert-circle class="h-4 w-4 text-destructive mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-destructive">
                                    {{ session('error') }}
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- Warning Messages --}}
                        @if (session('warning'))
                        <div class="mb-4 p-3 rounded-lg bg-yellow-500/10 border border-yellow-500/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-alert-triangle class="h-4 w-4 text-yellow-500 mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-yellow-600 dark:text-yellow-400">
                                    {{ session('warning') }}
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- Info Messages --}}
                        @if (session('info'))
                        <div class="mb-4 p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                            <div class="flex items-start gap-2">
                                <x-lucide-info class="h-4 w-4 text-blue-500 mt-0.5 flex-shrink-0" />
                                <div class="text-sm text-blue-500">
                                    {{ session('info') }}
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- Social Login Buttons --}}
                        <div class="grid grid-cols-1 gap-3 mb-12">
                            <a href="{{ route('auth.google') }}" class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2">
                                <svg class="h-4 w-4 mr-2" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                </svg>
                                Continue with Google
                            </a>
                        </div>

                        {{-- Divider --}}
                        <div class="relative mb-6">
                            <div class="absolute inset-0 flex items-center">
                                <span class="w-full border-t border-border"></span>
                            </div>
                            <div class="relative flex justify-center text-xs uppercase">
                                <span class="bg-card px-2 text-muted-foreground">Or continue with email</span>
                            </div>
                        </div>

                        {{-- Login Form --}}
                        <form action="{{ route('auth.login') }}" method="POST" x-on:submit="loading = true">
                            @csrf
                            
                            {{-- Email Field - FIXED --}}
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-foreground mb-1.5">Email address</label>
                                <div class="relative">
                                    <x-lucide-mail class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                                    <x-input 
                                        type="email" 
                                        name="email" 
                                        value="{{ old('email') }}" 
                                        class="pl-10 h-10 {{ $errors->has('email') ? 'border-destructive' : '' }}"
                                        placeholder="you@example.com"
                                        required
                                        autofocus
                                    />
                                </div>
                                @error('email')
                                    <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Password Field - FIXED --}}
                            <div class="mb-4">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-sm font-medium text-foreground">Password</label>
                                    <a href="{{ route('auth.password.request') }}" class="text-xs text-primary hover:text-primary/80 transition-colors">
                                        Forgot password?
                                    </a>
                                </div>
                                <div class="relative">
                                    <x-lucide-lock class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                                    <input 
                                        x-bind:type="showPassword ? 'text' : 'password'"
                                        name="password" 
                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 pl-10 pr-10 {{ $errors->has('password') ? 'border-destructive' : '' }}"
                                        placeholder="Enter your password"
                                        required
                                    />
                                    <button 
                                        type="button" 
                                        x-on:click="showPassword = !showPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                                    >
                                        <template x-if="!showPassword">
                                            <x-lucide-eye class="h-4 w-4" />
                                        </template>
                                        <template x-if="showPassword">
                                            <x-lucide-eye-off class="h-4 w-4" />
                                        </template>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Remember Me --}}
                            <div class="flex items-center gap-2 mb-6">
                                <input 
                                    type="checkbox" 
                                    id="remember" 
                                    name="remember"
                                    {{ old('remember') ? 'checked' : '' }}
                                    class="h-4 w-4 rounded border-input text-primary focus:ring-primary focus:ring-offset-0"
                                />
                                <label for="remember" class="text-sm text-muted-foreground cursor-pointer">
                                    Remember me for 30 days
                                </label>
                            </div>

                            {{-- Submit Button --}}
                            <x-button type="submit" class="w-full h-10" x-bind:disabled="loading">
                                <template x-if="!loading">
                                    <span class="flex items-center justify-center gap-2">
                                        Sign In
                                        <x-lucide-arrow-right class="h-4 w-4" />
                                    </span>
                                </template>
                                <template x-if="loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                                        Signing in...
                                    </span>
                                </template>
                            </x-button>
                        </form>
                    </x-card.content>

                    <x-card.footer class="flex-col gap-4 pt-0">
                        {{-- Sign Up Link --}}
                        <p class="text-center text-sm text-muted-foreground">
                            Don't have an account? 
                            <a href="{{ route('auth.company.register') }}" class="font-medium text-primary hover:text-primary/80 transition-colors">
                                Create account
                            </a>
                        </p>
                    </x-card.footer>
                </x-card>

                {{-- Terms Notice --}}
                <p class="text-center text-xs text-muted-foreground mt-6 px-4">
                    By signing in, you agree to our 
                    <a href="/terms" class="underline hover:text-foreground">Terms of Service</a>
                    and
                    <a href="/privacy" class="underline hover:text-foreground">Privacy Policy</a>
                </p>
            </div>
        </main>

    </div>
</body>
</html>