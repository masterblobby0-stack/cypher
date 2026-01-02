<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ auth()->check() && auth()->user()->mode === 'dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('variables.templateName') }} - {{ config('variables.templateSuffix') }}</title>

    <!-- Fonts -->
<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <!-- Other CSS -->
    <link rel="stylesheet" href="/assets/css/remixicon.css">
    <link rel="stylesheet" href="/assets/css/apexcharts.css">
    <link rel="icon" type="image/png" href="/assets/images/favicon.ico">

    @vite(['resources/css/luvi-ui.css', 'resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>[x-cloak] { display: none !important; }</style>

    {!! ToastMagic::styles() !!}
</head>
<body 
    class="min-h-screen bg-background font-sans antialiased"
    x-data="{ 
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        toggleCollapse() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed);
        }
    }"
>
    {{-- Header --}}
    @include('partials.header')

    {{-- Sidebar --}}
    @include('partials.sidebar')

    {{-- Main Content --}}
{{-- Main Content --}}
<main 
    class="min-h-screen transition-[padding] duration-300 ease-in-out"
    style="padding-top: {{ config('app.demo_mode') ? '48px' : '48px' }}"
    x-bind:style="'padding-left: ' + (window.innerWidth >= 1024 ? (sidebarCollapsed ? '4rem' : '15rem') : '0') + '; padding-top: ' + ({{ config('app.demo_mode') ? 'true' : 'false' }} ? '84px' : '48px')"
>

        <div class="p-4">
            @auth
                @include('partials.invoice-alert')
            @endauth

            {{-- Flash Messages --}}
            @if(session('success'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 flex items-center gap-2">
                <x-lucide-check-circle class="h-4 w-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0" />
                <p class="text-sm text-emerald-700 dark:text-emerald-300 flex-1">{{ session('success') }}</p>
                <button type="button" onclick="this.parentElement.remove()" class="p-1 hover:bg-emerald-100 dark:hover:bg-emerald-800 rounded">
                    <x-lucide-x class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                </button>
            </div>
            @endif

            @if(session('error'))
            <div class="mb-4 p-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 flex items-center gap-2">
                <x-lucide-alert-circle class="h-4 w-4 text-red-600 dark:text-red-400 flex-shrink-0" />
                <p class="text-sm text-red-700 dark:text-red-300 flex-1">{{ session('error') }}</p>
                <button type="button" onclick="this.parentElement.remove()" class="p-1 hover:bg-red-100 dark:hover:bg-red-800 rounded">
                    <x-lucide-x class="h-4 w-4 text-red-600 dark:text-red-400" />
                </button>
            </div>
            @endif

            @if(session('warning'))
            <div class="mb-4 p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 flex items-center gap-2">
                <x-lucide-alert-triangle class="h-4 w-4 text-amber-600 dark:text-amber-400 flex-shrink-0" />
                <p class="text-sm text-amber-700 dark:text-amber-300 flex-1">{{ session('warning') }}</p>
                <button type="button" onclick="this.parentElement.remove()" class="p-1 hover:bg-amber-100 dark:hover:bg-amber-800 rounded">
                    <x-lucide-x class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                </button>
            </div>
            @endif

            @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
                <div class="flex items-center gap-2 mb-2">
                    <x-lucide-alert-circle class="h-4 w-4 text-red-600 dark:text-red-400 flex-shrink-0" />
                    <p class="text-sm font-medium text-red-700 dark:text-red-300">Please fix the following errors:</p>
                </div>
                <ul class="list-disc list-inside text-sm text-red-600 dark:text-red-400 space-y-1 ml-6">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @yield('content')
        </div>

        @include('partials.footer')
    </main>

    {{-- Mobile Overlay --}}
    <div 
        x-show="sidebarOpen" 
        x-cloak
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden"
    ></div>

    @livewireScripts
    
    <script src="/assets/js/apexcharts.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @stack('scripts')
    {!! ToastMagic::scripts() !!}

    <script>
        function confirmDelete(formEl) {
            const isDark = document.documentElement.classList.contains('dark');
            Swal.fire({
                title: 'Are you sure?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                background: isDark ? '#1f2937' : '#fff',
                color: isDark ? '#f9fafb' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    formEl.submit();
                }
            });
        }

        function confirmAction(formEl, title, text, confirmText) {
            const isDark = document.documentElement.classList.contains('dark');
            Swal.fire({
                title: title || 'Are you sure?',
                text: text || 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#6366f1',
                cancelButtonColor: '#6b7280',
                confirmButtonText: confirmText || 'Yes, proceed!',
                cancelButtonText: 'Cancel',
                background: isDark ? '#1f2937' : '#fff',
                color: isDark ? '#f9fafb' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    formEl.submit();
                }
            });
        }
        
        // Handle window resize for main content padding
        window.addEventListener('resize', function() {
            // Alpine will handle this automatically through reactive binding
        });
    </script>
</body>
</html>