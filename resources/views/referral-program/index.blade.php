@extends('layouts.app')

{{-- @section('title', 'Create Coupon') --}}
<style>
    .switch {
        --false: #E81B1B;
        --true: #009068;
    }

    input[type=checkbox] {
        appearance: none;
        height: 2rem;
        width: 3.5rem;
        background-color: #fff;
        position: relative;
        border-radius: .2em;
        cursor: pointer;
    }

    input[type=checkbox]::before {
        content: '';
        display: block;
        height: 1.9em;
        width: 1.9em;
        transform: translate(-50%, -50%);
        position: absolute;
        top: 50%;
        left: calc(1.9em/2 + .3em);
        background-color: var(--false);
        border-radius: .2em;
        transition: .3s ease;
    }
    input[type=checkbox]:checked::before {
        background-color: var(--true);
        left: calc(100% - (1.9em/2 + .3em));
    }
</style>
@push('scripts')
<script type="text/javascript">
    function enable() {
        const checkbox = document.getElementById('is_enable');
        const referralDivs = document.querySelectorAll('.referralDiv');

        referralDivs.forEach(div => {
            if (checkbox.checked) {
                div.classList.remove('disabledCookie');
            } else {
                div.classList.add('disabledCookie');
            }
        });
    }

    // Trezo Tabs
    const trezoTabsID = document.getElementById("trezo-tabs");
    if (trezoTabsID) {
        document.addEventListener("DOMContentLoaded", function() {
            // Function to handle tab switching for each tab group
            function setupTabs() {
                const tabGroups = document.querySelectorAll('.trezo-tabs');
                tabGroups.forEach((group) => {
                    const tabs = group.querySelectorAll(".nav-link");
                    const contents = group.querySelectorAll(".tab-pane");
                    tabs.forEach(tab => {
                        tab.addEventListener("click", function() {
                            // Remove 'active' class from all tabs and hide all contents
                            tabs.forEach(t => t.classList.remove("active"));
                            contents.forEach(content => content.classList.remove("active"));
                            // Add 'active' class to the clicked tab and show the corresponding content
                            tab.classList.add("active");
                            const contentId = tab.getAttribute("data-tab");
                            document.getElementById(contentId).classList.add("active");
                        });
                    });
                    // Set the first tab as the default active tab
                    if (tabs.length > 0) {
                        tabs[0].click();
                    }
                });
            }
            // Initialize tabs for all groups
            setupTabs();
        });
    }

</script>


@endpush
@php
    $settings = Utility::getAdminPaymentSetting();
    $currency = isset($settings['currency_symbol']) ? $settings['currency_symbol'] : 'Ksh';
