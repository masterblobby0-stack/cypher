@props(['uid' => uniqid()])
<form action="{{ route('plans.store') }}" method="POST" x-data="planForm()">
    @csrf
    @if (\Auth::user()->type == 'super admin')
    <div class="space-y-4">
        {{-- Basic Info Section --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-label for="name_{{ $uid }}" class="text-sm mb-1.5">Plan Name *</x-label>
                <x-input type="text" name="name" id="name_{{ $uid }}" required placeholder="e.g. Basic Plan" />
            </div>
            
            <div>
                <x-label for="pricing_type_{{ $uid }}" class="text-sm mb-1.5">Pricing Type *</x-label>
                <select name="pricing_type" id="pricing_type_{{ $uid }}" x-model="pricingType" 
                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <option value="fixed">Fixed Price (Flat Monthly Fee)</option>
                    <option value="hybrid">Hybrid (PPPoE + Hotspot Commission)</option>
                </select>
            </div>
        </div>

        {{-- Fixed Price Section --}}
        <div x-show="pricingType === 'fixed'" x-transition class="p-4 bg-blue-500/10 border border-blue-500/20 rounded-lg">
            <div class="flex items-center gap-2 mb-3">
                <x-lucide-credit-card class="h-4 w-4 text-blue-600" />
                <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400">Fixed Pricing</h4>
            </div>
            <div class="max-w-xs">
                <x-label for="price_{{ $uid }}" class="text-sm mb-1.5">Monthly Price (KSH) *</x-label>
                <x-input type="number" step="0.01" name="price" id="price_{{ $uid }}" placeholder="e.g. 5000" />
                <p class="text-[10px] text-muted-foreground mt-1">Same amount billed every 30 days</p>
            </div>
        </div>

        {{-- Hybrid Pricing Section --}}
        <div x-show="pricingType === 'hybrid'" x-transition class="space-y-4">
            {{-- PPPoE Pricing --}}
            <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-lg">
                <div class="flex items-center gap-2 mb-3">
                    <x-lucide-router class="h-4 w-4 text-emerald-600" />
                    <h4 class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">PPPoE Pricing (Flat Rate by Tier)</h4>
                </div>
                <p class="text-[11px] text-muted-foreground mb-3">
                    Clients are charged at a flat rate based on which tier they fall into. Example: 150 clients in Tier 2 = 150 × Tier 2 Rate.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <x-label class="text-[11px] mb-1">Tier 1 Rate (KSH/client) *</x-label>
                        <x-input type="number" step="0.01" name="pppoe_rate_tier1" value="23" />
                        <p class="text-[10px] text-muted-foreground mt-1">For 0 to Tier 1 Limit</p>
                    </div>
                    <div>
                        <x-label class="text-[11px] mb-1">Tier 2 Rate (KSH/client) *</x-label>
                        <x-input type="number" step="0.01" name="pppoe_rate_tier2" value="20" />
                        <p class="text-[10px] text-muted-foreground mt-1">For Tier 1 Limit to Tier 2 Limit</p>
                    </div>
                    <div>
                        <x-label class="text-[11px] mb-1">Tier 3 Rate (KSH/client)</x-label>
                        <x-input type="number" step="0.01" name="pppoe_rate_tier3" value="15" />
                        <p class="text-[10px] text-muted-foreground mt-1">For above Tier 2 Limit</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                    <div>
                        <x-label class="text-[11px] mb-1">Tier 1 Limit *</x-label>
                        <x-input type="number" name="pppoe_tier1_limit" value="100" />
                        <p class="text-[10px] text-muted-foreground mt-1">Max clients for Tier 1 rate</p>
                    </div>
                    <div>
                        <x-label class="text-[11px] mb-1">Tier 2 Limit</x-label>
                        <x-input type="number" name="pppoe_tier2_limit" value="500" />
                        <p class="text-[10px] text-muted-foreground mt-1">Max clients for Tier 2 rate</p>
                    </div>
                </div>
            </div>

            {{-- Hotspot Commission --}}
            <div class="p-4 bg-purple-500/10 border border-purple-500/20 rounded-lg">
                <div class="flex items-center gap-2 mb-3">
                    <x-lucide-wifi class="h-4 w-4 text-purple-600" />
                    <h4 class="text-sm font-semibold text-purple-700 dark:text-purple-400">Hotspot Commission</h4>
                </div>
                <div class="max-w-xs">
                    <x-label class="text-[11px] mb-1">Commission Percentage (%) *</x-label>
                    <x-input type="number" step="0.01" name="hotspot_percentage" value="5" />
                    <p class="text-[10px] text-muted-foreground mt-1">Percentage of monthly hotspot sales (minimum KSH 500)</p>
                </div>
            </div>
        </div>

        {{-- Plan Settings --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-label for="duration_{{ $uid }}" class="text-sm mb-1.5">Plan Duration *</x-label>
                <select name="duration" id="duration_{{ $uid }}" required
                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <option value="">Select Duration</option>
                    @foreach ($arrDuration as $key => $Duration)
                        <option value="{{ $key }}">{{ $Duration }}</option>
                    @endforeach
                </select>
            </div>
            
            <div>
                <x-label for="max_customers_{{ $uid }}" class="text-sm mb-1.5">Maximum Customers *</x-label>
                <x-input type="number" name="max_customers" id="max_customers_{{ $uid }}" value="-1" required />
                <p class="text-[10px] text-muted-foreground mt-1">Use -1 for unlimited</p>
            </div>
        </div>

        {{-- Trial & Invoice Settings --}}
        <div class="p-4 bg-amber-500/10 border border-amber-500/20 rounded-lg">
            <div class="flex items-center gap-2 mb-3">
                <x-lucide-settings class="h-4 w-4 text-amber-600" />
                <h4 class="text-sm font-semibold text-amber-700 dark:text-amber-400">Trial & Invoice Settings</h4>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <x-label class="text-[11px] mb-1">Trial Days</x-label>
                    <x-input type="number" name="trial_days" value="7" min="0" />
                    <p class="text-[10px] text-muted-foreground mt-1">0 = no trial</p>
                </div>
                <div>
                    <x-label class="text-[11px] mb-1">Setup Fee (KSH)</x-label>
                    <x-input type="number" step="0.01" name="initial_fee" value="0" min="0" />
                    <p class="text-[10px] text-muted-foreground mt-1">One-time fee</p>
                </div>
                <div>
                    <x-label class="text-[11px] mb-1">Max Unpaid Invoices</x-label>
                    <x-input type="number" name="max_unpaid_invoices" value="3" min="1" />
                    <p class="text-[10px] text-muted-foreground mt-1">Before suspend</p>
                </div>
                <div>
                    <x-label class="text-[11px] mb-1">Grace Period (Days)</x-label>
                    <x-input type="number" name="grace_period_days" value="7" min="1" />
                    <p class="text-[10px] text-muted-foreground mt-1">Payment deadline</p>
                </div>
            </div>
        </div>

        {{-- Pricing Examples --}}
        <div class="p-4 bg-muted/50 rounded-lg">
            <div class="flex items-center gap-2 mb-2">
                <x-lucide-lightbulb class="h-4 w-4 text-primary" />
                <h4 class="text-sm font-semibold text-foreground">Pricing Examples</h4>
            </div>
            
            <div x-show="pricingType === 'fixed'" class="text-[11px] text-muted-foreground">
                <p><strong>Fixed Price:</strong> Company pays a flat monthly fee regardless of usage.</p>
                <p class="mt-1">Example: KSH 5,000 every 30 days</p>
            </div>
            
            <div x-show="pricingType === 'hybrid'" class="text-[11px] text-muted-foreground">
                <p><strong>Hybrid Pricing (Flat Rate by Tier):</strong></p>
                <ul class="mt-2 space-y-1 list-disc list-inside">
                    <li><strong>Tier System:</strong> 50 clients = 50 × Tier 1 Rate; 150 clients = 150 × Tier 2 Rate</li>
                    <li><strong>PPPoE Example:</strong> 150 clients at Tier 2 (KSH 20) = 150 × 20 = KSH 3,000</li>
                    <li><strong>Hotspot:</strong> 5% of KSH 50,000 sales = KSH 2,500 (min KSH 500)</li>
                    <li><strong>Total:</strong> KSH 3,000 + KSH 2,500 = KSH 5,500/month</li>
                </ul>
            </div>
        </div>

        {{-- Company Lifecycle Info --}}
        <div class="p-4 bg-blue-500/10 border border-blue-500/20 rounded-lg">
            <div class="flex items-center gap-2 mb-2">
                <x-lucide-info class="h-4 w-4 text-blue-600" />
                <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400">Company Billing Lifecycle</h4>
            </div>
            <ol class="text-[11px] text-muted-foreground space-y-1 list-decimal list-inside">
                <li><strong>Registration:</strong> Company starts with trial period (configurable days)</li>
                <li><strong>Trial Ends:</strong> Initial invoice generated (setup fee + first month)</li>
                <li><strong>Account Suspended:</strong> If initial invoice not paid within grace period</li>
                <li><strong>Active:</strong> After payment, company is activated with 30-day billing cycle</li>
                <li><strong>Monthly Invoices:</strong> Generated automatically every 30 days</li>
                <li><strong>Auto-Suspend:</strong> After X unpaid invoices (configurable)</li>
            </ol>
        </div>
    </div>
    @endif
    
    <div class="mt-4 flex justify-end gap-2">
        <x-button type="submit">
            <x-lucide-plus class="h-4 w-4 mr-2" />
            Create Plan
        </x-button>
    </div>
</form>

<script>
function planForm() {
    return {
        pricingType: 'fixed'
    }
}
</script>