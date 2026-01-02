@php
    $colorClasses = [
        'emerald' => ['bg' => 'bg-emerald-500/10', 'text' => 'text-emerald-500', 'border' => 'border-emerald-200 dark:border-emerald-800'],
        'blue' => ['bg' => 'bg-blue-500/10', 'text' => 'text-blue-500', 'border' => 'border-blue-200 dark:border-blue-800'],
        'indigo' => ['bg' => 'bg-indigo-500/10', 'text' => 'text-indigo-500', 'border' => 'border-indigo-200 dark:border-indigo-800'],
        'orange' => ['bg' => 'bg-orange-500/10', 'text' => 'text-orange-500', 'border' => 'border-orange-200 dark:border-orange-800'],
        'purple' => ['bg' => 'bg-purple-500/10', 'text' => 'text-purple-500', 'border' => 'border-purple-200 dark:border-purple-800'],
        'green' => ['bg' => 'bg-green-500/10', 'text' => 'text-green-500', 'border' => 'border-green-200 dark:border-green-800'],
    ];
    $colors = $colorClasses[$color] ?? $colorClasses['blue'];
    
    $iconMap = [
        'landmark' => 'landmark',
        'receipt' => 'receipt',
        'wallet' => 'wallet',
        'store' => 'store',
        'account_balance' => 'landmark',
        'receipt_long' => 'receipt',
        'account_balance_wallet' => 'wallet',
        'point_of_sale' => 'store',
    ];
    $lucideIcon = $iconMap[$icon] ?? 'credit-card';
@endphp

<x-card class="overflow-hidden" x-data="{ expanded: false }">
    {{-- Header --}}
    <div 
        class="flex items-center justify-between p-3 cursor-pointer hover:bg-muted/50 transition-colors"
        @click="expanded = !expanded"
    >
        <div class="flex items-center gap-3">
            <div class="p-2 rounded-lg {{ $colors['bg'] }}">
                @switch($lucideIcon)
                    @case('landmark')
                        <x-lucide-landmark class="h-4 w-4 {{ $colors['text'] }}" />
                        @break
                    @case('receipt')
                        <x-lucide-receipt class="h-4 w-4 {{ $colors['text'] }}" />
                        @break
                    @case('wallet')
                        <x-lucide-wallet class="h-4 w-4 {{ $colors['text'] }}" />
                        @break
                    @case('store')
                        <x-lucide-store class="h-4 w-4 {{ $colors['text'] }}" />
                        @break
                    @default
                        <x-lucide-credit-card class="h-4 w-4 {{ $colors['text'] }}" />
                @endswitch
            </div>
            <span class="text-[11px] font-medium text-foreground">{{ $title }}</span>
        </div>
        <div class="flex items-center gap-3">
            {{-- Toggle Switch --}}
            <div @click.stop>
                <x-switch 
                    name="is_{{ $id }}_enabled" 
                    id="is_{{ $id }}_enabled"
                    :checked="$enabled"
                />
            </div>
            {{-- Expand Icon --}}
            <x-lucide-chevron-down 
                class="h-4 w-4 text-muted-foreground transition-transform duration-200"
                x-bind:class="{ 'rotate-180': expanded }"
            />
        </div>
    </div>

    {{-- Content --}}
    <div 
        x-show="expanded" 
        x-collapse
        class="border-t border-border"
    >
        <div class="p-3 bg-muted/30">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($fields as $field)
                    <x-form.item>
                        <x-form.label class="text-[10px] text-muted-foreground">{{ $field['label'] }}</x-form.label>
                        
                        @if($field['type'] === 'select')
                            <x-select name="{{ $field['name'] }}" class="h-8 text-[11px]">
                                @foreach($field['options'] as $value => $label)
                                    <option value="{{ $value }}" {{ ($field['value'] ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </x-select>
                        @elseif($field['type'] === 'switch')
                            <div class="pt-1">
                                <x-switch 
                                    name="{{ $field['name'] }}" 
                                    id="{{ $field['name'] }}_{{ $id }}"
                                    :checked="($field['value'] ?? 'off') == 'on'"
                                />
                            </div>
                        @elseif($field['type'] === 'password')
                            <div class="relative" x-data="{ show: false }">
                                <x-input 
                                    x-bind:type="show ? 'text' : 'password'" 
                                    name="{{ $field['name'] }}" 
                                    value="{{ $field['value'] ?? '' }}" 
                                    class="h-8 text-[11px] pr-8"
                                    placeholder="{{ $field['placeholder'] ?? '' }}"
                                />
                                <button 
                                    type="button" 
                                    @click="show = !show"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                >
                                    <x-lucide-eye x-show="!show" class="h-3.5 w-3.5" />
                                    <x-lucide-eye-off x-show="show" x-cloak class="h-3.5 w-3.5" />
                                </button> 
                            </div>
                        @else
                            <x-input 
                                type="{{ $field['type'] }}" 
                                name="{{ $field['name'] }}" 
                                value="{{ $field['value'] ?? '' }}" 
                                class="h-8 text-[11px]"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                            />
                        @endif
                    </x-form.item>
                @endforeach
            </div>
            
            @if(!empty($extra))
                <div class="mt-3">
                    {!! $extra !!}
                </div>
            @endif
        </div>
    </div>
</x-card>