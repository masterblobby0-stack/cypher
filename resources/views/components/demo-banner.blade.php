{{-- resources/views/components/demo-banner.blade.php --}}

@if(config('app.demo_mode'))
<div class="fixed top-0 left-0 right-0 z-[100]" id="demo-banner">
    {{-- Gradient Background with Animation --}}
    <div class="bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-3 py-2">
            <div class="flex items-center justify-between gap-3">
                {{-- Left Side - Demo Info --}}
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    {{-- Live Badge --}}
                    <div class="hidden sm:flex items-center gap-1.5 bg-white/20 backdrop-blur px-2.5 py-1 rounded-full text-xs font-semibold shrink-0">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                        </span>
                        LIVE DEMO
                    </div>
                    
                    {{-- Message --}}
                    <div class="flex items-center gap-2 text-sm truncate">
                        <x-lucide-sparkles class="h-4 w-4 text-yellow-300 shrink-0 hidden sm:block" />
                        <span class="text-white/90 truncate">
                            <span class="font-medium">Full access demo</span>
                            <span class="hidden md:inline text-white/70"> — Explore all features, data resets daily</span>
                        </span>
                    </div>
                </div>

                {{-- Right Side - Actions --}}
                <div class="flex items-center gap-2 shrink-0">
                    {{-- Credentials (hidden on mobile) --}}
                    <div class="hidden lg:flex items-center gap-1.5 text-xs text-white/70">
                        <x-lucide-key class="h-3.5 w-3.5" />
                        <code class="bg-black/20 px-1.5 py-0.5 rounded text-white/90 font-mono">demo@radiaxisp.com</code>
                        <span>/</span>
                        <code class="bg-black/20 px-1.5 py-0.5 rounded text-white/90 font-mono">demo1234</code>
                    </div>
                    
                    {{-- Divider --}}
                    <div class="hidden lg:block w-px h-5 bg-white/30"></div>
                    
                    {{-- Create Account Button --}}
                    <a href="https://auth.radiaxisp.com/register/company" 
                       class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-white text-purple-700 rounded-full text-xs font-bold hover:bg-purple-50 transition-all hover:scale-105 shadow-md hover:shadow-lg">
                        <x-lucide-user-plus class="h-3.5 w-3.5" />
                        <span>Create Account</span>
                    </a>
                    
                    {{-- Pricing Link --}}
                    <a href="https://radiaxisp.com/pricing" 
                       target="_blank"
                       class="hidden sm:inline-flex items-center gap-1 px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white rounded-full text-xs font-medium transition-all border border-white/20">
                        <x-lucide-credit-card class="h-3.5 w-3.5" />
                        <span>Pricing</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Subtle bottom shadow/glow --}}
    <div class="h-1 bg-gradient-to-b from-purple-600/20 to-transparent"></div>
</div>

{{-- Spacer to prevent content from hiding behind fixed banner --}}
<div class="h-12"></div>
@endif