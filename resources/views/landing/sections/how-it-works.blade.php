{{-- resources/views/landing/sections/how-it-works.blade.php --}}
<section class="py-20 bg-slate-900 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold mb-4">
                Get Started in Minutes
            </h2>
            <p class="text-lg text-slate-400 max-w-2xl mx-auto">
                Setting up Radiax Billing is simple. Follow these easy steps and start managing your ISP like a pro.
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            {{-- Step 1 --}}
            <div class="text-center">
                <div class="w-16 h-16 rounded-full bg-blue-600 text-white text-2xl font-bold flex items-center justify-center mx-auto mb-6">
                    1
                </div>
                <h3 class="text-xl font-semibold mb-3">Create Account</h3>
                <p class="text-slate-400">Sign up for free and set up your company profile in less than 2 minutes.</p>
            </div>

            {{-- Step 2 --}}
            <div class="text-center">
                <div class="w-16 h-16 rounded-full bg-blue-600 text-white text-2xl font-bold flex items-center justify-center mx-auto mb-6">
                    2
                </div>
                <h3 class="text-xl font-semibold mb-3">Connect Router</h3>
                <p class="text-slate-400">Add your MikroTik router using our setup wizard. It takes just a few clicks.</p>
            </div>

            {{-- Step 3 --}}
            <div class="text-center">
                <div class="w-16 h-16 rounded-full bg-blue-600 text-white text-2xl font-bold flex items-center justify-center mx-auto mb-6">
                    3
                </div>
                <h3 class="text-xl font-semibold mb-3">Start Billing</h3>
                <p class="text-slate-400">Add customers, create packages, and start collecting payments automatically.</p>
            </div>
        </div>

        <div class="text-center mt-12">
            <a href="https://auth.radiaxisp.com/register/company" class="inline-flex items-center justify-center h-12 px-8 text-base font-medium text-slate-900 bg-white rounded-xl hover:bg-slate-100 transition-colors">
                Get Started Free
                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </div>
    </div>
</section>
