{{-- resources/views/landing/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    
    {{-- Primary Meta Tags --}}
    <title>{{ $meta['title'] ?? 'Radiax Billing - ISP Management & Billing Software' }}</title>
    <meta name="title" content="{{ $meta['title'] ?? 'Radiax Billing - ISP Management & Billing Software' }}">
    <meta name="description" content="{{ $meta['description'] ?? 'The complete ISP management and billing solution for Internet Service Providers in Africa.' }}">
    <meta name="keywords" content="{{ $meta['keywords'] ?? 'ISP billing, internet service provider, MikroTik, RADIUS' }}">
    <meta name="author" content="Radiax ISP">
    <meta name="robots" content="{{ $meta['robots'] ?? 'index, follow' }}">
    <link rel="canonical" href="{{ $meta['canonical'] ?? url()->current() }}">
    
    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
    <meta property="og:url" content="{{ $meta['canonical'] ?? url()->current() }}">
    <meta property="og:title" content="{{ $meta['title'] ?? 'Radiax Billing' }}">
    <meta property="og:description" content="{{ $meta['description'] ?? '' }}">
    <meta property="og:image" content="{{ $meta['og_image'] ?? asset('images/og-image.png') }}">
    <meta property="og:site_name" content="Radiax Billing">
    <meta property="og:locale" content="en_US">
    
    {{-- Twitter --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $meta['canonical'] ?? url()->current() }}">
    <meta name="twitter:title" content="{{ $meta['title'] ?? 'Radiax Billing' }}">
    <meta name="twitter:description" content="{{ $meta['description'] ?? '' }}">
    <meta name="twitter:image" content="{{ $meta['og_image'] ?? asset('images/og-image.png') }}">
    
    {{-- Favicon --}}
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#f97316">
    
    {{-- Fonts - Lexend --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    {{-- Styles --}}
    @vite(['resources/css/app.css'])
    
    {{-- JSON-LD Structured Data --}}
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "SoftwareApplication",
        "name": "Radiax Billing",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "Web",
        "description": "ISP Management and Billing Software for Internet Service Providers",
        "url": "https://radiaxisp.com",
        "author": {
            "@type": "Organization",
            "name": "Radiax ISP",
            "url": "https://radiaxisp.com"
        },
        "offers": {
            "@type": "Offer",
            "price": "0",
            "priceCurrency": "KES"
        },
        "aggregateRating": {
            "@type": "AggregateRating",
            "ratingValue": "4.8",
            "reviewCount": "150"
        }
    }
    </script>
    
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Radiax Billing",
        "url": "https://radiaxisp.com",
        "logo": "https://radiaxisp.com/images/logo.png",
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+254796858747",
            "contactType": "sales",
            "email": "info@radiaxisp.com",
            "areaServed": "Africa",
            "availableLanguage": ["English", "Swahili"]
        },
        "sameAs": [
            "https://facebook.com/radiaxisp",
            "https://twitter.com/radiaxisp",
            "https://linkedin.com/company/radiaxisp"
        ]
    }
    </script>
    
    @stack('head')
    
    <style>
        body { 
            font-family: 'Lexend', sans-serif; 
        }
        
        /* Orange gradient text */
        .gradient-text {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 50%, #c2410c 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Orange hero gradient */
        .hero-gradient {
            background: radial-gradient(ellipse 80% 50% at 50% -20%, rgba(249, 115, 22, 0.15), transparent);
        }
        
        /* Orange glow effect */
        .orange-glow {
            box-shadow: 0 0 40px rgba(249, 115, 22, 0.3);
        }
        
        /* Custom orange button hover glow */
        .btn-orange-glow:hover {
            box-shadow: 0 10px 40px rgba(249, 115, 22, 0.4);
        }
        
        [x-cloak] { display: none !important; }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #f97316;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #ea580c;
        }
    </style>
</head>
<body class="bg-white text-slate-900 antialiased" x-data="{ mobileMenu: false }">
    {{-- Skip to content for accessibility --}}
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 bg-orange-500 text-white px-4 py-2 rounded-lg z-50">
        Skip to content
    </a>

    {{-- Navigation --}}
    @include('landing.partials.navigation')

    {{-- Main Content --}}
    <main id="main-content">
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('landing.partials.footer')

    {{-- Floating WhatsApp Button --}}
    <a href="https://wa.me/254796858747" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" class="fixed bottom-6 right-6 w-14 h-14 bg-green-500 rounded-full flex items-center justify-center shadow-lg hover:bg-green-600 transition-all hover:scale-110 z-50">
        <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 24 24">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
    </a>

    {{-- Cookie Consent Banner --}}
    <div x-data="{ showCookie: !localStorage.getItem('cookie_consent') }" x-show="showCookie" x-cloak class="fixed bottom-0 left-0 right-0 bg-slate-900 text-white p-4 z-40">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-sm">
                We use cookies to enhance your experience. By continuing to visit this site you agree to our use of cookies.
                <a href="/cookie-policy" class="underline hover:text-orange-400">Learn more</a>
            </p>
            <button @click="localStorage.setItem('cookie_consent', 'true'); showCookie = false" class="px-4 py-2 bg-orange-500 text-white text-sm rounded-lg hover:bg-orange-600 whitespace-nowrap transition-colors">
                Accept Cookies
            </button>
        </div>
    </div>

    {{-- Alpine.js --}}
    <script defer src="https://unpkg.com/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    @stack('scripts')
    
    {{-- Google Analytics (replace with your ID) --}}
    @production
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-XXXXXXXXXX');
    </script>
    @endproduction
</body>
</html>