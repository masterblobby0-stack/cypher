@extends('layouts.app')

@section('content')
<div class="space-y-3">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li>
                <a href="{{ route('netpoints.index') }}" class="text-muted-foreground hover:text-foreground">NetPoints</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Settings</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground">NetPoints Settings</h1>
            <p class="text-[11px] text-muted-foreground">Configure your rewards program</p>
        </div>
        <a href="{{ route('netpoints.index') }}" class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-medium rounded-md border border-input bg-background hover:bg-muted transition-colors">
            <x-lucide-arrow-left class="h-3.5 w-3.5" />
            Back to Dashboard
        </a>
    </div>

    {{-- Settings Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        {{-- General Settings Card --}}
        <x-card>
            <div class="p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-primary/10">
                        <x-lucide-settings class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">General Settings</h5>
                        <p class="text-[9px] text-muted-foreground">Core rewards configuration</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('netpoints.settings.update') }}" method="POST" class="p-3">
                @csrf
                <div class="space-y-3">
                    {{-- Enable/Disable Toggle --}}
                    <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 border border-border">
                        <div>
                            <p class="text-[11px] font-medium text-foreground">Enable NetPoints</p>
                            <p class="text-[9px] text-muted-foreground">Turn the rewards program on or off</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_enabled" value="1" {{ $settings->is_enabled ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-muted rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>

                    {{-- Points per Shilling --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Points per KES Spent</x-label>
                        <x-input 
                            type="number" 
                            name="points_per_shilling" 
                            value="{{ $settings->points_per_shilling }}" 
                            step="0.01" 
                            min="0.01" 
                            class="h-8 text-[11px]" 
                            required 
                        />
                        <p class="text-[9px] text-muted-foreground">e.g., 1 = customer earns 1 point per KES spent</p>
                    </div>

                    {{-- Redemption Rate --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Point Value (KES)</x-label>
                        <x-input 
                            type="number" 
                            name="redemption_rate" 
                            value="{{ $settings->redemption_rate }}" 
                            step="0.01" 
                            min="0.01" 
                            class="h-8 text-[11px]" 
                            required 
                        />
                        <p class="text-[9px] text-muted-foreground">e.g., 0.5 = 1 point is worth KES 0.50</p>
                    </div>

                    {{-- Minimum Redemption --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Minimum Points to Redeem</x-label>
                        <x-input 
                            type="number" 
                            name="min_redemption_points" 
                            value="{{ $settings->min_redemption_points }}" 
                            min="1" 
                            class="h-8 text-[11px]" 
                            required 
                        />
                    </div>

                    {{-- Expiry Days --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Points Expiry (Days)</x-label>
                        <x-input 
                            type="number" 
                            name="points_expiry_days" 
                            value="{{ $settings->points_expiry_days }}" 
                            min="1" 
                            placeholder="Leave empty for no expiry"
                            class="h-8 text-[11px]" 
                        />
                    </div>

                    {{-- Welcome Bonus --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Welcome Bonus Points</x-label>
                        <x-input 
                            type="number" 
                            name="welcome_bonus_points" 
                            value="{{ $settings->welcome_bonus_points }}" 
                            min="0" 
                            class="h-8 text-[11px]" 
                        />
                        <p class="text-[9px] text-muted-foreground">Points given to new customers on first purchase</p>
                    </div>

                    {{-- Award Options --}}
                    <div class="space-y-2 pt-2">
                        <p class="text-[10px] font-medium text-foreground">Award Options</p>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input 
                                type="checkbox" 
                                name="award_on_first_purchase" 
                                value="1" 
                                {{ $settings->award_on_first_purchase ? 'checked' : '' }} 
                                class="w-3.5 h-3.5 rounded border-input text-primary focus:ring-primary focus:ring-offset-0"
                            >
                            <span class="text-[11px] text-foreground">Award points on first purchase</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input 
                                type="checkbox" 
                                name="award_on_renewal" 
                                value="1" 
                                {{ $settings->award_on_renewal ? 'checked' : '' }} 
                                class="w-3.5 h-3.5 rounded border-input text-primary focus:ring-primary focus:ring-offset-0"
                            >
                            <span class="text-[11px] text-foreground">Award points on renewals</span>
                        </label>
                    </div>
                </div>

                <x-button type="submit" class="w-full mt-4 h-8 text-[11px]">
                    <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                    Save Settings
                </x-button>
            </form>
        </x-card>

        {{-- Bonus Promotion Card --}}
        <x-card>
            <div class="p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-amber-500/10">
                        <x-lucide-flame class="h-4 w-4 text-amber-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Bonus Promotion</h5>
                        <p class="text-[9px] text-muted-foreground">Run limited-time promotions</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('netpoints.settings.update') }}" method="POST" class="p-3">
                @csrf
                
                {{-- Info Banner --}}
                <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 mb-3">
                    <div class="flex items-start gap-2">
                        <x-lucide-lightbulb class="h-4 w-4 text-amber-600 flex-shrink-0 mt-0.5" />
                        <div>
                            <p class="text-[10px] font-medium text-amber-800 dark:text-amber-400">Boost engagement with multipliers</p>
                            <p class="text-[9px] text-amber-700 dark:text-amber-300 mt-0.5">Multiply points earned during a specific period</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    {{-- Bonus Multiplier --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Bonus Multiplier</x-label>
                        <x-input 
                            type="number" 
                            name="bonus_multiplier" 
                            value="{{ $settings->bonus_multiplier }}" 
                            step="0.1" 
                            min="1" 
                            max="10" 
                            class="h-8 text-[11px]" 
                        />
                        <p class="text-[9px] text-muted-foreground">e.g., 2 = Double points during promotion</p>
                    </div>

                    {{-- Start Date --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Start Date</x-label>
                        <x-input 
                            type="datetime-local" 
                            name="bonus_start_date" 
                            value="{{ $settings->bonus_start_date ? $settings->bonus_start_date->format('Y-m-d\TH:i') : '' }}" 
                            class="h-8 text-[11px]" 
                        />
                    </div>

                    {{-- End Date --}}
                    <div class="space-y-1">
                        <x-label class="text-[10px]">End Date</x-label>
                        <x-input 
                            type="datetime-local" 
                            name="bonus_end_date" 
                            value="{{ $settings->bonus_end_date ? $settings->bonus_end_date->format('Y-m-d\TH:i') : '' }}" 
                            class="h-8 text-[11px]" 
                        />
                    </div>

                    {{-- Active Promotion Status --}}
                    @if($settings->isPromoActive())
                    <div class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800">
                        <div class="flex items-center gap-2">
                            <x-lucide-check-circle class="h-4 w-4 text-emerald-600" />
                            <span class="text-[10px] font-medium text-emerald-700 dark:text-emerald-400">Promotion is currently active!</span>
                            <span class="inline-flex items-center text-[8px] px-1.5 py-0.5 rounded-full bg-emerald-500 text-white ml-auto animate-pulse">
                                LIVE
                            </span>
                        </div>
                    </div>
                    @endif
                </div>

                <x-button type="submit" class="w-full mt-4 h-8 text-[11px] bg-amber-500 hover:bg-amber-600">
                    <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                    Save Promotion
                </x-button>
            </form>
        </x-card>
    </div>

    {{-- Package Rules Card --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-package class="h-4 w-4 text-blue-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Package Point Rules</h5>
                        <p class="text-[9px] text-muted-foreground">Set custom point rules for specific packages</p>
                    </div>
                </div>
                <span class="text-[10px] px-2 py-1 rounded-md bg-muted text-muted-foreground">
                    {{ $packages->count() }} packages
                </span>
            </div>
        </div>

        <form action="{{ route('netpoints.package-rules.update') }}" method="POST">
            @csrf
            <div class="overflow-x-auto">
                <table class="w-full text-[11px]">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Price</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Base Points</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Bonus Points</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground">Multiplier</th>
                            <th class="px-3 py-2 text-center font-medium text-muted-foreground">Active</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($packages as $package)
                        @php
                            $rule = $packageRules[$package->id] ?? null;
                            $basePoints = (int) floor($package->price * $settings->points_per_shilling);
                        @endphp
                        <tr class="hover:bg-muted/30 transition-colors">
                            {{-- Package Name --}}
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="p-1.5 rounded-md bg-indigo-500/10">
                                        <x-lucide-wifi class="h-3.5 w-3.5 text-indigo-500" />
                                    </div>
                                    <div>
                                        <p class="font-medium text-foreground">{{ $package->name_plan }}</p>
                                        <span class="inline-flex items-center text-[8px] px-1 py-0.5 rounded bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                            {{ $package->type }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            {{-- Price --}}
                            <td class="px-3 py-2.5">
                                <span class="font-medium text-foreground">KES {{ number_format($package->price) }}</span>
                            </td>

                            {{-- Base Points --}}
                            <td class="px-3 py-2.5">
                                <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-primary/10 text-primary font-semibold">
                                    <x-lucide-star class="h-2.5 w-2.5 mr-1" />
                                    {{ number_format($basePoints) }} pts
                                </span>
                            </td>

                            {{-- Bonus Points Input --}}
                            <td class="px-3 py-2.5">
                                <x-input 
                                    type="number" 
                                    name="packages[{{ $package->id }}][bonus_points]" 
                                    value="{{ $rule->bonus_points ?? 0 }}" 
                                    min="0" 
                                    class="h-7 w-20 text-[10px]" 
                                />
                            </td>

                            {{-- Multiplier Input --}}
                            <td class="px-3 py-2.5">
                                <x-input 
                                    type="number" 
                                    name="packages[{{ $package->id }}][multiplier]" 
                                    value="{{ $rule->multiplier ?? 1.0 }}" 
                                    step="0.1" 
                                    min="0.1" 
                                    max="10" 
                                    class="h-7 w-16 text-[10px]" 
                                />
                            </td>

                            {{-- Active Toggle --}}
                            <td class="px-3 py-2.5 text-center">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input 
                                        type="checkbox" 
                                        name="packages[{{ $package->id }}][is_active]" 
                                        value="1" 
                                        {{ ($rule->is_active ?? true) ? 'checked' : '' }} 
                                        class="sr-only peer"
                                    >
                                    <div class="w-8 h-4 bg-muted rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-500"></div>
                                </label>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                        <x-lucide-package class="h-6 w-6 text-muted-foreground" />
                                    </div>
                                    <p class="text-muted-foreground text-[11px]">No packages found</p>
                                    <a href="{{ route('packages.create') }}" class="text-[10px] text-primary hover:underline mt-1">
                                        Create your first package
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($packages->count() > 0)
            <div class="p-3 border-t border-border bg-muted/30">
                <div class="flex items-center justify-between">
                    <p class="text-[9px] text-muted-foreground">
                        <x-lucide-info class="h-3 w-3 inline mr-1" />
                        Base points are calculated from global settings. Bonus points are added on top.
                    </p>
                    <x-button type="submit" size="sm" class="h-7 text-[10px] bg-blue-500 hover:bg-blue-600">
                        <x-lucide-save class="h-3 w-3 mr-1" />
                        Save Package Rules
                    </x-button>
                </div>
            </div>
            @endif
        </form>
    </x-card>

    {{-- Quick Reference Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-2 rounded-lg bg-purple-500/10 flex-shrink-0">
                <x-lucide-calculator class="h-5 w-5 text-purple-500" />
            </div>
            <div class="flex-1">
                <h6 class="text-[11px] font-semibold text-foreground mb-1">Points Calculation Example</h6>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[10px]">
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-muted-foreground">Customer pays</p>
                        <p class="font-semibold text-foreground">KES 1,000</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-muted-foreground">Points earned ({{ $settings->points_per_shilling }}x)</p>
                        <p class="font-semibold text-primary">{{ number_format(1000 * $settings->points_per_shilling) }} points</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50">
                        <p class="text-muted-foreground">Value (KES {{ $settings->redemption_rate }}/pt)</p>
                        <p class="font-semibold text-emerald-600">KES {{ number_format(1000 * $settings->points_per_shilling * $settings->redemption_rate) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
</div>
@endsection