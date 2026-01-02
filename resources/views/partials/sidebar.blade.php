@php
    $user = Auth::user();
@endphp

{{-- Desktop Sidebar --}}
<aside 
    class="fixed top-12 left-0 z-30 h-[calc(100vh-3rem)] border-r border-border bg-background hidden lg:flex flex-col transition-[width] duration-300 ease-in-out"
    x-bind:style="sidebarCollapsed ? 'width: 4rem' : 'width: 15rem'"
>
    <nav class="flex-1 overflow-y-auto overflow-x-hidden p-2">
        @include('partials.sidebar-menu')
    </nav>
</aside>

{{-- Mobile Sidebar --}}
<aside 
    x-show="sidebarOpen"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="-translate-x-full"
    x-transition:enter-end="translate-x-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="translate-x-0"
    x-transition:leave-end="-translate-x-full"
    x-cloak
    class="fixed top-0 left-0 z-50 w-64 h-full bg-background border-r border-border flex flex-col lg:hidden"
>
    {{-- Mobile Header --}}
    <div class="flex items-center justify-between h-12 px-4 border-b border-border flex-shrink-0">
        <a href="{{ $user->type == 'super admin' ? route('dashboard') : route('home') }}" class="flex items-center gap-2">
            <img src="/assets/images/logo-icon.svg" class="h-6" alt="Logo" />
            <span class="text-sm font-semibold text-foreground">{{ config('variables.templateName') }}</span>
        </a>
        <button @click="sidebarOpen = false" class="p-2 rounded-md hover:bg-accent">
            <x-lucide-x class="h-5 w-5 text-muted-foreground" />
        </button>
    </div>

    {{-- Mobile Navigation --}}
    <nav class="flex-1 overflow-y-auto p-2">
        @include('partials.sidebar-menu', ['isMobile' => true])
    </nav>
</aside>