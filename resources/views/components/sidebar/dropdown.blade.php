@props([
    'icon' => 'folder',
    'title' => '',
    'active' => false
])

<div x-data="{ open: {{ $active ? 'true' : 'false' }} }" class="space-y-1">
    <button 
        @click="open = !open"
        type="button"
        class="flex items-center gap-2 w-full py-2.5 px-3.5 rounded-lg font-medium transition-all hover:bg-primary-50 dark:hover:bg-primary-900/20 text-gray-700 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 {{ $active ? 'bg-primary-50 dark:bg-primary-900/20' : '' }}"
    >
        <i class="material-symbols-outlined text-primary-500 dark:text-primary-400 !text-[20px]">{{ $icon }}</i>
        <span class="flex-1 text-left">{{ $title }}</span>
        <i class="material-symbols-outlined !text-[18px] transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</i>
    </button>
    
    <div 
        x-show="open" 
        x-collapse
        class="ml-4 pl-4 border-l-2 border-primary-100 dark:border-primary-900/30 space-y-1"
    >
        {{ $slot }}
    </div>
</div>
