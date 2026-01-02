@extends('layouts.app')

@section('page-title')
    {{ __('FUP Management') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('FUP Management') }}</li>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Statistics Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Total FUP Packages --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">FUP Packages</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ $stats['total_fup_packages'] }}</p>
                </div>
                <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-full">
                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Total Customers on FUP --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Customers on FUP Plans</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ $stats['total_customers_on_fup'] }}</p>
                </div>
                <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-full">
                    <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Currently Throttled --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Currently Throttled</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ $stats['currently_throttled'] }}</p>
                </div>
                <div class="p-3 bg-amber-100 dark:bg-amber-900/30 rounded-full">
                    <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Throttled Today --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Throttled Today</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400 mt-1">{{ $stats['throttled_today'] }}</p>
                </div>
                <div class="p-3 bg-red-100 dark:bg-red-900/30 rounded-full">
                    <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Content Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h5 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('FUP Customer Management') }}</h5>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('Manage customers Fair Usage Policy status') }}</p>
                </div>
                <div class="flex gap-2">
                    <form action="{{ route('fup.process-all') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors"
                                onclick="return confirm('Process FUP for all customers? This may take a while.')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            {{ __('Process All') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
            <form action="{{ route('fup.index') }}" method="GET" class="flex flex-col md:flex-row gap-4">
                {{-- Search --}}
                <div class="flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Search by name, username, account..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>

                {{-- Status Filter --}}
                <div>
                    <select name="status" 
                            class="w-full md:w-40 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value="">All Status</option>
                        <option value="throttled" {{ request('status') === 'throttled' ? 'selected' : '' }}>Throttled</option>
                        <option value="normal" {{ request('status') === 'normal' ? 'selected' : '' }}>Normal</option>
                    </select>
                </div>

                {{-- Package Filter --}}
                <div>
                    <select name="package" 
                            class="w-full md:w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value="">All Packages</option>
                        @foreach($fupPackages as $pkg)
                            <option value="{{ $pkg->id }}" {{ request('package') == $pkg->id ? 'selected' : '' }}>
                                {{ $pkg->name_plan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" 
                        class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>

                @if(request()->hasAny(['search', 'status', 'package']))
                    <a href="{{ route('fup.index') }}" 
                       class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors dark:bg-gray-600 dark:hover:bg-gray-500 dark:text-white">
                        Clear
                    </a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gray-700 uppercase bg-gray-100 dark:bg-gray-700 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="px-4 py-3">
                            <input type="checkbox" id="selectAll" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700">
                        </th>
                        <th scope="col" class="px-4 py-3">Customer</th>
                        <th scope="col" class="px-4 py-3">Package</th>
                        <th scope="col" class="px-4 py-3">Usage</th>
                        <th scope="col" class="px-4 py-3">FUP Limit</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Throttled At</th>
                        <th scope="col" class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($customers as $customer)
                        @php
                            $fupStatus = $customer->fup_status;
                            $usagePercent = $fupStatus['usage_percentage'] ?? 0;
                            $progressColor = $usagePercent >= 100 ? 'bg-red-500' : ($usagePercent >= 80 ? 'bg-amber-500' : 'bg-green-500');
                        @endphp
                        <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                            <td class="px-4 py-3">
                                <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" 
                                       class="customer-checkbox w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-gray-200 dark:bg-gray-600 flex items-center justify-center">
                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-300">
                                            {{ strtoupper(substr($customer->fullname, 0, 2)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <a href="{{ route('customer.show', ['customer' => encrypt($customer->id)]) }}" 
                                           class="font-medium text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400">
                                            {{ $customer->fullname }}
                                        </a>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $customer->username }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-gray-900 dark:text-white">{{ $customer->package }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="w-32">
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="text-gray-600 dark:text-gray-400">{{ $fupStatus['current_usage_formatted'] ?? 'N/A' }}</span>
                                        <span class="font-medium {{ $usagePercent >= 100 ? 'text-red-600' : 'text-gray-900 dark:text-white' }}">
                                            {{ number_format($usagePercent, 1) }}%
                                        </span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2 dark:bg-gray-700">
                                        <div class="{{ $progressColor }} h-2 rounded-full transition-all" style="width: {{ min($usagePercent, 100) }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-900 dark:text-white">
                                {{ $fupStatus['fup_limit_formatted'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($customer->fup_triggered)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                        </svg>
                                        Throttled
                                    </span>
                                @elseif($usagePercent >= 80)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                        </svg>
                                        Warning
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                        </svg>
                                        Normal
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                                @if($customer->fup_triggered_at)
                                    <span title="{{ $customer->fup_triggered_at }}">
                                        {{ \Carbon\Carbon::parse($customer->fup_triggered_at)->diffForHumans() }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @if($customer->fup_triggered)
                                        <form action="{{ route('fup.restore', $customer->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" 
                                                    class="p-2 text-green-600 hover:bg-green-100 rounded-lg transition-colors dark:hover:bg-green-900/30"
                                                    title="Restore Normal Speed">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('fup.throttle', $customer->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" 
                                                    class="p-2 text-amber-600 hover:bg-amber-100 rounded-lg transition-colors dark:hover:bg-amber-900/30"
                                                    title="Apply FUP Throttle"
                                                    onclick="return confirm('Throttle this customer?')">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('fup.reset', $customer->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" 
                                                class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors dark:hover:bg-blue-900/30"
                                                title="Reset FUP"
                                                onclick="return confirm('Reset FUP counter for this customer?')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                        </button>
                                    </form>

                                    <a href="{{ route('fup.show', $customer->id) }}" 
                                       class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors dark:text-gray-400 dark:hover:bg-gray-700"
                                       title="View Details">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <svg class="w-16 h-16 text-gray-300 dark:text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="text-gray-500 dark:text-gray-400">No customers found on FUP packages.</p>
                                    @if($fupPackages->isEmpty())
                                        <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">
                                            <a href="{{ route('packages.index') }}" class="text-blue-600 hover:underline">Create a package with FUP enabled</a> to get started.
                                        </p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($customers->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $customers->withQueryString()->links() }}
            </div>
        @endif

        {{-- Bulk Actions --}}
        <div id="bulkActions" class="hidden px-6 py-4 bg-blue-50 dark:bg-blue-900/20 border-t border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-700 dark:text-gray-300">
                    <span id="selectedCount">0</span> customers selected
                </span>
                <div class="flex gap-2">
                    <form action="{{ route('fup.bulk-throttle') }}" method="POST" id="bulkThrottleForm">
                        @csrf
                        <input type="hidden" name="customer_ids" id="throttleCustomerIds">
                        <button type="submit" 
                                class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg transition-colors">
                            Throttle Selected
                        </button>
                    </form>
                    <form action="{{ route('fup.bulk-restore') }}" method="POST" id="bulkRestoreForm">
                        @csrf
                        <input type="hidden" name="customer_ids" id="restoreCustomerIds">
                        <button type="submit" 
                                class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors">
                            Restore Selected
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- FUP Packages Overview --}}
    @if($fupPackages->isNotEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h5 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('FUP Packages Overview') }}</h5>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($fupPackages as $pkg)
                        <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                            <div class="flex items-center justify-between mb-3">
                                <h6 class="font-medium text-gray-900 dark:text-white">{{ $pkg->name_plan }}</h6>
                                <span class="text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded-full dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ $pkg->type }}
                                </span>
                            </div>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-500 dark:text-gray-400">Normal Speed:</span>
                                    <span class="text-gray-900 dark:text-white">
                                        @if($pkg->bandwidth)
                                            {{ $pkg->bandwidth->rate_down }}{{ $pkg->bandwidth->rate_down_unit }}/{{ $pkg->bandwidth->rate_up }}{{ $pkg->bandwidth->rate_up_unit }}
                                        @else
                                            N/A
                                        @endif
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 dark:text-gray-400">FUP Limit:</span>
                                    <span class="text-gray-900 dark:text-white">{{ $pkg->fup_limit }} {{ $pkg->fup_unit }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 dark:text-gray-400">Throttled Speed:</span>
                                    <span class="text-amber-600 dark:text-amber-400">
                                        {{ $pkg->fup_down_speed }}{{ $pkg->fup_down_unit }}/{{ $pkg->fup_up_speed }}{{ $pkg->fup_up_unit }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.customer-checkbox');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    const throttleCustomerIds = document.getElementById('throttleCustomerIds');
    const restoreCustomerIds = document.getElementById('restoreCustomerIds');

    function updateBulkActions() {
        const checked = document.querySelectorAll('.customer-checkbox:checked');
        const count = checked.length;
        
        selectedCount.textContent = count;
        
        if (count > 0) {
            bulkActions.classList.remove('hidden');
            const ids = Array.from(checked).map(cb => cb.value);
            throttleCustomerIds.value = JSON.stringify(ids);
            restoreCustomerIds.value = JSON.stringify(ids);
        } else {
            bulkActions.classList.add('hidden');
        }
    }

    selectAll.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateBulkActions();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkActions);
    });

    // Handle bulk form submissions
    document.getElementById('bulkThrottleForm').addEventListener('submit', function(e) {
        const ids = JSON.parse(throttleCustomerIds.value || '[]');
        if (ids.length === 0) {
            e.preventDefault();
            alert('Please select at least one customer.');
            return;
        }
        if (!confirm(`Throttle ${ids.length} customers?`)) {
            e.preventDefault();
        }
    });

    document.getElementById('bulkRestoreForm').addEventListener('submit', function(e) {
        const ids = JSON.parse(restoreCustomerIds.value || '[]');
        if (ids.length === 0) {
            e.preventDefault();
            alert('Please select at least one customer.');
            return;
        }
        if (!confirm(`Restore normal speed for ${ids.length} customers?`)) {
            e.preventDefault();
        }
    });
});
</script>
@endpush