<form action="{{ route('leads.store') }}" method="POST">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Lead Name
            </label>
            <input type="text" name="name" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Lead Name">
        </div>
        <div >
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Phone Number
            </label>
            <input type="number" name="phone" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Phone Number">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Lead email
            </label>
            <input type="email" name="email" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Lead email">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Lead Location
            </label>
            <input type="text" name="location" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Lead Location">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Created By
            </label>
            <input type="text" name="by" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Your Name">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Created On
            </label>
            <input type="date" name="date" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Select Date">
        </div>
    </div>
    <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
        <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
            <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                    add
                </i>
                {{  __('Create Lead') }}
            </span>
        </button>
    </div>
</form>
