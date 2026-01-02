{{-- resources/views/landing/partials/navigation.blade.php --}}
<nav class="fixed top-0 left-0 right-0 z-50 bg-white/90 backdrop-blur-lg border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            {{-- Logo --}}
            <a href="https://radiaxisp.com" class="flex items-center gap-2">
                <span class="text-xl font-bold text-slate-900">Radiax<span class="text-orange-500">Billing</span></span>
            </a>
            
            {{-- Desktop Menu --}}
            <div class="hidden lg:flex items-center gap-8">
                <a href="https://radiaxisp.com/features" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">Features</a>
                <a href="https://radiaxisp.com/pricing" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">Pricing</a>
                <a href="https://radiaxisp.com/about" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">About</a>
                <a href="https://radiaxisp.com/blog" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">Blog</a>
                <a href="https://radiaxisp.com/contact" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">Contact</a>
            </div>
            
            {{-- CTA Buttons --}}
            <div class="hidden lg:flex items-center gap-3">
                <a href="https://demo.radiaxisp.com" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">
                    Try Demo
                </a>
                <a href="https://auth.radiaxisp.com/login" class="text-sm font-medium text-slate-600 hover:text-orange-500 transition-colors">
                    Login
                </a>
                <a href="https://auth.radiaxisp.com/register/company" class="inline-flex items-center justify-center h-9 px-4 text-sm font-medium text-white bg-orange-500 rounded-lg hover:bg-orange-600 transition-colors btn-orange-glow">
                    Get Started Free
                </a>
            </div>
            
            {{-- Mobile Menu Button --}}
            <button @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 rounded-lg hover:bg-slate-100" aria-label="Toggle menu">
                <svg x-show="!mobileMenu" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-show="mobileMenu" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>
    
    {{-- Mobile Menu --}}
    <div x-show="mobileMenu" x-cloak x-transition class="lg:hidden bg-white border-t border-slate-200">
        <div class="px-4 py-4 space-y-3">
            <a href="https://radiaxisp.com/features" class="block text-sm font-medium text-slate-600 hover:text-orange-500">Features</a>
            <a href="https://radiaxisp.com/pricing" class="block text-sm font-medium text-slate-600 hover:text-orange-500">Pricing</a>
            <a href="https://radiaxisp.com/about" class="block text-sm font-medium text-slate-600 hover:text-orange-500">About</a>
            <a href="https://radiaxisp.com/blog" class="block text-sm font-medium text-slate-600 hover:text-orange-500">Blog</a>
            <a href="https://radiaxisp.com/contact" class="block text-sm font-medium text-slate-600 hover:text-orange-500">Contact</a>
            <div class="pt-3 border-t border-slate-200 space-y-2">
                <a href="https://demo.radiaxisp.com" class="block text-sm font-medium text-slate-600">Try Demo</a>
                <a href="https://auth.radiaxisp.com/login" class="block text-sm font-medium text-slate-600">Login</a>
                <a href="https://auth.radiaxisp.com/register/company" class="block w-full text-center py-2.5 text-sm font-medium text-white bg-orange-500 rounded-lg hover:bg-orange-600">Get Started Free</a>
            </div>
        </div>
    </div>
</nav>