<form action="{{ route('customer.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4" id="upload_form" novalidate>
    @csrf

    <div class="p-4">
        <div class="mb-4">
            <label for="file_download" class="mb-[10px] text-black dark:text-white font-medium block">
                {{ __('Download sample customer CSV file') }}
            </label>
            <a href="{{ asset(Storage::url('uploads/sample')).'/sample-customer.csv' }}" download class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
                <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                    download
                </i>
                {{  __('Download Sample') }}
            </span>
            </a>
        </div>

        <div class="sm:col-span-2">
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Select CSV File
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
                    <input type="file" name="file" id="fileInput" multiple class="absolute top-0 left-0 right-0 bottom-0 rounded-md z-[1] opacity-0 cursor-pointer">
                </div>
                <ul id="fileList"></ul>
            </div>
        </div>
    </div>

    <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
        <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
            <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                    upload
                </i>
                {{  __('Upload') }}
            </span>
        </button>
    </div>
</form>
