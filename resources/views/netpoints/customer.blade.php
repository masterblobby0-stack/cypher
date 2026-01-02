@extends('layouts.app')

@section('content')
<div class="mb-[25px]">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ url()->previous() }}" class="w-10 h-10 rounded-md bg-gray-100 dark:bg-[#15203c] flex items-center justify-center text-gray-500 hover:text-primary-500">
                <i class="ri-arrow-left-line"></i>
            </a>
            <div>
                <h4 class="text-black dark:text-white mb-1">{{ $customer->fullname }}'s NetPoints</h4>
                <p class="text-gray-500 dark:text-gray-400 text-sm">{{ $customer->contact }} • {{ $customer->account }}</p>
            </div>
        </div>
        <div class="flex gap-3">
            <button type="button" data-toggle-target="award-points" class="py-[10px] px-[20px] bg-success-500 text-white rounded-md hover:bg-success-400 transition-colors">
                <i class="ri-add-circle-line mr-2"></i> Award Points
            </button>
            <button type="button" data-toggle-target="redeem-points" class="py-[10px] px-[20px] bg-primary-500 text-white rounded-md hover:bg-primary-400 transition-colors">
                <i class="ri-gift-line mr-2"></i> Redeem Points
            </button>
        </div>
    </div>
</div>

<!-- Points Summary -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-[20px] mb-[25px]">
    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] rounded-md">
        <div class="text-center">
            <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-[#15203c] flex items-center justify-center mx-auto mb-3">
                <i class="ri-coin-line text-xl text-primary-500"></i>
            </div>
            <h4 class="!mb-1 text-primary-500">{{ number_format($summary['available_points']) }}</h4>
            <span class="text-sm text-gray-500">Available Points</span>
        </div>
    </div>

    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] rounded-md">
        <div class="text-center">
            <div class="w-12 h-12 rounded-full bg-success-50 dark:bg-[#15203c] flex items-center justify-center mx-auto mb-3">
                <i class="ri-wallet-line text-xl text-success-500"></i>
            </div>
            <h4 class="!mb-1 text-success-500">KES {{ number_format($summary['points_value'], 2) }}</h4>
            <span class="text-sm text-gray-500">Points Value</span>
        </div>
    </div>

    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] rounded-md">
        <div class="text-center">
            <div class="w-12 h-12 rounded-full bg-info-50 dark:bg-[#15203c] flex items-center justify-center mx-auto mb-3">
                <i class="ri-arrow-up-circle-line text-xl text-info-500"></i>
            </div>
            <h4 class="!mb-1 text-black dark:text-white">{{ number_format($summary['lifetime_earned']) }}</h4>
            <span class="text-sm text-gray-500">Lifetime Earned</span>
        </div>
    </div>

    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] rounded-md">
        <div class="text-center">
            <div class="w-12 h-12 rounded-full bg-warning-50 dark:bg-[#15203c] flex items-center justify-center mx-auto mb-3">
                <i class="ri-arrow-down-circle-line text-xl text-warning-500"></i>
            </div>
            <h4 class="!mb-1 text-black dark:text-white">{{ number_format($summary['lifetime_redeemed']) }}</h4>
            <span class="text-sm text-gray-500">Lifetime Redeemed</span>
        </div>
    </div>

    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] rounded-md">
        <div class="text-center">
            @php
                $tierEmoji = ['bronze' => '??', 'silver' => '??', 'gold' => '??', 'platinum' => '??'];
                $tierColors = ['bronze' => 'orange', 'silver' => 'gray', 'gold' => 'yellow', 'platinum' => 'purple'];
            @endphp
            <div class="w-12 h-12 rounded-full bg-{{ $tierColors[$summary['tier']] }}-50 dark:bg-[#15203c] flex items-center justify-center mx-auto mb-3">
                <span class="text-2xl">{{ $tierEmoji[$summary['tier']] ?? '??' }}</span>
            </div>
            <h4 class="!mb-1 text-black dark:text-white capitalize">{{ $summary['tier'] }}</h4>
            <span class="text-sm text-gray-500">{{ $summary['tier_multiplier'] }}x Multiplier</span>
        </div>
    </div>
</div>

