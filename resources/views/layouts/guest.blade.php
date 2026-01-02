<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" id="csrf-token" content="{{ csrf_token() }}">
    
    <link rel="stylesheet" href="/assets/css/remixicon.css">
    <link rel="icon" type="image/png" href="/assets/images/favicon.ico">
    
    <!-- Font Family -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

    <!-- Material Icons -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    <title>@yield('page-title', 'Welcome') - {{ config('variables.templateName') }}</title>

    @vite('resources/css/app.css')
    
    @stack('styles')
    
    {!! ToastMagic::styles() !!}
</head>
<body class="bg-white dark:bg-[#0a0e19] min-h-screen flex flex-col">

    <!-- Light/Dark Mode Toggle -->
    <button type="button" class="fixed top-6 right-6 z-50 w-10 h-10 bg-gray-100 dark:bg-gray-800 flex items-center justify-center transition-all hover:bg-gray-200 dark:hover:bg-gray-700" id="light-dark-toggle">
        <span class="material-symbols-outlined text-lg text-primary-500 block dark:hidden">dark_mode</span>
        <span class="material-symbols-outlined text-lg text-primary-500 hidden dark:block">light_mode</span>
    </button>

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

  
    @vite(['resources/js/app.js'])
    
    <script>
        // Theme toggle
        document.getElementById('light-dark-toggle').addEventListener('click', function() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        });
        
        // Initialize theme
        (function() {
            const savedTheme = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @stack('scripts')
    
    {!! ToastMagic::scripts() !!}
</body>
</html>