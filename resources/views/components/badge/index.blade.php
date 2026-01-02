@props([
    'variant' => 'default',
])

@php
$variants = [
    'default' => 'bg-primary text-primary-foreground hover:bg-primary/80',
    'secondary' => 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
    'destructive' => 'bg-destructive text-destructive-foreground hover:bg-destructive/80',
    'outline' => 'text-foreground border border-input bg-background hover:bg-accent hover:text-accent-foreground',
    'warning' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
    'success' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
];

$classes = $variants[$variant] ?? $variants['default'];
@endphp

<div {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 $classes"]) }}>
    {{ $slot }}
</div>
