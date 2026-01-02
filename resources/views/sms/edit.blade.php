<form action="{{ route('sms.update', $sms->id) }}" method="POST" class="needs-validation" novalidate>
    @csrf
    @method('PUT')
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">

        <!-- Template Name -->
        @if ($sms->is_system == '0')
        <div class="sm:col-span-2">
            <label class="mb-[10px] block font-medium text-black dark:text-white">Template Name</label>
            <input type="text" name="type" value="{{ $sms->type }}" required placeholder="Enter Template Name"
                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white" />
        </div>
        @endif
        <div class="w-full mb-4 sm:col-span-2">
            <div class="text-gray-600 dark:text-gray-300 text-sm font-medium mb-2">Placeholders</div>
            <div class="flex flex-wrap gap-2">
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{username}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{contact}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{account}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{balance}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{amount}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{company}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{support}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{package}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{expiry}</span>
                <span class="px-[8px] py-[3px] inline-block bg-info-50 dark:bg-[#15203c] text-info-500 rounded-sm font-medium text-md">{paybill}</span>
            </div>
        </div>

        <!-- Template -->
        <div class="sm:col-span-2">
            <label class="mb-[10px] block font-medium text-black dark:text-white">Template</label>
            <textarea name="template" class="h-[140px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] p-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Template">{{ $sms->template }}</textarea>
        </div>
    </div>

    <div class="mt-[25px] text-right">
        <button type="submit" class="bg-primary-500 text-white py-[12px] px-[26.5px] rounded-md hover:bg-primary-400 transition-all">
            <span class="inline-block relative pl-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute left-0 top-1/2 -translate-y-1/2">save</i>
                {{ __('Create Template') }}
            </span>
        </button>
    </div>
</form>
