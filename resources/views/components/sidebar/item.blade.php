@props([
    'route' => null,
    'href' => null,
    'icon' => 'circle',
    'active' => false,
    'badge' => null,
    'badgeColor' => 'danger'
])

@php
    $isActive = $active || ($route && request()->routeIs($route));
    $link = $href ?? ($route ? route($route) : '#');
    $activeClasses = $isActive ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-600 dark:text-primary-400' : '';
@endphp

<a 
    href="{{ $link }}"
    {{ $attributes->merge(['class' => "flex items-center gap-2 py-2.5 px-3.5 rounded-lg font-medium transition-all hover:bg-primary-50 dark:hover:bg-primary-900/20 text-gray-700 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 $activeClasses"]) }}
>
    <i class="material-symbols-outlined text-primary-500 dark:text-primary-400 !text-[20px]">{{ $icon }}</i>
    <span class="flex-1">{{ $slot }}</span>
   
</a>
