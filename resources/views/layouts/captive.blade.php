<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>@yield('title', 'INTERNET Payment')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    @hasSection('favicon')
        @yield('favicon')
    @else
        <link rel="icon" type="image/png" href="/assets/images/favicon.ico">
    @endif
    
    <!-- Luvi UI CSS -->
    @vite(['resources/css/luvi-ui.css', 'resources/css/app.css'])
    
    @stack('styles')
</head>
<body class="min-h-screen bg-background font-sans antialiased">
    @yield('content')
    
    @stack('scripts')
</body>
</html>