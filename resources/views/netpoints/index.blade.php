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
            <li class="text-foreground font-medium">NetPoints</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-award class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">NetPoints Dashboard</h1>
                    <p class="text-[11px] text-muted-foreground">Manage your customer rewards program</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('netpoints.settings') }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-medium text-muted-foreground bg-muted/50 border border-border rounded-md hover:bg-muted transition-all">
                    <x-lucide-settings class="h-3.5 w-3.5" />Settings
                </a>
                <a href="{{ route('netpoints.rewards') }}" 
                    class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
                    <x-lucide-gift class="h-3.5 w-3.5 mr-1.5" />Manage Rewards
                </a>
            </div>
        </div>
    </x-card>

    {{-- Status Badge (Disabled Warning) --}}
    @if(!$settings->is_enabled)
    <x-card class="p-3 border-amber-200 bg-amber-50/50 dark:bg-amber-900/10 dark:border-amber-800">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-amber-100 dark:bg-amber-900/30">
                <x-lucide-alert-triangle class="h-4 w-4 text-amber-600" />
            </div>
            <div>
                <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-400">NetPoints is currently disabled</p>
                <p class="text-[10px] text-amber-700/80 dark:text-amber-300/80 mt-0.5">Enable it in settings to start rewarding your customers.</p>
            </div>
        </div>
    </x-card>
    @endif

    {{-- Promo Banner --}}
    @if($settings->isPromoActive())
    <x-card class="p-3 bg-gradient-to-r from-primary to-purple-600 border-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-white/20">
                    <x-lucide-flame class="h-5 w-5 text-white" />
                </div>
                <div>
                    <h5 class="text-sm font-bold text-white flex items-center gap-1.5">
                        ?? Bonus Points Promotion Active!
                    </h5>
                    <p class="text-[11px] text-white/80 mt-0.5">{{ $settings->bonus_multiplier }}x points multiplier until {{ $settings->bonus_end_date->format('M d, Y') }}</p>
                </div>
            </div>
            <span class="px-3 py-1.5 bg-white/20 text-white rounded-full text-sm font-bold">
                {{ $settings->bonus_multiplier }}x
            </span>
        </div>
    </x-card>
    @endif

    {{-- Main Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-coins class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Issued</p>
                    <p class="text-sm font-bold text-foreground">{{ number_format($totalPointsIssued) }}</p>
                    <p class="text-[9px] text-muted-foreground">Points</p>
                </div>
            </div>
        </x-card>

        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-arrow-left-right class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Redeemed</p>
                    <p class="text-sm font-bold text-emerald-600">{{ number_format(abs($totalPointsRedeemed)) }}</p>
                    <p class="text-[9px] text-emerald-500">Points Used</p>
                </div>
            </div>
        </x-card>

        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-user-check class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active Members</p>
                    <p class="text-sm font-bold text-blue-600">{{ number_format($activeMembers) }}</p>
                    <p class="text-[9px] text-blue-500">Enrolled</p>
                </div>
            </div>
        </x-card>

        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-gift class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Redemptions</p>
                    <p class="text-sm font-bold text-amber-600">{{ number_format($totalRedemptions) }}</p>
                    <p class="text-[9px] text-amber-500">Total Claims</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Referral Stats (if enabled) --}}
    @if($settings->enable_referral_bonus)
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-user-plus class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Referrals</p>
                    <p class="text-sm font-bold text-purple-600">{{ number_format($totalReferrals) }}</p>
                    <p class="text-[9px] text-purple-500">Customers Referred</p>
                </div>
            </div>
        </x-card>

        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-pink-500/10">
                    <x-lucide-hand-coins class="h-4 w-4 text-pink-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Referral Points</p>
                    <p class="text-sm font-bold text-pink-600">{{ number_format($referralPointsAwarded) }}</p>
                    <p class="text-[9px] text-pink-500">Awarded</p>
                </div>
            </div>
        </x-card>
    </div>
    @endif

    {{-- Leaderboard & Rewards Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        {{-- Leaderboard --}}
        @if($settings->enable_leaderboard)
        <x-card>
            <div class="p-3 border-b border-border flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-amber-500/10">
                        <x-lucide-trophy class="h-4 w-4 text-amber-500" />
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold text-foreground">Leaderboard</h5>
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-muted text-muted-foreground font-medium">{{ ucfirst($settings->leaderboard_period) }}</span>
                    </div>
                </div>
                <a href="{{ route('netpoints.leaderboard') }}" class="text-[10px] text-primary hover:underline font-medium">View All</a>
            </div>
            <div class="p-3">
                @forelse($leaderboard->take(5) as $index => $entry)
                <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-border' : '' }}">
                    <div class="flex items-center gap-2">
                        @if($index === 0)
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-sm bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">??</span>
                        @elseif($index === 1)
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-sm bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300">??</span>
                        @elseif($index === 2)
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-sm bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400">??</span>
                        @else
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold bg-muted text-muted-foreground">{{ $index + 1 }}</span>
                        @endif
                        <div>
                            <a href="{{ route('netpoints.customer', $entry->customer_id) }}" class="text-[11px] font-medium text-foreground hover:text-primary">
                                {{ $entry->customer->fullname ?? 'Unknown' }}
                            </a>
                            <span class="block text-[9px] text-muted-foreground">{{ $entry->customer->account ?? '' }}</span>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-primary">{{ number_format($entry->lifetime_earned) }} pts</span>
                </div>
                @empty
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <div class="w-10 h-10 rounded-full bg-muted flex items-center justify-center mb-2">
                        <x-lucide-trophy class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="text-[11px] text-muted-foreground">No data yet</p>
                </div>
                @endforelse
            </div>
        </x-card>
        @endif

        {{-- Rewards Breakdown --}}
        <x-card>
            <div class="p-3 border-b border-border">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-blue-500/10">
                        <x-lucide-pie-chart class="h-4 w-4 text-blue-500" />
                    </div>
                    <h5 class="text-sm font-semibold text-foreground">Rewards Breakdown</h5>
                </div>
            </div>
            <div class="p-3">
                @php
                    $rewardTypes = [
                        'account_credit' => ['name' => 'Account Credits', 'icon' => 'wallet', 'color' => 'emerald'],
                        'time_extension' => ['name' => 'Time Extensions', 'icon' => 'clock', 'color' => 'primary'],
                        'data_bonus' => ['name' => 'Data Bonuses', 'icon' => 'database', 'color' => 'blue'],
                    ];
                @endphp
                
                @foreach($rewardTypes as $type => $config)
                    @php
                        $data = $rewardsByType[$type] ?? null;
                        $iconColors = [
                            'emerald' => 'text-emerald-500',
                            'primary' => 'text-primary',
                            'blue' => 'text-blue-500',
                        ];
                        $bgColors = [
                            'emerald' => 'bg-emerald-500/10',
                            'primary' => 'bg-primary/10',
                            'blue' => 'bg-blue-500/10',
                        ];
                    @endphp
                    <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-border' : '' }}">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md {{ $bgColors[$config['color']] }}">
                                @if($config['icon'] === 'wallet')
                                    <x-lucide-wallet class="h-3.5 w-3.5 {{ $iconColors[$config['color']] }}" />
                                @elseif($config['icon'] === 'clock')
                                    <x-lucide-clock class="h-3.5 w-3.5 {{ $iconColors[$config['color']] }}" />
                                @elseif($config['icon'] === 'database')
                                    <x-lucide-database class="h-3.5 w-3.5 {{ $iconColors[$config['color']] }}" />
                                @endif
                            </div>
                            <span class="text-[11px] font-medium text-foreground">{{ $config['name'] }}</span>
                        </div>
                        <div class="text-right">
                            <span class="block text-[11px] font-semibold text-foreground">{{ number_format($data->count ?? 0) }}</span>
                            <span class="text-[9px] text-muted-foreground">{{ number_format($data->points ?? 0) }} pts</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    {{-- Recent Transactions --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-history class="h-4 w-4 text-blue-500" />
                </div>
                <h5 class="text-sm font-semibold text-foreground">Recent Transactions</h5>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Customer</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Type</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Points</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Description</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($recentTransactions as $transaction)
                    <tr class="hover:bg-muted/30">
                        <td class="px-3 py-2">
                            <a href="{{ route('netpoints.customer', $transaction->customer_id) }}" class="font-medium text-foreground hover:text-primary">
                                {{ $transaction->customer->fullname ?? 'Unknown' }}
                            </a>
                        </td>
                        <td class="px-3 py-2">
                            @php
                                $typeStyles = [
                                    'earned' => 'bg-emerald-100 text-emerald-700 border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700',
                                    'redeemed' => 'bg-blue-100 text-blue-700 border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700',
                                    'bonus' => 'bg-amber-100 text-amber-700 border-amber-300 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-700',
                                    'expired' => 'bg-red-100 text-red-700 border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700',
                                    'adjustment' => 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600',
                                    'referral' => 'bg-purple-100 text-purple-700 border-purple-300 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-700',
                                    'new_client' => 'bg-pink-100 text-pink-700 border-pink-300 dark:bg-pink-900/30 dark:text-pink-400 dark:border-pink-700',
                                ];
                            @endphp
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded border font-medium {{ $typeStyles[$transaction->type] ?? 'bg-slate-100 text-slate-600 border-slate-300' }}">
                                {{ ucfirst(str_replace('_', ' ', $transaction->type)) }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            <span class="font-semibold {{ $transaction->points >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $transaction->points >= 0 ? '+' : '' }}{{ number_format($transaction->points) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-muted-foreground">{{ Str::limit($transaction->description, 40) }}</td>
                        <td class="px-3 py-2">
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-600 font-medium">
                                <x-lucide-clock class="h-2.5 w-2.5 mr-0.5" />{{ $transaction->created_at->diffForHumans() }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-3 py-8">
                            <div class="flex flex-col items-center justify-center text-center">
                                <div class="w-10 h-10 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-history class="h-5 w-5 text-muted-foreground" />
                                </div>
                                <p class="text-[11px] text-muted-foreground">No transactions yet</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
@endsection