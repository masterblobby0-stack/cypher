@extends('layouts.app')

@section('page-title')
    {{ __('Off-Peak Hours Settings') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Off-Peak Settings') }}</li>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Main Settings Card --}}
    <div class="w-full">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center">
                    <div>
                        <h5 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Off-Peak Hours Configuration') }}</h5>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('Configure speed boosts during non-peak hours for your customers') }}</p>
                    </div>
                    @if($settings && $settings->is_enabled)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                            {{ __('Active') }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                            {{ __('Inactive') }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="p-6">
                <form action="{{ route('settings.off-peak.store') }}" method="POST">
                    @csrf

                    {{-- Enable Toggle --}}
                    <div class="mb-6">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" id="is_enabled"
                                   name="is_enabled" value="1"
                                   {{ ($settings->is_enabled ?? false) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                            <span class="ml-3 text-sm font-semibold text-gray-900 dark:text-white">{{ __('Enable Off-Peak Speed Boost') }}</span>
                        </label>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('When enabled, customers will receive boosted speeds during off-peak hours') }}</p>
                    </div>

                    {{-- Time Settings --}}
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Start Time') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="time" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" 
                                   name="start_time"
                                   value="{{ substr($settings->start_time ?? '22:00:00', 0, 5) }}" required>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Off-peak period starts') }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('End Time') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="time" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" 
                                   name="end_time"
                                   value="{{ substr($settings->end_time ?? '06:00:00', 0, 5) }}" required>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Off-peak period ends') }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Boost Type') }} <span class="text-red-500">*</span>
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" 
                                    name="boost_type" id="boost_type" required>
                                @foreach($boostTypes as $key => $label)
                                    <option value="{{ $key }}"
                                        {{ ($settings->boost_type ?? 'double') == $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="multiplier_div" class="{{ ($settings->boost_type ?? '') === 'custom' ? '' : 'hidden' }}">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Speed Multiplier') }}
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" 
                                    name="custom_multiplier">
                                @for($i = 2; $i <= 10; $i++)
                                    <option value="{{ $i }}"
                                        {{ ($settings->custom_multiplier ?? 2) == $i ? 'selected' : '' }}>
                                        {{ $i }}x {{ __('Speed') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    {{-- Days Selection --}}
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">{{ __('Active Days') }}</label>
                        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                            @foreach($daysOfWeek as $key => $label)
                                <label class="relative flex items-center p-3 rounded-lg border border-gray-200 dark:border-gray-600 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <input type="checkbox" 
                                           class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
                                           id="day_{{ $key }}" name="days_active[]" value="{{ $key }}"
                                           {{ in_array($key, $settings->days_active ?? []) ? 'checked' : '' }}>
                                    <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ __('Leave all unchecked to apply every day') }}</p>
                    </div>

                    {{-- Apply to All Toggle --}}
                    <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" id="apply_to_all_packages"
                                   name="apply_to_all_packages" value="1"
                                   {{ ($settings->apply_to_all_packages ?? true) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-500 peer-checked:bg-blue-600"></div>
                            <span class="ml-3 text-sm font-semibold text-gray-900 dark:text-white">{{ __('Apply to all packages') }}</span>
                        </label>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Uncheck to configure individual package rules below') }}</p>
                    </div>

                    <div>
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                            </svg>
                            {{ __('Save Settings') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Package Rules Card --}}
    <div class="w-full {{ ($settings->apply_to_all_packages ?? true) ? 'hidden' : '' }}" id="package_rules_section">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h5 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Package-Specific Off-Peak Rules') }}</h5>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('Configure different boost settings for each package') }}</p>
            </div>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('Package') }}</th>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('Normal Speed') }}</th>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('Off-Peak Enabled') }}</th>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('Boost Type') }}</th>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('Off-Peak Speed') }}</th>
                                <th scope="col" class="px-4 py-3 font-medium text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($packages as $package)
                                @php
                                    $rule = $packageRules[$package->id] ?? null;
                                    $bandwidth = $package->bandwidth;
                                @endphp
                                <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ $package->name_plan }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $package->type }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($bandwidth)
                                            <span class="text-green-600 dark:text-green-400">?</span> 
                                            <span class="text-gray-900 dark:text-white">{{ $bandwidth->rate_down }}{{ $bandwidth->rate_down_unit }}</span>
                                            <span class="text-blue-600 dark:text-blue-400 ml-2">?</span> 
                                            <span class="text-gray-900 dark:text-white">{{ $bandwidth->rate_up }}{{ $bandwidth->rate_up_unit }}</span>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500">N/A</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($rule && $rule->is_enabled)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                                {{ __('Yes') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                                {{ __('No') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-900 dark:text-white">
                                        @if($rule)
                                            {{ $packageBoostTypes[$rule->boost_type] ?? $rule->boost_type }}
                                            @if($rule->boost_type === 'custom' && $rule->custom_multiplier)
                                                <span class="text-gray-500">({{ $rule->custom_multiplier }}x)</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500">{{ __('Not configured') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($rule && $rule->is_enabled && $bandwidth)
                                            @if($rule->boost_type === 'specific' && $rule->off_peak_down_speed)
                                                <span class="text-green-600 dark:text-green-400">?</span> 
                                                <span class="text-gray-900 dark:text-white">{{ $rule->off_peak_down_speed }}{{ $rule->off_peak_down_unit }}</span>
                                                <span class="text-blue-600 dark:text-blue-400 ml-2">?</span> 
                                                <span class="text-gray-900 dark:text-white">{{ $rule->off_peak_up_speed }}{{ $rule->off_peak_up_unit }}</span>
                                            @elseif($rule->boost_type === 'double')
                                                <span class="text-green-600 dark:text-green-400">?</span> 
                                                <span class="text-gray-900 dark:text-white">{{ $bandwidth->rate_down * 2 }}{{ $bandwidth->rate_down_unit }}</span>
                                                <span class="text-blue-600 dark:text-blue-400 ml-2">?</span> 
                                                <span class="text-gray-900 dark:text-white">{{ $bandwidth->rate_up * 2 }}{{ $bandwidth->rate_up_unit }}</span>
                                            @elseif($rule->boost_type === 'custom' && $rule->custom_multiplier)
                                                <span class="text-green-600 dark:text-green-400">?</span> 
                                                <span class="text-gray-900 dark:text-white">{{ $bandwidth->rate_down * $rule->custom_multiplier }}{{ $bandwidth->rate_down_unit }}</span>
                                                <span class="text-blue-600 dark:text-blue-400 ml-2">?</span> 
                                                <span class="text-gray-900 dark:text-white">{{ $bandwidth->rate_up * $rule->custom_multiplier }}{{ $bandwidth->rate_up_unit }}</span>
                                            @elseif($rule->boost_type === 'unlimited')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                                    {{ __('Unlimited') }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button"
                                                class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                                                data-modal-target="editPackageRule{{ $package->id }}"
                                                data-modal-toggle="editPackageRule{{ $package->id }}">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            {{ __('Configure') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                        </svg>
                                        <p class="mt-2">{{ __('No packages found. Create packages first.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Package Rule Modals --}}
@foreach($packages as $package)
    @php $rule = $packageRules[$package->id] ?? null; @endphp
    
    <!-- Modal -->
    <div id="editPackageRule{{ $package->id }}" tabindex="-1" aria-hidden="true" 
         class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative w-full max-w-md max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow dark:bg-gray-800">
                <form action="{{ route('settings.off-peak.package-rule', $package->id) }}" method="POST">
                    @csrf
                    
                    <!-- Modal header -->
                    <div class="flex items-center justify-between p-4 border-b rounded-t dark:border-gray-600">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ __('Off-Peak Rule') }}: {{ $package->name_plan }}
                        </h3>
                        <button type="button" 
                                class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ml-auto inline-flex justify-center items-center dark:hover:bg-gray-600 dark:hover:text-white" 
                                data-modal-hide="editPackageRule{{ $package->id }}">
                            <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                            </svg>
                            <span class="sr-only">Close modal</span>
                        </button>
                    </div>
                    
                    <!-- Modal body -->
                    <div class="p-6 space-y-4">
                        @if($package->bandwidth)
                            <div class="p-4 text-sm text-blue-800 rounded-lg bg-blue-50 dark:bg-blue-900/50 dark:text-blue-300">
                                <div class="flex items-center">
                                    <svg class="flex-shrink-0 w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>
                                        <strong>{{ __('Current Speed') }}:</strong>
                                        ? {{ $package->bandwidth->rate_down }}{{ $package->bandwidth->rate_down_unit }} /
                                        ? {{ $package->bandwidth->rate_up }}{{ $package->bandwidth->rate_up_unit }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        <!-- Enable Toggle -->
                        <div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" class="sr-only peer"
                                       id="pkg_enabled_{{ $package->id }}" name="is_enabled" value="1"
                                       {{ ($rule && $rule->is_enabled) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                                <span class="ml-3 text-sm font-medium text-gray-900 dark:text-white">
                                    {{ __('Enable Off-Peak for this package') }}
                                </span>
                            </label>
                        </div>

                        <!-- Boost Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Boost Type') }}
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white pkg-boost-type"
                                    name="boost_type"
                                    data-package="{{ $package->id }}">
                                @foreach($packageBoostTypes as $key => $label)
                                    <option value="{{ $key }}"
                                        {{ ($rule && $rule->boost_type === $key) ? 'selected' : ($key === 'double' && !$rule ? 'selected' : '') }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Custom Multiplier -->
                        <div class="pkg-multiplier-{{ $package->id }} {{ ($rule && $rule->boost_type === 'custom') ? '' : 'hidden' }}">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Speed Multiplier') }}
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                    name="custom_multiplier">
                                @for($i = 2; $i <= 10; $i++)
                                    <option value="{{ $i }}"
                                        {{ ($rule && $rule->custom_multiplier == $i) ? 'selected' : '' }}>
                                        {{ $i }}x {{ __('Speed') }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <!-- Specific Speed -->
                        <div class="pkg-specific-{{ $package->id }} {{ ($rule && $rule->boost_type === 'specific') ? '' : 'hidden' }}">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('Download Speed') }}
                                    </label>
                                    <div class="flex">
                                        <input type="number" 
                                               class="flex-1 min-w-0 px-3 py-2 border border-gray-300 rounded-l-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                               name="off_peak_down_speed"
                                               value="{{ $rule->off_peak_down_speed ?? '' }}" min="1">
                                        <select class="px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                                name="off_peak_down_unit">
                                            @foreach($arrSpeed as $key => $label)
                                                <option value="{{ $key }}"
                                                    {{ ($rule && $rule->off_peak_down_unit === $key) ? 'selected' : ($key === 'M' ? 'selected' : '') }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('Upload Speed') }}
                                    </label>
                                    <div class="flex">
                                        <input type="number" 
                                               class="flex-1 min-w-0 px-3 py-2 border border-gray-300 rounded-l-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                               name="off_peak_up_speed"
                                               value="{{ $rule->off_peak_up_speed ?? '' }}" min="1">
                                        <select class="px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                                name="off_peak_up_unit">
                                            @foreach($arrSpeed as $key => $label)
                                                <option value="{{ $key }}"
                                                    {{ ($rule && $rule->off_peak_up_unit === $key) ? 'selected' : ($key === 'M' ? 'selected' : '') }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Modal footer -->
                    <div class="flex items-center justify-end gap-3 p-4 border-t border-gray-200 rounded-b dark:border-gray-600">
                        <button type="button" 
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600 dark:hover:text-white"
                                data-modal-hide="editPackageRule{{ $package->id }}">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-800">
                            {{ __('Save Rule') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle multiplier field based on main boost type
    const boostTypeSelect = document.getElementById('boost_type');
    const multiplierDiv = document.getElementById('multiplier_div');

    if (boostTypeSelect) {
        boostTypeSelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                multiplierDiv.classList.remove('hidden');
            } else {
                multiplierDiv.classList.add('hidden');
            }
        });
    }

    // Toggle package rules section
    const applyToAllCheckbox = document.getElementById('apply_to_all_packages');
    const packageRulesSection = document.getElementById('package_rules_section');

    if (applyToAllCheckbox) {
        applyToAllCheckbox.addEventListener('change', function() {
            if (this.checked) {
                packageRulesSection.classList.add('hidden');
            } else {
                packageRulesSection.classList.remove('hidden');
            }
        });
    }

    // Package-specific boost type toggles
    document.querySelectorAll('.pkg-boost-type').forEach(function(select) {
        select.addEventListener('change', function() {
            const pkgId = this.dataset.package;
            const multiplierEl = document.querySelector('.pkg-multiplier-' + pkgId);
            const specificEl = document.querySelector('.pkg-specific-' + pkgId);

            if (multiplierEl) multiplierEl.classList.add('hidden');
            if (specificEl) specificEl.classList.add('hidden');

            if (this.value === 'custom' && multiplierEl) {
                multiplierEl.classList.remove('hidden');
            } else if (this.value === 'specific' && specificEl) {
                specificEl.classList.remove('hidden');
            }
        });
    });

    // Modal functionality (if not using a library like Flowbite)
    document.querySelectorAll('[data-modal-toggle]').forEach(function(button) {
        button.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal-toggle');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.toggle('hidden');
                modal.classList.toggle('flex');
            }
        });
    });

    document.querySelectorAll('[data-modal-hide]').forEach(function(button) {
        button.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal-hide');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        });
    });

    // Close modal when clicking outside
    document.querySelectorAll('[id^="editPackageRule"]').forEach(function(modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
                this.classList.remove('flex');
            }
        });
    });
});
</script>
@endpush