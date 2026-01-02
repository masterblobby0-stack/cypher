{{-- resources/views/landing/sections/faq.blade.php --}}
<section id="faq" class="py-20 bg-white">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-4">
                Frequently Asked Questions
            </h2>
            <p class="text-lg text-slate-600">
                Got questions? We've got answers.
            </p>
        </div>

        <div class="space-y-4" x-data="{ open: 1 }">
            {{-- FAQ 1 --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <button @click="open = open === 1 ? null : 1" class="w-full flex items-center justify-between p-4 text-left bg-white hover:bg-slate-50 transition-colors">
                    <span class="font-medium text-slate-900">What routers does Radiax support?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform" :class="{ 'rotate-180': open === 1 }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open === 1" x-collapse class="px-4 pb-4 text-slate-600">
                    Radiax Billing supports MikroTik routers with PPPoE, Hotspot, and Simple Queue configurations. We also support RADIUS authentication for other compatible devices.
                </div>
            </div>

            {{-- FAQ 2 --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <button @click="open = open === 2 ? null : 2" class="w-full flex items-center justify-between p-4 text-left bg-white hover:bg-slate-50 transition-colors">
                    <span class="font-medium text-slate-900">How does M-Pesa integration work?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform" :class="{ 'rotate-180': open === 2 }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open === 2" x-collapse class="px-4 pb-4 text-slate-600">
                    Payments are automatically matched to customer accounts using our Daraja API integration. Customers can pay via STK Push, Paybill, or Till Number, and their accounts are activated instantly.
                </div>
            </div>

            {{-- FAQ 3 --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <button @click="open = open === 3 ? null : 3" class="w-full flex items-center justify-between p-4 text-left bg-white hover:bg-slate-50 transition-colors">
                    <span class="font-medium text-slate-900">Is there a free trial?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform" :class="{ 'rotate-180': open === 3 }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open === 3" x-collapse class="px-4 pb-4 text-slate-600">
                    Yes! We offer a 14-day free trial with full access to all features. No credit card required to start.
                </div>
            </div>

            {{-- FAQ 4 --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <button @click="open = open === 4 ? null : 4" class="w-full flex items-center justify-between p-4 text-left bg-white hover:bg-slate-50 transition-colors">
                    <span class="font-medium text-slate-900">Can I import existing customers?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform" :class="{ 'rotate-180': open === 4 }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open === 4" x-collapse class="px-4 pb-4 text-slate-600">
                    Absolutely! You can import customers via CSV file or directly from your MikroTik router's PPP secrets. Our import wizard makes migration easy.
                </div>
            </div>

            {{-- FAQ 5 --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <button @click="open = open === 5 ? null : 5" class="w-full flex items-center justify-between p-4 text-left bg-white hover:bg-slate-50 transition-colors">
                    <span class="font-medium text-slate-900">What payment methods do you accept?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform" :class="{ 'rotate-180': open === 5 }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open === 5" x-collapse class="px-4 pb-4 text-slate-600">
                    We accept M-Pesa for your subscription payments. Your customers can pay via M-Pesa, Airtel Money, and other mobile money platforms depending on your plan.
                </div>
            </div>
        </div>
    </div>
</section>
