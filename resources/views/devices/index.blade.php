@extends('layouts.app')

@section('content')

    <div class="trezo-tabs product-details-tabs" id="trezo-tabs">
        <ul class="navs">
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab1" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px] active">
                    Overview
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab2" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px] active">
                    Conected Devices
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab3" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Devices With Errors
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab4" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Provisions
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab5" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Presets
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab6" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Firmwares
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab7" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Mikrotik Setup
                </button>
            </li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active" id="tab1">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] flex items-center justify-between">
                        <div class="trezo-card-title">
                            <h5 class="!mb-0">
                                NexACS - Our Smart ONU Manager
                            </h5>
                        </div>
                    </div>
                    <div class="trezo-card-content">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <!-- Total Devices -->
                            <div class="bg-blue-600 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <div class="text-sm">Total Devices</div>
                                        <div class="text-3xl font-bold mt-2">{{ $connected }}</div>
                                    </div>
                                    <i class="material-symbols-outlined !text-5xl">
                                        router
                                    </i>
                                </div>
                                <div class="mt-4 text-xs flex justify-between border-t border-blue-500 pt-2">
                                    <span>GPON: 0</span>
                                    <span>EPON: 0</span>
                                    <span>ETHER: 0</span>
                                </div>
                            </div>
                            <!-- Total Offline -->
                            <div class="bg-green-600 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <div class="text-sm">Online Devices</div>
                                        <div class="text-3xl font-bold mt-2">{{ $online }}</div>
                                    </div>
                                    <i class="material-symbols-outlined !text-5xl">
                                        broadcast_on_home
                                    </i>
                                </div>
                                <div class="mt-4 text-xs flex justify-between border-t border-green-500 pt-2">
                                    <span>GPON: 0</span>
                                    <span>EPON: 0</span>
                                    <span>ETHER: 0</span>
                                </div>
                            </div>
                            <!-- Total Offline -->
                            <div class="bg-gray-800 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <div class="text-sm">Offline Devices</div>
                                        <div class="text-3xl font-bold mt-2">{{ $offline }}</div>
                                    </div>
                                    <i class="material-symbols-outlined !text-5xl">
                                        router_off
                                    </i>
                                </div>
                                <div class="mt-4 text-xs flex justify-between border-t border-gray-600 pt-2">
                                    <span>PwrFail: 0</span>
                                    <span>LoS: 0</span>
                                    <span>N/A: 0</span>
                                </div>
                            </div>

                            <!-- Faulty Devices -->
                            <div class="bg-orange-500 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <div class="text-sm">Active Faults</div>
                                        <div class="text-3xl font-bold mt-2">{{ $withErrors }}</div>
                                    </div>
                                    <i class="material-symbols-outlined !text-5xl">
                                        crisis_alert
                                    </i>
                                </div>
                                <div class="mt-4 text-xs flex justify-between border-t border-orange-400 pt-2">
                                    <span>Warning: 0</span>
                                    <span>Critical: 0</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-[25px] mb-[25px]">
                    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                        <div class="trezo-card-header mb-[20px] md:mb-[25px] flex items-center justify-between">
                            <div class="trezo-card-title">
                                <h5 class="!mb-0">
                                    Status Chart
                                </h5>
                            </div>
                            <div class="trezo-card-subtitle">
                            </div>
                        </div>
                        <div class="trezo-card-content">
                            <div id="statusSummaryChart"></div>
                            <ul class="-mt-[4px]">
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Total
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-success-500 rounded-md" style="width: 60%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Online
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-primary-500 rounded-md" style="width: 30%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Offline
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-purple-500 rounded-md" style="width: 10%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                        <div class="trezo-card-header mb-[20px] md:mb-[25px] flex items-center justify-between">
                            <div class="trezo-card-title">
                                <h5 class="!mb-0">
                                    RX Power Chart
                                </h5>
                            </div>
                            <div class="trezo-card-subtitle">
                            </div>
                        </div>
                        <div class="trezo-card-content">
                            <div id="powerSummaryChart"></div>
                            <ul class="-mt-[4px]">
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Strong
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-success-500 rounded-md" style="width: 60%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Good
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-primary-500 rounded-md" style="width: 30%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Bad
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-purple-500 rounded-md" style="width: 10%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                        <div class="trezo-card-header mb-[20px] md:mb-[25px] flex items-center justify-between">
                            <div class="trezo-card-title">
                                <h5 class="!mb-0">
                                    Device By Vendor Chart
                                </h5>
                            </div>
                            <div class="trezo-card-subtitle">

                            </div>
                        </div>
                        <div class="trezo-card-content">
                            <div id="vendorSummaryChart"></div>
                            <ul class="-mt-[4px]">
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Huawei
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-success-500 rounded-md" style="width: 60%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        ZTE/FiberHome
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-primary-500 rounded-md" style="width: 30%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                                <li class="mb-[10px] md:mb-[12px] last:mb-0">
                                    <span class="block font-medium mb-[2px] md:mb-[4px]">
                                        Nokia
                                    </span>
                                    <div class="leading-none flex items-center">
                                        <div class="flex w-full h-[4px] overflow-hidden rounded-md bg-primary-50 dark:bg-[#172036]">
                                            <div class="flex flex-col justify-center overflow-hidden bg-purple-500 rounded-md" style="width: 10%;"></div>
                                        </div>
                                        <span class="block ml-[15px]">
                                            0%
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab2">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                            <form class="relative sm:w-[265px]">
                                <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                    <i class="material-symbols-outlined !text-[20px]">
                                        search
                                    </i>
                                </label>
                                <input type="text" placeholder="Search device here....." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>
                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Device') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Customer') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Mac') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Wan Type') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Mode') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('SSID') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Signal') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Status') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach($devices as $device)
                                        {{-- <tr>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                {{ explode(' ', $device['_deviceId']['_Manufacturer'] ?? '-')[0] }}
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                {{ $device['_deviceId']['_ProductClass'] ?? '-' }}
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                {{ $device['InternetGatewayDevice']['WANDevice']['1']['WANCommonInterfaceConfig']['WANAccessType']['_value'] ?? '-' }}
                                            </td>
                                            @php
                                                $rawWanMode =
                                                    $device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['1']['WANIPConnection']['1']['ConnectionType']['_value']
                                                    ?? $device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['1']['WANPPPConnection']['1']['ConnectionType']['_value']
                                                    ?? null;

                                                $wanModeLabel = match($rawWanMode) {
                                                    'IP_Routed' => 'Router Mode',
                                                    'IP_Bridged', 'Bridge' => 'Bridge Mode',
                                                    default => 'Unknown',
                                                };
                                            @endphp
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                    {{ $wanModeLabel }}
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                N/A
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                {{ $device['_deviceId']['_SerialNumber'] ?? '-' }}
                                            </td>
                                            @php
                                                if (!function_exists('formatUptime')) {
                                                    function formatUptime($seconds) {
                                                        if (!$seconds) return '-';

                                                        $dtF = new DateTime('@0');
                                                        $dtT = new DateTime("@$seconds");
                                                        return $dtF->diff($dtT)->format('%a days, %h hrs, %i mins');
                                                    }
                                                }

                                                $uptimeSeconds = $device['InternetGatewayDevice']['DeviceInfo']['UpTime']['_value'] ?? null;
                                                $uptimeFormatted = formatUptime($uptimeSeconds);
                                            @endphp

                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                                    {{ $uptimeFormatted }}
                                            </td>
                                            @php
                                                if (!function_exists('getOnlineStatus')) {
                                                    function getOnlineStatus($lastInform) {
                                                        if (!$lastInform) return 'Offline';

                                                        $lastInformTime = strtotime($lastInform);
                                                        $now = time();
                                                        $diff = $now - $lastInformTime;

                                                        if ($diff <= 1800) return 'Online'; // <= 30 min
                                                        if ($diff <= 3600) return 'Offline >30m';
                                                        if ($diff <= 86400) return 'Offline >1h';
                                                        if ($diff <= 2592000) return 'Offline >1d';
                                                        return 'Offline >30d';
                                                    }
                                                }

                                                $lastInform = $device['_lastInform'] ?? null;
                                                $onlineStatus = getOnlineStatus($lastInform);
                                            @endphp
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="inline-block rounded px-2 py-1 text-xs font-semibold ">
                                                    {{ $onlineStatus }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                {{ isset($device['_lastInform']) ? \Carbon\Carbon::parse($device['_lastInform'])->format('Y-m-d H:i:s') : '-' }}
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                        </tr> --}}
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            {{-- {{ $s->links('vendor.pagination.trezo') }} --}}
            </div>
            <div class="tab-pane" id="tab3">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                            <form class="relative sm:w-[265px]">
                                <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                    <i class="material-symbols-outlined !text-[20px]">
                                        search
                                    </i>
                                </label>
                                <input type="text" placeholder="Search device here....." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>
                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Device ID') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Channel') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Code') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Message') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('IP Address') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Detail Retries') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Timestamp') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    {{-- @foreach($leads as $lead) --}}
                                        <tr>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">

                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <div class="flex items-center">
                                                    <div class="ltr:ml-[12px] rtl:mr-[12px]">
                                                        <span class="block font-medium">

                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">

                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                {{-- @if ($lead->status == 'new')
                                                    <span class="px-[8px] py-[3px] inline-block bg-primary-50 dark:bg-[#15203c] text-primary-500 rounded-sm font-medium text-xs">
                                                        Pending
                                                    </span>
                                                @elseif ($lead->status == 'converted')
                                                    <span class="px-[8px] py-[3px] inline-block bg-success-50 dark:bg-[#15203c] text-success-500 rounded-sm font-medium text-xs">
                                                        {{ ucfirst($lead->status) }}
                                                    </span>
                                                @elseif ($lead->status == 'lost')
                                                    <span class="px-[8px] py-[3px] inline-block bg-warning-50 dark:bg-[#15203c] text-warning-500 rounded-sm font-medium text-xs">
                                                        Lost
                                                    </span>
                                                @endif --}}

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="px-[8px] py-[3px] inline-block bg-primary-50 dark:bg-[#15203c] text-primary-500 rounded-sm font-medium text-xs">

                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="px-[8px] py-[3px] inline-block bg-primary-50 dark:bg-[#15203c] text-primary-500 rounded-sm font-medium text-xs">

                                                </span>
                                            </td>
                                        </tr>
                                    {{-- @endforeach --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            {{-- {{ $leads->links('vendor.pagination.trezo') }} --}}
            </div>
            <div class="tab-pane" id="tab4">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                            <form class="relative sm:w-[265px]">
                                <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                    <i class="material-symbols-outlined !text-[20px]">
                                        search
                                    </i>
                                </label>
                                <input type="text" placeholder="Search device here....." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                        <div class="trezo-card-subtitle mt-[15px] sm:mt-0">
                            <button type="button" data-toggle-target="plan" class="inline-block py-[10px] px-[30px] text-warning-500 transition-all rounded-md border border-warning-500 hover:border-warning-500 hover:bg-warning-500 hover:text-white">
                                Upload File
                            </button>
                        </div>
                    </div>
                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Name') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Type') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('OUI') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Product Class') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Version') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    {{-- @foreach($leads as $lead) --}}
                                        <tr>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">

                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <div class="flex items-center">
                                                    <div class="ltr:ml-[12px] rtl:mr-[12px]">
                                                        <span class="block font-medium">

                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">

                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="px-[8px] py-[3px] inline-block bg-primary-50 dark:bg-[#15203c] text-primary-500 rounded-sm font-medium text-xs">

                                                </span>
                                            </td>
                                        </tr>
                                    {{-- @endforeach --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            {{-- {{ $leads->links('vendor.pagination.trezo') }} --}}
            </div>
            <div class="tab-pane" id="tab5">
            </div>
            <div class="tab-pane" id="tab6">
            </div>
            <div class="tab-pane" id="tab7">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                        </div>
                    </div>
                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">

                    </div>
                </div>
            {{-- {{ $leads->links('vendor.pagination.trezo') }} --}}
            </div>
        </div>
    </div>

    <!-- Upload File -->
    <div class="add-new-popup z-[999] fixed transition-all inset-0 overflow-x-hidden overflow-y-auto" id="plan">
        <div class="popup-dialog flex transition-all max-w-[550px] min-h-full items-center mx-auto">
            <div class="trezo-card w-full bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                <div class="trezo-card-header bg-gray-50 dark:bg-[#15203c] mb-[20px] md:mb-[25px] flex items-center justify-between -mx-[20px] md:-mx-[25px] -mt-[20px] md:-mt-[25px] p-[20px] md:p-[25px] rounded-t-md">
                    <div class="trezo-card-title">
                        <h5 class="mb-0">
                            Upload File
                        </h5>
                    </div>
                    <div class="trezo-card-subtitle">
                        <button type="button" class="text-[23px] transition-all leading-none text-black dark:text-white hover:text-primary-500" id="plan-toggle" data-toggle-target="plan">
                            <i class="ri-close-fill"></i>
                        </button>
                    </div>
                </div>
                <div class="trezo-card-content pb-[20px] md:pb-[25px]">
                    <form action="{{ route('firmware.upload') }}" method="POST">
                        @csrf
                        <div>
                            <label for="package" class="mb-[10px] text-black dark:text-white font-medium block">
                                File Type
                            </label>
                            <select name="package" required
                                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white">
                                    <option value="">Firmware Upgrade Image</option>
                                    <option value="">Web Content</option>
                                    <option value="">Vendor Config file</option>
                                    <option value="">Tone file</option>
                                    <option value="">Ringer file</option>
                                    <option value="">Mikrotik Factory Config file</option>
                            </select>
                        </div>
                        <div>
                            <label for="package" class="mb-[10px] text-black dark:text-white font-medium block">
                                OUI (Vendor)
                            </label>
                            <select name="package" required
                                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white">
                                    <option value=""></option>
                            </select>
                        </div>
                        <div>
                            <label for="package" class="mb-[10px] text-black dark:text-white font-medium block">
                                Product Class
                            </label>
                            <select name="package" required
                                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white">
                                    <option value=""></option>
                            </select>
                        </div>
                        <div class="mt-[20px] md:mt-[25px] text-center">
                            <button class="inline-block py-[10px] px-[30px] bg-danger-500 text-white transition-all hover:bg-danger-400 rounded-md border border-danger-500 hover:border-danger-400" type="button" id="plan-toggle" data-toggle-target="plan">
                                Close
                            </button>
                            <button class="inline-block py-[10px] px-[30px] bg-primary-500 text-white transition-all hover:bg-primary-400 rounded-md border border-primary-500 hover:border-primary-400 ltr:mr-[11px] rtl:ml-[11px] mb-[15px]" type="submit">
                                Upload File
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="grow"></div>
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
