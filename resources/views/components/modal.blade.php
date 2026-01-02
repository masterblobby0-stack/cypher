@props([
    'trigger', 
    'title', 
    'uid' => null,
    'size' => 'default',
    'btnClass' => null
])

@php
    // Generate safe variable name - replace hyphens with underscores, remove special chars
    $safeUid = $uid ? preg_replace('/[^a-zA-Z0-9_]/', '_', $uid) : 'modal_' . Str::random(8);
    $modalVar = 'show_' . $safeUid;
    
    $sizeClasses = [
        'small' => 'max-w-[400px]',
        'default' => 'max-w-[550px]',
        'large' => 'max-w-[80vw]',
        'xl' => 'max-w-[90vw]',
    ];
    
    $modalSizeClass = $sizeClasses[$size] ?? $sizeClasses['default'];
    
    $defaultBtnClass = 'inline-block font-medium px-[13px] py-[6px] bg-secondary-500 text-white transition-all hover:bg-primary-400 rounded-md border border-secondary-500 hover:border-secondary-400 text-center';
@endphp

<div x-data="{ {{ $modalVar }}: false }" x-cloak class="relative inline-block">
    {{-- Trigger Button --}}
    <button type="button"
            @click="{{ $modalVar }} = true"
            class="{{ $btnClass ?? $defaultBtnClass }}">
        {!! $trigger !!}
    </button>

    {{-- Overlay + Modal --}}
    <template x-teleport="body">
        <div x-show="{{ $modalVar }}" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="z-[9999] fixed inset-0 overflow-x-hidden overflow-y-auto bg-black/50 backdrop-blur-sm py-4 lg:py-[20px]"
             style="display: none;">

            {{-- Modal Container --}}
            <div class="flex min-h-full items-center justify-center px-4">
                <div x-show="{{ $modalVar }}"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     @click.outside="{{ $modalVar }} = false"
                     class="trezo-card w-full {{ $modalSizeClass }} bg-white dark:bg-[#0c1427] rounded-md shadow-2xl max-h-[90vh] flex flex-col">
                    
                    {{-- Header --}}
                    <div class="trezo-card-header bg-gray-50 dark:bg-[#15203c] flex items-center justify-between p-4 md:p-5 rounded-t-md border-b border-gray-100 dark:border-gray-800 shrink-0">
                        <h5 class="text-lg font-semibold text-black dark:text-white m-0">
                            {{ $title }}
                        </h5>
                        <button @click="{{ $modalVar }} = false" type="button" class="text-[23px] transition-all leading-none text-gray-500 hover:text-primary-500">
                            <i class="ri-close-fill"></i>
                        </button>
                    </div>

                    {{-- Content (Scrollable) --}}
                    <div class="trezo-card-content p-4 md:p-5 overflow-y-auto flex-1">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>