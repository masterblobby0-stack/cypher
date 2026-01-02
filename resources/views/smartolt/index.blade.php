@extends('layouts.app')

@section('content')
    <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
        <div class="trezo-card-header mb-[20px] flex items-center justify-between">
            <div class="trezo-card-title">
                <h5 class="!mb-0">
                    Smart OLT Overview
                </h5>
            </div>
        </div>
        <div class="trezo-card-content">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Waiting Authorization -->
                <div class="bg-blue-600 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm">Waiting authorization</div>
                            <div class="text-3xl font-bold mt-2">0</div>
                        </div>
                        <i class="material-symbols-outlined !text-5xl">
                            wand_stars
                        </i>
                    </div>
                    <div class="mt-4 text-xs flex justify-between border-t border-blue-500 pt-2">
                        <span>EPON: 0</span>
                        <span>GPON: 0</span>
                    </div>
                </div>
                <!-- Online -->
                <div class="bg-green-600 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm">Online</div>
                            <div class="text-3xl font-bold mt-2">0</div>
                        </div>
                        <i class="material-symbols-outlined !text-5xl">
                            storage
                        </i>
                    </div>
                    <div class="mt-4 text-xs text-green-100 border-t border-green-500 pt-2">
                        Total authorized: 0
                    </div>
                </div>
                <!-- Total Offline -->
                <div class="bg-gray-800 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm">Total offline</div>
                            <div class="text-3xl font-bold mt-2">0</div>
                        </div>
                        <i class="material-symbols-outlined !text-5xl">
                            close
                        </i>
                    </div>
                    <div class="mt-4 text-xs flex flex-wrap gap-x-2 border-t border-gray-700 pt-2 justify-between">
                        <span>PwrFail: 0</span>
                        <span>LoS: 0</span>
                        <span>N/A: 0</span>
                    </div>
                </div>

                <!-- Low Signals -->
                <div class="bg-orange-500 text-white rounded-xl p-4 shadow-md flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm">Low signals</div>
                            <div class="text-3xl font-bold mt-2">0</div>
                        </div>
                        <i class="material-symbols-outlined !text-5xl">
                            warning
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
    <div class="trezo-tabs product-details-tabs" id="trezo-tabs">
        <ul class="navs">
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab1" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px] active">
                    Configured Onus
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab2" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Unconfigured Onus
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab3" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    VLans
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab4" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Zones
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab5" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    Profiles
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab6" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    OBD
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab7" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    OLT
                </button>
            </li>
            <li class="nav-item inline-block">
                <button type="button" data-tab="tab8" class="nav-link block md:text-md py-[10px] md:py-[12px] px-[15px] md:px-[20px] transition-all relative font-medium rounded-t-md ltr:-mr-[4px] rtl:-ml-[4px]">
                    API Setup
                </button>
            </li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active" id="tab1">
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
                                            {{ __('Customer') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Customer Id') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('SN') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('OLT') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('State') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Board') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Port') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Signal') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('RX Signal') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    {{-- @foreach($leads as $lead) --}}
                                        <tr>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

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

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">

                                            </td>
                                        </tr>
                                    {{-- @endforeach --}}
                                </tbody>
                            </table>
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
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Pon Type') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('OLT ID') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('SN') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('ONU Type') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Board') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Port') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('ONU') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach($unconfigured as $onu)
                                        <tr>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ strtoupper($onu['pon_type']) }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $onu['olt_id'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $onu['sn'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $onu['onu_type_name'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $onu['board'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $onu['port'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $onu['onu'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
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
                                <input type="text" placeholder="Search VLAN..." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>

                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">#</th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">VLAN ID</th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">VLAN</th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">Description</th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">OLT ID</th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">Scope</th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach($vlans as $index => $vlan)
                                        <tr>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">{{ $index + 1 }}</td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">{{ $vlan['id'] }}</td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">{{ $vlan['vlan'] }}</td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">{{ $vlan['description'] ?? '-' }}</td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">{{ $vlan['olt_id'] }}</td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036] uppercase">{{ $vlan['scope'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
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
                                <input type="text" placeholder="Search zone..." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>

                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Zone ID') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Zone Name') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach ($zones as $zone)
                                        <tr>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $zone['id'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $zone['name'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab5">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                            <form class="relative sm:w-[265px]">
                                <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                    <i class="material-symbols-outlined !text-[20px]">
                                        search
                                    </i>
                                </label>
                                <input type="text" placeholder="Search profile..." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>

                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('ID') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Name') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Speed (kbps)') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Direction') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Type') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach ($profiles as $profile)
                                        <tr>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $profile['id'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $profile['name'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ number_format($profile['speed']) }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036] capitalize">
                                                {{ $profile['direction'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036] capitalize">
                                                {{ $profile['type'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab6">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                            <form class="relative sm:w-[265px]">
                                <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                    <i class="material-symbols-outlined !text-[20px]">
                                        search
                                    </i>
                                </label>
                                <input type="text" placeholder="Search ODB..." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>

                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('ID') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Name') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Latitude') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Longitude') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Zone ID') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach ($odbs as $odb)
                                        <tr>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $odb['id'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $odb['name'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $odb['latitude'] ?? '-' }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $odb['longitude'] ?? '-' }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $odb['zone_id'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab7">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                        <div class="trezo-card-title">
                            <form class="relative sm:w-[265px]">
                                <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                    <i class="material-symbols-outlined !text-[20px]">
                                        search
                                    </i>
                                </label>
                                <input type="text" placeholder="Search OLTs..." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                            </form>
                        </div>
                    </div>

                    <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('ID') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Name') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Hardware Version') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('IP Address') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('Telnet Port') }}
                                        </th>
                                        <th class="font-medium px-[20px] py-[11px] bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                            {{ __('SNMP Port') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="text-black dark:text-white">
                                    @foreach ($olts as $olt)
                                        <tr>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $olt['id'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $olt['name'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $olt['olt_hardware_version'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $olt['ip'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $olt['telnet_port'] }}
                                            </td>
                                            <td class="px-[20px] py-[17px] border-b border-gray-100 dark:border-[#172036]">
                                                {{ $olt['snmp_port'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab8">
                <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                    <form action="{{ route('smartolt.store') }}" method="POST">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-[20px] md:gap-[25px]">
                            <div>
                                <label class="mb-[10px] text-black dark:text-white font-medium block">
                                    SmartOLT Domain
                                </label>
                                <input type="text" name="domain" id="domain" value="{{ isset($accounts['domain']) ? $accounts['domain'] : '' }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter SmartOLT Domain">
                            </div>
                            <div>
                                <label class="mb-[10px] text-black dark:text-white font-medium block">
                                    API Token
                                </label>
                                <input type="text" name="token" value="{{ isset($accounts['token']) ? $accounts['token'] : '' }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter API Token">
                            </div>
                            <div>
                                <label class="mb-[10px] text-black dark:text-white font-medium block">
                                    Deactivate ONU on Expiry?
                                </label>
                                <select name="deactivate_onu" id="deactivate_onu" class="h-[55px] rounded-md border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[13px] block w-full outline-0 cursor-pointer transition-all focus:border-primary-500">
                                    <option value="0" {{ isset($accounts['deactivate_onu']) && $accounts['deactivate_onu'] == '0' ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ isset($accounts['deactivate_onu']) && $accounts['deactivate_onu'] == '1' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
                            <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
                                <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                                    <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                                        save
                                    </i>
                                    {{ __('Save Changes') }}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="grow"></div>
@endsection
