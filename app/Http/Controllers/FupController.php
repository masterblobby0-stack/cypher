<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Services\FupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class FupController extends Controller
{
    protected FupService $fupService;

    public function __construct(FupService $fupService)
    {
        $this->fupService = $fupService;
    }

    /**
     * FUP Dashboard / Index
     */
    public function index(Request $request)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

        // Get packages with FUP enabled
        $fupPackages = Package::where('created_by', $creatorId)
            ->where('fup_limit_status', 1)
            ->with('bandwidth')
            ->get();

        $fupPackageIds = $fupPackages->pluck('id')->toArray();

        // Get all customers on FUP packages
        $query = Customer::where('created_by', $creatorId)
            ->where('status', 'on')
            ->where('is_active', 1)
            ->whereIn('package_id', $fupPackageIds);

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'throttled') {
                $query->where('fup_triggered', 1);
            } elseif ($request->status === 'normal') {
                $query->where(function ($q) {
                    $q->where('fup_triggered', 0)->orWhereNull('fup_triggered');
                });
            }
        }

        // Filter by package
        if ($request->filled('package')) {
            $query->where('package_id', $request->package);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('fullname', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('account', 'like', "%{$search}%")
                  ->orWhere('contact', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderByDesc('fup_triggered')
            ->orderByDesc('fup_triggered_at')
            ->paginate(20);

        // Calculate FUP status for each customer
        foreach ($customers as $customer) {
            $customer->fup_status = $this->fupService->checkFupStatus($customer);
        }

        // Statistics
        $stats = [
            'total_fup_packages' => $fupPackages->count(),
            'total_customers_on_fup' => Customer::where('created_by', $creatorId)
                ->whereIn('package_id', $fupPackageIds)
                ->where('status', 'on')
                ->count(),
            'currently_throttled' => Customer::where('created_by', $creatorId)
                ->where('fup_triggered', 1)
                ->where('status', 'on')
                ->count(),
            'throttled_today' => Customer::where('created_by', $creatorId)
                ->where('fup_triggered', 1)
                ->whereDate('fup_triggered_at', today())
                ->count(),
        ];

        return view('fup.index', compact('customers', 'fupPackages', 'stats'));
    }

    /**
     * View single customer FUP details
     */
    public function show($customerId)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);

        $package = $customer->package_id
            ? Package::with('bandwidth')->find($customer->package_id)
            : Package::with('bandwidth')
                ->where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();

        $fupStatus = $this->fupService->checkFupStatus($customer);

        // Get usage history (last 30 days)
        $usageHistory = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('acctstarttime', '>=', now()->subDays(30))
            ->selectRaw('DATE(acctstarttime) as date, SUM(acctinputoctets + acctoutputoctets) as total_bytes')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('fup.show', compact('customer', 'package', 'fupStatus', 'usageHistory'));
    }

    /**
     * Manually trigger FUP throttle
     */
    public function throttle(Request $request, $customerId)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);

        if ($customer->fup_triggered) {
            ToastMagic::warning('Customer is already throttled.');
            return redirect()->back();
        }

        $result = $this->fupService->applyFupThrottle($customer);

        if ($result) {
            ToastMagic::success("FUP throttle applied to {$customer->username}");
            Log::info("Manual FUP throttle applied", [
                'customer' => $customer->username,
                'by_user' => Auth::user()->id
            ]);
        } else {
            ToastMagic::error('Failed to apply FUP throttle.');
        }

        return redirect()->back();
    }

    /**
     * Remove FUP throttle (restore normal speed)
     */
    public function restore(Request $request, $customerId)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);

        if (!$customer->fup_triggered) {
            ToastMagic::warning('Customer is not currently throttled.');
            return redirect()->back();
        }

        $result = $this->fupService->removeFupThrottle($customer);

        if ($result) {
            ToastMagic::success("Normal speed restored for {$customer->username}");
            Log::info("Manual FUP restore", [
                'customer' => $customer->username,
                'by_user' => Auth::user()->id
            ]);
        } else {
            ToastMagic::error('Failed to restore normal speed.');
        }

        return redirect()->back();
    }

    /**
     * Reset FUP counter for customer
     */
    public function reset(Request $request, $customerId)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);

        $this->fupService->resetFup($customer);

        ToastMagic::success("FUP reset for {$customer->username}");
        Log::info("Manual FUP reset", [
            'customer' => $customer->username,
            'by_user' => Auth::user()->id
        ]);

        return redirect()->back();
    }

    /**
     * Bulk throttle customers
     */
    public function bulkThrottle(Request $request)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $request->validate([
            'customer_ids' => 'required|array',
            'customer_ids.*' => 'integer|exists:customers,id'
        ]);

        $creatorId = Auth::user()->creatorId();
        $count = 0;

        foreach ($request->customer_ids as $customerId) {
            $customer = Customer::where('created_by', $creatorId)->find($customerId);
            
            if ($customer && !$customer->fup_triggered) {
                $this->fupService->applyFupThrottle($customer);
                $count++;
            }
        }

        ToastMagic::success("FUP throttle applied to {$count} customers.");
        return redirect()->back();
    }

    /**
     * Bulk restore customers
     */
    public function bulkRestore(Request $request)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $request->validate([
            'customer_ids' => 'required|array',
            'customer_ids.*' => 'integer|exists:customers,id'
        ]);

        $creatorId = Auth::user()->creatorId();
        $count = 0;

        foreach ($request->customer_ids as $customerId) {
            $customer = Customer::where('created_by', $creatorId)->find($customerId);
            
            if ($customer && $customer->fup_triggered) {
                $this->fupService->removeFupThrottle($customer);
                $count++;
            }
        }

        ToastMagic::success("Normal speed restored for {$count} customers.");
        return redirect()->back();
    }

    /**
     * Get FUP statistics API
     */
    public function stats()
    {
        if (!Auth::user()->can('manage customer')) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $creatorId = Auth::user()->creatorId();

        // Get FUP package IDs
        $fupPackageIds = Package::where('created_by', $creatorId)
            ->where('fup_limit_status', 1)
            ->pluck('id')
            ->toArray();

        // Daily throttled count for last 30 days
        $dailyThrottled = Customer::where('created_by', $creatorId)
            ->where('fup_triggered', 1)
            ->whereNotNull('fup_triggered_at')
            ->where('fup_triggered_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(fup_triggered_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Package breakdown
        $packageBreakdown = Customer::where('customers.created_by', $creatorId)
            ->where('fup_triggered', 1)
            ->join('packages', 'customers.package_id', '=', 'packages.id')
            ->selectRaw('packages.name_plan, COUNT(*) as count')
            ->groupBy('packages.name_plan')
            ->get();

        return response()->json([
            'daily_throttled' => $dailyThrottled,
            'package_breakdown' => $packageBreakdown,
        ]);
    }

    /**
     * Process FUP for all customers (manual trigger)
     */
    public function processAll(Request $request)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

        // Get FUP package IDs
        $fupPackageIds = Package::where('created_by', $creatorId)
            ->where('fup_limit_status', 1)
            ->pluck('id')
            ->toArray();

        $customers = Customer::where('created_by', $creatorId)
            ->where('status', 'on')
            ->where('is_active', 1)
            ->whereIn('package_id', $fupPackageIds)
            ->get();

        $stats = ['throttled' => 0, 'restored' => 0, 'no_change' => 0];

        foreach ($customers as $customer) {
            $result = $this->fupService->processCustomerFup($customer);
            
            if ($result['action'] === 'throttled') {
                $stats['throttled']++;
            } elseif ($result['action'] === 'restored') {
                $stats['restored']++;
            } else {
                $stats['no_change']++;
            }
        }

        ToastMagic::success("FUP processed: {$stats['throttled']} throttled, {$stats['restored']} restored, {$stats['no_change']} unchanged.");
        return redirect()->back();
    }
}