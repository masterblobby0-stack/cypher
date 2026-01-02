@extends('layouts.app')

@section('content')
<div class="space-y-4 max-w-5xl mx-auto">
    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('sms.credits.index') }}" class="p-2 rounded-lg hover:bg-muted">
                <x-lucide-arrow-left class="h-4 w-4" />
            </a>
            <div>
                <h1 class="text-base font-bold">Buy SMS Credits</h1>
                <p class="text-[11px] text-muted-foreground">Purchase credits at Ksh 0.40/SMS or less with bulk discounts</p>
            </div>
        </div>
    </x-card>

    {{-- Current Balance --}}
    <x-card class="p-4 border-emerald-200 dark:border-emerald-800 bg-gradient-to-r from-emerald-50 to-emerald-100 dark:from-emerald-500/10 dark:to-emerald-500/5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-xl bg-emerald-500/20">
                    <x-lucide-wallet class="h-6 w-6 text-emerald-600" />
                </div>
                <div>
                    <p class="text-[11px] text-emerald-700 dark:text-emerald-300 font-medium">Current Balance</p>
                    <p class="text-2xl font-bold text-emerald-600">{{ number_format($smsCredit->credits) }} <span class="text-sm font-normal">SMS</span></p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-[10px] text-muted-foreground">Value</p>
                <p class="font-semibold text-lg">Ksh {{ number_format($smsCredit->credits * 0.40) }}</p>
            </div>
        </div>
    </x-card>

    {{-- Pricing Info --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="p-3 rounded-lg bg-muted/50 text-center">
            <p class="text-[10px] text-muted-foreground">Base Rate</p>
            <p class="font-bold">Ksh 0.40</p>
            <p class="text-[10px] text-muted-foreground">per SMS</p>
        </div>
        <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-500/10 text-center">
            <p class="text-[10px] text-blue-600">1,000+ SMS</p>
            <p class="font-bold text-blue-600">Ksh 0.38</p>
            <p class="text-[10px] text-blue-500">+ 2% bonus</p>
        </div>
        <div class="p-3 rounded-lg bg-purple-50 dark:bg-purple-500/10 text-center">
            <p class="text-[10px] text-purple-600">5,000+ SMS</p>
            <p class="font-bold text-purple-600">Ksh 0.36</p>
            <p class="text-[10px] text-purple-500">+ 10% bonus</p>
        </div>
        <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-center">
            <p class="text-[10px] text-emerald-600">10,000+ SMS</p>
            <p class="font-bold text-emerald-600">Ksh 0.35</p>
            <p class="text-[10px] text-emerald-500">+ 15% bonus</p>
        </div>
    </div>

    {{-- Packages --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        @foreach($packages as $package)
        <div class="relative">
            @if($package['popular'] ?? false)
            <div class="absolute -top-2 left-1/2 -translate-x-1/2 z-10">
                <span class="px-3 py-1 rounded-full bg-primary text-primary-foreground text-[10px] font-bold">MOST POPULAR</span>
            </div>
            @endif
            @if($package['best_value'] ?? false)
            <div class="absolute -top-2 left-1/2 -translate-x-1/2 z-10">
                <span class="px-3 py-1 rounded-full bg-emerald-500 text-white text-[10px] font-bold">BEST VALUE</span>
            </div>
            @endif
            
            <x-card class="h-full hover:border-primary transition-all cursor-pointer package-card {{ ($package['popular'] ?? false) || ($package['best_value'] ?? false) ? 'border-2 border-primary pt-4' : '' }}" 
                onclick="selectPackage({{ $package['credits'] }}, {{ $package['price'] }}, {{ $package['bonus'] }})">
                
                @if($package['bonus'] > 0)
                <div class="absolute top-2 right-2">
                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 text-[10px] font-medium">
                        +{{ number_format($package['bonus']) }} FREE
                    </span>
                </div>
                @endif

                <x-card.content class="p-4 text-center">
                    <p class="text-[11px] text-muted-foreground mb-1">{{ $package['label'] }}</p>
                    <p class="text-3xl font-bold mb-1">{{ number_format($package['credits']) }}</p>
                    <p class="text-[11px] text-muted-foreground mb-3">SMS Credits</p>
                    
                    <div class="py-3 border-y border-dashed mb-3">
                        <p class="text-2xl font-bold text-primary">Ksh {{ number_format($package['price']) }}</p>
                        @if($package['bonus'] > 0)
                        <p class="text-[11px] text-emerald-600 font-medium">
                            Total: {{ number_format($package['credits'] + $package['bonus']) }} SMS
                        </p>
                        @endif
                    </div>

                    <div class="flex items-center justify-center gap-2 text-[11px]">
                        <span class="text-muted-foreground">Effective:</span>
                        <span class="font-semibold">Ksh {{ number_format($package['effective_rate'], 2) }}/SMS</span>
                        @if($package['effective_rate'] < 0.40)
                        <span class="text-emerald-600">({{ round((0.40 - $package['effective_rate']) / 0.40 * 100) }}% off)</span>
                        @endif
                    </div>
                </x-card.content>
            </x-card>
        </div>
        @endforeach
    </div>

    {{-- Custom Amount --}}
    <x-card>
        <x-card.header class="pb-2">
            <x-card.title class="text-sm">Custom Amount</x-card.title>
            <x-card.description class="text-[11px]">Enter any amount (minimum 100 SMS)</x-card.description>
        </x-card.header>
        <x-card.content>
            <form action="{{ route('sms.credits.process') }}" method="POST" id="purchase-form">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <x-form.label class="text-[11px]">SMS Credits</x-form.label>
                        <x-input type="number" name="credits" id="credits-input" min="100" step="50" value="250" 
                            class="h-10 text-lg font-semibold" onchange="updatePrice()" oninput="updatePrice()" />
                    </div>
                    <div>
                        <x-form.label class="text-[11px]">Price</x-form.label>
                        <div class="h-10 px-3 flex items-center rounded-md border bg-muted/50 font-bold text-lg">
                            Ksh <span id="total-price" class="ml-1">100</span>
                        </div>
                    </div>
                    <div>
                        <x-form.label class="text-[11px]">Bonus</x-form.label>
                        <div class="h-10 px-3 flex items-center rounded-md border bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 font-semibold">
                            +<span id="bonus-amount">0</span> SMS
                        </div>
                    </div>
                    <div>
                        <x-form.label class="text-[11px]">Payment Method</x-form.label>
                        <x-select name="payment_method" class="h-10">
                            <option value="balance">Account Balance (Ksh {{ number_format(Auth::user()->balance ?? 0) }})</option>
                            <option value="mpesa" disabled>M-Pesa (Coming Soon)</option>
                        </x-select>
                    </div>
                </div>
                
                <div class="mt-4 p-3 rounded-lg bg-muted/50 flex items-center justify-between">
                    <div class="text-[11px]">
                        <span class="text-muted-foreground">Total SMS:</span>
                        <span class="font-bold text-lg ml-2" id="total-sms">250</span>
                        <span class="text-muted-foreground ml-3">Effective Rate:</span>
                        <span class="font-semibold ml-1">Ksh <span id="effective-rate">0.40</span>/SMS</span>
                        <span class="text-emerald-600 ml-2" id="savings-badge"></span>
                    </div>
                    <x-button type="submit" class="px-8">
                        <x-lucide-shopping-cart class="h-4 w-4 mr-2" />
                        Purchase Now
                    </x-button>
                </div>
            </form>
        </x-card.content>
    </x-card>
</div>

<script>
const pricingTiers = [
    { min: 10000, rate: 0.35, bonus: 15 },
    { min: 5000, rate: 0.36, bonus: 10 },
    { min: 2500, rate: 0.37, bonus: 5 },
    { min: 1000, rate: 0.38, bonus: 2 },
    { min: 500, rate: 0.39, bonus: 0 },
    { min: 0, rate: 0.40, bonus: 0 },
];

function selectPackage(credits, price, bonus) {
    document.getElementById('credits-input').value = credits;
    updatePrice();
    
    // Highlight selected card
    document.querySelectorAll('.package-card').forEach(card => {
        card.classList.remove('ring-2', 'ring-primary', 'ring-offset-2');
    });
    event.currentTarget.closest('.package-card').classList.add('ring-2', 'ring-primary', 'ring-offset-2');
}

function updatePrice() {
    const credits = Math.max(100, parseInt(document.getElementById('credits-input').value) || 0);
    
    // Find applicable tier
    let tier = pricingTiers.find(t => credits >= t.min) || pricingTiers[pricingTiers.length - 1];
    
    const price = Math.round(credits * tier.rate);
    const bonus = Math.round(credits * (tier.bonus / 100));
    const totalSms = credits + bonus;
    const effectiveRate = (price / totalSms).toFixed(2);
    const savings = Math.round((0.40 - effectiveRate) / 0.40 * 100);
    
    document.getElementById('total-price').textContent = price.toLocaleString();
    document.getElementById('bonus-amount').textContent = bonus.toLocaleString();
    document.getElementById('total-sms').textContent = totalSms.toLocaleString();
    document.getElementById('effective-rate').textContent = effectiveRate;
    
    const savingsBadge = document.getElementById('savings-badge');
    if (savings > 0) {
        savingsBadge.textContent = `(${savings}% savings)`;
        savingsBadge.classList.remove('hidden');
    } else {
        savingsBadge.textContent = '';
    }
}

// Initialize on load
updatePrice();
</script>
@endsection
