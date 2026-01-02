@extends('layouts.app')

{{-- @section('title', 'Create Coupon') --}}

@section('content')
     <!-- Leads -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-[25px] mb-[25px]">

                <!-- Total Leads -->
                <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-content relative">
                        <div class="mt-[8px] md:mt-[10px] flex items-end justify-between">
                            <div>
                                <span class="block mb-[4px]">
                                    Total Leads
                                </span>
                                <h3 class="!mb-0 !text-[20px]">
                                    {{ $leads->count() }}
                                </h3>
                            </div>
                            <div class="w-[55px] lg:w-[60px] h-[55px] lg:h-[60px] flex items-center justify-center rounded-full text-white bg-primary-500">
                                <i class="material-symbols-outlined !text-[28px]">
                                    group
                                </i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Leads -->
                <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-content relative">
                        <div class="mt-[8px] md:mt-[10px] flex items-end justify-between">
                            <div>
                                <span class="block mb-[4px]">
                                    Pending Leads
                                </span>
                                <h3 class="!mb-0 !text-[20px]">
                                    {{ $leads->where('status', 'new')->count() }}
                                </h3>
                            </div>
                            <div class="w-[55px] lg:w-[60px] h-[55px] lg:h-[60px] flex items-center justify-center rounded-full text-white bg-info-500">
                                <i class="material-symbols-outlined !text-[28px]">
                                    group
                                </i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Converted Leads -->
                <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-content relative">
                        <div class="mt-[8px] md:mt-[10px] flex items-end justify-between">
                            <div>
                                <span class="block mb-[4px]">
                                    Converted Leads
                                </span>
                                <h3 class="!mb-0 !text-[20px]">
                                    {{ $leads->where('status', 'converted')->count() }}
                                </h3>
                            </div>
                            <div class="w-[55px] lg:w-[60px] h-[55px] lg:h-[60px] flex items-center justify-center rounded-full text-white bg-success-500">
                                <i class="material-symbols-outlined !text-[28px]">
                                    group
                                </i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lost Leads -->
                <div class="trezo-card bg-white dark:bg-[#0c1427] p-[20px] md:p-[25px] rounded-md">
                    <div class="trezo-card-content relative">
                        <div class="mt-[8px] md:mt-[10px] flex items-end justify-between">
                            <div>
                                <span class="block mb-[4px]">
                                    Lost Leads
                                </span>
                                <h3 class="!mb-0 !text-[20px]">
                                    {{ $leads->where('status', 'lost')->count() }}
                                </h3>
                            </div>
                            <div class="w-[55px] lg:w-[60px] h-[55px] lg:h-[60px] flex items-center justify-center rounded-full text-white bg-warning-500">
                                <i class="material-symbols-outlined !text-[28px]">
                                    group
                                </i>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Leads -->
            <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
                <div class="trezo-card-header mb-[20px] md:mb-[25px] sm:flex items-center justify-between">
                    <div class="trezo-card-title">
                        <form class="relative sm:w-[265px]">
                            <label class="leading-none absolute ltr:left-[13px] rtl:right-[13px] text-black dark:text-white mt-px top-1/2 -translate-y-1/2">
                                <i class="material-symbols-outlined !text-[20px]">
                                    search
                                </i>
                            </label>
                            <input type="text" placeholder="Search lead here....." class="bg-gray-50 border border-gray-50 h-[36px] text-xs rounded-md w-full block text-black pt-[11px] pb-[12px] ltr:pl-[38px] rtl:pr-[38px] ltr:pr-[13px] ltr:md:pr-[16px] rtl:pl-[13px] rtl:md:pl-[16px] placeholder:text-gray-500 outline-0 dark:bg-[#15203c] dark:text-white dark:border-[#15203c] dark:placeholder:text-gray-400">
                        </form>
                    </div>
                    <div class="trezo-card-subtitle mt-[15px] sm:mt-0">
                        @can('create lead')
                            <div>
                                <x-modal title="Create Lead" trigger="Create Lead">
                                    @include('leads.create')
                                </x-modal>
                            </div>
                        @endcan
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
                                        {{ __('Email') }}
                                    </th>
                                    <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                        {{ __('Phone') }}
                                    </th>
                                    <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                        {{ __('Location') }}
                                    </th>
                                    <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                        {{ __('Status') }}
                                    </th>
                                    <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                        {{ __('Created By') }}
                                    </th>
                                    <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                        {{ __('Created On') }}
                                    </th>
                                    <th class="font-medium ltr:text-left rtl:text-right px-[20px] py-[11px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 bg-primary-50 dark:bg-[#15203c] whitespace-nowrap">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="text-black dark:text-white">
                                @foreach($leads as $lead)
                                    <tr>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            <span class="text-gray-500 dark:text-gray-400">
                                                {{ $lead->name }}
                                            </span>
                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            <div class="flex items-center">
                                                <div class="ltr:ml-[12px] rtl:mr-[12px]">
                                                    <span class="block font-medium">
                                                        {{ $lead->email ?? '-' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            {{ $lead->phone ?? '-' }}
                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            <span class="text-gray-500 dark:text-gray-400">
                                                {{ $lead->location ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            @if ($lead->status == 'new')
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
                                            @endif

                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            <span class="px-[8px] py-[3px] inline-block bg-primary-50 dark:bg-[#15203c] text-primary-500 rounded-sm font-medium text-xs">
                                                @ {{ $lead->by ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            <span class="px-[8px] py-[3px] inline-block bg-primary-50 dark:bg-[#15203c] text-primary-500 rounded-sm font-medium text-xs">
                                                {{ $lead->created_at ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="ltr:text-left rtl:text-right whitespace-nowrap px-[20px] py-[17px] md:ltr:first:pl-[25px] md:rtl:first:pr-[25px] ltr:first:pr-0 rtl:first:pl-0 border-b border-gray-100 dark:border-[#172036]">
                                            <div class="flex items-center gap-[9px]">
                                                @if($lead->status == 'new' && Auth::user()->can('edit lead'))
                                                    @can('lead convert')
                                                        <x-modal title="Convert {{ $lead->name }}" trigger="Convert" :uid="$lead->id">
                                                            @include('leads.convert', ['lead' => $lead])
                                                        </x-modal>
                                                    @endcan
                                                @endif
                                                @can('lead edit')
                                                    <x-modal title="Update {{ $lead->name }}" trigger="Update" :uid="$lead->id">
                                                        @include('leads.edit', ['lead' => $lead])
                                                    </x-modal>
                                                @endcan
                                                @if(Gate::check('delete lead'))
                                                    <form action="{{ route('leads.destroy', $lead->id) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="inline-block transition-all rounded-md font-medium px-[13px] py-[6px] text-danger-500 border border-danger-500 hover:bg-danger-500 hover:text-white" id="customTooltip" data-text="Delete">
                                                            {{-- <span class="inline-block relative ltr:pl-[22px] rtl:pr-[22px]"> --}}
                                                                {{-- <i class="material-symbols-outlined !text-[22px] absolute ltr:-left-[4px] rtl:-right-[4px] top-1/2 -translate-y-1/2">
                                                                delete
                                                                </i> --}}
                                                                Delete
                                                            {{-- </span> --}}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {{ $leads->links('vendor.pagination.trezo') }}
    <div class="grow"></div>
@endsection
