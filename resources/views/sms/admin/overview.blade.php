@extends('layouts.app')

@section('content')
<div class="space-y-4">
    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-bar-chart-3 class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold">SMS Gateway Overview</h1>
                    <p class="text-[11px] text-muted-foreground">Monitor SMS usage and revenue across all ISPs</p>
                </div>
            </div>
        </div>
    </x-card>

    {{-- Gateway Balance Card --}}
    @if($gatewayBalance['success'] ?? false)
    <x-card class="border-blue-200 dark:border-blue-800 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-500/10 dark:to-indigo-500/10 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-xl bg-blue-500/20">
                    <x-lucide-radio-tower class="h-6 w-6 text-blue-600" />
                </div>
                <div>
                    <p class="text-[11px] text-blue-600 font-medium">BlessedTexts Gateway Balance</p>
                    <p class="text-2xl font-bold text-blue-700">Ksh {{ number_format($gatewayBalance['balance_kes'], 2) }}</p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-[10px] text-muted-foreground">Remaining SMS Capacity</p>
                <p class="text-xl font-bold">{{ number_format($gatewayBalance['sms_units']) }} SMS</p>
                <p class="text-[10px] text-muted-foreground">@ Ksh {{ $gatewayBalance['cost_per_unit'] }}/unit</p>
            </div>
        </div>
    </x-card>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <x-card class="p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] text-muted-foreground">Revenue</span>
                <x-lucide-trending-up class="h-4 w-4 text-emerald-500" />
            </div>
            <p class="text-xl font-bold text-emerald-600">Ksh {{ number_format($stats['revenue']) }}</p>
            <p class="text-[10px] text-muted-foreground">Total earned</p>
        </x-card>

        <x-card class="p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] text-muted-foreground">Cost</span>
                <x-lucide-trending-down class="h-4 w-4 text-red-500" />
            </div>
            <p class="text-xl font-bold text-red-600">Ksh {{ number_format($stats['cost']) }}</p>
            <p class="text-[10px] text-muted-foreground">@ Ksh 0.20/SMS</p>
        </x-card>

        <x-card class="p-4 border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-500/10">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] text-emerald-600">Profit</span>
                <x-lucide-piggy-bank class="h-4 w-4 text-emerald-500" />
            </div>
            <p class="text-xl font-bold text-emerald-600">Ksh {{ number_format($stats['profit']) }}</p>
            <p class="text-[10px] text-emerald-600">{{ $stats['profit_margin'] }}% margin</p>
        </x-card>

        <x-card class="p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] text-muted-foreground">SMS Sent</span>
                <x-lucide-send class="h-4 w-4 text-blue-500" />
            </div>
            <p class="text-xl font-bold">{{ number_format($stats['total_sms_sent']) }}</p>
            <p class="text-[10px] text-muted-foreground">Total delivered</p>
        </x-card>

        <x-card class="p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] text-muted-foreground">Failed</span>
                <x-lucide-x-circle class="h-4 w-4 text-red-500" />
            </div>
            <p class="text-xl font-bold text-red-600">{{ number_format($stats['total_sms_failed']) }}</p>
            <p class="text-[10px] text-muted-foreground">No charges applied</p>
        </x-card>

        <x-card class="p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] text-muted-foreground">Today</span>
                <x-lucide-calendar class="h-4 w-4 text-purple-500" />
            </div>
            <p class="text-xl font-bold">{{ number_format($todayStats['sms_sent']) }}</p>
            <p class="text-[10px] text-muted-foreground">Ksh {{ number_format($todayStats['revenue']) }} revenue</p>
        </x-card>
    </div>

    {{-- ISP Credits Table --}}
    <x-card>
        <x-card.header>
            <x-card.title class="text-sm">ISP SMS Credits</x-card.title>
            <x-card.description class="text-[11px]">All ISPs using Radiax SMS Gateway</x-card.description>
        </x-card.header>
        <x-card.content class="p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-[11px]">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="text-left p-3 font-medium">ISP</th>
                            <th class="text-right p-3 font-medium">Credits</th>
                            <th class="text-right p-3 font-medium">Rate</th>
                            <th class="text-right p-3 font-medium">Value</th>
                            <th class="text-center p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($isps as $isp)
                        <tr class="hover:bg-muted/30">
                            <td class="p-3">
                                <div class="font-medium">{{ $isp->user->name ?? 'Unknown' }}</div>
                                <div class="text-muted-foreground">{{ $isp->user->email ?? '' }}</div>
                            </td>
                            <td class="p-3 text-right">
                                <span class="font-bold {{ $isp->credits < 50 ? 'text-red-600' : 'text-emerald-600' }}">
                                    {{ number_format($isp->credits) }}
                                </span>
                                @if($isp->credits < 50)
                                <span class="text-[9px] text-red-500 block">Low balance</span>
                                @endif
                            </td>
                            <td class="p-3 text-right">Ksh {{ number_format($isp->rate_per_sms, 2) }}</td>
                            <td class="p-3 text-right">Ksh {{ number_format($isp->credits * $isp->rate_per_sms) }}</td>
                            <td class="p-3 text-center">
                                <button type="button" onclick="openAddCreditsModal({{ $isp->user_id }}, '{{ $isp->user->name }}')" 
                                    class="px-2 py-1 rounded bg-primary/10 text-primary text-[10px] hover:bg-primary/20">
                                    Add Credits
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-muted-foreground">
                                No ISPs using Radiax Gateway yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card.content>
    </x-card>
</div>

{{-- Add Credits Modal --}}
<div id="add-credits-modal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <x-card class="max-w-md w-full">
        <form action="{{ route('sms.admin.add-credits') }}" method="POST">
            @csrf
            <input type="hidden" name="user_id" id="modal-user-id">
            
            <x-card.header>
                <x-card.title class="text-sm">Add SMS Credits</x-card.title>
                <x-card.description class="text-[11px]">Adding credits to: <span id="modal-user-name" class="font-medium"></span></x-card.description>
            </x-card.header>
            
            <x-card.content class="space-y-4">
                <x-form.item>
                    <x-form.label class="text-[11px]">Credits to Add</x-form.label>
                    <x-input type="number" name="credits" min="1" required class="h-9" />
                </x-form.item>
                
                <x-form.item>
                    <x-form.label class="text-[11px]">Type</x-form.label>
                    <x-select name="type" class="h-9 text-[11px]">
                        <option value="bonus">Bonus</option>
                        <option value="adjustment">Adjustment</option>
                        <option value="refund">Refund</option>
                    </x-select>
                </x-form.item>
                
                <x-form.item>
                    <x-form.label class="text-[11px]">Description (Optional)</x-form.label>
                    <x-input type="text" name="description" class="h-9 text-[11px]" placeholder="Reason for adding credits" />
                </x-form.item>
            </x-card.content>
            
            <x-card.footer class="flex justify-end gap-2">
                <x-button type="button" variant="outline" size="sm" onclick="closeAddCreditsModal()">Cancel</x-button>
                <x-button type="submit" size="sm">Add Credits</x-button>
            </x-card.footer>
        </form>
    </x-card>
</div>

<script>
function openAddCreditsModal(userId, userName) {
    document.getElementById('modal-user-id').value = userId;
    document.getElementById('modal-user-name').textContent = userName;
    document.getElementById('add-credits-modal').classList.remove('hidden');
}

function closeAddCreditsModal() {
    document.getElementById('add-credits-modal').classList.add('hidden');
}
</script>
@endsection
