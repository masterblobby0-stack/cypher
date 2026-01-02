<div>
    <input
        type="text"
        wire:model.live="search"
        placeholder="Search..."
        class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 transition-all placeholder:text-gray-500 dark:placeholder:text-gray-400 focus:border-primary-500"
    />
</div>

{{-- <script>
    document.addEventListener('DOMContentLoaded', () => {
        window.addEventListener('trigger-search', event => {
            const url = new URL(window.location.href);
            url.searchParams.set('search', event.detail.query);
            url.searchParams.set('pppoe_page', 1);
            url.searchParams.set('hotspot_page', 1);
            window.location.href = url.toString();
        });
    });
</script> --}}