@if($summary['points_to_next_tier'] > 0)
<div class="trezo-card bg-info-50 dark:bg-[#15203c] border border-info-200 dark:border-info-500/30 p-[20px] rounded-md mb-[25px]">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-full bg-info-100 dark:bg-info-500/20 flex items-center justify-center">
            <i class="ri-arrow-up-line text-2xl text-info-500"></i>
        </div>
        <div class="flex-1">
            <h6 class="!mb-1 text-info-700 dark:text-info-400">Progress to {{ ucfirst($summary['next_tier']) }} Tier</h6>
            <div class="flex items-center gap-3">
                <div class="flex-1 h-2 bg-info-200 dark:bg-info-500/30 rounded-full overflow-hidden">
                    @php
                        $progress = 100 - (($summary['points_to_next_tier'] / ($summary['lifetime_earned'] + $summary['points_to_next_tier'])) * 100);
                    @endphp
                    <div class="h-full bg-info-500 rounded-full" style="width: {{ $progress }}%"></div>
                </div>
                <span class="text-sm text-info-600 dark:text-info-300 whitespace-nowrap">{{ number_format($summary['points_to_next_tier']) }} pts to go</span>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Transactions -->
<div class="trezo-card bg-white dark:bg-[#0c1427] rounded-md">
    <div class="p-[20px] border-b border-gray-100 dark:border-[#172036]">
        <h5 class="!mb-0 flex items-center gap-2">
            <i class="ri-history-line text-primary-500"></i> Transaction History
        </h5>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-gray-50 dark:bg-[#15203c]">
                    <th class="px-[20px] py-[12px] text-left text-sm font-medium text-gray-500">Type</th>
                    <th class="px-[20px] py-[12px] text-left text-sm font-medium text-gray-500">Points</th>
                    <th class="px-[20px] py-[12px] text-left text-sm font-medium text-gray-500">Balance After</th>
                    <th class="px-[20px] py-[12px] text-left text-sm font-medium text-gray-500">Description</th>
                    <th class="px-[20px] py-[12px] text-left text-sm font-medium text-gray-500">Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $transaction)
                <tr class="border-b border-gray-100 dark:border-[#172036]">
                    <td class="px-[20px] py-[15px]">
                        @php
                            $typeColors = ['earned' => 'success', 'redeemed' => 'primary', 'bonus' => 'warning', 'expired' => 'danger', 'adjustment' => 'info'];
                        @endphp
                        <span class="px-2 py-1 text-xs font-medium bg-{{ $typeColors[$transaction->type] ?? 'gray' }}-50 dark:bg-{{ $typeColors[$transaction->type] ?? 'gray' }}-500/20 text-{{ $typeColors[$transaction->type] ?? 'gray' }}-500 rounded">
                            {{ ucfirst($transaction->type) }}
                        </span>
                    </td>
                    <td class="px-[20px] py-[15px] font-semibold {{ $transaction->points >= 0 ? 'text-success-500' : 'text-danger-500' }}">
                        {{ $transaction->points >= 0 ? '+' : '' }}{{ number_format($transaction->points) }}
                    </td>
                    <td class="px-[20px] py-[15px] text-black dark:text-white">{{ number_format($transaction->balance_after) }}</td>
                    <td class="px-[20px] py-[15px] text-gray-500 dark:text-gray-400 text-sm">{{ $transaction->description }}</td>
                    <td class="px-[20px] py-[15px] text-gray-500 dark:text-gray-400 text-sm">{{ $transaction->created_at->format('M d, Y H:i') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-[20px] py-[40px] text-center text-gray-500">
                        No transactions yet
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
    <div class="p-[20px] border-t border-gray-100 dark:border-[#172036]">
        {{ $transactions->links() }}
    </div>
    @endif
</div>

<!-- Award Points Modal -->
<div class="add-new-popup z-[999] fixed transition-all inset-0 overflow-x-hidden overflow-y-auto" id="award-points">
    <div class="popup-dialog flex transition-all max-w-[500px] min-h-full items-center mx-auto p-4">
        <div class="trezo-card w-full bg-white dark:bg-[#0c1427] rounded-md overflow-hidden">
            <div class="p-[20px] border-b border-gray-100 dark:border-[#172036] flex items-center justify-between bg-gray-50 dark:bg-[#15203c]">
                <h5 class="!mb-0 flex items-center gap-2">
                    <i class="ri-add-circle-line text-success-500"></i> Award Points
                </h5>
                <button type="button" data-toggle-target="award-points" class="text-gray-500 hover:text-danger-500">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>
            <form action="{{ route('netpoints.customer.award', $customer->id) }}" method="POST" class="p-[20px]">
                @csrf
                <div class="space-y-[15px]">
                    <div>
                        <label class="mb-[10px] font-medium block text-black dark:text-white">Points</label>
                        <input type="number" name="points" required min="1" placeholder="Enter points" class="h-[50px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[15px] block w-full outline-0 transition-all focus:border-primary-500">
                    </div>
                    <div>
                        <label class="mb-[10px] font-medium block text-black dark:text-white">Reason</label>
                        <input type="text" name="description" required placeholder="e.g., Referral bonus" class="h-[50px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[15px] block w-full outline-0 transition-all focus:border-primary-500">
                    </div>
                </div>
                <div class="flex gap-[10px] mt-[20px]">
                    <button type="button" data-toggle-target="award-points" class="flex-1 py-[10px] px-[20px] rounded-md border border-gray-200 dark:border-[#172036] text-gray-600 dark:text-gray-300">Cancel</button>
                    <button type="submit" class="flex-1 py-[10px] px-[20px] rounded-md bg-success-500 text-white font-medium hover:bg-success-400">Award</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Redeem Points Modal -->
<div class="add-new-popup z-[999] fixed transition-all inset-0 overflow-x-hidden overflow-y-auto" id="redeem-points">
    <div class="popup-dialog flex transition-all max-w-[500px] min-h-full items-center mx-auto p-4">
        <div class="trezo-card w-full bg-white dark:bg-[#0c1427] rounded-md overflow-hidden">
            <div class="p-[20px] border-b border-gray-100 dark:border-[#172036] flex items-center justify-between bg-gray-50 dark:bg-[#15203c]">
                <h5 class="!mb-0 flex items-center gap-2">
                    <i class="ri-gift-line text-primary-500"></i> Redeem Points
                </h5>
                <button type="button" data-toggle-target="redeem-points" class="text-gray-500 hover:text-danger-500">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>
            <form action="{{ route('netpoints.customer.redeem', $customer->id) }}" method="POST" class="p-[20px]">
                @csrf
                <div class="mb-4 p-3 bg-primary-50 dark:bg-[#15203c] rounded-lg text-center">
                    <span class="text-sm text-primary-600 dark:text-primary-400">Available: <strong>{{ number_format($summary['available_points']) }}</strong> points</span>
                </div>
                <div>
                    <label class="mb-[10px] font-medium block text-black dark:text-white">Select Reward</label>
                    @php
                        $rewards = \App\Models\NetPointsReward::where('created_by', $customer->created_by)->where('is_active', true)->orderBy('points_required')->get();
                    @endphp
                    <select name="reward_id" required class="h-[50px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[15px] block w-full outline-0 transition-all focus:border-primary-500">
                        <option value="">Choose a reward...</option>
                        @foreach($rewards as $reward)
                            <option value="{{ $reward->id }}" {{ $summary['available_points'] < $reward->points_required ? 'disabled' : '' }}>
                                {{ $reward->name }} ({{ number_format($reward->points_required) }} pts)
                                @if($summary['available_points'] < $reward->points_required) - Not enough @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-[10px] mt-[20px]">
                    <button type="button" data-toggle-target="redeem-points" class="flex-1 py-[10px] px-[20px] rounded-md border border-gray-200 dark:border-[#172036] text-gray-600 dark:text-gray-300">Cancel</button>
                    <button type="submit" class="flex-1 py-[10px] px-[20px] rounded-md bg-primary-500 text-white font-medium hover:bg-primary-400">Redeem</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-toggle-target]').forEach(button => {
    button.addEventListener('click', () => {
        const targetId = button.getAttribute('data-toggle-target');
        const targetEl = document.getElementById(targetId);
        if (targetEl) {
            targetEl.classList.toggle('active');
        }
    });
});
</script>
@endpush