@props([
    'route' => null,
    'href' => null,
    'active' => false
])

@php
    $isActive = $active || ($route && request()->routeIs($route));
    $link = $href ?? ($route ? route($route) : '#');
@endphp

<a 
    href="{{ $link }}"
    class="block py-2 px-3 rounded-md text-sm font-medium transition-all hover:bg-primary-50 dark:hover:bg-primary-900/20 {{ $isActive ? 'text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/20' : 'text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400' }}"
>
    {{ $slot }}
</a>
