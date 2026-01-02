@extends('layouts.app')

@section('content')
    {{-- Header Section --}}
    <div class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 mb-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        Welcome, {{ \Auth::user()->name }}
                    </h3>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    You are logged in as <span class="font-medium">{{ ucfirst(\Auth::user()->type) }}</span>
                </p>
            </div>
            <p class="text-xl font-bold text-gray-900 dark:text-white" id="current-time"></p>
        </div>
    </div>

    {{-- Quick Access Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
        
        {{-- Customers Card --}}
        @if(\Auth::user()->can('manage customer'))
        <a href="{{ url('/customer') }}" class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 hover:border-primary-300 dark:hover:border-primary-500 transition-all group">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="ri-user-3-line text-primary-500 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Customers</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Manage customer accounts</p>
                </div>
            </div>
        </a>
        @endif

        {{-- Routers/Sites Card --}}
        @if(\Auth::user()->can('manage router'))
        <a href="{{ url('/router') }}" class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 hover:border-primary-300 dark:hover:border-primary-500 transition-all group">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-success-100 dark:bg-success-500/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="ri-router-line text-success-500 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Routers</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Manage network devices</p>
                </div>
            </div>
        </a>
        @endif

        {{-- Transactions Card --}}
        @if(\Auth::user()->can('manage transaction'))
        <a href="{{ url('/transaction') }}" class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 hover:border-primary-300 dark:hover:border-primary-500 transition-all group">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-purple-100 dark:bg-purple-500/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="ri-exchange-funds-line text-purple-500 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Transactions</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">View payment records</p>
                </div>
            </div>
        </a>
        @endif

        {{-- Packages Card --}}
        @if(\Auth::user()->can('manage package'))
        <a href="{{ url('/package') }}" class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 hover:border-primary-300 dark:hover:border-primary-500 transition-all group">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-orange-100 dark:bg-orange-500/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="ri-archive-line text-orange-500 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Packages</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">View internet plans</p>
                </div>
            </div>
        </a>
        @endif

        {{-- Online Users Card --}}
        @if(\Auth::user()->can('manage online'))
        <a href="{{ url('/online') }}" class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 hover:border-primary-300 dark:hover:border-primary-500 transition-all group">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-info-100 dark:bg-info-500/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="ri-wifi-line text-info-500 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Online Users</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Monitor active sessions</p>
                </div>
            </div>
        </a>
        @endif

        {{-- Profile Card --}}
        <a href="{{ route('profile') }}" class="bg-white dark:bg-[#0c1427] rounded-lg border border-gray-200 dark:border-gray-800 p-4 hover:border-primary-300 dark:hover:border-primary-500 transition-all group">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-gray-100 dark:bg-gray-500/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="ri-user-settings-line text-gray-500 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white">My Profile</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Update your information</p>
                </div>
            </div>
        </a>

    </div>

    {{-- Info Message --}}
    <div class="bg-info-50 dark:bg-info-500/10 border border-info-200 dark:border-info-500/20 rounded-lg p-4">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-full bg-info-100 dark:bg-info-500/20 flex items-center justify-center flex-shrink-0">
                <i class="ri-information-line text-info-500"></i>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-info-700 dark:text-info-400">Limited Access</h4>
                <p class="text-xs text-info-600 dark:text-info-500 mt-1">
                    You have limited access to the dashboard. Use the quick links above to access the features available to your role. 
                    Contact your administrator if you need additional permissions.
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Time display
    function updateTime() {
        const now = new Date();
        const timeOptions = { hour: 'numeric', minute: '2-digit', hour12: true };
        document.getElementById('current-time').textContent = now.toLocaleTimeString('en-US', timeOptions);
    }
    updateTime();
    setInterval(updateTime, 60000);
</script>
@endpush