<form action="{{ route('expense.update', $expense->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Expense Name
            </label>
            <input type="text" name="title" value="{{ $expense->title }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Name">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Expense Amount
            </label>
            <input type="text" name="amount" value="{{ $expense->amount }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Amount">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Expense Category
            </label>
            <select name="category" required
                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white">
               @foreach ($category as $value)
                    <option value="{{ $value }}" {{ $expense->category === $value ? 'selected' : '' }}>
                        {{ ucfirst($value) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Payment Method
            </label>
            <select name="payment_method" required
                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white">
                @foreach ($payment as $k => $v)
                    <option value="{{ $k }}" {{ $expense->payment_method === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Expense Date
            </label>
            <input type="date" name="date" value="{{ $expense->date }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Select Date">
        </div>
        <div>
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Reciept/Invoice Reference
            </label>
            <input type="text" name="reference" value="{{ $expense->reference }}" required class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Reference">
        </div>
        <div class="sm:col-span-2">
            <label class="mb-[10px] block font-medium text-black dark:text-white">Expense Description</label>
            <textarea name="description" class="h-[140px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] p-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500" placeholder="Enter Template">{{ $expense->description }}</textarea>
        </div>
        <div class="sm:col-span-2">
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Attachments
            </label>
            <div id="fileUploader">
                <div class="relative flex items-center justify-center overflow-hidden rounded-md py-[20px] px-[20px] border border-gray-200 dark:border-[#172036]">
                    <div class="flex items-center justify-center">
                        <div class="w-[35px] h-[35px] border border-gray-100 dark:border-[#15203c] flex items-center justify-center rounded-md text-primary-500 text-lg ltr:mr-[12px] rtl:ml-[12px]">
                            <i class="ri-upload-2-line"></i>
                        </div>
                        <p class="!leading-[1.5]">
                            <strong class="text-black dark:text-white">Click to upload</strong><br> you file here
                        </p>
                    </div>
                    <input type="file" name="attachments[]" id="fileInput" multiple class="absolute top-0 left-0 right-0 bottom-0 rounded-md z-[1] opacity-0 cursor-pointer">
                </div>
                <ul id="fileList"></ul>
            </div>
        </div>
    </div>
    <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
        <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
            <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                    add
                </i>
                {{  __('Create Expense') }}
            </span>
        </button>
    </div>
</form>
