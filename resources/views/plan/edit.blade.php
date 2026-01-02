@props(['uid' => uniqid()])
<form action="{{ route('plans.update', $plan->id) }}" method="POST">
    @csrf
    @method('PUT')
    @if (\Auth::user()->type == 'super admin')
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Plan Name
            </label>
            <input type="text" name="name" value="{{ $plan->name }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Test Plan">
        </div>
        <div >
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Plan Price
            </label>
            <input type="number" value="{{ $plan->price }}" name="price" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="1000">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Plan Duration
            </label>
            <select name="duration" class="h-[55px] rounded-md border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[13px] block w-full outline-0 cursor-pointer transition-all focus:border-primary-500">
                <option selected="">{{ $plan->duration }}</option>
                @foreach ( $arrDuration as $key => $Duration)
                    <option value="{{ $key }}">{{ $Duration }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Maximum Customers
            </label>
            <input type="text" name="max_customers" value="{{ $plan->max_customers }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="-1">
            <span class="ms-2">Use -1 for unlimited customers</span>
        </div>
    </div>
    @else
    @endif
    <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
        {{-- <button type="button" class="rounded-md inline-block transition-all font-medium ltr:mr-[15px] rtl:ml-[15px] px-[26.5px] py-[12px] bg-danger-500 text-white hover:bg-danger-400">
            Cancel
        </button> --}}
        <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
            <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                    add
                </i>
                {{  __('Edit Plan') }}
            </span>
        </button>
    </div>
</form>
