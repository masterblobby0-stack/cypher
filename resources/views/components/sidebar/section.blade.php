@props(['title'])

<div class="mb-2 mt-4 first:mt-0">
    <span class="block px-3.5 mb-2 text-xs font-semibold uppercase tracking-wider text-primary-400 dark:text-primary-500">
        {{ $title }}
    </span>
    <div class="space-y-1">
        {{ $slot }}
    </div>
</div>
