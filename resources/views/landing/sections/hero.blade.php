{{-- resources/views/landing/sections/hero.blade.php --}}
<section class="relative pt-32 pb-20 lg:pt-40 lg:pb-32 hero-gradient overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            {{-- Content --}}
            <div class="text-center lg:text-left">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-100 text-orange-700 text-xs font-medium mb-6">
                    <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse"></span>
                    Trusted by 500+ ISPs across Africa
                </div>
                
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold leading-tight mb-6">
                    The Complete
                    <span class="gradient-text">ISP Billing</span>
                    Solution
                </h1>
                
                <p class="text-lg text-slate-600 mb-8 max-w-xl mx-auto lg:mx-0">
                    Automate your billing, manage customers effortlessly, and grow your internet service business with Radiax Billing - built specifically for African ISPs.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start mb-8">
                    <a href="https://auth.radiaxisp.com/register/company" class="inline-flex items-center justify-center h-12 px-6 text-base font-medium text-white bg-orange-500 rounded-xl hover:bg-orange-600 shadow-lg shadow-orange-500/25 transition-all hover:shadow-xl btn-orange-glow">
                        Start Free Trial
                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                    <a href="https://demo.radiaxisp.com" class="inline-flex items-center justify-center h-12 px-6 text-base font-medium text-slate-700 bg-slate-100 rounded-xl hover:bg-slate-200 transition-colors">
                        <svg class="w-5 h-5 mr-2 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        View Live Demo
                    </a>
                </div>
                
            </div>
            
            {{-- Hero Image --}}
            <div class="relative">
                <div class="relative z-10">
                    <img src="{{ asset('images/dashboard-preview.png') }}" alt="Radiax Billing Dashboard Preview" class="rounded-2xl shadow-2xl border border-slate-200" loading="lazy">
                </div>
                <div class="absolute -top-4 -right-4 w-72 h-72 bg-orange-500/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-4 -left-4 w-72 h-72 bg-orange-300/10 rounded-full blur-3xl"></div>
            </div>
        </div>
    </div>
</section>