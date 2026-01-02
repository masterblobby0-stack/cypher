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
            <li class="text-foreground font-medium">Rewards</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-gift class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">NetPoints Rewards</h1>
                    <p class="text-[11px] text-muted-foreground">Create rewards that customers can redeem with their points</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('netpoints.index') }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-medium text-muted-foreground bg-muted/50 border border-border rounded-md hover:bg-muted transition-all">
                    <x-lucide-arrow-left class="h-3.5 w-3.5" />Back
                </a>
                
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                        <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />Create Reward
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-xl">
                        <x-dialog.header>
                            <x-dialog.title>Create New Reward</x-dialog.title>
                            <x-dialog.description>Define a reward that customers can redeem with their points</x-dialog.description>
                        </x-dialog.header>
                        
                        <form action="{{ route('netpoints.rewards.store') }}" method="POST" x-data="{ rewardType: 'account_credit' }">
                            @csrf
                            <div class="space-y-4 py-3">
                                {{-- Basic Info --}}
                                <div class="space-y-3">
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Reward Name <span class="text-red-500">*</span></x-label>
                                        <x-input type="text" name="name" required placeholder="e.g., 30 Minutes Free Time" class="h-8 text-[11px]" />
                                    </div>
                                    
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Description</x-label>
                                        <textarea name="description" rows="2" placeholder="Describe this reward..." class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none"></textarea>
                                    </div>
                                </div>

                                {{-- Type & Points --}}
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Reward Type <span class="text-red-500">*</span></x-label>
                                        <select name="type" x-model="rewardType" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                            @if($settings->enable_balance_rewards)
                                            <option value="account_credit">Points to KES (Credit)</option>
                                            @endif
                                            @if($settings->enable_time_rewards)
                                            <option value="time_extension">Points to Time</option>
                                            @endif
                                            @if($settings->enable_data_rewards)
                                            <option value="data_bonus">Points to Data</option>
                                            @endif
                                        </select>
                                    </div>
                                    
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Points Required <span class="text-red-500">*</span></x-label>
                                        <x-input type="number" name="points_required" required min="1" placeholder="100" class="h-8 text-[11px]" />
                                    </div>
                                </div>

                                {{-- Account Credit Fields --}}
                                <div x-show="rewardType === 'account_credit'" x-transition class="space-y-1">
                                    <x-label class="text-[10px]">Credit Amount (KES) <span class="text-red-500">*</span></x-label>
                                    <x-input type="number" name="value" min="0" step="0.01" placeholder="50" class="h-8 text-[11px]" />
                                </div>
                                
                                {{-- Time Extension Fields --}}
                                <div x-show="rewardType === 'time_extension'" x-transition class="grid grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Time Value <span class="text-red-500">*</span></x-label>
                                        <x-input type="number" name="time_value" min="1" placeholder="30" class="h-8 text-[11px]" />
                                    </div>
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Time Unit <span class="text-red-500">*</span></x-label>
                                        <select name="time_unit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                            <option value="minutes">Minutes</option>
                                            <option value="hours">Hours</option>
                                            <option value="days">Days</option>
                                        </select>
                                    </div>
                                </div>
                                
                                {{-- Data Bonus Fields --}}
                                <div x-show="rewardType === 'data_bonus'" x-transition class="grid grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Data Amount (MB) <span class="text-red-500">*</span></x-label>
                                        <x-input type="number" name="data_amount_mb" min="1" placeholder="500" class="h-8 text-[11px]" />
                                    </div>
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Credit Value (KES)</x-label>
                                        <x-input type="number" name="data_value" min="0" step="0.01" placeholder="Equivalent KES" class="h-8 text-[11px]" />
                                        <p class="text-[9px] text-muted-foreground">For account credit conversion</p>
                                    </div>
                                </div>

                                {{-- Additional Options --}}
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Usage Limit</x-label>
                                        <x-input type="number" name="usage_limit" min="1" placeholder="Unlimited" class="h-8 text-[11px]" />
                                        <p class="text-[9px] text-muted-foreground">Leave empty for unlimited</p>
                                    </div>
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Sort Order</x-label>
                                        <x-input type="number" name="sort_order" min="0" value="0" class="h-8 text-[11px]" />
                                        <p class="text-[9px] text-muted-foreground">Lower numbers first</p>
                                    </div>
                                </div>
                            </div>
                            
                            <x-dialog.footer>
                                <x-dialog.close variant="outline" class="h-8 text-[11px]">Cancel</x-dialog.close>
                                <x-button type="submit" size="sm" class="h-8 text-[11px]">
                                    <x-lucide-check class="h-3.5 w-3.5 mr-1" />Create Reward
                                </x-button>
                            </x-dialog.footer>
                        </form>
                    </x-dialog.content>
                </x-dialog>
            </div>
        </div>
    </x-card>

    {{-- Feature Status Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
        {{-- Points to KES --}}
        <x-card class="p-2.5 {{ $settings->enable_balance_rewards ? 'border-emerald-200 bg-emerald-50/50 dark:bg-emerald-900/10 dark:border-emerald-800' : '' }}">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md {{ $settings->enable_balance_rewards ? 'bg-emerald-100 dark:bg-emerald-900/30' : 'bg-muted' }}">
                    <x-lucide-wallet class="h-4 w-4 {{ $settings->enable_balance_rewards ? 'text-emerald-500' : 'text-muted-foreground' }}" />
                </div>
                <div>
                    <p class="text-[11px] font-medium {{ $settings->enable_balance_rewards ? 'text-emerald-700 dark:text-emerald-400' : 'text-muted-foreground' }}">Points to KES</p>
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded font-medium {{ $settings->enable_balance_rewards ? 'bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700' : 'bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600' }}">
                        {{ $settings->enable_balance_rewards ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
            </div>
        </x-card>
        
        {{-- Points to Time --}}
        <x-card class="p-2.5 {{ $settings->enable_time_rewards ? 'border-emerald-200 bg-emerald-50/50 dark:bg-emerald-900/10 dark:border-emerald-800' : '' }}">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md {{ $settings->enable_time_rewards ? 'bg-emerald-100 dark:bg-emerald-900/30' : 'bg-muted' }}">
                    <x-lucide-clock class="h-4 w-4 {{ $settings->enable_time_rewards ? 'text-emerald-500' : 'text-muted-foreground' }}" />
                </div>
                <div>
                    <p class="text-[11px] font-medium {{ $settings->enable_time_rewards ? 'text-emerald-700 dark:text-emerald-400' : 'text-muted-foreground' }}">Points to Time</p>
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded font-medium {{ $settings->enable_time_rewards ? 'bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700' : 'bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600' }}">
                        {{ $settings->enable_time_rewards ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
            </div>
        </x-card>
        
        {{-- Points to Data --}}
        <x-card class="p-2.5 {{ $settings->enable_data_rewards ? 'border-emerald-200 bg-emerald-50/50 dark:bg-emerald-900/10 dark:border-emerald-800' : '' }}">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md {{ $settings->enable_data_rewards ? 'bg-emerald-100 dark:bg-emerald-900/30' : 'bg-muted' }}">
                    <x-lucide-database class="h-4 w-4 {{ $settings->enable_data_rewards ? 'text-emerald-500' : 'text-muted-foreground' }}" />
                </div>
                <div>
                    <p class="text-[11px] font-medium {{ $settings->enable_data_rewards ? 'text-emerald-700 dark:text-emerald-400' : 'text-muted-foreground' }}">Points to Data</p>
                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded font-medium {{ $settings->enable_data_rewards ? 'bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700' : 'bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600' }}">
                        {{ $settings->enable_data_rewards ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Rewards Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @forelse($rewards as $reward)
        <x-card class="overflow-hidden">
            <div class="p-3 border-b border-border">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2">
                        @php
                            $typeStyles = [
                                'account_credit' => ['bg' => 'bg-emerald-500/10', 'icon' => 'wallet', 'color' => 'text-emerald-500'],
                                'time_extension' => ['bg' => 'bg-primary/10', 'icon' => 'clock', 'color' => 'text-primary'],
                                'data_bonus' => ['bg' => 'bg-blue-500/10', 'icon' => 'database', 'color' => 'text-blue-500'],
                            ];
                            $style = $typeStyles[$reward->type] ?? $typeStyles['account_credit'];
                        @endphp
                        <div class="p-2 rounded-lg {{ $style['bg'] }}">
                            @if($style['icon'] === 'wallet')
                                <x-lucide-wallet class="h-5 w-5 {{ $style['color'] }}" />
                            @elseif($style['icon'] === 'clock')
                                <x-lucide-clock class="h-5 w-5 {{ $style['color'] }}" />
                            @else
                                <x-lucide-database class="h-5 w-5 {{ $style['color'] }}" />
                            @endif
                        </div>
                        <div>
                            <h6 class="text-sm font-semibold text-foreground">{{ $reward->name }}</h6>
                            @if($reward->is_active)
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700 font-medium">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>Active
                                </span>
                            @else
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">Inactive</span>
                            @endif
                        </div>
                    </div>
                    
                    {{-- Actions Dropdown --}}
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" @click.outside="open = false" class="p-1.5 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground transition-colors">
                            <x-lucide-more-vertical class="h-4 w-4" />
                        </button>
                        <div x-show="open" x-transition x-cloak class="absolute right-0 mt-1 w-36 rounded-md border border-border bg-popover shadow-md z-10">
                            <div class="p-1">
                                <button onclick="editReward({{ $reward->id }})" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent">
                                    <x-lucide-pencil class="h-3 w-3 mr-2 text-muted-foreground" />Edit
                                </button>
                                <form action="{{ route('netpoints.rewards.delete', $reward->id) }}" method="POST" onsubmit="return confirm('Delete this reward?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-full flex items-center px-2 py-1.5 text-[11px] rounded-sm hover:bg-accent text-red-600">
                                        <x-lucide-trash-2 class="h-3 w-3 mr-2" />Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="p-3">
                @if($reward->description)
                <p class="text-[11px] text-muted-foreground mb-3">{{ $reward->description }}</p>
                @endif
                
                <div class="space-y-2">
                    <div class="flex items-center justify-between py-1.5 border-b border-border">
                        <span class="text-[10px] text-muted-foreground">Points Required</span>
                        <span class="text-[11px] font-semibold text-primary">{{ number_format($reward->points_required) }} pts</span>
                    </div>
                    
                    <div class="flex items-center justify-between py-1.5 border-b border-border">
                        <span class="text-[10px] text-muted-foreground">Type</span>
                        <span class="text-[11px] font-medium text-foreground">
                            @if($reward->type === 'account_credit') Account Credit
                            @elseif($reward->type === 'time_extension') Time Extension
                            @else Data Bonus @endif
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between py-1.5 border-b border-border">
                        <span class="text-[10px] text-muted-foreground">Value</span>
                        <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-primary/10 text-primary font-semibold">
                            {{ $reward->formatted_value }}
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between py-1.5">
                        <span class="text-[10px] text-muted-foreground">Times Redeemed</span>
                        <span class="text-[11px] text-foreground">
                            {{ $reward->times_redeemed }}{{ $reward->usage_limit ? '/' . $reward->usage_limit : '' }}
                            @if(!$reward->usage_limit)
                                <span class="text-[9px] text-muted-foreground ml-1">(unlimited)</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </x-card>
        @empty
        <div class="col-span-full">
            <x-card class="p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-14 h-14 rounded-full bg-muted flex items-center justify-center mb-3">
                        <x-lucide-gift class="h-7 w-7 text-muted-foreground" />
                    </div>
                    <h5 class="text-sm font-semibold text-foreground mb-1">No Rewards Yet</h5>
                    <p class="text-[11px] text-muted-foreground mb-4">Create your first reward to start engaging customers</p>
                    
                    <x-dialog>
                        <x-dialog.trigger class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />Create Reward
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-xl">
                            <x-dialog.header>
                                <x-dialog.title>Create New Reward</x-dialog.title>
                                <x-dialog.description>Define a reward that customers can redeem with their points</x-dialog.description>
                            </x-dialog.header>
                            
                            <form action="{{ route('netpoints.rewards.store') }}" method="POST" x-data="{ rewardType: 'account_credit' }">
                                @csrf
                                <div class="space-y-4 py-3">
                                    <div class="space-y-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Reward Name <span class="text-red-500">*</span></x-label>
                                            <x-input type="text" name="name" required placeholder="e.g., 30 Minutes Free Time" class="h-8 text-[11px]" />
                                        </div>
                                        
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Description</x-label>
                                            <textarea name="description" rows="2" placeholder="Describe this reward..." class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none"></textarea>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Reward Type <span class="text-red-500">*</span></x-label>
                                            <select name="type" x-model="rewardType" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                                @if($settings->enable_balance_rewards)
                                                <option value="account_credit">Points to KES (Credit)</option>
                                                @endif
                                                @if($settings->enable_time_rewards)
                                                <option value="time_extension">Points to Time</option>
                                                @endif
                                                @if($settings->enable_data_rewards)
                                                <option value="data_bonus">Points to Data</option>
                                                @endif
                                            </select>
                                        </div>
                                        
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Points Required <span class="text-red-500">*</span></x-label>
                                            <x-input type="number" name="points_required" required min="1" placeholder="100" class="h-8 text-[11px]" />
                                        </div>
                                    </div>

                                    <div x-show="rewardType === 'account_credit'" x-transition class="space-y-1">
                                        <x-label class="text-[10px]">Credit Amount (KES) <span class="text-red-500">*</span></x-label>
                                        <x-input type="number" name="value" min="0" step="0.01" placeholder="50" class="h-8 text-[11px]" />
                                    </div>
                                    
                                    <div x-show="rewardType === 'time_extension'" x-transition class="grid grid-cols-2 gap-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Time Value <span class="text-red-500">*</span></x-label>
                                            <x-input type="number" name="time_value" min="1" placeholder="30" class="h-8 text-[11px]" />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Time Unit <span class="text-red-500">*</span></x-label>
                                            <select name="time_unit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                                <option value="minutes">Minutes</option>
                                                <option value="hours">Hours</option>
                                                <option value="days">Days</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div x-show="rewardType === 'data_bonus'" x-transition class="grid grid-cols-2 gap-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Data Amount (MB) <span class="text-red-500">*</span></x-label>
                                            <x-input type="number" name="data_amount_mb" min="1" placeholder="500" class="h-8 text-[11px]" />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Credit Value (KES)</x-label>
                                            <x-input type="number" name="data_value" min="0" step="0.01" placeholder="Equivalent KES" class="h-8 text-[11px]" />
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Usage Limit</x-label>
                                            <x-input type="number" name="usage_limit" min="1" placeholder="Unlimited" class="h-8 text-[11px]" />
                                        </div>
                                        <div class="space-y-1">
                                            <x-label class="text-[10px]">Sort Order</x-label>
                                            <x-input type="number" name="sort_order" min="0" value="0" class="h-8 text-[11px]" />
                                        </div>
                                    </div>
                                </div>
                                
                                <x-dialog.footer>
                                    <x-dialog.close variant="outline" class="h-8 text-[11px]">Cancel</x-dialog.close>
                                    <x-button type="submit" size="sm" class="h-8 text-[11px]">
                                        <x-lucide-check class="h-3.5 w-3.5 mr-1" />Create Reward
                                    </x-button>
                                </x-dialog.footer>
                            </form>
                        </x-dialog.content>
                    </x-dialog>
                </div>
            </x-card>
        </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
function editReward(id) {
    // TODO: Implement edit functionality
    console.log('Edit reward:', id);
}
</script>
@endpush