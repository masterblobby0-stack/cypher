<?php

namespace App\Http\Controllers;

use App\Models\Nas;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Support\Str;
use App\Models\Router;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Package;
use App\Models\User;
use App\Models\Notice;
use App\Models\Utility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }


/**
 * Show the simple dashboard for users with limited permissions.
 *
 * @return \Illuminate\Contracts\Support\Renderable
 */
public function userDashboard()
{
    if (!Auth::check()) {
        return redirect('login');
    }

    // Redirect super admin and company to their proper dashboards
    if (Auth::user()->type === 'super admin') {
        return redirect()->route('dashboard');
    }

    if (Auth::user()->type === 'company') {
        return redirect()->route('home');
    }

    // For all other user types (staff, team members, etc.), show the simple dashboard
    return view('dashboard.simple-dashboard');
}




    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function show_dashboard()
    {
        if (!Auth::check()) {
            return redirect('login');
        }

        if (Auth::user()->type == 'super admin') {
            return redirect()->route('dashboard');
        }

        if (!\Auth::user()->can('show dashboard')) {
            return view('dashboard.simple-dashboard');
        }

        $creatorId = Auth::user()->creatorId();
        $data = [];

        /*
        |--------------------------------------------------------------------------
        | Income & Transaction Data (ONLY COMPLETED - status = 1)
        |--------------------------------------------------------------------------
        */

        // Latest completed transactions
        $data['latestIncome'] = Transaction::byCreator($creatorId)
            ->completed()
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        // Today's income (completed only)
        $data['todayIncome'] = Transaction::byCreator($creatorId)
            ->completed()
            ->today()
            ->sum('amount');

        // Daily income for the past 7 days (completed only)
        $dailyIncomeData = [];
        $dailyIncomeDates = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dailyIncomeAmount = Transaction::byCreator($creatorId)
                ->completed()
                ->whereDate('date', $date)
                ->sum('amount');

            $dailyIncomeData[] = $dailyIncomeAmount;
            $dailyIncomeDates[] = $date->format('d M');
        }

        $data['dailyIncomeData'] = $dailyIncomeData;
        $data['dailyIncomeDates'] = $dailyIncomeDates;

        /*
        |--------------------------------------------------------------------------
        | User & Site Data
        |--------------------------------------------------------------------------
        */

        $data['users'] = User::find($creatorId);

        $sites = Router::where('created_by', $creatorId)->get();
        $data['totalSites'] = $sites->count();

        /*
        |--------------------------------------------------------------------------
        | Customer Statistics
        |--------------------------------------------------------------------------
        */

        $totalCustomers = Customer::where('created_by', $creatorId)->count();
        $activeCustomers = Customer::where('created_by', $creatorId)->where('status', 'on')->count();
        $expiredCustomers = Customer::where('created_by', $creatorId)
            ->where('status', 'off')
            ->where('service', 'PPPoE')
            ->count();

        $usernames = Customer::where('created_by', $creatorId)->pluck('username')->toArray();

        /*
        |--------------------------------------------------------------------------
        | Online Users (RADIUS)
        |--------------------------------------------------------------------------
        */

        $totalOnline = DB::table('radacct')
            ->where('created_by', $creatorId)
            ->where(function ($query) {
                $query->whereNull('acctstoptime')
                    ->orWhere(function ($q) {
                        $q->where('acctupdatetime', '>=', DB::raw('DATE_SUB(NOW(), INTERVAL 5 MINUTE)'));
                    });
            })
            ->whereNotNull('acctstarttime')
            ->distinct('username')
            ->count();

        $totalPPP = DB::table('radacct')
            ->where('created_by', $creatorId)
            ->where(function ($query) {
                $query->whereNull('acctstoptime')
                    ->orWhere(function ($q) {
                        $q->where('acctupdatetime', '>=', DB::raw('DATE_SUB(NOW(), INTERVAL 5 MINUTE)'));
                    });
            })
            ->whereNotNull('acctstarttime')
            ->where('framedprotocol', 'PPP')
            ->distinct('username')
            ->count();

        $totalHotspot = DB::table('radacct')
            ->where('created_by', $creatorId)
            ->where(function ($query) {
                $query->whereNull('acctstoptime')
                    ->orWhere(function ($q) {
                        $q->where('acctupdatetime', '>=', DB::raw('DATE_SUB(NOW(), INTERVAL 5 MINUTE)'));
                    });
            })
            ->whereNotNull('acctstarttime')
            ->where('username', 'REGEXP', '^([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})$')
            ->distinct('username')
            ->count();

        $data['totalCustomers'] = $totalCustomers ?? 0;
        $data['activeCustomers'] = $activeCustomers ?? 0;
        $data['expiredCustomers'] = $expiredCustomers ?? 0;
        $data['onlineCustomers'] = $totalOnline ?? 0;
        $data['onlinePPPoE'] = $totalPPP ?? 0;
        $data['onlineHotspot'] = $totalHotspot ?? 0;

        $data['activePercentage'] = $totalCustomers > 0
            ? round(($activeCustomers / $totalCustomers) * 100, 2)
            : 0;

        $Actdata = [
            'activePercentage' => $totalCustomers > 0 ? (int)(($activeCustomers / $totalCustomers) * 100) : 0
        ];

        /*
        |--------------------------------------------------------------------------
        | Today's Entries & Comparison (COMPLETED ONLY)
        |--------------------------------------------------------------------------
        */

        $todayEntries = Transaction::byCreator($creatorId)
            ->completed()
            ->today()
            ->count();

        $data['todayEntries'] = $todayEntries;

        $yesterdayEntries = Transaction::byCreator($creatorId)
            ->completed()
            ->whereDate('date', Carbon::yesterday())
            ->count();

        $data['percentageChangeEntries'] = $this->calculatePercentageChange($todayEntries, $yesterdayEntries);

        /*
        |--------------------------------------------------------------------------
        | Chart Data - Last 6 Days (COMPLETED ONLY)
        |--------------------------------------------------------------------------
        */

        $chartData = [
            'labels' => [],
            'data' => []
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $count = Transaction::byCreator($creatorId)
                ->completed()
                ->whereDate('date', $date)
                ->count();

            $chartData['labels'][] = $date->format('d');
            $chartData['data'][] = $count;
        }

        /*
        |--------------------------------------------------------------------------
        | Monthly Income Comparison (COMPLETED ONLY)
        |--------------------------------------------------------------------------
        */

        $thisMonthIncome = Transaction::byCreator($creatorId)
            ->completed()
            ->where('amount', '>', 0)
            ->thisMonth()
            ->sum('amount');

        $lastMonthIncome = Transaction::byCreator($creatorId)
            ->completed()
            ->where('amount', '>', 0)
            ->whereMonth('date', Carbon::now()->subMonth()->month)
            ->whereYear('date', Carbon::now()->subMonth()->year)
            ->sum('amount');

        $data['thisMonthIncome'] = $thisMonthIncome;
        $data['lastMonthIncome'] = $lastMonthIncome;
        $data['incomePercentageChange'] = (int)$this->calculatePercentageChange($thisMonthIncome, $lastMonthIncome);

        /*
        |--------------------------------------------------------------------------
        | Top Packages Today (COMPLETED ONLY)
        |--------------------------------------------------------------------------
        */

        $topPackages = Transaction::byCreator($creatorId)
            ->completed()
            ->today()
            ->groupBy('package_id')
            ->select('package_id', DB::raw('COUNT(*) as total_sales'), DB::raw('SUM(amount) as total_revenue'))
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        $topPackagesDetails = [];
        foreach ($topPackages as $package) {
            $packageDetails = Package::find($package->package_id);
            if ($packageDetails) {
                $topPackagesDetails[] = [
                    'name_plan' => $packageDetails->name_plan,
                    'price' => $packageDetails->price,
                    'category' => $packageDetails->type,
                    'total_sales' => $package->total_sales,
                    'total_revenue' => $package->total_revenue,
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Top Data Users
        |--------------------------------------------------------------------------
        */

        $topUsers = DB::table('radacct')
            ->select(
                'radacct.username',
                'packages.name_plan as package',
                DB::raw('SUM(acctinputoctets + acctoutputoctets) AS total_data_usage')
            )
            ->join('customers', 'radacct.username', '=', 'customers.username')
            ->join('packages', 'customers.package_id', '=', 'packages.id')
            ->whereIn('radacct.username', $usernames)
            ->where('customers.created_by', $creatorId)
            ->groupBy('radacct.username', 'packages.name_plan')
            ->orderByDesc('total_data_usage')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Customer Creation Form Data
        |--------------------------------------------------------------------------
        */

        $arrType = [
            'PPPoE' => __('PPPoE'),
        ];

        $arrPackage = Package::where('created_by', $creatorId)
            ->where('type', 'PPPoE')
            ->pluck('name_plan')
            ->toArray();

        $latestAccount = Customer::where('created_by', $creatorId)
            ->whereRaw('LENGTH(SUBSTRING(account, 3)) <= 7')
            ->orderByRaw('LPAD(SUBSTRING(account, 3), 7, "0") DESC')
            ->first();

        if (!$latestAccount) {
            $nextNumber = 1;
        } else {
            preg_match('/\d+$/', $latestAccount->account, $matches);
            $nextNumber = isset($matches[0]) ? (int)ltrim($matches[0], '0') + 1 : 1;
        }

        if ($nextNumber > 999999) {
            ToastMagic::warning('New account limit reached.');
            throw new \Exception("New account limit reached.");
        }

        $customerN = Auth::user()->customerNumberFormat($nextNumber);
        $secret = strtoupper(Str::random(8));
        $email = strtolower($customerN) . '@isp.net';

        /*
        |--------------------------------------------------------------------------
        | Bandwidth Usage
        |--------------------------------------------------------------------------
        */

        $totals = DB::table('monthly_usages')
            ->selectRaw('SUM(upload) as total_upload, SUM(download) as total_download')
            ->where('created_by', $creatorId)
            ->where('month', Carbon::now()->month)
            ->where('year', Carbon::now()->year)
            ->first();

        $formattedUpload = $this->formatBytes($totals->total_upload ?? 0);
        $formattedDownload = $this->formatBytes($totals->total_download ?? 0);

        /*
        |--------------------------------------------------------------------------
        | Recent Transactions & Notices
        |--------------------------------------------------------------------------
        */

        $recentTrans = Transaction::byCreator($creatorId)
            ->completed()
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $notices = DB::table('notices')->where('superadmin_only', 0)->get();

        /*
        |--------------------------------------------------------------------------
        | Weekly Statistics (COMPLETED ONLY)
        |--------------------------------------------------------------------------
        */

        $startOfWeek = Carbon::now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $endOfWeek = Carbon::now()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        // Total weekly transactions
        $weeklyTransactions = Transaction::byCreator($creatorId)
            ->completed()
            ->thisWeek()
            ->sum('amount');

        // Weekly Hotspot transactions
        $weeklyHotspotTransactions = Transaction::byCreator($creatorId)
            ->completed()
            ->byCategory('Hotspot')
            ->thisWeek()
            ->sum('amount');

        // Weekly PPPoE transactions
        $weeklyPPPoETransactions = Transaction::byCreator($creatorId)
            ->completed()
            ->byCategory('PPPoE')
            ->thisWeek()
            ->sum('amount');

        // Daily sales for the week (Mon-Sun)
        $weeklySales = $this->getWeeklyData($creatorId, $startOfWeek, 'amount');

        // Weekly entries by category
        $hotspotEntries = Transaction::byCreator($creatorId)
            ->completed()
            ->byCategory('Hotspot')
            ->thisWeek()
            ->count();

        $pppoeEntries = Transaction::byCreator($creatorId)
            ->completed()
            ->byCategory('PPPoE')
            ->thisWeek()
            ->count();

        $entriesData = [
            'pppoeEntries' => $pppoeEntries ?? 0,
            'hotspotEntries' => $hotspotEntries ?? 0,
        ];

        // Daily Hotspot entries for the week
        $weeklyEntriesH = $this->getWeeklyData($creatorId, $startOfWeek, 'count', 'Hotspot');

        // Daily PPPoE entries for the week
        $weeklyEntriesP = $this->getWeeklyData($creatorId, $startOfWeek, 'count', 'PPPoE');

        /*
        |--------------------------------------------------------------------------
        | Yearly Statistics (COMPLETED ONLY)
        |--------------------------------------------------------------------------
        */

        $yearlySales = [];
        $yearlyExpenses = [];

        for ($i = 1; $i <= 12; $i++) {
            $monthStart = Carbon::createFromDate(null, $i, 1)->startOfMonth();
            $monthEnd = Carbon::createFromDate(null, $i, 1)->endOfMonth();

            // Monthly sales (completed only)
            $monthlySales = Transaction::byCreator($creatorId)
                ->completed()
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('amount');

            // Monthly expenses
            $monthlyExpenses = DB::table('expenses')
                ->where('created_by', $creatorId)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('amount');

            $yearlySales[] = $monthlySales;
            $yearlyExpenses[] = -1 * $monthlyExpenses;
        }

        /*
        |--------------------------------------------------------------------------
        | Return View
        |--------------------------------------------------------------------------
        */

        return view('dashboard.company', compact(
            'data',
            'chartData',
            'Actdata',
            'entriesData',
            'topPackagesDetails',
            'topUsers',
            'customerN',
            'arrType',
            'arrPackage',
            'secret',
            'email',
            'formattedUpload',
            'formattedDownload',
            'weeklySales',
            'weeklyEntriesH',
            'weeklyEntriesP',
            'recentTrans',
            'notices',
            'weeklyTransactions',
            'weeklyHotspotTransactions',
            'weeklyPPPoETransactions',
            'yearlySales',
            'yearlyExpenses'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate percentage change between two values
     *
     * @param float $current
     * @param float $previous
     * @return float
     */
    protected function calculatePercentageChange($current, $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * Get weekly data (sales or count) for each day
     *
     * @param int $creatorId
     * @param Carbon $startOfWeek
     * @param string $type ('amount' for sum, 'count' for count)
     * @param string|null $category
     * @return array
     */
    protected function getWeeklyData(int $creatorId, Carbon $startOfWeek, string $type = 'amount', ?string $category = null): array
    {
        $data = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i)->toDateString();

            $query = Transaction::byCreator($creatorId)
                ->completed()
                ->whereDate('date', $day);

            if ($category) {
                $query->byCategory($category);
            }

            if ($type === 'amount') {
                $data[] = $query->sum('amount');
            } else {
                $data[] = $query->count();
            }
        }

        return $data;
    }

    /**
     * Format bytes to human readable format
     *
     * @param int $bytes
     * @return string
     */
    protected function formatBytes($bytes): string
    {
        if ($bytes >= 1 << 40) {
            return number_format($bytes / (1 << 40), 2) . ' TB';
        } elseif ($bytes >= 1 << 30) {
            return number_format($bytes / (1 << 30), 2) . ' GB';
        } elseif ($bytes >= 1 << 20) {
            return number_format($bytes / (1 << 20), 2) . ' MB';
        } elseif ($bytes >= 1 << 10) {
            return number_format($bytes / (1 << 10), 2) . ' KB';
        } else {
            return $bytes . ' B';
        }
    }

    /**
     * Check if NAS is online
     *
     * @param string $nasIp
     * @return bool
     */
    private function isNasOnline($nasIp): bool
    {
        $nas = Nas::where('nasname', $nasIp)->first();
        $port = $nas->api_port ?? 8728;
        $timeout = 5;

        if (is_callable('fsockopen') && false === stripos(ini_get('disable_functions'), 'fsockopen')) {
            $fsock = @fsockopen($nasIp, $port, $errno, $errstr, $timeout);
            if ($fsock) {
                fclose($fsock);
                return true;
            }
        } elseif (is_callable('stream_socket_client') && false === stripos(ini_get('disable_functions'), 'stream_socket_client')) {
            $connection = @stream_socket_client("$nasIp:$port", $errno, $errstr, $timeout);
            if ($connection) {
                fclose($connection);
                return true;
            }
        }

        return false;
    }

    /**
     * Get NAS online/offline counts
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getNasCounts()
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $sites = Router::where('created_by', Auth::user()->creatorId())->get();

        $onlineCount = 0;
        $offlineCount = 0;

        foreach ($sites as $site) {
            if ($this->isNasOnline($site->ip_address)) {
                $onlineCount++;
            } else {
                $offlineCount++;
            }
        }

        return response()->json([
            'total' => $sites->count(),
            'online' => $onlineCount,
            'offline' => $offlineCount
        ]);
    }

    /**
     * Filter users view (AJAX)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function filterView(Request $request)
    {
        $usr = Auth::user();
        $users = User::where('id', '!=', $usr->id);

        if ($request->ajax()) {
            if (!empty($request->keyword)) {
                $users->where('name', 'LIKE', $request->keyword . '%')
                    ->orWhereRaw('FIND_IN_SET("' . $request->keyword . '",skills)');
            }

            $users = $users->get();
            $returnHTML = view('dashboard.view', compact('users'))->render();

            return response()->json([
                'success' => true,
                'html' => $returnHTML,
            ]);
        }
    }

    /**
     * Super Admin Dashboard
     *
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function clientView()
    {
        if (!Auth::check() || Auth::user()->type != 'super admin') {
            return redirect('login');
        }

        $user = Auth::user();
        $user['total_user'] = $user->countCompany();
        $user['total_paid_user'] = $user->countPaidCompany();
        $user['total_orders'] = Order::total_orders();
        $user['total_orders_price'] = Order::total_orders_price();
        $user['total_plan'] = Plan::total_plan();

        // Active/Inactive companies
        $user['active'] = User::where('is_active', true)->where('type', 'company')->count();
        $user['inactive'] = User::where('is_active', false)->where('type', 'company')->count();
        $total = $user->active + $user->inactive;

        $user['activePercent'] = $total > 0 ? number_format(($user->active / $total) * 100, 2) : 0;
        $user['inactivePercent'] = $total > 0 ? number_format(($user->inactive / $total) * 100, 2) : 0;

        // New customers this month
        $user['new_customers'] = User::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->where('type', 'company')
            ->count();

        $lastMonth = Carbon::now()->subMonth();

        // Customer percentage change
        $lastMonthCount = User::whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->where('type', 'company')
            ->count();

        $user['percentageChange'] = $this->calculatePercentageChange($user->new_customers, $lastMonthCount);

        // Monthly sales
        $user['monthly_sales'] = Order::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('price');

        $lastMonthSales = Order::whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->sum('price');

        $user['percentageSales'] = $this->calculatePercentageChange($user->monthly_sales, $lastMonthSales);

        // Today's sales
        $user['today_sales'] = Order::whereDate('created_at', Carbon::today())->sum('price');
        $yesterdaySales = Order::whereDate('created_at', Carbon::yesterday())->sum('price');

        $user['percentageTodaySales'] = $this->calculatePercentageChange($user->today_sales, $yesterdaySales);

        // Yearly sales
        $currentYear = Carbon::now()->year;
        $user['yearly_sales'] = Order::whereYear('created_at', $currentYear)->sum('price');
        $lastYearSales = Order::whereYear('created_at', Carbon::now()->subYear()->year)->sum('price');

        $user['percentageYearlySales'] = $this->calculatePercentageChange($user->yearly_sales, $lastYearSales);

        // Notice board
        $notice = Notice::whereDate('end_date', '>=', Carbon::today())->get();

        // Chart data
        $chartData = $this->getOrderChart(['duration' => 'year']);

        return view('dashboard.superadmin', compact('user', 'chartData', 'notice'));
    }

    /**
     * Get order chart data
     *
     * @param array $arrParam
     * @return array
     */
    public function getOrderChart(array $arrParam): array
    {
        $arrTask = [
            'label' => [],
            'data' => []
        ];

        if (!empty($arrParam['duration']) && $arrParam['duration'] === 'year') {
            $currentYear = Carbon::now()->year;

            for ($i = 1; $i <= 12; $i++) {
                $monthName = Carbon::create()->month($i)->format('M');

                $monthlySales = Order::whereYear('created_at', $currentYear)
                    ->whereMonth('created_at', $i)
                    ->sum('price');

                $arrTask['label'][] = $monthName;
                $arrTask['data'][] = round($monthlySales, 2);
            }
        }

        return $arrTask;
    }
}