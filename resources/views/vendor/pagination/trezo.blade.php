@if ($paginator->hasPages())
    <div class="trezo-card bg-white dark:bg-[#0c1427] mb-[25px] p-[20px] md:p-[25px] rounded-md">
        <div class="trezo-card-content">
            <div class="sm:flex sm:items-center justify-between">
                <p class="!mb-0 text-sm text-gray-700 dark:text-gray-300">
                    Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} results
                </p>

                <ol class="mt-[10px] sm:mt-0 flex flex-wrap items-center">
                    {{-- Previous Page Link --}}
                    <li class="mx-[1px]">
                        @if ($paginator->onFirstPage())
                            <span class="w-[31px] h-[31px] block leading-[29px] text-center rounded-md border border-gray-100 dark:border-[#172036] opacity-50 cursor-not-allowed relative">
                                <i class="material-symbols-outlined absolute left-0 right-0 top-1/2 -translate-y-1/2">chevron_left</i>
                            </span>
                        @else
                            <a href="{{ $paginator->previousPageUrl() }}" class="w-[31px] h-[31px] block leading-[29px] text-center rounded-md border border-gray-100 dark:border-[#172036] hover:bg-primary-500 hover:text-white hover:border-primary-500 relative">
                                <i class="material-symbols-outlined absolute left-0 right-0 top-1/2 -translate-y-1/2">chevron_left</i>
                            </a>
                        @endif
                    </li>

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <li class="mx-[1px]">
                                <span class="text-gray-500 dark:text-gray-400 px-2">...</span>
                            </li>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <li class="mx-[1px]">
                                    @if ($page == $paginator->currentPage())
                                        <span class="w-[31px] h-[31px] block leading-[29px] text-center rounded-md border border-primary-500 bg-primary-500 text-white">
                                            {{ $page }}
                                        </span>
                                    @else
                                        <a href="{{ $url }}" class="w-[31px] h-[31px] block leading-[29px] text-center rounded-md border border-gray-100 dark:border-[#172036] hover:bg-primary-500 hover:text-white hover:border-primary-500">
                                            {{ $page }}
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    <li class="mx-[1px]">
                        @if ($paginator->hasMorePages())
                            <a href="{{ $paginator->nextPageUrl() }}" class="w-[31px] h-[31px] block leading-[29px] text-center rounded-md border border-gray-100 dark:border-[#172036] hover:bg-primary-500 hover:text-white hover:border-primary-500 relative">
                                <i class="material-symbols-outlined absolute left-0 right-0 top-1/2 -translate-y-1/2">chevron_right</i>
                            </a>
                        @else
                            <span class="w-[31px] h-[31px] block leading-[29px] text-center rounded-md border border-gray-100 dark:border-[#172036] opacity-50 cursor-not-allowed relative">
                                <i class="material-symbols-outlined absolute left-0 right-0 top-1/2 -translate-y-1/2">chevron_right</i>
                            </span>
                        @endif
                    </li>
                </ol>
            </div>
        </div>
    </div>
@endif
