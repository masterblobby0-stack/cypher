@extends('layouts.app')

@section('page-title')
    {{ __('FUP Details') }} - {{ $customer->fullname }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('fup.index') }}">{{ __('FUP Management') }}</a></li>
    <li class="breadcrumb-item">{{ $customer->fullname }}</li>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Customer Info & FUP Status --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Customer Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-16 h-16 rounded-full bg-gray-200 dark:bg-gray-600 flex items-center justify-center">
                    <span class="text-xl font-bold text-gray-600 dark:text-gray-300">
                        {{ strtoupper(substr($customer->fullname, 0, 2)) }}
                    </span>
                </div>
                <div>
                    <h5 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $customer->fullname }}</h5>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $customer->username }}</p>
                </div>
            </div>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Account:</span>
                    <span class="text-gray-900 dark:text-white">{{ $customer->account }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Contact:</span>
                    <span class="text-gray-900 dark:text-white">{{ $customer->contact }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Package:</span>
                    <span class="text-gray-900 dark:text-white">{{ $customer->package }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Status:</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $customer->status === 'on' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                        {{ ucfirst($customer->status) }}
                    </span>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('customer.show', ['customer' => encrypt($customer->id)]) }}" 
                   class="text-blue-600 hover:text-blue-800 dark:text-blue-400 text-sm">
                    View Full Profile ?
                </a>
            </div>
        </div>

        {{-- FUP Status --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">FUP Status</h6>
            
            @php
                $usagePercent = $fupStatus['usage_percentage'] ?? 0;
                $progressColor = $usagePercent >= 100 ? 'bg-red-500' : ($usagePercent >= 80 ? 'bg-amber-500' : 'bg-green-500');
            @endphp

            <div class="text-center mb-6">
                <div class="relative inline-flex items-center justify-center w-32 h-32">
                    <svg class="w-32 h-32 transform -rotate-90">
                        <circle cx="64" cy="64" r="56" stroke="currentColor" stroke-width="8" fill="none" 
                                class="text-gray-200 dark:text-gray-700"/>
                        <circle cx="64" cy="64" r="56" stroke="currentColor" stroke-width="8" fill="none"
                                class="{{ $usagePercent >= 100 ? 'text-red-500' : ($usagePercent >= 80 ? 'text-amber-500' : 'text-green-500') }}"
                                stroke-dasharray="{{ 2 * 3.14159 * 56 }}"
                                stroke-dashoffset="{{ 2 * 3.14159 * 56 * (1 - min($usagePercent, 100) / 100) }}"
                                stroke-linecap="round"/>
                    </svg>
                    <span class="absolute text-2xl font-bold text-gray-900 dark:text-white">
                        {{ number_format($usagePercent, 0) }}%
                    </span>
                </div>
            </div>

            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Current Usage:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $fupStatus['current_usage_formatted'] ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">FUP Limit:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $fupStatus['fup_limit_formatted'] ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Remaining:</span>
                    <span class="font-medium {{ ($fupStatus['remaining'] ?? 0) <= 0 ? 'text-red-600' : 'text-green-600' }}">
                        {{ $fupStatus['remaining_formatted'] ?? 'N/A' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Speed Mode:</span>
                    @if($customer->fup_triggered)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                            Throttled
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                            Normal
                        </span>
                    @endif
                </div>
                @if($customer->fup_triggered_at)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Throttled Since:</span>
                        <span class="text-gray-900 dark:text-white">{{ \Carbon\Carbon::parse($customer->fup_triggered_at)->format('M d, Y H:i') }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Package & Speed Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Speed Configuration</h6>
            
            @if($package)
                <div class="space-y-4">
                    {{-- Normal Speed --}}
                    <div class="p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <div class="text-xs text-green-600 dark:text-green-400 font-medium mb-1">Normal Speed</div>
                        <div class="text-lg font-bold text-green-700 dark:text-green-300">
                            @if($package->bandwidth)
                                ? {{ $package->bandwidth->rate_down }}{{ $package->bandwidth->rate_down_unit }} / 
                                ? {{ $package->bandwidth->rate_up }}{{ $package->bandwidth->rate_up_unit }}
                            @else
                                N/A
                            @endif
                        </div>
                    </div>

                    {{-- FUP Throttled Speed --}}
                    <div class="p-3 bg-amber-50 dark:bg-amber-900/20 rounded-lg">
                        <div class="text-xs text-amber-600 dark:text-amber-400 font-medium mb-1">FUP Throttled Speed</div>
                        <div class="text-lg font-bold text-amber-700 dark:text-amber-300">
                            ? {{ $package->fup_down_speed }}{{ $package->fup_down_unit }} / 
                            ? {{ $package->fup_up_speed }}{{ $package->fup_up_unit }}
                        </div>
                    </div>

                    {{-- Current Speed --}}
                    <div class="p-3 {{ $customer->fup_triggered ? 'bg-red-50 dark:bg-red-900/20' : 'bg-blue-50 dark:bg-blue-900/20' }} rounded-lg">
                        <div class="text-xs {{ $customer->fup_triggered ? 'text-red-600 dark:text-red-400' : 'text-blue-600 dark:text-blue-400' }} font-medium mb-1">Current Speed</div>
                        <div class="text-lg font-bold {{ $customer->fup_triggered ? 'text-red-700 dark:text-red-300' : 'text-blue-700 dark:text-blue-300' }}">
                            @if($customer->fup_triggered)
                                ? {{ $package->fup_down_speed }}{{ $package->fup_down_unit }} / 
                                ? {{ $package->fup_up_speed }}{{ $package->fup_up_unit }}
                            @elseif($package->bandwidth)
                                ? {{ $package->bandwidth->rate_down }}{{ $package->bandwidth->rate_down_unit }} / 
                                ? {{ $package->bandwidth->rate_up }}{{ $package->bandwidth->rate_up_unit }}
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <p class="text-gray-500 dark:text-gray-400">Package information not available.</p>
            @endif
        </div>
    </div>

    {{-- Actions --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
        <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Actions</h6>
        <div class="flex flex-wrap gap-3">
            @if($customer->fup_triggered)
                <form action="{{ route('fup.restore', $customer->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Restore Normal Speed
                    </button>
                </form>
            @else
                <form action="{{ route('fup.throttle', $customer->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-medium rounded-lg transition-colors"
                            onclick="return confirm('Apply FUP throttle to this customer?')">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                        Apply FUP Throttle
                    </button>
                </form>
            @endif

            <form action="{{ route('fup.reset', $customer->id) }}" method="POST" class="inline">
                @csrf
                <button type="submit" 
                        class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors"
                        onclick="return confirm('Reset FUP counter? This will also restore normal speed.')">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reset FUP Counter
                </button>
            </form>

            <a href="{{ route('fup.index') }}" 
               class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 font-medium rounded-lg transition-colors dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-300">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to List
            </a>
        </div>
    </div>

    {{-- Usage History Chart --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
        <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Usage History (Last 30 Days)</h6>
        
        @if($usageHistory->isNotEmpty())
            <div class="h-64">
                <canvas id="usageChart"></canvas>
            </div>
        @else
            <div class="h-64 flex items-center justify-center text-gray-500 dark:text-gray-400">
                <div class="text-center">
                    <svg class="w-12 h-12 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <p>No usage data available for this period.</p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if($usageHistory->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('usageChart').getContext('2d');
    
    const data = @json($usageHistory);
    const labels = data.map(d => d.date);
    const values = data.map(d => (d.total_bytes / (1024 * 1024 * 1024)).toFixed(2)); // Convert to GB
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Daily Usage (GB)',
                data: values,
                backgroundColor: 'rgba(59, 130, 246, 0.5)',
                borderColor: 'rgba(59, 130, 246, 1)',
                borderWidth: 1,
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Usage (GB)'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Date'
                    }
                }
            }
        }
    });
});
</script>
@endif
@endpush