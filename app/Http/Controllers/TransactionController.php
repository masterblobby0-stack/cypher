<?php

namespace App\Http\Controllers;

use App\Exports\TransactionExport;
use App\Exports\CustomerExport;
use App\Imports\CustomerImport;
use App\Models\Customer;
use App\Models\CustomField;
use App\Models\Transaction;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\Router;
use App\Models\MpesaTransaction;
use App\Models\Utility;
use Auth;
use App\Helpers\CustomHelper;
use App\Models\User;
use App\Models\Plan;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Http;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class TransactionController extends Controller
{
    /**
     * Display today's completed transactions
     *
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function index(Request $request)
    {
        if (!Auth::user()->can('manage transaction')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

        // Get today's completed transactions
        $transactions = Transaction::byCreator($creatorId)
            ->completed()
            ->today()
            ->with(['customer', 'package'])
            ->orderBy('id', 'desc')
            ->paginate(10);

        // Calculate today's summary (completed only)
        $todaySummary = [
            'total_income' => Transaction::byCreator($creatorId)->completed()->today()->sum('amount'),
            'total_entries' => Transaction::byCreator($creatorId)->completed()->today()->count(),
            'pppoe_income' => Transaction::byCreator($creatorId)->completed()->today()->byCategory('PPPoE')->sum('amount'),
            'hotspot_income' => Transaction::byCreator($creatorId)->completed()->today()->byCategory('Hotspot')->sum('amount'),
            'pending_count' => Transaction::byCreator($creatorId)->pending()->today()->count(),
        ];

        return view('transaction.index', compact('transactions', 'todaySummary'));
    }

    /**
     * Display transactions for a specific period with filters
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function indexPeriod(Request $request)
    {
        $creatorId = Auth::user()->creatorId();
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $service = $request->input('service', 'all');
        $siteId = $request->input('site_id');
        $status = $request->input('status', 'completed'); // New filter: completed, pending, all

        $currentsite = Router::find($siteId);

        // Handle date defaults
        if ($startDate && !$endDate) {
            $endDate = $startDate;
        }
        if (!$startDate && $endDate) {
            $startDate = $endDate;
        }
        if (empty($startDate) && empty($endDate)) {
            $startDate = Carbon::now()->startOfMonth()->toDateString();
            $endDate = Carbon::now()->endOfMonth()->toDateString();
        }

        // Convert to Carbon full-day timestamps
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        // Get all sites for dropdown
        $sites = Router::where('created_by', $creatorId)->get();

        /*
        |--------------------------------------------------------------------------
        | Build Base Query for Summary (Completed Transactions Only)
        |--------------------------------------------------------------------------
        */
        
        $summaryQuery = Transaction::byCreator($creatorId)
            ->completed()  // Only completed for income summary
            ->where('amount', '>', 0)
            ->whereBetween('date', [$start, $end]);

        if ($service !== 'all') {
            $summaryQuery->byCategory($service);
        }

        if ($currentsite) {
            $summaryQuery->where('site', $currentsite->ip_address);
        }

        // Income summary (always from completed transactions)
        $thisMonthIncome = (clone $summaryQuery)->sum('amount');
        $thisMonthEntries = (clone $summaryQuery)->count();

        // Category breakdown (completed only)
        $pppoeIncome = Transaction::byCreator($creatorId)
            ->completed()
            ->byCategory('PPPoE')
            ->whereBetween('date', [$start, $end])
            ->when($currentsite, fn($q) => $q->where('site', $currentsite->ip_address))
            ->sum('amount');

        $hotspotIncome = Transaction::byCreator($creatorId)
            ->completed()
            ->byCategory('Hotspot')
            ->whereBetween('date', [$start, $end])
            ->when($currentsite, fn($q) => $q->where('site', $currentsite->ip_address))
            ->sum('amount');

        // Pending transactions count
        $pendingCount = Transaction::byCreator($creatorId)
            ->pending()
            ->whereBetween('date', [$start, $end])
            ->when($service !== 'all', fn($q) => $q->byCategory($service))
            ->when($currentsite, fn($q) => $q->where('site', $currentsite->ip_address))
            ->count();

        $pendingAmount = Transaction::byCreator($creatorId)
            ->pending()
            ->whereBetween('date', [$start, $end])
            ->when($service !== 'all', fn($q) => $q->byCategory($service))
            ->when($currentsite, fn($q) => $q->where('site', $currentsite->ip_address))
            ->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | Unresolved M-PESA Transactions
        |--------------------------------------------------------------------------
        */
        
        $thisMonthUnresolved = MpesaTransaction::where('created_by', $creatorId)
            ->where('status', 0)
            ->whereBetween('TransTime', [$start, $end])
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Build Transaction List Query (Based on Status Filter)
        |--------------------------------------------------------------------------
        */
        
        $transactionQuery = Transaction::byCreator($creatorId)
            ->whereBetween('date', [$start, $end]);

        // Apply status filter for listing
        switch ($status) {
            case 'completed':
                $transactionQuery->completed();
                break;
            case 'pending':
                $transactionQuery->pending();
                break;
            case 'all':
                // No status filter - show all
                break;
            default:
                $transactionQuery->completed();
        }

        if ($service !== 'all') {
            $transactionQuery->byCategory($service);
        }

        if ($currentsite) {
            $transactionQuery->where('site', $currentsite->ip_address);
        }

        $transactions = $transactionQuery
            ->with(['customer:id,username,package', 'package:id,name_plan'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString(); // Preserve filters in pagination

        // Summary data for view
        $summary = [
            'total_income' => $thisMonthIncome,
            'total_entries' => $thisMonthEntries,
            'pppoe_income' => $pppoeIncome,
            'hotspot_income' => $hotspotIncome,
            'pending_count' => $pendingCount,
            'pending_amount' => $pendingAmount,
            'unresolved_mpesa' => $thisMonthUnresolved,
        ];

        return view('transaction.period', compact(
            'summary',
            'thisMonthIncome',
            'thisMonthEntries',
            'thisMonthUnresolved',
            'sites',
            'startDate',
            'endDate',
            'service',
            'siteId',
            'status',
            'transactions'
        ));
    }

    /**
     * Display M-Pesa transactions
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function indexMpesa()
    {
        if (!Auth::user()->can('manage payment')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

        $mpesaTransactions = MpesaTransaction::where('created_by', $creatorId)
            ->orderBy('id', 'desc')
            ->paginate(10);

        // M-Pesa summary
        $mpesaSummary = [
            'total_today' => MpesaTransaction::where('created_by', $creatorId)
                ->whereDate('TransTime', Carbon::today())
                ->sum('TransAmount'),
            'resolved_today' => MpesaTransaction::where('created_by', $creatorId)
                ->where('status', 1)
                ->whereDate('TransTime', Carbon::today())
                ->count(),
            'unresolved_today' => MpesaTransaction::where('created_by', $creatorId)
                ->where('status', 0)
                ->whereDate('TransTime', Carbon::today())
                ->count(),
            'total_unresolved' => MpesaTransaction::where('created_by', $creatorId)
                ->where('status', 0)
                ->count(),
        ];

        return view('transaction.mpesa', compact('mpesaTransactions', 'mpesaSummary'));
    }

    /**
     * Display customers with balance
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function indexBalance()
    {
        if (!Auth::user()->can('manage payment')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

        $customerBalance = Customer::where('created_by', $creatorId)
            ->where('balance', '>', 0)
            ->orderBy('balance', 'desc')
            ->paginate(10);

        // Balance summary
        $balanceSummary = [
            'total_balance' => Customer::where('created_by', $creatorId)
                ->where('balance', '>', 0)
                ->sum('balance'),
            'customers_with_balance' => Customer::where('created_by', $creatorId)
                ->where('balance', '>', 0)
                ->count(),
        ];

        return view('transaction.balance', compact('customerBalance', 'balanceSummary'));
    }

    /**
     * Export transactions to Excel
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export()
    {
        $name = 'transaction_' . date('Y-m-d_H-i-s');
        return Excel::download(new TransactionExport(), $name . '.xlsx');
    }

    /**
     * Get transaction statistics for API/AJAX
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStats(Request $request)
    {
        $creatorId = Auth::user()->creatorId();
        $period = $request->input('period', 'today');

        $query = Transaction::byCreator($creatorId)->completed();

        switch ($period) {
            case 'today':
                $query->today();
                break;
            case 'week':
                $query->thisWeek();
                break;
            case 'month':
                $query->thisMonth();
                break;
            case 'year':
                $query->whereYear('date', Carbon::now()->year);
                break;
        }

        $stats = [
            'total_income' => $query->sum('amount'),
            'total_entries' => $query->count(),
            'pppoe' => [
                'income' => (clone $query)->byCategory('PPPoE')->sum('amount'),
                'entries' => (clone $query)->byCategory('PPPoE')->count(),
            ],
            'hotspot' => [
                'income' => (clone $query)->byCategory('Hotspot')->sum('amount'),
                'entries' => (clone $query)->byCategory('Hotspot')->count(),
            ],
            'pending' => [
                'count' => Transaction::byCreator($creatorId)->pending()->count(),
                'amount' => Transaction::byCreator($creatorId)->pending()->sum('amount'),
            ],
        ];

        return response()->json($stats);
    }

    /**
     * Show single transaction details
     *
     * @param int $id
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show($id)
    {
        if (!Auth::user()->can('manage transaction')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $transaction = Transaction::byCreator(Auth::user()->creatorId())
            ->with(['customer', 'package'])
            ->findOrFail($id);

        return view('transaction.show', compact('transaction'));
    }

    /**
     * Get daily transaction chart data
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function chartData(Request $request)
    {
        $creatorId = Auth::user()->creatorId();
        $days = $request->input('days', 7);

        $labels = [];
        $completedData = [];
        $pendingData = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->format('d M');

            $completedData[] = Transaction::byCreator($creatorId)
                ->completed()
                ->whereDate('date', $date)
                ->sum('amount');

            $pendingData[] = Transaction::byCreator($creatorId)
                ->pending()
                ->whereDate('date', $date)
                ->sum('amount');
        }

        return response()->json([
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Completed',
                    'data' => $completedData,
                    'backgroundColor' => 'rgba(40, 167, 69, 0.5)',
                    'borderColor' => 'rgb(40, 167, 69)',
                ],
                [
                    'label' => 'Pending',
                    'data' => $pendingData,
                    'backgroundColor' => 'rgba(255, 193, 7, 0.5)',
                    'borderColor' => 'rgb(255, 193, 7)',
                ],
            ],
        ]);
    }
}