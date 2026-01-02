@props([
    'trigger', 
    'title', 
    'uid' => null,
    'size' => 'default',
    'btnClass' => null,
    'footerClass' => null
])

@php
    $safeUid = $uid ? preg_replace('/[^a-zA-Z0-9_]/', '_', $uid) : 'modal_' . Str::random(8);
    $modalVar = 'show_' . $safeUid;
    
    $sizeClasses = [
        'small' => 'max-w-md',
        'default' => 'max-w-lg',
        'large' => 'max-w-4xl',
        'xl' => 'max-w-7xl',
    ];
    
    $modalSizeClass = $sizeClasses[$size] ?? $sizeClasses['default'];
    
    $defaultBtnClass = 'text-white bg-orange-500 hover:bg-orange-600 focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center dark:bg-orange-600 dark:hover:bg-orange-700 dark:focus:ring-orange-800';
@endphp

<div x-data="{ {{ $modalVar }}: false }" class="inline-block">
    {{-- Trigger Button --}}
    <button type="button"
            @click="{{ $modalVar }} = true"
            class="{{ $btnClass ?? $defaultBtnClass }}">
        {!! $trigger !!}
    </button>

    {{-- Modal Backdrop & Container --}}
    <template x-teleport="body">
        <div x-show="{{ $modalVar }}" 
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" 
             role="dialog" 
             aria-modal="true">
            
            {{-- Backdrop --}}
            <div x-show="{{ $modalVar }}"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-900/50 dark:bg-gray-900/80 backdrop-blur-sm"
                 @click="{{ $modalVar }} = false">
            </div>

            {{-- Modal Panel --}}
            <div class="flex min-h-full items-center justify-center p-4">
                <div x-show="{{ $modalVar }}"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     @click.outside="{{ $modalVar }} = false"
                     @keydown.escape.window="{{ $modalVar }} = false"
                     class="relative w-full {{ $modalSizeClass }} bg-white rounded-lg shadow dark:bg-gray-800">
                    
                    {{-- Header --}}
                    <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t dark:border-gray-600">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="modal-title">
                            {{ $title }}
                        </h3>
                        <button @click="{{ $modalVar }} = false" 
                                type="button" 
                                class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center dark:hover:bg-gray-600 dark:hover:text-white">
                            <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                            </svg>
                            <span class="sr-only">Close modal</span>
                        </button>
                    </div>

                    {{-- Body --}}
                    <div class="p-4 md:p-5 max-h-[70vh] overflow-y-auto">
                        {{ $slot }}
                    </div>

                    {{-- Footer (optional) --}}
                    @if(isset($footer))
                        <div class="flex items-center justify-end gap-2 p-4 md:p-5 border-t border-gray-200 rounded-b dark:border-gray-600 {{ $footerClass }}">
                            {{ $footer }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </template>
</div>
