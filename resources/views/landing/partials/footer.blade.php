{{-- resources/views/landing/partials/footer.blade.php --}}
<footer class="bg-slate-900 text-slate-400">
    {{-- Newsletter Section --}}
    <div class="border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex flex-col lg:flex-row items-center justify-between gap-6">
                <div>
                    <h3 class="text-xl font-bold text-white mb-2">Subscribe to our newsletter</h3>
                    <p class="text-slate-400">Get the latest updates, tips, and industry insights.</p>
                </div>
                <form action="https://radiaxisp.com/newsletter" method="POST" class="flex w-full lg:w-auto gap-3">
                    @csrf
                    <input type="email" name="email" required placeholder="Enter your email" class="flex-1 lg:w-64 h-12 px-4 rounded-lg bg-slate-800 border border-slate-700 text-white placeholder-slate-500 focus:border-orange-500 focus:outline-none">
                    <button type="submit" class="h-12 px-6 bg-orange-500 text-white font-medium rounded-lg hover:bg-orange-600 transition-colors whitespace-nowrap">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Main Footer --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-8">
            {{-- Brand --}}
            <div class="col-span-2 lg:col-span-1">
                <a href="https://radiaxisp.com" class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <span class="text-xl font-bold text-white">Radiax<span class="text-orange-400">Billing</span></span>
                </a>
                <p class="text-sm text-slate-400 mb-4">
                    The complete ISP management solution for Africa.
                </p>
                <div class="flex gap-3">
                    <a href="#" aria-label="Facebook" class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center hover:bg-orange-500 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <a href="#" aria-label="Twitter" class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center hover:bg-orange-500 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/></svg>
                    </a>
                    <a href="#" aria-label="LinkedIn" class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center hover:bg-orange-500 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                    </a>
                </div>
            </div>
            
            {{-- Product --}}
            <div>
                <h4 class="text-white font-semibold mb-4">Product</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="https://radiaxisp.com/features" class="hover:text-orange-400 transition-colors">Features</a></li>
                    <li><a href="https://radiaxisp.com/pricing" class="hover:text-orange-400 transition-colors">Pricing</a></li>
                    <li><a href="https://demo.radiaxisp.com" class="hover:text-orange-400 transition-colors">Live Demo</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Integrations</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">API Docs</a></li>
                </ul>
            </div>
            
            {{-- Company --}}
            <div>
                <h4 class="text-white font-semibold mb-4">Company</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="https://radiaxisp.com/about" class="hover:text-orange-400 transition-colors">About Us</a></li>
                    <li><a href="https://radiaxisp.com/blog" class="hover:text-orange-400 transition-colors">Blog</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Careers</a></li>
                    <li><a href="https://radiaxisp.com/contact" class="hover:text-orange-400 transition-colors">Contact</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Partners</a></li>
                </ul>
            </div>
            
            {{-- Support --}}
            <div>
                <h4 class="text-white font-semibold mb-4">Support</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Help Center</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Documentation</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Community</a></li>
                    <li><a href="#" class="hover:text-orange-400 transition-colors">Status</a></li>
                    <li><a href="https://wa.me/254796858747" class="hover:text-orange-400 transition-colors">WhatsApp</a></li>
                </ul>
            </div>
            
            {{-- Contact --}}
            <div>
                <h4 class="text-white font-semibold mb-4">Contact</h4>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <a href="mailto:info@radiaxisp.com" class="hover:text-orange-400 transition-colors">info@radiaxisp.com</a>
                    </li>
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <a href="tel:+254796858747" class="hover:text-orange-400 transition-colors">+254 796 858 747</a>
                    </li>
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Nairobi, Kenya</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    
    {{-- Bottom Bar --}}
    <div class="border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4 text-sm">
                <p>&copy; {{ date('Y') }} Radiax Billing. All rights reserved.</p>
                <div class="flex flex-wrap justify-center gap-6">
                    <a href="https://radiaxisp.com/privacy-policy" class="hover:text-orange-400 transition-colors">Privacy Policy</a>
                    <a href="https://radiaxisp.com/terms-of-service" class="hover:text-orange-400 transition-colors">Terms of Service</a>
                    <a href="https://radiaxisp.com/cookie-policy" class="hover:text-orange-400 transition-colors">Cookie Policy</a>
                </div>
            </div>
        </div>
    </div>
</footer>