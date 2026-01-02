<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password - {{ config('variables.templateName') }}</title>
    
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
        showConfirmPassword: false,
        loading: false,
        password: '',
        passwordConfirmation: '',
        get passwordStrength() {
            const p = this.password;
            if (!p) return { score: 0, label: '', color: '' };
            
            let score = 0;
            if (p.length >= 8) score++;
            if (p.length >= 12) score++;
            if (/[a-z]/.test(p)) score++;
            if (/[A-Z]/.test(p)) score++;
            if (/[0-9]/.test(p)) score++;
            if (/[^a-zA-Z0-9]/.test(p)) score++;
            
            if (score <= 2) return { score: 1, label: 'Weak', color: 'bg-red-500' };
            if (score <= 4) return { score: 2, label: 'Fair', color: 'bg-yellow-500' };
            if (score <= 5) return { score: 3, label: 'Good', color: 'bg-blue-500' };
            return { score: 4, label: 'Strong', color: 'bg-green-500' };
        },
        get passwordsMatch() {
            return this.password && this.passwordConfirmation && this.password === this.passwordConfirmation;
        },
        get hasLowercase() { return /[a-z]/.test(this.password); },
        get hasUppercase() { return /[A-Z]/.test(this.password); },
        get hasNumber() { return /[0-9]/.test(this.password); },
        get hasSpecial() { return /[^a-zA-Z0-9]/.test(this.password); },
        get hasMinLength() { return this.password.length >= 8; }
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

                {{-- Reset Password Card --}}
                <x-card>
                    <x-card.header class="text-center pb-2">
                        <div class="mx-auto w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mb-4">
                            <x-lucide-lock-keyhole class="h-6 w-6 text-primary" />
                        </div>
                        <x-card.title class="text-xl">Set New Password</x-card.title>
                        <x-card.description>
                            Create a new password for<br>
                            <span class="font-medium text-foreground">{{ $email ?? '' }}</span>
                        </x-card.description>
                    </x-card.header>
                    
                    <x-card.content class="pt-4">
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

                        {{-- Reset Password Form --}}
                        <form action="{{ route('auth.password.update') }}" method="POST" x-on:submit="loading = true">
                            @csrf
                            
                            {{-- New Password Field --}}
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-foreground mb-1.5">New Password</label>
                                <div class="relative">
                                    <x-lucide-lock class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                                    <input 
                                        x-model="password"
                                        x-bind:type="showPassword ? 'text' : 'password'"
                                        name="password" 
                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 pl-10 pr-10"
                                        placeholder="Create a strong password"
                                        required
                                        autofocus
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
                                
                                {{-- Password Strength Indicator --}}
                                <div x-show="password.length > 0" x-cloak class="mt-2">
                                    <div class="flex gap-1 mb-1">
                                        <div class="h-1 flex-1 rounded-full bg-muted overflow-hidden">
                                            <div class="h-full transition-all duration-300" 
                                                 x-bind:class="passwordStrength.score >= 1 ? passwordStrength.color : ''"
                                                 x-bind:style="'width: ' + (passwordStrength.score >= 1 ? '100%' : '0%')"></div>
                                        </div>
                                        <div class="h-1 flex-1 rounded-full bg-muted overflow-hidden">
                                            <div class="h-full transition-all duration-300" 
                                                 x-bind:class="passwordStrength.score >= 2 ? passwordStrength.color : ''"
                                                 x-bind:style="'width: ' + (passwordStrength.score >= 2 ? '100%' : '0%')"></div>
                                        </div>
                                        <div class="h-1 flex-1 rounded-full bg-muted overflow-hidden">
                                            <div class="h-full transition-all duration-300" 
                                                 x-bind:class="passwordStrength.score >= 3 ? passwordStrength.color : ''"
                                                 x-bind:style="'width: ' + (passwordStrength.score >= 3 ? '100%' : '0%')"></div>
                                        </div>
                                        <div class="h-1 flex-1 rounded-full bg-muted overflow-hidden">
                                            <div class="h-full transition-all duration-300" 
                                                 x-bind:class="passwordStrength.score >= 4 ? passwordStrength.color : ''"
                                                 x-bind:style="'width: ' + (passwordStrength.score >= 4 ? '100%' : '0%')"></div>
                                        </div>
                                    </div>
                                    <p class="text-xs" x-bind:class="{
                                        'text-red-500': passwordStrength.score === 1,
                                        'text-yellow-500': passwordStrength.score === 2,
                                        'text-blue-500': passwordStrength.score === 3,
                                        'text-green-500': passwordStrength.score === 4
                                    }">
                                        Password strength: <span x-text="passwordStrength.label"></span>
                                    </p>
                                </div>
                            </div>

                            {{-- Confirm Password Field --}}
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-foreground mb-1.5">Confirm Password</label>
                                <div class="relative">
                                    <x-lucide-lock class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                                    <input 
                                        x-model="passwordConfirmation"
                                        x-bind:type="showConfirmPassword ? 'text' : 'password'"
                                        name="password_confirmation" 
                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 pl-10 pr-10"
                                        placeholder="Confirm your password"
                                        required
                                    />
                                    <button 
                                        type="button" 
                                        x-on:click="showConfirmPassword = !showConfirmPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                                    >
                                        <template x-if="!showConfirmPassword">
                                            <x-lucide-eye class="h-4 w-4" />
                                        </template>
                                        <template x-if="showConfirmPassword">
                                            <x-lucide-eye-off class="h-4 w-4" />
                                        </template>
                                    </button>
                                </div>
                                
                                {{-- Password Match Indicator --}}
                                <div x-show="passwordConfirmation.length > 0" x-cloak class="mt-1">
                                    <template x-if="passwordsMatch">
                                        <p class="text-xs text-green-500 flex items-center gap-1">
                                            <x-lucide-check class="h-3 w-3" />
                                            Passwords match
                                        </p>
                                    </template>
                                    <template x-if="!passwordsMatch">
                                        <p class="text-xs text-red-500 flex items-center gap-1">
                                            <x-lucide-x class="h-3 w-3" />
                                            Passwords do not match
                                        </p>
                                    </template>
                                </div>
                            </div>

                            {{-- Password Requirements --}}
                            <div class="mb-6 p-3 rounded-lg bg-muted/50 border border-border">
                                <p class="text-xs font-medium text-foreground mb-2">Password must contain:</p>
                                <ul class="space-y-1">
                                    <li class="text-xs flex items-center gap-2" x-bind:class="hasMinLength ? 'text-green-500' : 'text-muted-foreground'">
                                        <template x-if="hasMinLength"><x-lucide-check class="h-3 w-3" /></template>
                                        <template x-if="!hasMinLength"><x-lucide-circle class="h-3 w-3" /></template>
                                        At least 8 characters
                                    </li>
                                    <li class="text-xs flex items-center gap-2" x-bind:class="hasUppercase ? 'text-green-500' : 'text-muted-foreground'">
                                        <template x-if="hasUppercase"><x-lucide-check class="h-3 w-3" /></template>
                                        <template x-if="!hasUppercase"><x-lucide-circle class="h-3 w-3" /></template>
                                        One uppercase letter (A-Z)
                                    </li>
                                    <li class="text-xs flex items-center gap-2" x-bind:class="hasLowercase ? 'text-green-500' : 'text-muted-foreground'">
                                        <template x-if="hasLowercase"><x-lucide-check class="h-3 w-3" /></template>
                                        <template x-if="!hasLowercase"><x-lucide-circle class="h-3 w-3" /></template>
                                        One lowercase letter (a-z)
                                    </li>
                                    <li class="text-xs flex items-center gap-2" x-bind:class="hasNumber ? 'text-green-500' : 'text-muted-foreground'">
                                        <template x-if="hasNumber"><x-lucide-check class="h-3 w-3" /></template>
                                        <template x-if="!hasNumber"><x-lucide-circle class="h-3 w-3" /></template>
                                        One number (0-9)
                                    </li>
                                    <li class="text-xs flex items-center gap-2" x-bind:class="hasSpecial ? 'text-green-500' : 'text-muted-foreground'">
                                        <template x-if="hasSpecial"><x-lucide-check class="h-3 w-3" /></template>
                                        <template x-if="!hasSpecial"><x-lucide-circle class="h-3 w-3" /></template>
                                        One special character (@$!%*?&)
                                    </li>
                                </ul>
                            </div>

                            {{-- Submit Button --}}
                            <x-button 
                                type="submit" 
                                class="w-full h-10" 
                                x-bind:disabled="loading || !passwordsMatch || !hasMinLength || !hasUppercase || !hasLowercase || !hasNumber || !hasSpecial"
                            >
                                <template x-if="!loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-check class="h-4 w-4" />
                                        Reset Password
                                    </span>
                                </template>
                                <template x-if="loading">
                                    <span class="flex items-center justify-center gap-2">
                                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                                        Resetting...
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

                {{-- Security Notice --}}
                <div class="mt-6 p-3 rounded-lg bg-muted/30 border border-border">
                    <div class="flex items-start gap-2">
                        <x-lucide-shield-check class="h-4 w-4 text-muted-foreground mt-0.5 flex-shrink-0" />
                        <p class="text-xs text-muted-foreground">
                            Your password is encrypted and securely stored. We'll never ask for your password via email or WhatsApp.
                        </p>
                    </div>
                </div>
            </div>
        </main>

    </div>
</body>
</html>