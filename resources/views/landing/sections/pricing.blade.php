{{-- resources/views/landing/sections/pricing.blade.php --}}
<section id="pricing" class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-4">
                Pay Only For What You Use
            </h2>
            <p class="text-lg text-slate-600 max-w-2xl mx-auto">
                No fixed monthly fees. Start free, scale as you grow.
            </p>
        </div>

        {{-- Main Grid: Pricing Cards Left, Calculator Right --}}
        <div class="grid lg:grid-cols-5 gap-8 items-start">
            
            {{-- Left: Pricing Cards (3 cols) --}}
            <div class="lg:col-span-3 space-y-4">
                {{-- Hotspot Card --}}
                <div class="rounded-2xl border-2 border-orange-200 bg-gradient-to-r from-orange-50 to-white p-6 hover:border-orange-400 transition-all">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Hotspot / Voucher</h3>
                                <p class="text-sm text-slate-500">WiFi hotspots & voucher sales</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-3xl font-bold text-orange-600">2%</div>
                            <div class="text-sm text-slate-500">of revenue</div>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-orange-100">
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1 text-xs bg-orange-100 text-orange-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                Unlimited vouchers
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs bg-orange-100 text-orange-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                Custom portal
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs bg-orange-100 text-orange-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                M-Pesa auto-connect
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs bg-orange-100 text-orange-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                Unlimited sites
                            </span>
                        </div>
                    </div>
                </div>

                {{-- PPPoE Card --}}
                <div class="rounded-2xl border-2 border-green-200 bg-gradient-to-r from-green-50 to-white p-6 hover:border-green-400 transition-all">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-xl bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">PPPoE / Home Internet</h3>
                                <p class="text-sm text-slate-500">Fixed home & business subscribers</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-3xl font-bold text-green-600">KES 20</div>
                            <div class="text-sm text-slate-500">per customer</div>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-green-100">
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1 text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                Auto billing
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                M-Pesa renewal
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                SMS alerts
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                Unlimited routers
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Everything Included --}}
                <div class="rounded-2xl bg-slate-50 p-6">
                    <h4 class="font-semibold text-slate-900 mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Everything Included - No Hidden Fees
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Unlimited Routers</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>M-Pesa Integration</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>MikroTik Support</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>SMS Notifications</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Reports & Analytics</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Captive Portal</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>24/7 Support</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Free Updates</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Calculator (2 cols) --}}
            <div class="lg:col-span-2" x-data="pricingCalculator()">
                <div class="sticky top-24 rounded-2xl bg-slate-900 p-6 text-white shadow-2xl">
                    {{-- Calculator Header --}}
                    <div class="text-center mb-6">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-orange-500/20 text-orange-400 mb-3">
                        </div>
                        <h3 class="text-xl font-bold">Pricing Calculator</h3>
                        <p class="text-sm text-slate-400">Estimate your monthly cost</p>
                    </div>

                    {{-- Inputs --}}
                    <div class="space-y-4 mb-6">
                        {{-- Hotspot Revenue --}}
                        <div>
                            <label class="flex items-center justify-between text-sm mb-2">
                                <span class="text-slate-300">Hotspot Revenue</span>
                                <span class="text-orange-400 font-medium">2%</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-sm">KES</span>
                                <input 
                                    type="number" 
                                    x-model="hotspotRevenue" 
                                    @input="calculate()"
                                    placeholder="100,000"
                                    class="w-full h-11 pl-12 pr-4 rounded-lg bg-slate-800 border border-slate-700 text-white placeholder-slate-500 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 focus:outline-none text-sm"
                                >
                            </div>
                        </div>

                        {{-- PPPoE Customers --}}
                        <div>
                            <label class="flex items-center justify-between text-sm mb-2">
                                <span class="text-slate-300">PPPoE Customers</span>
                                <span class="text-green-400 font-medium">KES 20 each</span>
                            </label>
                            <input 
                                type="number" 
                                x-model="pppoeCustomers" 
                                @input="calculate()"
                                placeholder="200"
                                class="w-full h-11 px-4 rounded-lg bg-slate-800 border border-slate-700 text-white placeholder-slate-500 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 focus:outline-none text-sm"
                            >
                        </div>
                    </div>

                    {{-- Results --}}
                    <div class="bg-slate-800/50 rounded-xl p-4 mb-6">
                        {{-- Breakdown --}}
                        <div class="space-y-3 mb-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-400 flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                                    Hotspot Fee
                                </span>
                                <span class="text-white font-medium">KES <span x-text="hotspotFee.toLocaleString()">0</span></span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-400 flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-green-500"></span>
                                    PPPoE Fee
                                </span>
                                <span class="text-white font-medium">KES <span x-text="pppoeFee.toLocaleString()">0</span></span>
                            </div>
                        </div>

                        {{-- Divider --}}
                        <div class="border-t border-slate-700 my-3"></div>

                        {{-- Total --}}
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300 font-medium">Total Monthly</span>
                            <span class="text-2xl font-bold text-orange-400">KES <span x-text="totalFee.toLocaleString()">0</span></span>
                        </div>

                        {{-- Percentage of Revenue --}}
                        <div x-show="totalRevenue > 0" x-cloak class="mt-3 pt-3 border-t border-slate-700">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500">Your estimated revenue</span>
                                <span class="text-slate-400">KES <span x-text="totalRevenue.toLocaleString()">0</span></span>
                            </div>
                            <div class="flex items-center justify-between text-xs mt-1">
                                <span class="text-slate-500">Radiax costs only</span>
                                <span class="text-green-400 font-medium"><span x-text="feePercentage">0</span>% of revenue</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- FAQ Row --}}
        <div class="mt-12 max-w-3xl mx-auto">
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="bg-slate-50 rounded-xl p-4">
                    <h4 class="font-semibold text-slate-900 text-sm mb-1">When am I billed?</h4>
                    <p class="text-xs text-slate-600">Monthly, based on previous month's activity. Pay via M-Pesa.</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-4">
                    <h4 class="font-semibold text-slate-900 text-sm mb-1">Is there a minimum fee?</h4>
                    <p class="text-xs text-slate-600">No minimums! Zero customers = zero cost.</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-4">
                    <h4 class="font-semibold text-slate-900 text-sm mb-1">Can I use both services?</h4>
                    <p class="text-xs text-slate-600">Yes! Run hotspot + PPPoE together. Each billed separately.</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-4">
                    <h4 class="font-semibold text-slate-900 text-sm mb-1">What's counted as PPPoE?</h4>
                    <p class="text-xs text-slate-600">Only active accounts. Suspended/expired are free.</p>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
function pricingCalculator() {
    return {
        hotspotRevenue: '',
        pppoeCustomers: '',
        hotspotFee: 0,
        pppoeFee: 0,
        totalFee: 0,
        totalRevenue: 0,
        feePercentage: '0.00',

        calculate() {
            const revenue = parseFloat(this.hotspotRevenue) || 0;
            const customers = parseInt(this.pppoeCustomers) || 0;
            
            // Calculate hotspot fee (2% of revenue)
            this.hotspotFee = Math.round(revenue * 0.02);
            
            // Calculate PPPoE fee (KES 20 per customer)
            this.pppoeFee = customers * 20;
            
            // Total fee
            this.totalFee = this.hotspotFee + this.pppoeFee;
            
            // Estimate total revenue (hotspot + avg 2000 KES per PPPoE customer)
            const estimatedPppoeRevenue = customers * 2000;
            this.totalRevenue = revenue + estimatedPppoeRevenue;
            
            // Calculate fee as percentage of total revenue
            if (this.totalRevenue > 0) {
                this.feePercentage = ((this.totalFee / this.totalRevenue) * 100).toFixed(1);
            } else {
                this.feePercentage = '0.0';
            }
        }
    }
}
</script>
@endpush