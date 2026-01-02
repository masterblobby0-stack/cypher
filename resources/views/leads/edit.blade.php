<form action="{{ route('leads.updateStatus', $lead->id) }}" method="POST">
    @csrf
    {{-- @method('PUT') --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
        <div class="sm:col-span-2">
            <label class="mb-[10px] text-black dark:text-white font-medium block">
                Lead Status
            </label>
            <select name="status" required
                class="h-[55px] w-full rounded-md border border-gray-200 bg-white px-[17px] text-black outline-0 dark:border-[#172036] dark:bg-[#0c1427] dark:text-white">
                @foreach ($arrStatus as $k => $v)
                    <option value="{{ $k }}"  {{ $lead->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="mt-[20px] md:mt-[25px] ltr:text-right rtl:text-left">
        <button type="submit" class="inline-block bg-primary-500 text-white py-[12px] px-[26.5px] transition-all rounded-md hover:bg-primary-400">
            <span class="inline-block relative ltr:pl-[25px] rtl:pr-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute ltr:left-0 rtl:right-0 top-1/2 -translate-y-1/2">
                    add
                </i>
                {{  __('Update Lead') }}
            </span>
        </button>
    </div>
</form>
