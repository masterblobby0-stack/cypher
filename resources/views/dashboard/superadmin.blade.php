@extends('layouts.app')

@section('content')
<div x-data="{ loaded: false }" x-init="setTimeout(() => loaded = true, 800)" class="space-y-3">
    
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Dashboard</li>
        </ol>
    </nav>

    <div class="grid grid-cols-1 xl:grid-cols-4 gap-3">
        <div class="xl:col-span-3 space-y-3">
            
            {{-- Welcome Banner --}}
            <x-card class="overflow-hidden border-0 bg-gradient-to-br from-primary via-primary/90 to-primary/80 text-primary-foreground">
                <div class="p-4 md:p-5">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <p class="text-primary-foreground/70 text-[11px] font-medium mb-1">
                                Hello {{ \Auth::user()->name }} ??
                            </p>
                            <h1 class="text-lg md:text-xl font-bold">
                                Welcome to <span class="text-white/90">Radiax</span> Dashboard
                            </h1>
                            <p class="text-[11px] text-primary-foreground/60 mt-1">
                                Here's what's happening with your ISP today.
                            </p>
                        </div>
                        <div class="hidden md:block">
                            <img src="/assets/images/store.png" class="h-20 object-contain opacity-90" alt="Dashboard">
                        </div>
                    </div>
                </div>
            </x-card>

            {{-- Stats Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 lg:-mt-8 lg:mx-4 relative z-10">
                
                {{-- Income Today --}}
                <template x-if="!loaded">
                    <x-card class="p-4">
                        <div class="animate-pulse">
                            <div class="flex justify-between">
                                <div class="space-y-2 flex-1">
                                    <div class="h-3 bg-muted rounded w-20"></div>
                                    <div class="h-6 bg-muted rounded w-28"></div>
                                    <div class="h-5 bg-muted rounded w-16"></div>
                                </div>
                                <div class="h-10 w-10 bg-muted rounded-full"></div>
                            </div>
                        </div>
                    </x-card>
                </template>
                <x-card x-show="loaded" x-transition class="p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] text-muted-foreground font-medium">Income Today</p>
                            <h3 class="text-xl font-bold text-foreground mt-1">
                                {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($user['today_sales']) }}
                            </h3>
                            @if ($user['percentageTodaySales'] >= 0)
                                <span class="inline-flex items-center mt-2 text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-trending-up class="h-3 w-3 mr-0.5" />
                                    +{{ $user['percentageTodaySales'] }}%
                                </span>
                            @else
                                <span class="inline-flex items-center mt-2 text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">
                                    <x-lucide-trending-down class="h-3 w-3 mr-0.5" />
                                    {{ $user['percentageTodaySales'] }}%
                                </span>
                            @endif
                        </div>
                        <div class="p-2.5 rounded-full bg-primary/10">
                            <x-lucide-wallet class="h-5 w-5 text-primary" />
                        </div>
                    </div>
                </x-card>

                {{-- Monthly Sales --}}
                <template x-if="!loaded">
                    <x-card class="p-4">
                        <div class="animate-pulse">
                            <div class="flex justify-between">
                                <div class="space-y-2 flex-1">
                                    <div class="h-3 bg-muted rounded w-20"></div>
                                    <div class="h-6 bg-muted rounded w-28"></div>
                                    <div class="h-5 bg-muted rounded w-16"></div>
                                </div>
                                <div class="h-10 w-10 bg-muted rounded-full"></div>
                            </div>
                        </div>
                    </x-card>
                </template>
                <x-card x-show="loaded" x-transition class="p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] text-muted-foreground font-medium">Monthly Sales</p>
                            <h3 class="text-xl font-bold text-foreground mt-1">
                                {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($user['monthly_sales']) }}
                            </h3>
                            @php $sign = $user->percentageSales >= 0 ? '+' : ''; @endphp
                            @if ($user->percentageSales >= 0)
                                <span class="inline-flex items-center mt-2 text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-trending-up class="h-3 w-3 mr-0.5" />
                                    {{ $sign }}{{ $user->percentageSales }}%
                                </span>
                            @else
                                <span class="inline-flex items-center mt-2 text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">
                                    <x-lucide-trending-down class="h-3 w-3 mr-0.5" />
                                    {{ $user->percentageSales }}%
                                </span>
                            @endif
                        </div>
                        <div class="p-2.5 rounded-full bg-emerald-500/10">
                            <x-lucide-banknote class="h-5 w-5 text-emerald-500" />
                        </div>
                    </div>
                </x-card>

                {{-- New Customers --}}
                <template x-if="!loaded">
                    <x-card class="p-4">
                        <div class="animate-pulse">
                            <div class="flex justify-between">
                                <div class="space-y-2 flex-1">
                                    <div class="h-3 bg-muted rounded w-20"></div>
                                    <div class="h-6 bg-muted rounded w-28"></div>
                                    <div class="h-5 bg-muted rounded w-16"></div>
                                </div>
                                <div class="h-10 w-10 bg-muted rounded-full"></div>
                            </div>
                        </div>
                    </x-card>
                </template>
                <x-card x-show="loaded" x-transition class="p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] text-muted-foreground font-medium">New Customers</p>
                            <h3 class="text-xl font-bold text-foreground mt-1">
                                {{ $user->new_customers }}
                            </h3>
                            @php $sign = $user->percentageChange >= 0 ? '+' : ''; @endphp
                            @if ($user->percentageChange >= 0)
                                <span class="inline-flex items-center mt-2 text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-trending-up class="h-3 w-3 mr-0.5" />
                                    {{ $sign }}{{ $user->percentageChange }}%
                                </span>
                            @else
                                <span class="inline-flex items-center mt-2 text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-medium">
                                    <x-lucide-trending-down class="h-3 w-3 mr-0.5" />
                                    {{ $user->percentageChange }}%
                                </span>
                            @endif
                        </div>
                        <div class="p-2.5 rounded-full bg-purple-500/10">
                            <x-lucide-user-plus class="h-5 w-5 text-purple-500" />
                        </div>
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Customer Statistics Sidebar --}}
        <div class="xl:col-span-1">
            <template x-if="!loaded">
                <x-card class="p-4">
                    <div class="animate-pulse space-y-4">
                        <div class="h-4 bg-muted rounded w-32"></div>
                        <div class="flex justify-between">
                            <div class="space-y-2">
                                <div class="h-6 w-6 bg-muted rounded-full"></div>
                                <div class="h-3 bg-muted rounded w-16"></div>
                                <div class="h-5 bg-muted rounded w-12"></div>
                            </div>
                            <div class="space-y-2 text-right">
                                <div class="h-6 w-6 bg-muted rounded-full ml-auto"></div>
                                <div class="h-3 bg-muted rounded w-16"></div>
                                <div class="h-5 bg-muted rounded w-12"></div>
                            </div>
                        </div>
                        <div class="h-2 bg-muted rounded-full"></div>
                    </div>
                </x-card>
            </template>
            <x-card x-show="loaded" x-transition class="p-4">
                <div class="flex items-center gap-2 mb-4">
                    <x-lucide-users class="h-4 w-4 text-primary" />
                    <h3 class="text-sm font-bold text-foreground">Customer Statistics</h3>
                </div>
                
                <div class="flex items-center justify-between relative">
                    {{-- Active --}}
                    <div class="text-center">
                        <div class="w-8 h-8 rounded-full bg-emerald-500/10 flex items-center justify-center mx-auto mb-2">
                            <x-lucide-user-check class="h-4 w-4 text-emerald-500" />
                        </div>
                        <p class="text-[10px] text-muted-foreground mb-1">Active</p>
                        <p class="text-lg font-bold text-foreground">{{ $user->active }}</p>
                        <span class="inline-flex items-center mt-1 text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                            {{ $user->activePercent }}
                        </span>
                    </div>
                    
                    {{-- Divider with Icon --}}
                    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2">
                        <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center border-4 border-background">
                            <x-lucide-zap class="h-4 w-4 text-primary" />
                        </div>
                    </div>
                    <div class="absolute left-1/2 top-0 bottom-0 w-px bg-border -translate-x-1/2 -z-10"></div>
                    
                    {{-- Inactive --}}
                    <div class="text-center">
                        <div class="w-8 h-8 rounded-full bg-amber-500/10 flex items-center justify-center mx-auto mb-2">
                            <x-lucide-user-x class="h-4 w-4 text-amber-500" />
                        </div>
                        <p class="text-[10px] text-muted-foreground mb-1">Inactive</p>
                        <p class="text-lg font-bold text-foreground">{{ $user->inactive }}</p>
                        <span class="inline-flex items-center mt-1 text-[9px] px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 font-medium">
                            {{ $user->inactivePercent }}
                        </span>
                    </div>
                </div>
                
                {{-- Progress Bar --}}
                <div class="mt-4">
                    <div class="h-2 w-full bg-amber-500 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: {{ $user->activePercent }};"></div>
                    </div>
                    <div class="flex justify-between mt-1.5 text-[10px] text-muted-foreground">
                        <span>{{ $user->activePercent }}</span>
                        <span>{{ $user->inactivePercent }}</span>
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    {{-- Revenue Chart Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-3">
        <div class="lg:col-span-3">
            <template x-if="!loaded">
                <x-card class="p-4 bg-gradient-to-br from-primary via-primary/90 to-primary/80 border-0">
                    <div class="animate-pulse space-y-4">
                        <div class="flex justify-between">
                            <div class="space-y-2">
                                <div class="h-3 bg-white/20 rounded w-32"></div>
                                <div class="h-8 bg-white/20 rounded w-40"></div>
                            </div>
                        </div>
                        <div class="h-48 bg-white/10 rounded"></div>
                    </div>
                </x-card>
            </template>
            <x-card x-show="loaded" x-transition class="p-4 bg-gradient-to-br from-primary via-primary/90 to-primary/80 border-0 text-primary-foreground">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <p class="text-[11px] text-primary-foreground/70 font-medium mb-1">Yearly Revenue Report</p>
                        <div class="flex items-center gap-2">
                            <h3 class="text-2xl md:text-3xl font-bold">
                                {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($user['yearly_sales']) }}
                            </h3>
                            @if ($user['percentageYearlySales'] >= 0)
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-medium">
                                    <x-lucide-trending-up class="h-3 w-3 mr-0.5" />
                                    {{ $user['percentageYearlySales'] }}%
                                </span>
                            @else
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-medium">
                                    <x-lucide-trending-down class="h-3 w-3 mr-0.5" />
                                    {{ $user['percentageYearlySales'] }}%
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div id="yearlyPaymentChart" class="-mx-2"></div>
            </x-card>
        </div>

        {{-- Side Stats --}}
        <div class="lg:col-span-1 space-y-3">
            {{-- Total Customers --}}
            <template x-if="!loaded">
                <x-card class="p-4">
                    <div class="animate-pulse flex justify-between items-center">
                        <div class="space-y-2">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-16"></div>
                        </div>
                        <div class="h-16 w-16 bg-muted rounded-full"></div>
                    </div>
                </x-card>
            </template>
            <x-card x-show="loaded" x-transition class="p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-muted-foreground font-medium">Total Customers</p>
                        <h3 class="text-xl font-bold text-foreground mt-1">{{ $user->total_user }}</h3>
                    </div>
                    <div id="TotalUsersChart"></div>
                </div>
            </x-card>

            {{-- Total Revenue --}}
            <template x-if="!loaded">
                <x-card class="p-4">
                    <div class="animate-pulse flex justify-between items-center">
                        <div class="space-y-2">
                            <div class="h-3 bg-muted rounded w-24"></div>
                            <div class="h-6 bg-muted rounded w-20"></div>
                        </div>
                        <div class="h-12 w-24 bg-muted rounded"></div>
                    </div>
                </x-card>
            </template>
            <x-card x-show="loaded" x-transition class="p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-muted-foreground font-medium">Total Revenue</p>
                        <h3 class="text-lg font-bold text-foreground mt-1">
                            {{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }} {{ number_format($user['total_orders_price']) }}
                        </h3>
                    </div>
                    <div id="saasRevenueChart"></div>
                </div>
            </x-card>

            {{-- Notice Board --}}
            <template x-if="!loaded">
                <x-card class="p-4">
                    <div class="animate-pulse space-y-3">
                        <div class="h-4 bg-muted rounded w-24"></div>
                        <div class="h-20 bg-muted rounded"></div>
                    </div>
                </x-card>
            </template>
            <x-card x-show="loaded" x-transition class="p-4">
                <div class="flex items-center gap-2 mb-3">
                    <x-lucide-megaphone class="h-4 w-4 text-primary" />
                    <h3 class="text-sm font-bold text-foreground">Notice Board</h3>
                </div>
                
                <div x-data="{ currentSlide: 0, totalSlides: {{ count($notice) }} }" class="relative">
                    @foreach ($notice as $index => $note)
                    <div x-show="currentSlide === {{ $index }}" 
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 transform translate-x-4"
                         x-transition:enter-end="opacity-100 transform translate-x-0"
                         class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <p class="text-[11px] font-semibold text-foreground">{{ $note->title }}</p>
                            <span class="flex-shrink-0 text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                upcoming
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2 text-[10px] text-muted-foreground">
                            <span class="inline-flex items-center gap-1">
                                <x-lucide-clock class="h-3 w-3" />
                                {{ \Carbon\Carbon::parse($note->start_date)->format('M d, h:i A') }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <x-lucide-calendar class="h-3 w-3" />
                                {{ \Carbon\Carbon::parse($note->end_date)->format('M d, h:i A') }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                    
                    @if(count($notice) > 1)
                    <div class="flex justify-center gap-1 mt-2">
                        @foreach ($notice as $index => $note)
                        <button @click="currentSlide = {{ $index }}" 
                                class="h-1.5 rounded-full transition-all"
                                :class="currentSlide === {{ $index }} ? 'w-4 bg-primary' : 'w-1.5 bg-muted'">
                        </button>
                        @endforeach
                    </div>
                    @endif
                </div>
            </x-card>
        </div>
    </div>

    {{-- System Stats Section --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
        {{-- CPU Usage --}}
        <template x-if="!loaded">
            <x-card class="p-4">
                <div class="animate-pulse space-y-3">
                    <div class="h-4 bg-muted rounded w-20"></div>
                    <div class="h-32 bg-muted rounded-full w-32 mx-auto"></div>
                    <div class="h-3 bg-muted rounded w-24 mx-auto"></div>
                </div>
            </x-card>
        </template>
        <x-card x-show="loaded" x-transition class="p-4">
            <div class="flex items-center gap-2 mb-2">
                <x-lucide-cpu class="h-4 w-4 text-primary" />
                <h3 class="text-sm font-bold text-foreground">CPU Usage</h3>
            </div>
            <div id="cpuUsage" class="-mx-2"></div>
            <p id="cpu-info" class="text-[11px] text-center text-muted-foreground"></p>
        </x-card>

        {{-- RAM Usage --}}
        <template x-if="!loaded">
            <x-card class="p-4">
                <div class="animate-pulse space-y-3">
                    <div class="h-4 bg-muted rounded w-20"></div>
                    <div class="h-32 bg-muted rounded-full w-32 mx-auto"></div>
                    <div class="h-3 bg-muted rounded w-24 mx-auto"></div>
                </div>
            </x-card>
        </template>
        <x-card x-show="loaded" x-transition class="p-4">
            <div class="flex items-center gap-2 mb-2">
                <x-lucide-memory-stick class="h-4 w-4 text-amber-500" />
                <h3 class="text-sm font-bold text-foreground">RAM Usage</h3>
            </div>
            <div id="memoryUsage" class="-mx-2"></div>
            <p id="memory-info" class="text-[11px] text-center text-muted-foreground"></p>
        </x-card>

        {{-- Storage Usage --}}
        <template x-if="!loaded">
            <x-card class="p-4">
                <div class="animate-pulse space-y-3">
                    <div class="h-4 bg-muted rounded w-20"></div>
                    <div class="h-32 bg-muted rounded-full w-32 mx-auto"></div>
                    <div class="h-3 bg-muted rounded w-24 mx-auto"></div>
                </div>
            </x-card>
        </template>
        <x-card x-show="loaded" x-transition class="p-4">
            <div class="flex items-center gap-2 mb-2">
                <x-lucide-hard-drive class="h-4 w-4 text-emerald-500" />
                <h3 class="text-sm font-bold text-foreground">Storage Usage</h3>
            </div>
            <div id="diskUsage" class="-mx-2"></div>
            <p id="disk-info" class="text-[11px] text-center text-muted-foreground"></p>
        </x-card>

        {{-- Top Countries --}}
        <template x-if="!loaded">
            <x-card class="p-4 bg-gradient-to-b from-primary/90 to-primary border-0">
                <div class="animate-pulse space-y-3">
                    <div class="h-4 bg-white/20 rounded w-32 mx-auto"></div>
                    <div class="h-32 bg-white/10 rounded"></div>
                </div>
            </x-card>
        </template>
        <x-card x-show="loaded" x-transition class="p-4 bg-gradient-to-b from-primary/90 to-primary border-0 text-primary-foreground text-center">
            <h3 class="text-[11px] font-semibold text-primary-foreground/80 mb-3">
                Top Countries Around The World
            </h3>
            <div id="topCountriesVectorMap" class="min-h-[140px]"></div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Gauge Chart Configuration
    function initSimpleGauge(elementId, label, color) {
        return new ApexCharts(document.querySelector(elementId), {
            series: [0],
            chart: {
                height: 200,
                type: "radialBar"
            },
            plotOptions: {
                radialBar: {
                    startAngle: -135,
                    endAngle: 135,
                    track: {
                        background: 'hsl(var(--muted))',
                        strokeWidth: '97%'
                    },
                    dataLabels: {
                        name: {
                            offsetY: -5,
                            fontSize: "11px",
                            color: 'hsl(var(--muted-foreground))',
                            fontWeight: "500"
                        },
                        value: {
                            fontSize: "24px",
                            color: 'hsl(var(--foreground))',
                            fontWeight: "700",
                            formatter: val => val.toFixed(1) + "%"
                        }
                    }
                }
            },
            colors: [color],
            labels: [label],
            stroke: { dashArray: 4 }
        });
    }

    // Initialize Gauges
    const cpuGauge = initSimpleGauge("#cpuUsage", "CPU", "#10b981");
    const memoryGauge = initSimpleGauge("#memoryUsage", "Memory", "#f59e0b");
    const diskGauge = initSimpleGauge("#diskUsage", "Disk", "#6366f1");

    cpuGauge.render();
    memoryGauge.render();
    diskGauge.render();

    // Update Gauges
    function updateGauges() {
        fetch('{{ url("/server-metrics") }}')
            .then(res => res.json())
            .then(data => {
                cpuGauge.updateSeries([data.cpu]);
                memoryGauge.updateSeries([data.memory]);
                diskGauge.updateSeries([data.disk]);
                document.getElementById('cpu-info').textContent = `Core Load: ${data.cpu.toFixed(2)}%`;
                document.getElementById('memory-info').textContent = `${data.memory_used} / ${data.memory_total}`;
                document.getElementById('disk-info').textContent = `${data.disk_used} / ${data.disk_total}`;
            })
            .catch(console.error);
    }

    updateGauges();
    setInterval(updateGauges, 5000);

    // Total Users Donut Chart
    const TotalUsersChart = document.getElementById("TotalUsersChart");
    if (TotalUsersChart) {
        new ApexCharts(TotalUsersChart, {
            series: [{{ $user->active }}, {{ $user->inactive }}],
            chart: { height: 70, width: 70, type: "donut" },
            labels: ["Active", "Inactive"],
            colors: ["#10b981", "#f59e0b"],
            legend: { show: false },
            dataLabels: { enabled: false },
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%'
                    }
                }
            }
        }).render();
    }

    // Yearly Payment Chart
    const yearlyPaymentChart = document.getElementById("yearlyPaymentChart");
    if (yearlyPaymentChart) {
        new ApexCharts(yearlyPaymentChart, {
            series: [{
                name: "Sales",
                data: @json($chartData['data'])
            }],
            chart: {
                type: "area",
                height: 220,
                zoom: { enabled: false },
                toolbar: { show: false },
                background: 'transparent'
            },
            colors: ["rgba(255,255,255,0.8)"],
            dataLabels: { enabled: false },
            stroke: { curve: "smooth", width: 2 },
            grid: { show: true, borderColor: "rgba(255,255,255,0.1)" },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            xaxis: {
                categories: @json($chartData['label']),
                labels: { style: { colors: "rgba(255,255,255,0.6)", fontSize: "10px" } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    formatter: val => '{{ $admin_payment_setting["currency_symbol"] ?? "Ksh" }}' + val,
                    style: { colors: "rgba(255,255,255,0.6)", fontSize: "10px" }
                }
            },
            tooltip: {
                theme: 'dark',
                y: { formatter: val => "{{ $admin_payment_setting['currency_symbol'] ?? 'Ksh' }}" + val }
            }
        }).render();
    }
});
</script>
@endpush