@endphp
@section('content')

    <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
        <div class="trezo-card-content -mx-[20px] md:-mx-[25px]">
            <div class="trezo-tabs" id="trezo-tabs">
                <ul class="navs mb-[20px] md:mb-[30px] lg:mb-[50px] md:px-[16px] lg:px-[85px]">
                    <li class="nav-item inline-block mb-[10px] md:mb-0 mx-[10px] md:mx-[15px] lg:mx-[23px] ltr:first:ml-0 rtl:first:mr-0 ltr:last:mr-0 rtl:last:ml-0">
                        <button type="button" data-tab="transaction" class="nav-link block lg:tracking-[2px] text-xs uppercase font-medium pb-[5px] md:pb-[10px] transition-all relative active">
                            {{ __('Transaction') }}
                        </button>
                    </li>
                    <li class="nav-item inline-block mb-[10px] md:mb-0 mx-[10px] md:mx-[15px] lg:mx-[23px] ltr:first:ml-0 rtl:first:mr-0 ltr:last:mr-0 rtl:last:ml-0">
                        <button type="button" data-tab="payout-request" class="nav-link block lg:tracking-[2px] text-xs uppercase font-medium pb-[5px] md:pb-[10px] transition-all relative">
                            {{ __('Payout Request') }}
                        </button>
                    </li>
                    <li class="nav-item inline-block mb-[10px] md:mb-0 mx-[10px] md:mx-[15px] lg:mx-[23px] ltr:first:ml-0 rtl:first:mr-0 ltr:last:mr-0 rtl:last:ml-0">
                        <button type="button" data-tab="settings" class="nav-link block lg:tracking-[2px] text-xs uppercase font-medium pb-[5px] md:pb-[10px] transition-all relative">
                            {{ __('Settings') }}
                        </button>
                    </li>
                </ul>
                <div class="tab-content md:px-[16px] lg:px-[85px]">
                    <div class="tab-pane active" id="transaction">
                        <h3 class="!mb-[20px] md:!mb-[25px] lg:!mb-[35px] !text-gray-900 dark:!text-gray-400 !text-lg">
                            {{ __('Transaction') }}
                        </h3>
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            #
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Company Name') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Referral Company Name') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Plan Name') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Plan Price') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Commission (%)') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Commission Amount') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transactions as $key => $transaction)
                                        <tr>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ ++$key }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ !empty($transaction->getCompany) ? $transaction->getCompany->name : '-' }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ !empty($transaction->getUser) ? $transaction->getUser->name : '-' }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ !empty($transaction->getPlan) ? $transaction->getPlan->name : '-' }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ $currency . $transaction->plan_price }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ $transaction->commission }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ $currency . ($transaction->plan_price * $transaction->commission) / 100 }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane" id="payout-request">
                        <h3 class="!mb-[20px] md:!mb-[25px] lg:!mb-[35px] !text-gray-900 dark:!text-gray-400 !text-lg">
                            {{ __('Payout Request') }}
                        </h3>
                        <div class="table-responsive overflow-x-auto">
                            <table class="w-full">
                                <thead class="text-black dark:text-white">
                                    <tr>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            #
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Company Name') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Requested Date')}}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Requested Amount') }}
                                        </th>
                                        <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] bg-gray-50 dark:bg-[#15203c] whitespace-nowrap first:rounded-tl-md cursor-pointer relative" data-column="id">
                                            {{ __('Action') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($payRequests as $key => $transaction)
                                        <tr>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ ++$key }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ !empty( $transaction->getCompany) ? $transaction->getCompany->name : '-'}}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ $transaction->date }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    {{ $currency . $transaction->req_amount }}
                                                </span>
                                            </td>
                                            <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                                <div class="flex items-center gap-[9px]">
                                                    <a href="{{route('amount.request',[$transaction->id,1])}}" class="text-success-500 dark:text-success-400 leading-none custom-tooltip" id="customTooltip" data-text="Edit">
                                                        <i class="material-symbols-outlined !text-md">
                                                            check
                                                        </i>
                                                        <span class="tooltip-text">Accept</span>
                                                    </a>
                                                    <a href="{{route('amount.request',[$transaction->id,0])}}" class="text-danger-500 leading-none custom-tooltip" id="customTooltip" data-text="Delete">
                                                        <i class="material-symbols-outlined !text-md">
                                                            close
                                                        </i>
                                                        <span class="tooltip-text">Reject</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane" id="settings">
                        <h3 class="!mb-[20px] md:!mb-[25px] lg:!mb-[33px] !text-gray-900 dark:!text-gray-400 !text-lg">
                            {{ __('Settings') }}
                        </h3>
                        <form action="{{ route('referral-program.store') }}" method="POST">
                            @csrf
                            <div class="card-header flex-column flex-lg-row d-flex align-items-lg-center gap-2 justify-content-between">
                                <label class="switch">
                                    <input type="checkbox" name="is_enable" id="is_enable" {{ isset($setting) && $setting->is_enable == '1' ? 'checked' : '' }} onclick="enable()">
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
                                <div>
                                    <label for="percentage" class="mb-[10px] text-black dark:text-white font-medium block">
                                        {{ __('Commission Percentage (%)') }}
                                    </label>
                                    <input type="number" name="percentage" id="percentage" required value="{{ isset($setting) ? $setting->percentage : '' }}" class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="{{ __('Enter Commission Percentage') }}">
                                </div>
                                <div >
                                    <label for="minimum_threshold_amount" class="mb-[10px] text-black dark:text-white font-medium block">
                                        {{ __('Minimum Threshold Amount') }}
                                    </label>
                                    <input type="number" name="minimum_threshold_amount" id="minimum_threshold_amount" value="{{ isset($setting) ? $setting->minimum_threshold_amount : '' }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="{{ __('Enter Minimum Payout') }}">
                                </div>

                                <div>
                                    <label for="guideline" class="mb-[10px] text-black dark:text-white font-medium block">
                                        {{ __('GuideLines') }}
                                    </label>
                                    <textarea name="guideline" id="guideline" class="h-[140px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] p-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500">{{ isset($setting) ? $setting->guideline : '' }}</textarea>
                                </div>
                            </div>
                            <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
                                <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
                                    <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                                        <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                                            add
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
    </div>

    <div class="grow"></div>
@endsection
