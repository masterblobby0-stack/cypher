<?php
// app/Services/AI/RevenueAnalyticsService.php

namespace App\Services\AI;

use App\Models\Customer;
use App\Models\Package;
use App\Models\RevenueAnalytics;
use App\Models\Transaction;
use App\Models\Router;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RevenueAnalyticsService
{
    protected int $createdBy;

    public function __construct(int $createdBy)
    {
        $this->createdBy = $createdBy;
    }

    /**
     * Get comprehensive dashboard data
     */
    public function getDashboardData(): array
    {
        try {
            return [
                'overview' => $this->getOverviewMetrics(),
                'revenue_breakdown' => $this->getRevenueBreakdown(),
                'trends' => $this->getTrends(),
                'top_packages' => $this->getTopPackages(),
                'customer_segments' => $this->getCustomerSegments(),
                'site_performance' => $this->getSitePerformance(),
                'recent_transactions' => $this->getRecentTransactions(),
                'kpis' => $this->getKPIs(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get dashboard data', ['error' => $e->getMessage()]);
            return [
                'overview' => $this->getEmptyOverview(),
                'revenue_breakdown' => [],
                'trends' => [],
                'top_packages' => [],
                'customer_segments' => [],
                'site_performance' => [],
                'recent_transactions' => [],
                'kpis' => $this->getEmptyKPIs(),
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function getEmptyOverview(): array
    {
        return [
            'today' => ['revenue' => 0, 'transactions' => 0, 'growth' => 0],
            'this_month' => ['revenue' => 0, 'transactions' => 0, 'growth' => 0],
            'customers' => ['active' => 0, 'new_this_month' => 0],
            'mrr' => 0,
            'arr' => 0,
            'arpu' => 0,
        ];
    }

    protected function getEmptyKPIs(): array
    {
        return [
            'churn_rate' => 0,
            'collection_rate' => 0,
            'new_customers' => 0,
            'avg_transaction_value' => 0,
            'customer_lifetime_value' => 0,
        ];
    }

    /**
     * Get overview metrics
     */
    public function getOverviewMetrics(): array
    {
        try {
            $today = Carbon::today();
            $thisMonth = Carbon::now()->startOfMonth();
            $lastMonth = Carbon::now()->subMonth()->startOfMonth();
            $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

            // Today's revenue
            $todayRevenue = $this->getRevenue($today, $today);
            $yesterdayRevenue = $this->getRevenue($today->copy()->subDay(), $today->copy()->subDay());

            // This month's revenue
            $thisMonthRevenue = $this->getRevenue($thisMonth, $today);
            $lastMonthRevenue = $this->getRevenue($lastMonth, $lastMonthEnd);

            // Transaction counts
            $todayTransactions = $this->getTransactionCount($today, $today);
            $thisMonthTransactions = $this->getTransactionCount($thisMonth, $today);

            // Customer counts
            $activeCustomers = Customer::where('created_by', $this->createdBy)
                ->where('status', 'on')
                ->where('is_active', 1)
                ->count();

            $newCustomersThisMonth = Customer::where('created_by', $this->createdBy)
                ->where('created_at', '>=', $thisMonth)
                ->count();

            // Calculate growth rates
            $dailyGrowth = $yesterdayRevenue > 0 
                ? round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1) 
                : 0;

            $monthlyGrowth = $lastMonthRevenue > 0 
                ? round((($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1) 
                : 0;

            // MRR and ARR calculations
            $mrr = $this->calculateMRR();
            $arr = $mrr * 12;

            // ARPU
            $arpu = $activeCustomers > 0 ? round($thisMonthRevenue / $activeCustomers, 2) : 0;

            return [
                'today' => [
                    'revenue' => $todayRevenue,
                    'transactions' => $todayTransactions,
                    'growth' => $dailyGrowth,
                ],
                'this_month' => [
                    'revenue' => $thisMonthRevenue,
                    'transactions' => $thisMonthTransactions,
                    'growth' => $monthlyGrowth,
                ],
                'customers' => [
                    'active' => $activeCustomers,
                    'new_this_month' => $newCustomersThisMonth,
                ],
                'mrr' => $mrr,
                'arr' => $arr,
                'arpu' => $arpu,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get overview metrics', ['error' => $e->getMessage()]);
            return $this->getEmptyOverview();
        }
    }

    /**
     * Get revenue breakdown by service type
     */
    public function getRevenueBreakdown(): array
    {
        try {
            $thisMonth = Carbon::now()->startOfMonth();
            $today = Carbon::today();

            $breakdown = DB::table('transactions')
                ->select(
                    'category',
                    DB::raw('SUM(amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->whereBetween('date', [$thisMonth, $today])
                ->groupBy('category')
                ->get();

            $total = $breakdown->sum('total');

            return $breakdown->map(function ($item) use ($total) {
                return [
                    'category' => $item->category ?? 'Other',
                    'revenue' => round($item->total ?? 0, 2),
                    'transactions' => $item->count ?? 0,
                    'percentage' => $total > 0 ? round(($item->total / $total) * 100, 1) : 0,
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get revenue breakdown', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get revenue trends (daily for last 30 days)
     */
    public function getTrends(): array
    {
        try {
            $startDate = Carbon::now()->subDays(30);

            $dailyRevenue = DB::table('transactions')
                ->select(
                    DB::raw('DATE(date) as date'),
                    DB::raw('SUM(amount) as revenue'),
                    DB::raw('COUNT(*) as transactions')
                )
                ->where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->where('date', '>=', $startDate)
                ->groupBy(DB::raw('DATE(date)'))
                ->orderBy('date')
                ->get();

            // Fill in missing dates with zeros
            $allDates = [];
            for ($i = 30; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $dayData = $dailyRevenue->firstWhere('date', $date);
                $allDates[] = [
                    'date' => $date,
                    'revenue' => $dayData ? round($dayData->revenue ?? 0, 2) : 0,
                    'transactions' => $dayData ? ($dayData->transactions ?? 0) : 0,
                ];
            }

            return $allDates;
        } catch (\Exception $e) {
            Log::error('Failed to get trends', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get top performing packages
     */
    public function getTopPackages(): array
    {
        try {
            $results = DB::table('transactions')
                ->join('packages', 'transactions.package_id', '=', 'packages.id')
                ->select(
                    'packages.id',
                    'packages.name_plan',
                    'packages.price',
                    'packages.type',
                    DB::raw('SUM(transactions.amount) as total_revenue'),
                    DB::raw('COUNT(DISTINCT transactions.user_id) as subscribers'),
                    DB::raw('COUNT(*) as transactions')
                )
                ->where('transactions.created_by', $this->createdBy)
                ->where('transactions.status', 1)
                ->where('transactions.amount', '>', 0)
                ->where('transactions.date', '>=', Carbon::now()->subDays(30))
                ->groupBy('packages.id', 'packages.name_plan', 'packages.price', 'packages.type')
                ->orderByDesc('total_revenue')
                ->limit(10)
                ->get();

            return $results->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name_plan ?? 'Unknown',
                    'price' => $item->price ?? 0,
                    'type' => $item->type ?? 'N/A',
                    'revenue' => round($item->total_revenue ?? 0, 2),
                    'subscribers' => $item->subscribers ?? 0,
                    'transactions' => $item->transactions ?? 0,
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get top packages', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get customer segments
     */
    public function getCustomerSegments(): array
    {
        try {
            $segments = DB::table('customer_analytics')
                ->select(
                    'value_segment',
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(lifetime_value) as total_value'),
                    DB::raw('AVG(churn_probability) as avg_churn_risk')
                )
                ->where('created_by', $this->createdBy)
                ->whereNotNull('value_segment')
                ->groupBy('value_segment')
                ->get();

            $segmentColors = [
                'platinum' => '#8B5CF6',
                'gold' => '#F59E0B',
                'silver' => '#6B7280',
                'bronze' => '#92400E',
            ];

            return $segments->map(function ($item) use ($segmentColors) {
                return [
                    'segment' => ucfirst($item->value_segment ?? 'unknown'),
                    'count' => $item->count ?? 0,
                    'total_value' => round($item->total_value ?? 0, 2),
                    'avg_churn_risk' => round(($item->avg_churn_risk ?? 0) * 100, 1),
                    'color' => $segmentColors[$item->value_segment ?? ''] ?? '#666',
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get customer segments', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get site/router performance
     */
    public function getSitePerformance(): array
    {
        try {
            $results = DB::table('transactions')
                ->leftJoin('routers', 'transactions.site', '=', 'routers.ip_address')
                ->select(
                    'routers.id',
                    'routers.name',
                    'transactions.site as ip_address',
                    DB::raw('SUM(transactions.amount) as revenue'),
                    DB::raw('COUNT(*) as transactions'),
                    DB::raw('COUNT(DISTINCT transactions.user_id) as customers')
                )
                ->where('transactions.created_by', $this->createdBy)
                ->where('transactions.status', 1)
                ->where('transactions.amount', '>', 0)
                ->where('transactions.date', '>=', Carbon::now()->subDays(30))
                ->whereNotNull('transactions.site')
                ->groupBy('routers.id', 'routers.name', 'transactions.site')
                ->orderByDesc('revenue')
                ->limit(10)
                ->get();

            return $results->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name ?? 'Unknown Site',
                    'ip' => $item->ip_address ?? '-',
                    'revenue' => round($item->revenue ?? 0, 2),
                    'transactions' => $item->transactions ?? 0,
                    'customers' => $item->customers ?? 0,
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get site performance', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get recent transactions
     */
    public function getRecentTransactions(int $limit = 10): array
    {
        try {
            $transactions = Transaction::where('transactions.created_by', $this->createdBy)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->orderByDesc('date')
                ->limit($limit)
                ->get();

            return $transactions->map(function ($t) {
                // Get customer name
                $customer = Customer::find($t->user_id);
                // Get package name
                $package = Package::find($t->package_id);
                
                return [
                    'id' => $t->id,
                    'customer' => $customer->fullname ?? 'Unknown',
                    'account' => $customer->account ?? '-',
                    'package' => $package->name_plan ?? '-',
                    'amount' => $t->amount ?? 0,
                    'date' => $t->date ? Carbon::parse($t->date)->format('M d, H:i') : '-',
                    'category' => $t->category ?? 'N/A',
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get recent transactions', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get KPIs
     */
    public function getKPIs(): array
    {
        try {
            $thisMonth = Carbon::now()->startOfMonth();

            // Churn rate
            $activeLastMonth = Customer::where('created_by', $this->createdBy)
                ->where('created_at', '<', $thisMonth)
                ->where('status', 'on')
                ->count();

            $churned = Customer::where('created_by', $this->createdBy)
                ->where('status', 'off')
                ->where('updated_at', '>=', $thisMonth)
                ->count();

            $churnRate = $activeLastMonth > 0 
                ? round(($churned / $activeLastMonth) * 100, 2) 
                : 0;

            // Collection rate
            $expectedRevenue = DB::table('customers')
                ->join('packages', 'customers.package_id', '=', 'packages.id')
                ->where('customers.created_by', $this->createdBy)
                ->where('customers.status', 'on')
                ->sum('packages.price');

            $actualRevenue = $this->getRevenue($thisMonth, Carbon::today());
            $collectionRate = $expectedRevenue > 0 
                ? min(100, round(($actualRevenue / $expectedRevenue) * 100, 1)) 
                : 0;

            // New customers this month
            $newCustomers = Customer::where('created_by', $this->createdBy)
                ->where('created_at', '>=', $thisMonth)
                ->count();

            // Average revenue per transaction
            $avgTransactionValue = Transaction::where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->where('date', '>=', $thisMonth)
                ->avg('amount') ?? 0;

            return [
                'churn_rate' => $churnRate,
                'collection_rate' => $collectionRate,
                'new_customers' => $newCustomers,
                'avg_transaction_value' => round($avgTransactionValue, 2),
                'customer_lifetime_value' => $this->calculateAvgCLV(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get KPIs', ['error' => $e->getMessage()]);
            return $this->getEmptyKPIs();
        }
    }

    /**
     * Calculate Monthly Recurring Revenue
     */
    protected function calculateMRR(): float
    {
        try {
            return DB::table('customers')
                ->join('packages', 'customers.package_id', '=', 'packages.id')
                ->where('customers.created_by', $this->createdBy)
                ->where('customers.status', 'on')
                ->where('customers.is_active', 1)
                ->where('packages.type', 'PPPoE')
                ->sum('packages.price') ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Calculate average Customer Lifetime Value
     */
    protected function calculateAvgCLV(): float
    {
        try {
            return DB::table('customer_analytics')
                ->where('created_by', $this->createdBy)
                ->avg('lifetime_value') ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    protected function getRevenue($startDate, $endDate): float
    {
        try {
            return Transaction::where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->whereBetween('date', [$startDate, $endDate])
                ->sum('amount') ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    protected function getTransactionCount($startDate, $endDate): int
    {
        try {
            return Transaction::where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->whereBetween('date', [$startDate, $endDate])
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

// Add this method to RevenueAnalyticsService.php

/**
 * Get extended analytics data
 */
public function getExtendedAnalytics(): array
{
    try {
        return [
            'expiring_soon' => $this->getExpiringSoon(),
            'expected_renewal_revenue' => $this->getExpectedRenewalRevenue(),
            'expired_count' => $this->getExpiredCount(),
            'lost_revenue' => $this->getLostRevenue(),
            'avg_payment_time' => $this->getAvgPaymentTime(),
            'online_users' => $this->getOnlineUsers(),
            'peak_users_today' => $this->getPeakUsersToday(),
            'peak_hours' => $this->getPeakHours(),
            'payment_methods' => $this->getPaymentMethods(),
            'customer_growth' => $this->getCustomerGrowth(),
            'weekly_pattern' => $this->getWeeklyPattern(),
            'month_comparison' => $this->getMonthComparison(),
            'unresolved_payments' => $this->getUnresolvedPayments(),
        ];
    } catch (\Exception $e) {
        Log::error('Failed to get extended analytics', ['error' => $e->getMessage()]);
        return [];
    }
}

protected function getExpiringSoon(): int
{
    return Customer::where('created_by', $this->createdBy)
        ->where('status', 'on')
        ->where('is_active', 1)
        ->whereBetween('expiry', [now(), now()->addDays(3)])
        ->count();
}

protected function getExpectedRenewalRevenue(): float
{
    return DB::table('customers')
        ->join('packages', 'customers.package_id', '=', 'packages.id')
        ->where('customers.created_by', $this->createdBy)
        ->where('customers.status', 'on')
        ->whereBetween('customers.expiry', [now(), now()->addDays(3)])
        ->sum('packages.price') ?? 0;
}

protected function getExpiredCount(): int
{
    return Customer::where('created_by', $this->createdBy)
        ->where('status', 'off')
        ->where('is_active', 1)
        ->count();
}

protected function getLostRevenue(): float
{
    return DB::table('customers')
        ->join('packages', 'customers.package_id', '=', 'packages.id')
        ->where('customers.created_by', $this->createdBy)
        ->where('customers.status', 'off')
        ->sum('packages.price') ?? 0;
}

protected function getAvgPaymentTime(): float
{
    // Average hours between expiry and payment
    $avgHours = DB::table('transactions')
        ->join('customers', 'transactions.user_id', '=', 'customers.id')
        ->where('transactions.created_by', $this->createdBy)
        ->where('transactions.status', 1)
        ->whereNotNull('customers.expiry')
        ->whereRaw('transactions.date > customers.expiry')
        ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, customers.expiry, transactions.date)) as avg_hours')
        ->value('avg_hours');
    
    return round($avgHours ?? 0, 1);
}

protected function getOnlineUsers(): int
{
    return DB::table('radacct')
        ->where('created_by', $this->createdBy)
        ->whereNull('acctstoptime')
        ->count();
}

protected function getPeakUsersToday(): int
{
    // This would need a separate tracking table, using current count as fallback
    return $this->getOnlineUsers();
}

protected function getPeakHours(): array
{
    $hourly = DB::table('transactions')
        ->where('created_by', $this->createdBy)
        ->where('status', 1)
        ->where('date', '>=', now()->subDays(30))
        ->selectRaw('HOUR(date) as hour, COUNT(*) as count, SUM(amount) as revenue')
        ->groupBy(DB::raw('HOUR(date)'))
        ->orderBy('hour')
        ->get();

    $peakHour = $hourly->sortByDesc('count')->first();
    
    // Best day of week
    $bestDay = DB::table('transactions')
        ->where('created_by', $this->createdBy)
        ->where('status', 1)
        ->where('date', '>=', now()->subDays(30))
        ->selectRaw('DAYNAME(date) as day, COUNT(*) as count')
        ->groupBy(DB::raw('DAYNAME(date)'))
        ->orderByDesc('count')
        ->first();

    return [
        'hourly' => $hourly->map(fn($h) => ['hour' => $h->hour, 'count' => $h->count, 'revenue' => $h->revenue])->values()->toArray(),
        'peak_hour' => $peakHour->hour ?? null,
        'best_day' => $bestDay->day ?? null,
        'avg_per_hour' => $hourly->count() > 0 ? round($hourly->avg('count'), 1) : 0,
    ];
}

protected function getPaymentMethods(): array
{
    $methods = DB::table('transactions')
        ->where('created_by', $this->createdBy)
        ->where('status', 1)
        ->where('date', '>=', now()->subDays(30))
        ->selectRaw('gateway as method, COUNT(*) as count, SUM(amount) as revenue')
        ->groupBy('gateway')
        ->orderByDesc('count')
        ->get();

    $total = $methods->sum('count');

    return $methods->map(fn($m) => [
        'method' => $m->method ?? 'Unknown',
        'count' => $m->count,
        'revenue' => $m->revenue,
        'percentage' => $total > 0 ? round(($m->count / $total) * 100, 1) : 0,
    ])->toArray();
}

protected function getCustomerGrowth(): array
{
    $days = 30;
    $dates = [];
    $newCustomers = [];
    $churnedCustomers = [];

    for ($i = $days - 1; $i >= 0; $i--) {
        $date = now()->subDays($i)->format('Y-m-d');
        $dates[] = now()->subDays($i)->format('M d');
        
        $newCustomers[] = Customer::where('created_by', $this->createdBy)
            ->whereDate('created_at', $date)
            ->count();
        
        $churnedCustomers[] = Customer::where('created_by', $this->createdBy)
            ->where('status', 'off')
            ->whereDate('updated_at', $date)
            ->count();
    }

    $totalActive = Customer::where('created_by', $this->createdBy)
        ->where('status', 'on')
        ->where('is_active', 1)
        ->count();
    
    $totalNew = array_sum($newCustomers);
    $totalChurned = array_sum($churnedCustomers);
    $retentionRate = $totalActive > 0 ? round((($totalActive - $totalChurned) / $totalActive) * 100, 1) : 100;

    return [
        'dates' => $dates,
        'new' => $newCustomers,
        'churned' => $churnedCustomers,
        'retention_rate' => $retentionRate,
    ];
}

protected function getWeeklyPattern(): array
{
    $days = ['Monday' => 'mon', 'Tuesday' => 'tue', 'Wednesday' => 'wed', 'Thursday' => 'thu', 'Friday' => 'fri', 'Saturday' => 'sat', 'Sunday' => 'sun'];
    
    $pattern = DB::table('transactions')
        ->where('created_by', $this->createdBy)
        ->where('status', 1)
        ->where('date', '>=', now()->subDays(90))
        ->selectRaw('DAYNAME(date) as day, AVG(amount) as avg_revenue, SUM(amount) as total_revenue, COUNT(*) as count')
        ->groupBy(DB::raw('DAYNAME(date)'))
        ->get()
        ->keyBy('day');

    $result = [];
    foreach ($days as $fullDay => $shortDay) {
        $dayData = $pattern->get($fullDay);
        $result[$shortDay] = [
            'revenue' => round($dayData->total_revenue ?? 0, 2),
            'avg' => round($dayData->avg_revenue ?? 0, 2),
            'count' => $dayData->count ?? 0,
        ];
    }

    return $result;
}

protected function getMonthComparison(): array
{
    $thisMonthStart = now()->startOfMonth();
    $thisMonthEnd = now();
    $lastMonthStart = now()->subMonth()->startOfMonth();
    $lastMonthEnd = now()->subMonth()->endOfMonth();

    $thisMonth = [
        'revenue' => $this->getRevenue($thisMonthStart, $thisMonthEnd),
        'transactions' => $this->getTransactionCount($thisMonthStart, $thisMonthEnd),
        'new_customers' => Customer::where('created_by', $this->createdBy)
            ->whereBetween('created_at', [$thisMonthStart, $thisMonthEnd])
            ->count(),
    ];

    $lastMonth = [
        'revenue' => $this->getRevenue($lastMonthStart, $lastMonthEnd),
        'transactions' => $this->getTransactionCount($lastMonthStart, $lastMonthEnd),
        'new_customers' => Customer::where('created_by', $this->createdBy)
            ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
            ->count(),
    ];

    return [
        'this_month' => $thisMonth,
        'last_month' => $lastMonth,
        'revenue_change' => $lastMonth['revenue'] > 0 
            ? round((($thisMonth['revenue'] - $lastMonth['revenue']) / $lastMonth['revenue']) * 100, 1) 
            : 0,
        'transactions_change' => $lastMonth['transactions'] > 0 
            ? round((($thisMonth['transactions'] - $lastMonth['transactions']) / $lastMonth['transactions']) * 100, 1) 
            : 0,
        'customers_change' => $lastMonth['new_customers'] > 0 
            ? round((($thisMonth['new_customers'] - $lastMonth['new_customers']) / $lastMonth['new_customers']) * 100, 1) 
            : 0,
    ];
}

protected function getUnresolvedPayments(): array
{
    return DB::table('mpesa_transactions')
        ->where('created_by', $this->createdBy)
        ->where('status', 0)
        ->orderByDesc('TransTime')
        ->limit(10)
        ->get()
        ->map(fn($p) => [
            'id' => $p->id,
            'phone' => $p->MSISDN ?? 'Unknown',
            'amount' => $p->TransAmount ?? 0,
            'trans_id' => $p->TransID ?? '-',
            'date' => $p->TransTime ? Carbon::parse($p->TransTime)->format('M d, H:i') : '-',
        ])
        ->toArray();
}

    /**
     * Aggregate daily analytics (run via scheduler)
     */
    public function aggregateDailyAnalytics(Carbon $date = null): void
    {
        try {
            $date = $date ?? Carbon::yesterday();

            $dayStart = $date->copy()->startOfDay();
            $dayEnd = $date->copy()->endOfDay();

            // Get revenue data
            $pppoeRevenue = Transaction::where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('category', 'PPPoE')
                ->whereBetween('date', [$dayStart, $dayEnd])
                ->sum('amount') ?? 0;

            $hotspotRevenue = Transaction::where('created_by', $this->createdBy)
                ->where('status', 1)
                ->where('category', 'Hotspot')
                ->whereBetween('date', [$dayStart, $dayEnd])
                ->sum('amount') ?? 0;

            $totalRevenue = $pppoeRevenue + $hotspotRevenue;
            $totalTransactions = Transaction::where('created_by', $this->createdBy)
                ->where('status', 1)
                ->whereBetween('date', [$dayStart, $dayEnd])
                ->count();

            // Customer metrics
            $newCustomers = Customer::where('created_by', $this->createdBy)
                ->whereDate('created_at', $date)
                ->count();

            $activeCustomers = Customer::where('created_by', $this->createdBy)
                ->where('status', 'on')
                ->where('is_active', 1)
                ->count();

            // ARPU
            $arpu = $activeCustomers > 0 ? $totalRevenue / $activeCustomers : 0;

            // Store analytics
            RevenueAnalytics::updateOrCreate(
                [
                    'date' => $date->format('Y-m-d'),
                    'period_type' => 'daily',
                    'created_by' => $this->createdBy,
                ],
                [
                    'total_revenue' => $totalRevenue,
                    'pppoe_revenue' => $pppoeRevenue,
                    'hotspot_revenue' => $hotspotRevenue,
                    'total_transactions' => $totalTransactions,
                    'new_customers' => $newCustomers,
                    'active_customers' => $activeCustomers,
                    'arpu' => $arpu,
                    'mrr' => $this->calculateMRR(),
                    'arr' => $this->calculateMRR() * 12,
                    'package_breakdown' => [],
                    'site_breakdown' => [],
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to aggregate daily analytics', ['error' => $e->getMessage()]);
        }
    }
}