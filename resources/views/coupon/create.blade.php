<form action="{{ route('coupons.store') }}" method="POST" x-data="{ mode: 'manual', code: '{{ \Str::random(8) }}' }">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
        <!-- Name -->
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">Coupon Name</label>
            <input type="text" name="name" required
                class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 focus:border-primary-500"
                placeholder="Test Coupon">
        </div>

        <!-- Limit -->
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">Limit</label>
            <input type="number" name="limit" required
                class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 focus:border-primary-500"
                placeholder="2">
        </div>

        <!-- Discount -->
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">Discount</label>
            <input type="text" name="discount" required
                class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 focus:border-primary-500"
                placeholder="5">
            <span class="text-sm text-gray-500">{{__('Note: Discount in Percentage')}}</span>
        </div>

        <!-- Mode -->
        <div class="sm:col-span-2">
            <label class="mb-[10px] text-black dark:text-white font-medium block">Mode</label>
            <div class="form-radio flex items-center gap-[20px]">
                <label class="flex items-center cursor-pointer">
                    <input type="radio" name="mode" value="manual" x-model="mode" checked
                        class="mr-2 cursor-pointer">
                    Manual
                </label>
                <label class="flex items-center cursor-pointer">
                    <input type="radio" name="mode" value="auto" x-model="mode"
                        class="mr-2 cursor-pointer">
                    Auto Generate
                </label>
            </div>
        </div>

        <!-- Manual Code Input -->
        <div class="sm:col-span-2" x-show="mode === 'manual'" x-transition>
            <label class="mb-[10px] text-black dark:text-white font-medium block">Code</label>
            <input type="text" name="code" x-bind:required="mode === 'manual'"
                class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 focus:border-primary-500"
                placeholder="Enter Code">
        </div>

        <!-- Auto Generated Code -->
        <div class="sm:col-span-2" x-show="mode === 'auto'" x-transition>
            <label class="mb-[10px] text-black dark:text-white font-medium block">Generated Code</label>
            <div class="flex items-center gap-4">
                <input type="text" :value="code" readonly
                    class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 focus:border-primary-500">
                <button type="button"
                    @click="code = Math.random().toString(36).substr(2, 8).toUpperCase()"
                    class="bg-primary-500 text-white px-4 py-2 rounded-md hover:bg-primary-400 transition-all">
                    Regenerate
                </button>
            </div>
        </div>

        <!-- Hidden Code input always submitted when auto is selected -->
        <input type="hidden" name="code" :value="mode === 'auto' ? code : null">
    </div>

    <!-- Submit Button -->
    <div class="mt-[25px] text-right">
        <button type="submit"
            class="bg-primary-500 text-white py-[12px] px-[26.5px] rounded-md hover:bg-primary-400 transition-all">
            <span class="inline-block relative pl-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute left-0 top-1/2 -translate-y-1/2">
                    add
                </i>
                {{ __('Create Coupon') }}
            </span>
        </button>
    </div>
</form>
