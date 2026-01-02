<?php

namespace App\Http\Controllers;

use App\Exports\CustomerExport;
use Yajra\DataTables\Facades\DataTables;
use App\Models\Customer;
use App\Models\CustomField;
use App\Models\MpesaTransaction;
use App\Models\Transaction;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\Router;
use App\Models\Utility;
use App\Models\User;
use App\Models\SmsAlert;
use App\Models\Plan;
use App\Models\Invoice;
use App\Models\OffPeakSettings;
use App\Models\OffPeakPackageRule;
use App\Jobs\RefreshCustomerRadiusRecordsJob;
use App\Services\FupService;
use File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Helpers\CustomHelper;
use App\Helpers\NetworkHelper;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Devrabiul\ToastMagic\Facades\ToastMagic;

// RouterOS API
use RouterOS\Client;
use RouterOS\Query;

class CustomerController extends Controller
{
    protected FupService $fupService;

    public function __construct(FupService $fupService)
    {
        $this->fupService = $fupService;
    }

    // ============================================
    // INDEX & LISTING METHODS
    // ============================================

    public function index(Request $request)
    {
        if (!Auth::user()->can('show customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

        // Get FUP package IDs for this creator
        $fupPackageIds = Package::where('created_by', $creatorId)
            ->where('fup_limit_status', 1)
            ->pluck('id')
            ->toArray();

        // Base query with FUP status
        $baseQuery = DB::table('customers as c')
            ->leftJoin(
                DB::raw("(SELECT username COLLATE utf8mb4_unicode_ci AS username FROM radacct WHERE acctstoptime IS NULL GROUP BY username) AS radacct_online"),
                'c.username',
                '=',
                'radacct_online.username'
            )
            ->select('c.*', DB::raw('IF(radacct_online.username IS NULL, 0, 1) as is_online'))
            ->where('c.created_by', $creatorId);

        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function ($q) use ($search) {
                $q->where('c.fullname', 'like', "%{$search}%")
                    ->orWhere('c.username', 'like', "%{$search}%")
                    ->orWhere('c.contact', 'like', "%{$search}%")
                    ->orWhere('c.account', 'like', "%{$search}%")
                    ->orWhere('c.location', 'like', "%{$search}%");
            });
        }
        if ($request->filled('site')) {
            $baseQuery->where('site', $request->site);
        }
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $baseQuery->where('status', 'on');
            } elseif ($request->status === 'expired') {
                $baseQuery->where('status', 'off');
            } elseif ($request->status === 'disabled') {
                $baseQuery->where('is_active', 0);
            } elseif ($request->status === 'paused') {
                $baseQuery->where('is_suspended', 1);
            }
        }
        if ($request->filled('connection')) {
            if ($request->connection === 'online') {
                $baseQuery->having('is_online', 1);
            } elseif ($request->connection === 'offline') {
                $baseQuery->having('is_online', 0);
            }
        }
        if ($request->filled('package')) {
            $baseQuery->where('package_id', $request->package);
        }

        // FUP Filter
        if ($request->filled('fup_status')) {
            if ($request->fup_status === 'throttled') {
                $baseQuery->where('fup_triggered', 1);
            } elseif ($request->fup_status === 'warning') {
                $baseQuery->whereIn('package_id', $fupPackageIds)
                    ->where(function ($q) {
                        $q->where('fup_triggered', 0)->orWhereNull('fup_triggered');
                    });
            } elseif ($request->fup_status === 'normal') {
                $baseQuery->where(function ($q) {
                    $q->where('fup_triggered', 0)->orWhereNull('fup_triggered');
                });
            }
        }

        $customersC = $baseQuery->get();

        $pppoeCustomers = (clone $baseQuery)
            ->where('c.service', 'PPPoE')
            ->paginate(20, ['*'], 'pppoe_page');

        $hotspotCustomers = (clone $baseQuery)
            ->where('c.service', 'Hotspot')
            ->whereNotNull('c.expiry')
            ->paginate(20, ['*'], 'hotspot_page');

        // Aggregates
        $actcustomers = $customersC->where('status', 'on');
        $suscustomers = $customersC->where('is_active', 0);
        $expcustomers = $customersC->where('status', 'off')->where('service', 'PPPoE');
        $onlineCustomers = $customersC->where('is_online', 1);
        
        // Expiring today
        $expiringToday = $customersC->filter(function($c) {
            return $c->expiry && Carbon::parse($c->expiry)->isToday();
        });

        // FUP Statistics
        $fupStats = [
            'total_fup_packages' => count($fupPackageIds),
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

        // Lists
        $sites = Router::where('created_by', $creatorId)->get();
        $packages = Package::where('created_by', $creatorId)->get();
        $fupPackages = Package::where('created_by', $creatorId)
            ->where('fup_limit_status', 1)
            ->with('bandwidth')
            ->get();

        $arrType = [
            'PPPoE' => __('PPPoE'),
        ];

        $arrPackage = Package::where('created_by', Auth::user()->creatorId())
            ->where('type', 'PPPoE')
            ->get();

        $latestAccount = Customer::where('created_by', Auth::user()->creatorId())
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
            throw new \Exception("New account limit reached.");
        }

        $customerN = Auth::user()->customerNumberFormat($nextNumber);
        $secret = strtoupper(Str::random(8));
        $email = strtolower($customerN) . '@isp.net';

        return view('customer.index', compact(
            'pppoeCustomers',
            'hotspotCustomers',
            'actcustomers',
            'suscustomers',
            'expcustomers',
            'onlineCustomers',
            'expiringToday',
            'customersC',
            'sites',
            'packages',
            'customerN',
            'arrType',
            'arrPackage',
            'secret',
            'email',
            'fupStats',
            'fupPackages'
        ));
    }

    public function create()
    {
        if (Auth::user()->can('create customer')) {
            $customFields = CustomField::where('created_by', '=', Auth::user()->creatorId())->where('module', '=', 'customer')->get();

            $arrType = [
                'PPPoE' => __('PPPoE'),
            ];

            $arrPackage = Package::where('created_by', Auth::user()->creatorId())
                ->where('type', 'PPPoE')
                ->pluck('name_plan')
                ->toArray();

            $latestAccount = Customer::where('created_by', Auth::user()->creatorId())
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
                throw new \Exception("New account limit reached.");
            }

            $customerN = Auth::user()->customerNumberFormat($nextNumber);
            $secret = strtoupper(Str::random(8));
            $email = strtolower($customerN) . '@isp.net';

            return view('customer.create', compact('customFields', 'customerN', 'arrType', 'arrPackage', 'secret', 'email'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function store(Request $request)
    {
        if (Auth::user()->can('create customer')) {
            // Convert 07xxxxxxxx or 01xxxxxxxx to 2547xxxxxxxx / 2541xxxxxxxx
            if (preg_match('/^(07|01)(\d{8})$/', $request->contact, $matches)) {
                $request->merge([
                    'contact' => '254' . substr($matches[0], 1),
                ]);
            }

            // Ensure username is the same as account if it's null
            $request->merge([
                'username' => $request->username ?? $request->account,
            ]);

            $rules = [
                'fullname' => 'required|string|max:255',
                'username' => 'nullable|string|max:255',
                'account' => 'nullable|string|max:255',
                'email' => [
                    'required',
                    'email',
                    Rule::unique('customers')->where(function ($query) {
                        return $query->whereRaw('LOWER(email) = LOWER(?)', [request('email')])
                            ->where('created_by', Auth::user()->id);
                    })
                ],
                'contact' => ['required', 'regex:/^254[17][0-9]{8}$/'],
                'service' => 'nullable|string|max:255',
                'mac_address' => 'nullable|string|max:255|unique:customers,mac_address',
                'charges' => 'nullable|string|max:255',
                'expiry' => 'nullable|date',
            ];

            $validator = \Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return redirect()->route('customer.index')->with('error', $validator->errors()->first());
            }

            $defaultLanguage = DB::table('settings')->where('name', 'default_language')->value('value');
            $expiration = Carbon::now()->addMinutes(30);

            $customer = new Customer();
            $customer->customer_id = $this->customerNumber();
            $customer->fullname = $request->fullname;
            $customer->username = $request->username ?: $request->account;
            $customer->account = $request->account;
            $customer->password = $request->password;
            $customer->email = $request->email;
            $customer->contact = $request->contact;
            $customer->created_by = Auth::user()->creatorId();
            $customer->service = $request->service;
            $customer->auto_renewal = 1;
            $customer->is_active = 1;
            $customer->mac_address = $request->mac_address;
            $customer->maclock = 1;
            $customer->charges = $request->charges;

            // Get package by name
            $package = Package::where('created_by', Auth::user()->creatorId())
                ->find($request->package);

            if ($package) {
                $customer->package = $package->name_plan;
                $customer->package_id = $package->id;
            }

$customer->apartment = $request->apartment;
$customer->location = $request->location;
$customer->housenumber = $request->housenumber;
$customer->expiry = $expiration;
$customer->status = 'on';
$customer->lang = !empty($defaultLanguage) ? $defaultLanguage : 'en';
$customer->charges = $request->charges ?? 0;  // Installation fee stored here
$customer->balance = 0.00;  // Balance starts at zero
$customer->save();

            // Log activity
            $this->logCustomerActivity($customer->id, 'created', 'Customer account created', [
                'package' => $package->name_plan ?? null,
                'created_by' => Auth::user()->name
            ]);

            // Use the package we already looked up
            $bandwidth = Bandwidth::where('package_id', $package->id)->first();
            $group_name = 'package_' . $package->id;
            $down = $this->convertBandwidth($bandwidth->rate_down, $bandwidth->rate_down_unit);
            $up = $this->convertBandwidth($bandwidth->rate_up, $bandwidth->rate_up_unit);
            $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
            $createdBy = Auth::user()->creatorId();
            $shared = $package->shared_users;

            DB::table('radcheck')->insert([
                ['username' => $customer->username, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $request->password, 'created_by' => $createdBy]
            ]);
            DB::table('radreply')->insert([
                ['username' => $customer->username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy]
            ]);
            DB::table('radusergroup')->insert([
                'username' => $customer->username,
                'groupname' => $group_name,
                'priority' => 1,
                'created_by' => $createdBy,
            ]);

            // Custom Field Handling
            if ($request->has('customField')) {
                CustomField::saveData($customer, $request->customField);
            }

            // Notification Handling - Send Welcome SMS to New User
            $settings = Utility::settings(Auth::user()->creatorId());

            $phone = $customer->contact;
            $amount = (int)$customer->charges + (int)$package->price;
            $smsTemplate = SmsAlert::where('type', 'New-User')
                ->where('created_by', $createdBy)
                ->first();

            $templateText = $smsTemplate->template ?? 'Welcome {fullname}, Thank you for choosing {company}. Your Account number is: {username}. Payment Mode: Paybill: Account: {account} Amount: {amount}';

            $txt = str_replace(
                ['{username}', '{amount}', '{account}', '{fullname}', '{company}'],
                [$customer->username, $amount, $customer->account, $customer->fullname, $settings['company_name'] ?? 'Our Company'],
                $templateText
            );

            CustomHelper::sendAutoSMS($phone, $txt, $createdBy);

            return redirect()->route('customer.show', ['customer' => encrypt($customer->id)])->with('success', __('Customer successfully created.'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }


    // ============================================
    // SHOW CUSTOMER DETAILS
    // ============================================

    public function show($ids)
    {
        try {
            $id = Crypt::decrypt($ids);
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', __('Customer Not Found.'));
        }

        $customer = Customer::with(['children', 'parent'])->findOrFail($id);
        $balance = $customer->balance - abs((int)$customer->charges);

        // Monthly data
        $currentYear = date('Y');
        $currentMonth = date('n');
        $customerId = $customer->id;

        // Get monthly totals for the chart
        $rawMonthlyData = DB::table('monthly_usages')
            ->where('customer_id', $customerId)
            ->where('year', $currentYear)
            ->select('month', DB::raw('ROUND((upload + download) / 1048576, 2) as total'))
            ->pluck('total', 'month')
            ->toArray();

        // Create array for all 12 months (index 0-11 for Jan-Dec)
        $monthlyTotals = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyTotals[] = isset($rawMonthlyData[$i]) ? (float)$rawMonthlyData[$i] : 0;
        }

        // Current month data for the stats card
        $monthData = DB::table('monthly_usages')
            ->where('customer_id', $customerId)
            ->where('year', $currentYear)
            ->where('month', $currentMonth)
            ->first();

        $arrType = ['PPPoE' => __('PPPoE'), 'Hotspot' => __('Hotspot')];
        $arrPackage = Package::where('created_by', Auth::user()->creatorId())
            ->where('type', $customer->service)
            ->get();

        // Expiry calculation
        $expiryDate = $customer->extension_expiry ?? $customer->expiry;
        $currentDate = Carbon::now();
        $expiryStatus = 'No Expiry Set';

        if ($expiryDate) {
            $expiryDate = Carbon::parse($expiryDate);
            $diff = $currentDate->diff($expiryDate);

            if ($expiryDate->isFuture()) {
                $expiryStatus = $diff->d > 0
                    ? sprintf("%dd %02dh %02dm", $diff->d, $diff->h, $diff->i)
                    : sprintf("%02dh %02dm", $diff->h, $diff->i);
            } elseif ($expiryDate->isPast()) {
                $expiryStatus = sprintf("Expired %dd %02dh %02dm ago", $diff->d, $diff->h, $diff->i);
            } else {
                $expiryStatus = "Expires today";
            }
        }

        if ($customer->extension_status == 1 && $expiryDate) {
            $diffExtended = $currentDate->diff($expiryDate);
            $expiryStatus = $diffExtended->d > 0
                ? sprintf("Extended for %dd %02dh %02dm", $diffExtended->d, $diffExtended->h, $diffExtended->i)
                : sprintf("Extended for %02dh %02dm", $diffExtended->h, $diffExtended->i);
        }

        CustomHelper::lockMac($customer);

        $nasIps = Router::where('created_by', Auth::user()->creatorId())->pluck('ip_address')->toArray();

        // Initialize variables
        $online = false;
        $session = (object)[
            'ip' => 'Offline',
            'mac' => $customer->mac_address ?? 'N/A',
            'nas' => 'N/A',
            'session_id' => 'N/A',
        ];
        $sessionUsage = (object)[
            'download' => 0,
            'upload' => 0,
            'download_formatted' => 'N/A',
            'upload_formatted' => 'N/A',
            'total_formatted' => 'N/A',
        ];
        $displayUptime = 'Offline';
        $now = now();

        // CHECK RADACCT FOR SESSION DATA
        $radacct = DB::table('radacct')
            ->whereNull('acctstoptime')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->when(!empty($nasIps), fn($q) => $q->whereIn('nasipaddress', $nasIps))
            ->orderByDesc('acctstarttime')
            ->first();

        if ($radacct) {
            $online = true;

            $session = (object)[
                'ip' => $radacct->framedipaddress ?? 'N/A',
                'mac' => $radacct->callingstationid ?? $customer->mac_address ?? 'N/A',
                'nas' => $radacct->nasipaddress ?? 'N/A',
                'session_id' => $radacct->acctsessionid ?? 'N/A',
            ];

            // Calculate uptime from acctstarttime
            $start = Carbon::parse($radacct->acctstarttime);
            $uptimeSeconds = $start->diffInSeconds($now);
            $displayUptime = $this->formatUptime($uptimeSeconds);

            // Get traffic data from radacct
            $uploadBytes = (int)($radacct->acctinputoctets ?? 0);
            $downloadBytes = (int)($radacct->acctoutputoctets ?? 0);

            // FETCH LIVE DATA FROM MIKROTIK
            $router = Router::where('created_by', $customer->created_by)
                ->where('ip_address', $radacct->nasipaddress)
                ->first();

            if ($router) {
                try {
                    $mikrotikSession = null;

                    if ($customer->service === 'Hotspot') {
                        $mikrotikSession = $this->getMikroTikHotspotSession($router, $customer->username);
                    } else {
                        $mikrotikSession = $this->getMikroTikPPPoESession($router, $customer->username);
                    }

                    if ($mikrotikSession) {
                        if ($customer->service === 'Hotspot') {
                            $session->ip = $mikrotikSession['address'] ?? $session->ip;
                            $session->mac = $mikrotikSession['mac-address'] ?? $session->mac;
                            $displayUptime = $mikrotikSession['uptime'] ?? $displayUptime;

                            $downloadBytes = $this->parseMikroTikBytes($mikrotikSession['bytes-in'] ?? '0');
                            $uploadBytes = $this->parseMikroTikBytes($mikrotikSession['bytes-out'] ?? '0');
                        } else {
                            $session->ip = $mikrotikSession['address'] ?? $session->ip;
                            $session->mac = $mikrotikSession['caller-id'] ?? $session->mac;
                            $displayUptime = $mikrotikSession['uptime'] ?? $displayUptime;
                        }

                        Log::info('Live MikroTik Session Data', [
                            'service' => $customer->service,
                            'username' => $customer->username,
                            'ip' => $session->ip,
                            'uptime' => $displayUptime,
                            'download_bytes' => $downloadBytes,
                            'upload_bytes' => $uploadBytes,
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('MikroTik API Error: ' . $e->getMessage());
                }
            }

            $sessionUsage = (object)[
                'download' => $downloadBytes,
                'upload' => $uploadBytes,
                'download_formatted' => $this->formatBytes($downloadBytes),
                'upload_formatted' => $this->formatBytes($uploadBytes),
                'total_formatted' => $this->formatBytes($downloadBytes + $uploadBytes),
            ];
        } else {
            // NO RADACCT: Try MikroTik directly
            $router = Router::where('created_by', $customer->created_by)
                ->when(!empty($nasIps), fn($q) => $q->whereIn('ip_address', $nasIps))
                ->first();

            if ($router) {
                try {
                    $mikrotikSession = null;

                    if ($customer->service === 'Hotspot') {
                        $mikrotikSession = $this->getMikroTikHotspotSession($router, $customer->username);
                    } else {
                        $mikrotikSession = $this->getMikroTikPPPoESession($router, $customer->username);
                    }

                    if ($mikrotikSession) {
                        $online = true;
                        $downloadBytes = 0;
                        $uploadBytes = 0;

                        if ($customer->service === 'Hotspot') {
                            $session = (object)[
                                'ip' => $mikrotikSession['address'] ?? 'N/A',
                                'mac' => $mikrotikSession['mac-address'] ?? $customer->mac_address ?? 'N/A',
                                'nas' => $router->ip_address,
                                'session_id' => $mikrotikSession['.id'] ?? 'N/A',
                            ];

                            $downloadBytes = $this->parseMikroTikBytes($mikrotikSession['bytes-in'] ?? '0');
                            $uploadBytes = $this->parseMikroTikBytes($mikrotikSession['bytes-out'] ?? '0');
                        } else {
                            $session = (object)[
                                'ip' => $mikrotikSession['address'] ?? 'N/A',
                                'mac' => $mikrotikSession['caller-id'] ?? $customer->mac_address ?? 'N/A',
                                'nas' => $router->ip_address,
                                'session_id' => $mikrotikSession['session-id'] ?? 'N/A',
                            ];
                        }

                        $displayUptime = $mikrotikSession['uptime'] ?? 'Unknown';

                        $sessionUsage = (object)[
                            'download' => $downloadBytes,
                            'upload' => $uploadBytes,
                            'download_formatted' => $this->formatBytes($downloadBytes),
                            'upload_formatted' => $this->formatBytes($uploadBytes),
                            'total_formatted' => $this->formatBytes($downloadBytes + $uploadBytes),
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error('MikroTik API Error (no radacct): ' . $e->getMessage());
                }
            }

            if (!$online) {
                if ($customer->last_seen) {
                    $stopTime = Carbon::parse($customer->last_seen);
                    $downtimeSeconds = $stopTime->diffInSeconds($now);
                    $displayUptime = $this->formatUptime($downtimeSeconds) . ' ago';
                } else {
                    $displayUptime = 'No session history';
                }
            }
        }

        // Total data usage (all sessions)
        $dataUsage = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->when(!empty($nasIps), fn($q) => $q->whereIn('nasipaddress', $nasIps))
            ->selectRaw('
                COALESCE(SUM(acctoutputoctets), 0) as download,
                COALESCE(SUM(acctinputoctets), 0) as upload
            ')
            ->first();

        $downloadMB = $sessionUsage->download / 1048576;
        $uploadMB = $sessionUsage->upload / 1048576;

        $transactions = Transaction::where('user_id', $id)->where('user_type', 'Customer')->get();
        $invoices = Invoice::where('customer_id', $id)->get();

        $authLogs = DB::table('radpostauth')
            ->where('username', $customer->username)
            ->where('reply', 'like', 'Access-Reject%')
            ->when(!empty($nasIps), fn($q) => $q->whereIn('nasipaddress', $nasIps))
            ->orderBy('authdate', 'desc')
            ->limit(5)
            ->get();

        $deviceVendor = $customer->mac_address ? CustomHelper::getMacVendor($customer->mac_address) : 'N/A';

        // FUP Status Data
        $fupData = $this->getCustomerFupStatus($customer);

        // Get usage history for FUP (last 30 days) if FUP is enabled
        $fupUsageHistory = null;
        if ($fupData) {
            $fupUsageHistory = DB::table('radacct')
                ->where('username', $customer->username)
                ->where('created_by', $customer->created_by)
                ->where('acctstarttime', '>=', now()->subDays(30))
                ->selectRaw('DATE(acctstarttime) as date, SUM(acctinputoctets + acctoutputoctets) as total_bytes')
                ->groupBy('date')
                ->orderBy('date')
                ->get();
        }

        // Off-Peak Status Data
        $offPeakData = $this->getCustomerOffPeakStatus($customer);

        // Renewal info for the view
        $renewalInfo = $this->getRenewalInfo($customer);

        // Customer Notes
        $customerNotes = DB::table('customer_notes')
            ->where('customer_id', $customer->id)
            ->join('users', 'customer_notes.user_id', '=', 'users.id')
            ->select('customer_notes.*', 'users.name as user_name')
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Customer Activity Timeline
        $activityTimeline = DB::table('customer_activities')
            ->where('customer_id', $customer->id)
            ->leftJoin('users', 'customer_activities.user_id', '=', 'users.id')
            ->select('customer_activities.*', 'users.name as user_name')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('customer.show', compact(
            'customer',
            'expiryStatus',
            'online',
            'session',
            'sessionUsage',
            'arrType',
            'displayUptime',
            'arrPackage',
            'dataUsage',
            'downloadMB',
            'uploadMB',
            'transactions',
            'invoices',
            'authLogs',
            'deviceVendor',
            'monthlyTotals',
            'monthData',
            'balance',
            'fupData',
            'fupUsageHistory',
            'offPeakData',
            'renewalInfo',
            'customerNotes',
            'activityTimeline'
        ));
    }

    /**
     * Get renewal information for customer
     */
    private function getRenewalInfo($customer)
    {
        $package = $customer->package_id ?
            Package::find($customer->package_id) :
            Package::where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();

        if (!$package) {
            return null;
        }

        $packagePrice = (int)$package->price;
        $currentBalance = (int)$customer->balance;
        $charges = (int)$customer->charges;
        $effectiveBalance = $currentBalance - $charges;
        $canRenewFromBalance = $effectiveBalance >= $packagePrice;
        $shortfall = max(0, $packagePrice - $effectiveBalance);
        $isExpired = $customer->status === 'off' || ($customer->expiry && Carbon::parse($customer->expiry)->isPast());

        return [
            'package' => $package,
            'package_price' => $packagePrice,
            'current_balance' => $currentBalance,
            'charges' => $charges,
            'effective_balance' => $effectiveBalance,
            'can_renew_from_balance' => $canRenewFromBalance,
            'shortfall' => $shortfall,
            'is_expired' => $isExpired,
            'amount_to_pay' => $shortfall > 0 ? $shortfall : $packagePrice,
        ];
    }

    // ============================================
    // RENEWAL METHODS (NEW STREAMLINED)
    // ============================================

    /**
     * Renew package from existing balance
     */
    public function renewPackage(Request $request, $id)
    {
        if (!Auth::user()->can('edit customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())->findOrFail($id);
        $package = $this->getCustomerPackage($customer);

        if (!$package) {
            ToastMagic::error('Package not found.');
            return redirect()->back();
        }

        $packagePrice = (int)$package->price;
        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;

        // Check if customer can afford renewal
        if ($effectiveBalance < $packagePrice) {
            $shortfall = $packagePrice - $effectiveBalance;
            ToastMagic::error("Insufficient balance. Need KES {$shortfall} more to renew.");
            return redirect()->back();
        }

        // Process renewal
        $result = $this->processRenewal($customer, $package, 'balance');

        if ($result['success']) {
            ToastMagic::success($result['message']);
        } else {
            ToastMagic::error($result['message']);
        }

        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    /**
     * Initiate STK Push for renewal
     */
    public function initiateRenewalStk(Request $request, $id)
    {
        if (!Auth::user()->can('edit customer')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        // Validate and format phone number
        $phone = $this->formatPhoneNumber($request->phone);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'Invalid phone number format.']);
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())->findOrFail($id);
        $package = $this->getCustomerPackage($customer);

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Package not found.']);
        }

        // Calculate amount to pay
        $packagePrice = (int)$package->price;
        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;
        
        // Use custom amount if provided, otherwise calculate required amount
        $amount = $request->filled('amount') ? (int)$request->amount : max(0, $packagePrice - $effectiveBalance);
        
        if ($amount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Customer has sufficient balance. Use "Renew from Balance" instead.'
            ]);
        }

        $isp = Auth::user()->creatorId();
        $account = $customer->account;

        // Initiate STK Push
        $mpesaResponse = CustomHelper::fastInitiateSTKPush($account, $phone, $amount, $isp, 'PPPoE');
        $mpesaResponse = (array)$mpesaResponse;
        $checkoutRequestID = $mpesaResponse['CheckoutRequestID'] ?? null;

        if ($checkoutRequestID) {
            DB::table('transactions')->insert([
                'user_id' => $customer->id,
                'user_type' => 'Customer',
                'checkout_id' => $checkoutRequestID,
                'status' => 0,
                'gateway' => 'MPesa',
                'package_id' => $customer->package_id,
                'amount' => $amount,
                'category' => 'PPPoE-Renewal',
                'date' => now(),
                'created_by' => $isp,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Log::info("STK Push initiated for customer renewal", [
                'customer_id' => $customer->id,
                'checkout_id' => $checkoutRequestID,
                'amount' => $amount
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment request sent to ' . $this->maskPhoneNumber($phone),
                'checkoutRequestID' => $checkoutRequestID,
                'customerId' => $customer->id,
                'amount' => $amount
            ]);
        }

        Log::error('STK Push failed for renewal', ['response' => $mpesaResponse, 'customer_id' => $customer->id]);
        return response()->json([
            'success' => false,
            'message' => $mpesaResponse['errorMessage'] ?? 'Failed to initiate payment.'
        ]);
    }
/**
 * Query STK payment status for renewal
 */
public function queryRenewalStk(Request $request, $id)
{
    try {
        Log::info("queryRenewalStk CALLED", ['id' => $id, 'checkout' => $request->checkout_id]);

        if (!Auth::user()->can('edit customer')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())->findOrFail($id);
        $checkoutId = $request->checkout_id;

        if (!$checkoutId) {
            return response()->json(['success' => false, 'message' => 'Checkout ID required.']);
        }

        $transaction = DB::table('transactions')->where('checkout_id', $checkoutId)->first();

        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'Transaction not found.']);
        }

        // Check if deposit was ACTUALLY processed
        if ($transaction->status == 1 && !empty($transaction->processed_at)) {
            Log::info("Renewal already processed", ['checkout_id' => $checkoutId]);
            return response()->json(['success' => true, 'message' => 'Payment already completed!', 'ResultCode' => '0']);
        }

        // Query M-Pesa OR if callback already marked status=1, we know it's successful
        $isPaymentSuccessful = false;
        
        if ($transaction->status == 1) {
            Log::info("Callback already marked as paid - processing renewal now", ['checkout_id' => $checkoutId]);
            $isPaymentSuccessful = true;
        } else {
            $mpesaStatus = CustomHelper::fastMpesaQuery($checkoutId, Auth::user()->creatorId(), 'PPPoE');
            $mpesaStatus = (array)$mpesaStatus;
            $resultCode = $mpesaStatus['ResultCode'] ?? null;

            Log::info("M-Pesa Result", ['code' => $resultCode, 'type' => gettype($resultCode)]);

            if ($resultCode == "4999") {
                return response()->json(['success' => false, 'pending' => true, 'message' => 'Still processing...', 'ResultCode' => $resultCode]);
            }

            if ($resultCode == "0") {
                $isPaymentSuccessful = true;
            } else {
                Log::info("Payment failed", ['code' => $resultCode]);
                return response()->json(['success' => false, 'message' => 'Payment failed', 'ResultCode' => $resultCode]);
            }
        }

        if ($isPaymentSuccessful) {
            Log::info("Processing renewal deposit NOW", ['checkout_id' => $checkoutId]);

            $updated = DB::table('transactions')
                ->where('checkout_id', $checkoutId)
                ->whereNull('processed_at')
                ->update([
                    'status' => 1,
                    'processed_at' => now(),
                    'updated_at' => now()
                ]);

            Log::info("DB Update result", ['rows' => $updated]);

            if ($updated == 0) {
                Log::info("Already processed (processed_at exists)");
                return response()->json(['success' => true, 'message' => 'Payment completed!', 'ResultCode' => '0']);
            }

            $package = $this->getCustomerPackage($customer);
            Log::info("Package", ['found' => $package ? 'yes' : 'no', 'name' => $package->name_plan ?? 'N/A']);

            if (!$package) {
                return response()->json(['success' => true, 'message' => 'Payment OK but no package found.', 'ResultCode' => '0']);
            }

            $amount = (int)$transaction->amount;
            Log::info("Calling handleDeposit for renewal", ['amount' => $amount, 'customer' => $customer->id]);

            $result = $this->handleDeposit($customer, $amount, $package);

            Log::info("handleDeposit returned", ['result' => $result]);

            $customer->refresh();

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Payment successful!',
                'ResultCode' => '0',
                'new_balance' => $customer->balance,
                'new_status' => $customer->status
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Unknown error']);

    } catch (\Throwable $e) {
        Log::error("queryRenewalStk EXCEPTION", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
        return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}


    private function processRenewal($customer, $package, $paymentMethod = 'balance', $transactionRef = null)
    {
        $isp = $customer->created_by;
        $packagePrice = (int)$package->price;

        DB::beginTransaction();
        try {
            // Deduct from balance
            $customer->balance -= $packagePrice;

            // Clear any charges if paying for renewal
            if ($customer->charges > 0) {
                $customer->charges = 0;
            }

            // Reset FUP status
            $customer->fup_triggered = false;
            $customer->fup_triggered_at = null;
            $customer->current_speed_mode = 'normal';
            $customer->data_exhausted = false;
            $customer->data_exhausted_at = null;

            // Calculate new expiry
            $newExpiry = $this->calculateNewExpiry($customer, $package);

            // Update customer status
            $customer->expiry = $newExpiry->toDateTimeString();
            $customer->status = 'on';
            $customer->is_extended = 0;
            $customer->extension_start = null;
            $customer->extension_expiry = null;
            $customer->save();

            // Update RADIUS
            CustomHelper::activateWithDeposit($customer->id);

            // Create invoice and transaction
            $transID = $transactionRef ?? "REN-" . strtoupper(Str::random(6));
            $transactionDate = Carbon::now();

            try {
                $invoice = CustomHelper::generateInvoiceP($customer, 'PPPoE', $packagePrice);
                $invoicePayment = CustomHelper::recordInvoicePaymentP($customer, $invoice, $packagePrice);
                CustomHelper::updateInvoiceStatusP($invoice);
                CustomHelper::processTransactionP(
                    $invoicePayment,
                    $invoice->customer_id,
                    $isp,
                    $customer->account,
                    $transID,
                    $transactionDate,
                    $customer,
                    $package
                );
            } catch (\Exception $invoiceError) {
                Log::error('Invoice creation failed but renewal continues', [
                    'customer_id' => $customer->id,
                    'error' => $invoiceError->getMessage()
                ]);
            }

            // Award NetPoints
            CustomHelper::awardNetPoints($customer, $package, $packagePrice, 'pppoe_renewal', $transID);

            // Update children expiry
            $this->updateChildrenExpiry($customer);

            // Send SMS notification
            $this->sendRenewalSms($customer, $package, $newExpiry);

            // Log activity
            $this->logCustomerActivity($customer->id, 'renewed', 'Package renewed via ' . $paymentMethod, [
                'package' => $package->name_plan,
                'amount' => $packagePrice,
                'new_expiry' => $newExpiry->toDateTimeString()
            ]);

            DB::commit();

            Log::info("Package renewed successfully", [
                'customer_id' => $customer->id,
                'package' => $package->name_plan,
                'new_expiry' => $newExpiry->toDateTimeString()
            ]);

            return [
                'success' => true,
                'message' => 'Package renewed successfully. New expiry: ' . $newExpiry->format('M d, Y H:i')
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Renewal failed', ['customer_id' => $customer->id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Renewal failed: ' . $e->getMessage()];
        }
    }

    /**
     * Calculate new expiry based on package validity
     */
    private function calculateNewExpiry($customer, $package)
    {
        $baseTime = Carbon::now();

        if ($package->validity_unit === 'Months') {
            $newExpiry = $baseTime->copy()->addMonths($package->validity);
        } else {
            $seconds = match ($package->validity_unit) {
                'Minutes' => $package->validity * 60,
                'Hours' => $package->validity * 3600,
                'Days' => $package->validity * 86400,
                default => 0,
            };
            $newExpiry = $baseTime->copy()->addSeconds($seconds);
        }

        // Handle extension time deduction
        if ($customer->is_extended === 1 && $customer->extension_start && $customer->extension_expiry) {
            $start = Carbon::parse($customer->extension_start);
            $end = Carbon::parse($customer->extension_expiry);
            $usedSeconds = $start->diffInSeconds(min($baseTime, $end));
            $newExpiry = $newExpiry->subSeconds($usedSeconds);
            Log::info('Deducted extension time: ' . $usedSeconds . ' seconds');
        }

        return $newExpiry;
    }

    /**
     * Send renewal SMS notification
     */
    private function sendRenewalSms($customer, $package, $newExpiry)
    {
        $smsTemplate = SmsAlert::where('type', 'Package-Renewed')
            ->where('created_by', $customer->created_by)
            ->first();

        $templateText = $smsTemplate->template ??
            'Dear {fullname}, your {package} package has been renewed. New expiry: {expiry}. Balance: KES {balance}';

        $txt = str_replace(
            ['{username}', '{fullname}', '{package}', '{expiry}', '{balance}', '{account}'],
            [
                $customer->username,
                $customer->fullname,
                $package->name_plan,
                $newExpiry->format('M d, Y H:i'),
                $customer->balance,
                $customer->account
            ],
            $templateText
        );

        CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
    }

    // ============================================
    // DEPOSIT METHODS (STREAMLINED)
    // ============================================

    /**
     * Deposit cash into customer account
     */
    public function depositCash(Request $request, $id)
    {
        $request->validate([
            'balance' => 'required|numeric',
        ]);

        $customer = Customer::findOrFail($id);
        $depositAmount = (int)$request->balance;

        $package = $this->getCustomerPackage($customer);

        if (!$package) {
            ToastMagic::error('Package not found.');
            return redirect()->back();
        }

        $result = $this->handleDeposit($customer, $depositAmount, $package);

        if ($result['success']) {
            ToastMagic::success($result['message']);
        } else {
            ToastMagic::error($result['message']);
        }

        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

   /**
 * Handle deposit logic - Option A: charges tracked separately from balance
 */
private function handleDeposit($customer, $depositAmount, $package)
{
    $packagePrice = (int)$package->price;
    $currentBalance = (int)$customer->balance;
    $currentCharges = (int)$customer->charges;
    $isp = $customer->created_by;

    $messages = [];
    $remaining = $depositAmount;

    DB::beginTransaction();
    try {
        // Step 1: Clear installation/pending charges first
        if ($currentCharges > 0 && $remaining > 0) {
            if ($remaining >= $currentCharges) {
                $remaining -= $currentCharges;
                $paidCharges = $currentCharges;
                $customer->charges = 0;
                $messages[] = "Installation fee (KES {$paidCharges}) cleared.";
            } else {
                $customer->charges -= $remaining;
                $messages[] = "Partial charges paid. Remaining charges: KES {$customer->charges}";
                $remaining = 0;
            }
        }

        // Step 2: Clear any negative balance (debt from previous period)
        if ($currentBalance < 0 && $remaining > 0) {
            $debt = abs($currentBalance);
            if ($remaining >= $debt) {
                $remaining -= $debt;
                $customer->balance = 0;
                $messages[] = "Debt (KES {$debt}) cleared.";
            } else {
                $customer->balance += $remaining;
                $messages[] = "Partial debt paid. Remaining debt: KES " . abs($customer->balance);
                $remaining = 0;
            }
        }

        // Step 3: Add any remaining amount to balance
        if ($remaining > 0) {
            $customer->balance = max(0, $customer->balance) + $remaining;
            $messages[] = "KES {$remaining} credited to balance.";
        }

        $customer->save();

        // Step 4: Calculate effective balance and check for auto-renewal
        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;

        Log::info("Deposit processed", [
            'customer_id' => $customer->id,
            'deposit' => $depositAmount,
            'new_balance' => $customer->balance,
            'remaining_charges' => $customer->charges,
            'effective_balance' => $effectiveBalance,
            'package_price' => $packagePrice
        ]);

        // Auto-renew if expired and has enough balance
        if ($customer->status === 'off' && $effectiveBalance >= $packagePrice && $customer->auto_renewal) {
            $result = $this->processRenewal($customer, $package, 'deposit');
            if ($result['success']) {
                $messages[] = "Package auto-renewed!";
            }
        } else if ($customer->status === 'off') {
            $shortfall = $packagePrice - $effectiveBalance;
            if ($shortfall > 0) {
                $messages[] = "Need KES {$shortfall} more to renew.";
            }
        } else {
            $messages[] = "Current balance: KES {$customer->balance}";
        }

        // Create transaction record
        $this->createDepositTransaction($customer, $depositAmount, $package, $isp);

        // Log activity
        $this->logCustomerActivity($customer->id, 'deposit', 'Cash deposit of KES ' . $depositAmount, [
            'amount' => $depositAmount,
            'new_balance' => $customer->balance,
            'remaining_charges' => $customer->charges,
            'deposited_by' => Auth::user()->name ?? 'System'
        ]);

        // Send SMS notification
        $this->sendDepositSms($customer, $depositAmount, $messages);

        DB::commit();

        return ['success' => true, 'message' => implode(' ', $messages)];

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Deposit failed', [
            'customer_id' => $customer->id, 
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return ['success' => false, 'message' => 'Deposit failed: ' . $e->getMessage()];
    }
}

    /**
     * Send deposit SMS notification
     */
    private function sendDepositSms($customer, $amount, $messages)
    {
        $smsTemplate = SmsAlert::where('type', 'Deposit-Balance')
            ->where('created_by', $customer->created_by)
            ->first();

        $templateText = $smsTemplate->template ??
            'Dear {fullname}, KES {amount} deposited. Balance: KES {balance}. {status}';

        $status = implode(' ', $messages);

        $txt = str_replace(
            ['{username}', '{fullname}', '{amount}', '{balance}', '{status}', '{account}'],
            [$customer->username, $customer->fullname, $amount, $customer->balance, $status, $customer->account],
            $templateText
        );

        CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
    }

    /**
     * Create deposit transaction record
     */
    private function createDepositTransaction($customer, $amount, $package, $isp)
    {
        $transactionDate = Carbon::now();
        $transID = "DEP-" . strtoupper(Str::random(6));

        try {
            $invoice = CustomHelper::generateInvoiceP($customer, 'Deposit', $amount);
            $invoicePayment = CustomHelper::recordInvoicePaymentP($customer, $invoice, $amount);
            CustomHelper::updateInvoiceStatusP($invoice);
            
            CustomHelper::processTransactionP(
                $invoicePayment,
                $invoice->customer_id,
                $isp,
                $customer->account,
                $transID,
                $transactionDate,
                $customer,
                $package
            );
        } catch (\Exception $e) {
            Log::error('Failed to create deposit transaction', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // ============================================
    // STK PUSH (GENERAL - FOR DEPOSITS)
    // ============================================

    /**
     * Initiate STK Push for general deposit
     */
    public function initiateStk(Request $request, $id)
    {
        if (!Auth::user()->can('edit customer')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        // Validate and format phone
        $phone = $this->formatPhoneNumber($request->phone);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'Invalid phone number format.']);
        }

        $amount = $request->amount;
        if (!$amount || $amount < 1) {
            return response()->json(['success' => false, 'message' => 'Invalid amount.']);
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())->findOrFail($id);
        $isp = Auth::user()->creatorId();
        $account = $customer->account;

        $mpesaResponse = CustomHelper::fastInitiateSTKPush($account, $phone, $amount, $isp, 'PPPoE');
        $mpesaResponse = (array)$mpesaResponse;
        $checkoutRequestID = $mpesaResponse['CheckoutRequestID'] ?? null;

        if ($checkoutRequestID) {
            DB::table('transactions')->insert([
                'user_id' => $customer->id,
                'user_type' => 'Customer',
                'checkout_id' => $checkoutRequestID,
                'status' => 0,
                'gateway' => 'MPesa',
                'package_id' => $customer->package_id,
                'amount' => $amount,
                'category' => 'PPPoE-Deposit',
                'date' => now(),
                'created_by' => $isp,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment request sent',
                'checkoutRequestID' => $checkoutRequestID,
                'cID' => $customer->id
            ]);
        }

        Log::error('CheckoutRequestID is invalid or not found', ['response' => $mpesaResponse]);
        return response()->json([
            'success' => false,
            'message' => $mpesaResponse['errorMessage'] ?? 'Failed to initiate payment.'
        ]);
    }

/**
 * Query STK status (general deposit)
 */
public function queryStk(Request $request, $id)
{
    try {
        Log::info("queryStk CALLED", ['id' => $id, 'checkout' => $request->checkout_id]);

        if (!Auth::user()->can('edit customer')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())->findOrFail($id);
        $checkoutId = $request->checkout_id;

        if (!$checkoutId) {
            return response()->json(['success' => false, 'message' => 'Checkout ID required.']);
        }

        $transaction = DB::table('transactions')->where('checkout_id', $checkoutId)->first();

        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'Transaction not found.']);
        }

        // Check if deposit was ACTUALLY processed (not just callback marked it)
        // We use a separate field or check the category for a marker
        if ($transaction->status == 1 && !empty($transaction->processed_at)) {
            Log::info("Deposit already processed", ['checkout_id' => $checkoutId]);
            return response()->json(['success' => true, 'message' => 'Payment already completed!', 'ResultCode' => '0']);
        }

        // Query M-Pesa OR if callback already marked status=1, we know it's successful
        $isPaymentSuccessful = false;
        
        if ($transaction->status == 1) {
            // Callback already confirmed payment
            Log::info("Callback already marked as paid - processing deposit now", ['checkout_id' => $checkoutId]);
            $isPaymentSuccessful = true;
        } else {
            // Query M-Pesa
            $mpesaStatus = CustomHelper::fastMpesaQuery($checkoutId, Auth::user()->creatorId(), 'PPPoE');
            $mpesaStatus = (array)$mpesaStatus;
            $resultCode = $mpesaStatus['ResultCode'] ?? null;

            Log::info("M-Pesa Result", ['code' => $resultCode, 'type' => gettype($resultCode)]);

            // Still pending
            if ($resultCode == "4999") {
                return response()->json(['success' => false, 'pending' => true, 'message' => 'Still processing...', 'ResultCode' => $resultCode]);
            }

            // Success
            if ($resultCode == "0") {
                $isPaymentSuccessful = true;
            } else {
                // Failed
                Log::info("Payment failed", ['code' => $resultCode]);
                return response()->json(['success' => false, 'message' => 'Payment failed', 'ResultCode' => $resultCode]);
            }
        }

        // Process the deposit if payment is successful
        if ($isPaymentSuccessful) {
            Log::info("Processing deposit NOW", ['checkout_id' => $checkoutId]);

            // Use atomic update with processed_at to prevent double processing
            $updated = DB::table('transactions')
                ->where('checkout_id', $checkoutId)
                ->whereNull('processed_at')  // Only if not yet processed
                ->update([
                    'status' => 1,
                    'processed_at' => now(),
                    'updated_at' => now()
                ]);

            Log::info("DB Update result", ['rows' => $updated]);

            if ($updated == 0) {
                // Already processed by another request
                Log::info("Already processed (processed_at exists)");
                return response()->json(['success' => true, 'message' => 'Payment completed!', 'ResultCode' => '0']);
            }

            // Get package
            $package = $this->getCustomerPackage($customer);
            Log::info("Package", ['found' => $package ? 'yes' : 'no', 'name' => $package->name_plan ?? 'N/A']);

            if (!$package) {
                return response()->json(['success' => true, 'message' => 'Payment OK but no package found.', 'ResultCode' => '0']);
            }

            $amount = (int)$transaction->amount;
            Log::info("Calling handleDeposit", ['amount' => $amount, 'customer' => $customer->id]);

            // Call handleDeposit
            $result = $this->handleDeposit($customer, $amount, $package);

            Log::info("handleDeposit returned", ['result' => $result]);

            $customer->refresh();

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Payment successful!',
                'ResultCode' => '0',
                'new_balance' => $customer->balance,
                'new_status' => $customer->status
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Unknown error']);

    } catch (\Throwable $e) {
        Log::error("queryStk EXCEPTION", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
        return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

    // ============================================
    // EXPIRY MANAGEMENT
    // ============================================

    /**
     * Update customer expiry date
     */
    public function updateExpiry(Request $request, $id)
    {
        $request->validate([
            'expiry' => 'required|date',
        ]);

        $customer = Customer::findOrFail($id);
        $oldExpiry = $customer->expiry;
        $newExpiry = Carbon::parse($request->expiry);
        $customer->expiry = $newExpiry;

        // If setting expiry to future, activate the customer
        if ($newExpiry->isFuture() && $customer->status === 'off') {
            $customer->status = 'on';
        }

        $customer->save();

        // Update RADIUS
        CustomHelper::editExpiry($customer->id);

        // Update children expiry
        $this->updateChildrenExpiry($customer);

        // Log activity
        $this->logCustomerActivity($customer->id, 'expiry_updated', 'Expiry date changed', [
            'old_expiry' => $oldExpiry,
            'new_expiry' => $newExpiry->toDateTimeString(),
            'updated_by' => Auth::user()->name
        ]);

        ToastMagic::success('Expiry date updated successfully.');
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    /**
     * Extend customer subscription (free extension)
     */
    public function updateExtend(Request $request, $id)
    {
        $request->validate([
            'extend_expiry' => 'required|date|after:now',
        ]);

        $customer = Customer::findOrFail($id);

        $now = Carbon::now();
        $extensionExpiry = Carbon::parse($request->extend_expiry);

        $customer->extension_start = $now;
        $customer->extension_expiry = $extensionExpiry;
        $customer->is_extended = 1;

        // If customer is expired, set status to on
        if ($customer->status === 'off') {
            $customer->status = 'on';
        }

        $customer->save();

        // Update RADIUS
        CustomHelper::editExpiry($customer->id);

        // Update children expiry
        $this->updateChildrenExpiry($customer);

        // Log activity
        $this->logCustomerActivity($customer->id, 'extended', 'Subscription extended', [
            'extension_expiry' => $extensionExpiry->toDateTimeString(),
            'extended_by' => Auth::user()->name
        ]);

        ToastMagic::success('Subscription extended successfully.');
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    /**
     * Update children expiry when parent changes
     */
    private function updateChildrenExpiry($parent)
    {
        $children = Customer::where('parent_id', $parent->id)
            ->where('inherit_expiry', true)
            ->get();

        foreach ($children as $child) {
            $child->expiry = $parent->expiry;
            $child->extension_start = $parent->extension_start;
            $child->extension_expiry = $parent->extension_expiry;
            $child->is_extended = $parent->is_extended;
            $child->status = $parent->status;
            $child->save();

            CustomHelper::editExpiry($child->id);
        }
    }

    // ============================================
    // PLAN/PACKAGE MANAGEMENT
    // ============================================

    /**
     * Change customer package
     */
    public function changePlan(Request $request, $id)
    {
        $request->validate([
            'package' => 'required|exists:packages,id',
        ]);

        $customer = Customer::findOrFail($id);
        $oldPackage = $customer->package;
        $newPackage = Package::where('created_by', Auth::user()->creatorId())
            ->find($request->package);

        if ($customer->package_id === $newPackage->id) {
            ToastMagic::error('Customer is already on this package.');
            return redirect()->back();
        }

        $customer->package = $newPackage->name_plan;
        $customer->package_id = $newPackage->id;
        $customer->save();

        // If customer is active, update RADIUS immediately
        if ($customer->status === 'on' && $customer->is_active == 1 && $customer->is_suspended != 1) {
            CustomHelper::updatePlan($customer);
        }

        // Log activity
        $this->logCustomerActivity($customer->id, 'package_changed', 'Package changed', [
            'old_package' => $oldPackage,
            'new_package' => $newPackage->name_plan,
            'changed_by' => Auth::user()->name
        ]);

        ToastMagic::success('Package updated successfully.');
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    /**
     * Override package speed for customer
     */
    public function overridePackage(Request $request, $id)
    {
        $id = Crypt::decrypt($id);
        $request->validate([
            'override_download' => 'required_if:is_override,on|nullable|integer|min:1',
            'override_download_unit' => 'required_if:is_override,on|nullable|in:K,M,G',
            'override_upload' => 'required_if:is_override,on|nullable|integer|min:1',
            'override_upload_unit' => 'required_if:is_override,on|nullable|in:K,M,G',
            'is_override' => 'nullable',
        ]);

        $customer = Customer::findOrFail($id);
        $createdBy = Auth::user()->creatorId();

        $customer->override_download = $request->override_download;
        $customer->override_download_unit = $request->override_download_unit;
        $customer->override_upload = $request->override_upload;
        $customer->override_upload_unit = $request->override_upload_unit;
        $customer->is_override = $request->has('is_override');
        $customer->save();

        $radiusUsername = $customer->username ?? $customer->account;

        // Update RADIUS with new speed
        $package = Package::find($customer->package_id);
        if ($package) {
            $bandwidth = Bandwidth::where('package_id', $package->id)->first();
            if ($bandwidth) {
                if ($customer->is_override) {
                    $MikroRate = "{$customer->override_download}{$customer->override_download_unit}/{$customer->override_upload}{$customer->override_upload_unit}";
                } else {
                    $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
                }

                $group_name = $customer->status === 'off' ? 'Expired_Plan' : 'package_' . $package->id;

                // Update RADIUS tables
                DB::table('radcheck')->where('username', $radiusUsername)->where('created_by', $createdBy)->delete();
                DB::table('radreply')->where('username', $radiusUsername)->where('created_by', $createdBy)->delete();
                DB::table('radusergroup')->where('username', $radiusUsername)->where('created_by', $createdBy)->delete();

                DB::table('radcheck')->insert([
                    'username' => $radiusUsername,
                    'attribute' => 'Cleartext-Password',
                    'op' => ':=',
                    'value' => $customer->password,
                    'created_by' => $createdBy
                ]);

                DB::table('radreply')->insert([
                    'username' => $radiusUsername,
                    'attribute' => 'Mikrotik-Rate-Limit',
                    'op' => ':=',
                    'value' => $MikroRate,
                    'created_by' => $createdBy
                ]);

                DB::table('radusergroup')->insert([
                    'username' => $radiusUsername,
                    'groupname' => $group_name,
                    'priority' => 1,
                    'created_by' => $createdBy
                ]);

                // Send CoA if customer is online
                $activeSession = DB::table('radacct')
                    ->where('username', $radiusUsername)
                    ->where('created_by', $createdBy)
                    ->whereNull('acctstoptime')
                    ->orderBy('acctstarttime', 'desc')
                    ->first();

                if ($activeSession) {
                    $nasObj = DB::table('nas')
                        ->where('nasname', $activeSession->nasipaddress)
                        ->first();

                    if ($nasObj) {
                        $attributes = [
                            'acctSessionID' => $activeSession->acctsessionid,
                            'framedIPAddress' => $activeSession->framedipaddress,
                        ];

                        CustomHelper::sendCoA($nasObj, $customer, $attributes, $MikroRate);
                    }
                }
            }
        }

        ToastMagic::success('Package override settings updated successfully.');
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    // ============================================
    // ACCOUNT MANAGEMENT
    // ============================================

    public function edit($id)
    {
        if (Auth::user()->can('edit customer')) {
            $customer = Customer::find($id);
            $customer->customField = CustomField::getData($customer, 'customer');

            $customFields = CustomField::where('created_by', '=', Auth::user()->creatorId())->where('module', '=', 'customer')->get();

            return view('customer.edit', compact('customer', 'customFields'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function update(Request $request, Customer $customer)
    {
        if (Auth::user()->can('edit customer')) {
            if (preg_match('/^(07|01)(\d{8})$/', $request->contact, $matches)) {
                $request->merge([
                    'contact' => '254' . substr($matches[0], 1),
                ]);
            }

            $request->merge([
                'username' => $request->username ?? $request->account,
            ]);

            $rules = [
                'fullname' => 'required|string|max:255',
                'username' => 'nullable|string|max:255',
                'account' => 'nullable|string|max:255',
                'email' => [
                    'required',
                    'email',
                    Rule::unique('customers')->ignore($customer->id)->where(function ($query) {
                        return $query->whereRaw('LOWER(email) = LOWER(?)', [request('email')])
                            ->where('created_by', Auth::user()->id);
                    })
                ],
                'contact' => ['required', 'regex:/^254[17][0-9]{8}$/'],
                'service' => 'nullable|string|max:255',
            ];

            $validator = \Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                Log::error('Validation failed', $validator->errors()->toArray());
                return redirect()->route('customer.show', ['customer' => encrypt($customer->id)])
                    ->with('error', $validator->errors()->first());
            }

            // Store old values for logging
            $oldValues = $customer->only(['fullname', 'username', 'contact', 'package', 'location']);

            $customer->fullname = $request->fullname;
            $customer->username = $request->username;
            $customer->account = $request->account;
            $customer->password = $request->password;
            $customer->email = $request->email;
            $customer->contact = $request->contact;
            $customer->created_by = Auth::user()->creatorId();
            $customer->service = $request->service;
            $customer->mac_address = $request->mac_address;
            $customer->charges = $request->charges;

            $package = Package::where('created_by', Auth::user()->creatorId())
                ->find($request->package);

            if ($package) {
                $customer->package = $package->name_plan;
                $customer->package_id = $package->id;
            }

            $customer->apartment = $request->apartment;
            $customer->location = $request->location;
            $customer->housenumber = $request->housenumber;

            if (!$customer->save()) {
                ToastMagic::error('Failed to save customer', ['customer_id' => $customer->id]);
                return redirect()->back();
            }

            // Log activity
            $this->logCustomerActivity($customer->id, 'updated', 'Customer details updated', [
                'updated_by' => Auth::user()->name,
                'changes' => array_diff_assoc($customer->only(['fullname', 'username', 'contact', 'package', 'location']), $oldValues)
            ]);

            CustomField::saveData($customer, $request->customField);
            ToastMagic::success('Customer successfully updated.');
            return redirect()->route('customer.show', ['customer' => encrypt($customer->id)]);
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function refreshAccount(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $isp = Auth::user()->creatorId();

        // Clear existing RADIUS entries
        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $isp)->delete();
        DB::table('radcheck')->where('username', $customer->username)->where('created_by', $isp)->delete();
        DB::table('radreply')->where('username', $customer->username)->where('created_by', $isp)->delete();

        $package = $this->getCustomerPackage($customer);
        $bandwidth = Bandwidth::where('package_id', $package->id)->first();

        if ($customer->is_override) {
            $MikroRate = "{$customer->override_download}{$customer->override_download_unit}/{$customer->override_upload}{$customer->override_upload_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
        }

        DB::table('radcheck')->insert([
            'username' => $customer->username, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $customer->password, 'created_by' => $isp,
        ]);

        DB::table('radreply')->insert([
            ['username' => $customer->username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $isp],
        ]);

        // Determine group based on status
        if ($customer->status == 'off') {
            $group_name = 'Expired_Plan';
        } elseif ($customer->is_suspended == 1) {
            $group_name = 'Disabled_Plan';
        } elseif ($customer->is_active == 0) {
            $group_name = 'Disabled_Plan';
        } else {
            $group_name = 'package_' . $package->id;
        }

        DB::table('radusergroup')->insert([
            'username' => $customer->username, 'groupname' => $group_name, 'priority' => 1, 'created_by' => $isp,
        ]);

        $result = CustomHelper::refreshCustomerInRadius($customer);

        // Log activity
        $this->logCustomerActivity($customer->id, 'account_refreshed', 'RADIUS account refreshed', [
            'refreshed_by' => Auth::user()->name
        ]);

        if ($result['status'] === 'success') {
            ToastMagic::success($result['message']);
        } else {
            ToastMagic::error($result['message']);
        }

        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    public function asCorporate(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $customer->corporate = $customer->corporate == 0 ? 1 : 0;
        $customer->save();

        // Log activity
        $this->logCustomerActivity($customer->id, 'corporate_status', $customer->corporate ? 'Marked as corporate' : 'Removed corporate status');

        ToastMagic::success('Corporate status updated successfully.');
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    public function deactivate(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $customer->is_active = !$customer->is_active;
        $customer->save();

        if (!$customer->is_active) {
            CustomHelper::handleDeactivation($customer);
            $message = __('Customer deactivated and moved to expired plan.');
            $this->logCustomerActivity($customer->id, 'deactivated', 'Account deactivated', ['deactivated_by' => Auth::user()->name]);
        } else {
            CustomHelper::activateCustomer($customer);
            $message = __('Customer activated successfully.');
            $this->logCustomerActivity($customer->id, 'activated', 'Account activated', ['activated_by' => Auth::user()->name]);
        }

        ToastMagic::success($message);
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    public function clearMac(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $oldMac = $customer->mac_address;
        $customer->mac_address = null;
        $customer->save();
        CustomHelper::unlockMac($customer);

        // Log activity
        $this->logCustomerActivity($customer->id, 'mac_cleared', 'MAC address cleared', ['old_mac' => $oldMac]);

        ToastMagic::success('MAC address cleared successfully.');
        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    public function suspend($id)
    {
        $customer = Customer::findOrFail($id);

        if (!$customer->is_suspended) {
            $customer->is_suspended = 1;
            $customer->suspended_at = now();
            $customer->save();

            CustomHelper::handleDeactivation($customer);

            // Log activity
            $this->logCustomerActivity($customer->id, 'suspended', 'Account suspended', ['suspended_by' => Auth::user()->name]);

            ToastMagic::success('Customer suspended and moved to Disabled_Plan.');
            return back();
        }

        ToastMagic::warning('Customer is already suspended.');
        return back();
    }

    public function unsuspend($id)
    {
        $customer = Customer::findOrFail($id);

        if ($customer->is_suspended && $customer->suspended_at) {
            $suspendedAt = Carbon::parse($customer->suspended_at);
            $now = Carbon::now();

            if ($suspendedAt->lessThan($now)) {
                $suspendedSeconds = $suspendedAt->diffInSeconds($now);

                if ($suspendedSeconds >= 60) {
                    if ($customer->expiry) {
                        $customer->expiry = Carbon::parse($customer->expiry)->addSeconds($suspendedSeconds);
                    }
                }

                $customer->is_suspended = 0;
                $customer->suspended_at = null;
                $customer->save();
                CustomHelper::activateCustomer($customer);

                // Log activity
                $this->logCustomerActivity($customer->id, 'unsuspended', 'Account unsuspended', [
                    'unsuspended_by' => Auth::user()->name,
                    'expiry_extended_by_seconds' => $suspendedSeconds
                ]);

                ToastMagic::success('Customer unsuspended' . ($suspendedSeconds >= 60 ? ' and expiry extended.' : '.'));
                return back();
            } else {
                ToastMagic::warning('Invalid suspension timestamp.');
                return back();
            }
        }

        ToastMagic::warning('Customer is not suspended.');
        return back();
    }

    // ============================================
    // DELETE CUSTOMER (ENHANCED)
    // ============================================

    public function destroy(Customer $customer)
    {
        if (!Auth::user()->can('delete customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        if ($customer->created_by != Auth::user()->creatorId()) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $isp = Auth::user()->creatorId();
        $username = $customer->username;
        $customerName = $customer->fullname;

        DB::beginTransaction();
        try {
            // 1. Disconnect active session if online
            $this->disconnectCustomerSession($customer);

            // 2. Clean up RADIUS records
            DB::table('radcheck')->where('username', $username)->where('created_by', $isp)->delete();
            DB::table('radreply')->where('username', $username)->where('created_by', $isp)->delete();
            DB::table('radusergroup')->where('username', $username)->where('created_by', $isp)->delete();

            // 3. Delete child accounts if any
            $children = Customer::where('parent_id', $customer->id)->get();
            foreach ($children as $child) {
                $this->disconnectCustomerSession($child);
                DB::table('radcheck')->where('username', $child->username)->where('created_by', $isp)->delete();
                DB::table('radreply')->where('username', $child->username)->where('created_by', $isp)->delete();
                DB::table('radusergroup')->where('username', $child->username)->where('created_by', $isp)->delete();
                $child->delete();
            }

            // 4. Delete customer notes
            DB::table('customer_notes')->where('customer_id', $customer->id)->delete();

            // 5. Delete customer activities
            DB::table('customer_activities')->where('customer_id', $customer->id)->delete();

            // 6. Delete customer
            $customer->delete();

            DB::commit();

            Log::info("Customer deleted", [
                'customer_id' => $customer->id,
                'username' => $username,
                'fullname' => $customerName,
                'deleted_by' => Auth::user()->id
            ]);

            ToastMagic::success("Customer '{$customerName}' successfully deleted.");
            return redirect()->route('customer.index');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer deletion failed', ['error' => $e->getMessage(), 'customer_id' => $customer->id]);
            ToastMagic::error('Failed to delete customer: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Disconnect customer session from MikroTik
     */
    private function disconnectCustomerSession($customer)
    {
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->first();

        if ($activeSession) {
            $router = Router::where('ip_address', $activeSession->nasipaddress)
                ->where('created_by', $customer->created_by)
                ->first();

            if ($router) {
                try {
                    $client = new Client([
                        'host' => $router->ip_address,
                        'user' => $router->username,
                        'pass' => $router->secret ?? $router->password,
                        'port' => (int)($router->api_port ?? 8728),
                        'timeout' => 5,
                    ]);

                    if ($customer->service === 'PPPoE') {
                        $query = new Query('/ppp/active/remove');
                        $query->where('name', $customer->username);
                        $client->query($query)->read();
                    } else {
                        $query = new Query('/ip/hotspot/active/remove');
                        $query->where('user', $customer->username);
                        $client->query($query)->read();
                    }

                    Log::info("Disconnected customer session", ['username' => $customer->username, 'router' => $router->ip_address]);
                } catch (\Exception $e) {
                    Log::warning('Failed to disconnect session', ['error' => $e->getMessage(), 'username' => $customer->username]);
                }
            }
        }
    }

    /**
 * Get all customer IDs matching filters (for "Select All" functionality)
 */
public function getAllCustomerIds(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $creatorId = Auth::user()->creatorId();

    $query = Customer::where('created_by', $creatorId);

    // Apply filters
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            $q->where('fullname', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('contact', 'like', "%{$search}%")
                ->orWhere('account', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%");
        });
    }

    if ($request->filled('status')) {
        switch ($request->status) {
            case 'active':
                $query->where('status', 'on');
                break;
            case 'expired':
                $query->where('status', 'off');
                break;
            case 'disabled':
                $query->where('is_active', 0);
                break;
            case 'paused':
                $query->where('is_suspended', 1);
                break;
        }
    }

    if ($request->filled('package')) {
        $query->where('package_id', $request->package);
    }

    if ($request->filled('service')) {
        $query->where('service', $request->service);
    }

    $ids = $query->pluck('id')->toArray();

    return response()->json([
        'success' => true,
        'ids' => $ids,
        'count' => count($ids)
    ]);
}

/**
 * Helper method to resolve customer IDs from request
 * Handles both direct IDs and filter-based selection
 */
private function resolveCustomerIds(Request $request)
{
    $creatorId = Auth::user()->creatorId();

    // If select_all_matching is true, get IDs from filters
    if ($request->input('select_all_matching')) {
        $filters = $request->input('filters', []);
        
        $query = Customer::where('created_by', $creatorId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('fullname', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('contact', 'like', "%{$search}%")
                    ->orWhere('account', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            switch ($filters['status']) {
                case 'active':
                    $query->where('status', 'on');
                    break;
                case 'expired':
                    $query->where('status', 'off');
                    break;
                case 'disabled':
                    $query->where('is_active', 0);
                    break;
                case 'paused':
                    $query->where('is_suspended', 1);
                    break;
            }
        }

        if (!empty($filters['package'])) {
            $query->where('package_id', $filters['package']);
        }

        if (!empty($filters['service'])) {
            $query->where('service', $filters['service']);
        }

        return $query->pluck('id')->toArray();
    }

    // Otherwise, use the provided customer_ids
    return $request->input('customer_ids', []);
}



/**
 * Bulk delete customers
 */
public function bulkDelete(Request $request)
{
    if (!Auth::user()->can('delete customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $deleted = 0;
    $failed = 0;

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer) {
            try {
                $this->disconnectCustomerSession($customer);
                DB::table('radcheck')->where('username', $customer->username)->where('created_by', $creatorId)->delete();
                DB::table('radreply')->where('username', $customer->username)->where('created_by', $creatorId)->delete();
                DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $creatorId)->delete();
                DB::table('customer_notes')->where('customer_id', $customer->id)->delete();
                DB::table('customer_activities')->where('customer_id', $customer->id)->delete();
                $customer->delete();
                $deleted++;
            } catch (\Exception $e) {
                Log::error('Bulk delete failed for customer', ['id' => $id, 'error' => $e->getMessage()]);
                $failed++;
            }
        }
    }

    Log::info("Bulk delete completed", ['deleted' => $deleted, 'failed' => $failed, 'by_user' => Auth::user()->id]);

    return response()->json([
        'success' => true,
        'message' => "Deleted {$deleted} customers." . ($failed > 0 ? " Failed: {$failed}" : "")
    ]);
}

/**
 * Bulk suspend customers
 */
public function bulkSuspend(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $count = 0;

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer && !$customer->is_suspended) {
            $customer->is_suspended = 1;
            $customer->suspended_at = now();
            $customer->save();
            CustomHelper::handleDeactivation($customer);
            $this->logCustomerActivity($customer->id, 'suspended', 'Account suspended via bulk action');
            $count++;
        }
    }

    return response()->json([
        'success' => true,
        'message' => "Suspended {$count} customers."
    ]);
}

/**
 * Bulk activate/unsuspend customers
 */
public function bulkActivate(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $count = 0;

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer && ($customer->is_suspended || !$customer->is_active)) {
            if ($customer->is_suspended) {
                $customer->is_suspended = 0;
                $customer->suspended_at = null;
            }
            $customer->is_active = 1;
            $customer->save();
            CustomHelper::activateCustomer($customer);
            $this->logCustomerActivity($customer->id, 'activated', 'Account activated via bulk action');
            $count++;
        }
    }

    return response()->json([
        'success' => true,
        'message' => "Activated {$count} customers."
    ]);
}

/**
 * Bulk change package
 */
public function bulkChangePlan(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $request->validate([
        'package_id' => 'required|integer'
    ]);

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $package = Package::where('created_by', $creatorId)->find($request->package_id);
    
    if (!$package) {
        return response()->json(['success' => false, 'message' => 'Package not found.']);
    }

    $count = 0;

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer) {
            $oldPackage = $customer->package;
            $customer->package = $package->name_plan;
            $customer->package_id = $package->id;
            $customer->save();
            
            if ($customer->status === 'on') {
                CustomHelper::updatePlan($customer);
            }

            $this->logCustomerActivity($customer->id, 'package_changed', 'Package changed via bulk action', [
                'old_package' => $oldPackage,
                'new_package' => $package->name_plan
            ]);
            $count++;
        }
    }

    return response()->json([
        'success' => true,
        'message' => "Changed package for {$count} customers to {$package->name_plan}."
    ]);
}

/**
 * Bulk send SMS
 */
public function bulkSendSMS(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $request->validate([
        'message' => 'required|string|max:500'
    ]);

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $settings = Utility::settings($creatorId);
    $count = 0;

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer && $customer->contact) {
            $txt = str_replace(
                ['{username}', '{account}', '{fullname}', '{company}', '{balance}', '{package}', '{expiry}'],
                [
                    $customer->username,
                    $customer->account,
                    $customer->fullname,
                    $settings['company_name'] ?? '',
                    $customer->balance,
                    $customer->package,
                    $customer->expiry
                ],
                $request->message
            );
            CustomHelper::sendAutoSMS($customer->contact, $txt, $creatorId);
            $count++;
        }
    }

    return response()->json([
        'success' => true,
        'message' => "SMS sent to {$count} customers."
    ]);
}

/**
 * Bulk extend customer subscriptions
 */
public function bulkExtend(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $request->validate([
        'extend_value' => 'required|integer|min:1',
        'extend_unit' => 'required|in:hours,days,weeks,months'
    ]);

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $count = 0;
    $extendValue = $request->extend_value;
    $extendUnit = $request->extend_unit;

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer) {
            $currentExpiry = $customer->expiry ? Carbon::parse($customer->expiry) : Carbon::now();
            
            if ($currentExpiry->isPast()) {
                $currentExpiry = Carbon::now();
            }

            switch ($extendUnit) {
                case 'hours':
                    $newExpiry = $currentExpiry->addHours($extendValue);
                    break;
                case 'days':
                    $newExpiry = $currentExpiry->addDays($extendValue);
                    break;
                case 'weeks':
                    $newExpiry = $currentExpiry->addWeeks($extendValue);
                    break;
                case 'months':
                    $newExpiry = $currentExpiry->addMonths($extendValue);
                    break;
                default:
                    $newExpiry = $currentExpiry->addDays($extendValue);
            }

            $customer->expiry = $newExpiry;
            
            if ($customer->status === 'off') {
                $customer->status = 'on';
            }
            
            $customer->save();
            CustomHelper::editExpiry($customer->id);

            $this->logCustomerActivity($customer->id, 'extended', "Subscription extended by {$extendValue} {$extendUnit} via bulk action", [
                'extend_value' => $extendValue,
                'extend_unit' => $extendUnit,
                'new_expiry' => $newExpiry->toDateTimeString()
            ]);

            $count++;
        }
    }

    Log::info("Bulk extend completed", [
        'count' => $count,
        'extend_value' => $extendValue,
        'extend_unit' => $extendUnit,
        'by_user' => Auth::user()->id
    ]);

    return response()->json([
        'success' => true,
        'message' => "Extended {$count} customers by {$extendValue} {$extendUnit}."
    ]);
}

/**
 * Bulk edit customer expiry dates
 */
public function bulkEditExpiry(Request $request)
{
    if (!Auth::user()->can('edit customer')) {
        return response()->json(['success' => false, 'message' => 'Permission denied.']);
    }

    $request->validate([
        'expiry_date' => 'required|date'
    ]);

    $customerIds = $this->resolveCustomerIds($request);
    
    if (empty($customerIds)) {
        return response()->json(['success' => false, 'message' => 'No customers selected.']);
    }

    $creatorId = Auth::user()->creatorId();
    $count = 0;
    $newExpiry = Carbon::parse($request->expiry_date);

    foreach ($customerIds as $id) {
        $customer = Customer::where('created_by', $creatorId)->find($id);
        if ($customer) {
            $oldExpiry = $customer->expiry;
            $customer->expiry = $newExpiry;
            
            if ($newExpiry->isFuture()) {
                $customer->status = 'on';
            } else {
                $customer->status = 'off';
            }
            
            $customer->save();
            CustomHelper::editExpiry($customer->id);

            $this->logCustomerActivity($customer->id, 'expiry_updated', 'Expiry date changed via bulk action', [
                'old_expiry' => $oldExpiry,
                'new_expiry' => $newExpiry->toDateTimeString()
            ]);

            $count++;
        }
    }

    Log::info("Bulk edit expiry completed", [
        'count' => $count,
        'new_expiry' => $newExpiry->toDateTimeString(),
        'by_user' => Auth::user()->id
    ]);

    return response()->json([
        'success' => true,
        'message' => "Updated expiry for {$count} customers to " . $newExpiry->format('M d, Y H:i') . "."
    ]);
}


    // ============================================
    // CUSTOMER NOTES
    // ============================================

    /**
     * Add note to customer
     */
    public function addNote(Request $request, $id)
    {
        if (!Auth::user()->can('edit customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $request->validate([
            'note' => 'required|string|max:1000',
            'type' => 'nullable|in:general,support,billing,technical'
        ]);

        $customer = Customer::where('created_by', Auth::user()->creatorId())->findOrFail($id);

        DB::table('customer_notes')->insert([
            'customer_id' => $customer->id,
            'user_id' => Auth::user()->id,
            'note' => $request->note,
            'type' => $request->type ?? 'general',
            'is_pinned' => $request->has('is_pinned') ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        ToastMagic::success('Note added successfully.');
        return redirect()->back();
    }

    /**
     * Delete customer note
     */
    public function deleteNote($noteId)
    {
        if (!Auth::user()->can('edit customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $note = DB::table('customer_notes')
            ->join('customers', 'customer_notes.customer_id', '=', 'customers.id')
            ->where('customer_notes.id', $noteId)
            ->where('customers.created_by', Auth::user()->creatorId())
            ->first();

        if ($note) {
            DB::table('customer_notes')->where('id', $noteId)->delete();
            ToastMagic::success('Note deleted.');
        } else {
            ToastMagic::error('Note not found.');
        }

        return redirect()->back();
    }

    /**
     * Toggle note pin status
     */
    public function toggleNotePin($noteId)
    {
        if (!Auth::user()->can('edit customer')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $note = DB::table('customer_notes')
            ->join('customers', 'customer_notes.customer_id', '=', 'customers.id')
            ->where('customer_notes.id', $noteId)
            ->where('customers.created_by', Auth::user()->creatorId())
            ->select('customer_notes.*')
            ->first();

        if ($note) {
            DB::table('customer_notes')
                ->where('id', $noteId)
                ->update(['is_pinned' => !$note->is_pinned, 'updated_at' => now()]);
            
            return response()->json(['success' => true, 'message' => 'Note pin status updated.']);
        }

        return response()->json(['success' => false, 'message' => 'Note not found.']);
    }

    // ============================================
    // ACTIVITY LOGGING
    // ============================================

    /**
     * Log customer activity
     */
    private function logCustomerActivity($customerId, $action, $description, $metadata = null)
    {
        try {
            DB::table('customer_activities')->insert([
                'customer_id' => $customerId,
                'user_id' => Auth::id(),
                'action' => $action,
                'description' => $description,
                'metadata' => $metadata ? json_encode($metadata) : null,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to log customer activity', ['error' => $e->getMessage()]);
        }
    }

    // ============================================
    // CHILD ACCOUNTS
    // ============================================

    public function addChildAccount(Request $request, $id)
    {
        try {
            $parent = Customer::findOrFail($id);

            $lastChild = Customer::where('parent_id', $parent->id)
                ->where('account', 'like', $parent->account . '-%')
                ->orderByRaw('LENGTH(account) DESC, account DESC')
                ->first();

            $suffix = '01';
            if ($lastChild) {
                $lastSuffix = substr($lastChild->account, strrpos($lastChild->account, '-') + 1);
                if (is_numeric($lastSuffix)) {
                    $suffix = sprintf('%02d', intval($lastSuffix) + 1);
                }
            }

            $childAccount = $parent->account . '-' . $suffix;
            $childUsername = $childAccount;
            $password = strtoupper(Str::random(8));

            $child = new Customer();
            $child->customer_id = $this->customerNumber();
            $child->fullname = $parent->fullname;
            $child->username = $childUsername;
            $child->account = $childAccount;
            $child->password = $password;
            $child->email = strtolower($childAccount) . '@isp.net';
            $child->contact = $parent->contact;
            $child->created_by = $parent->created_by;
            $child->service = $parent->service;
            $child->auto_renewal = $parent->auto_renewal;
            $child->is_active = 1;
            $child->maclock = 0;
            $child->package = $parent->package;
            $child->package_id = $parent->package_id;
            $child->apartment = $parent->apartment;
            $child->location = $parent->location;
            $child->housenumber = $parent->housenumber;
            $child->lang = $parent->lang;
            $child->balance = 0.00;
            $child->parent_id = $parent->id;
            $child->inherit_expiry = true;

            if ($parent->expiry) {
                $child->expiry = $parent->expiry;
                $child->status = $parent->status;
            } else {
                $child->expiry = Carbon::now()->addDays(7);
                $child->status = 'on';
            }

            $child->save();

            // Setup RADIUS for child
            $createdBy = $parent->created_by;
            $package = Package::find($parent->package_id);

            if (!$package) {
                $package = Package::where('name_plan', $parent->package)
                    ->where('created_by', $createdBy)
                    ->first();
            }

            if ($package) {
                $bandwidth = Bandwidth::where('package_id', $package->id)->first();
                $group_name = 'package_' . $package->id;

                if ($child->is_override) {
                    $MikroRate = "{$child->override_download}{$child->override_download_unit}/{$child->override_upload}{$child->override_upload_unit}";
                } else {
                    $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
                }

                DB::table('radcheck')->insert([
                    ['username' => $child->username, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $password, 'created_by' => $createdBy]
                ]);
                DB::table('radreply')->insert([
                    ['username' => $child->username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy]
                ]);
                DB::table('radusergroup')->insert([
                    'username' => $child->username,
                    'groupname' => $group_name,
                    'priority' => 1,
                    'created_by' => $createdBy,
                ]);
            }

            // Log activity
            $this->logCustomerActivity($parent->id, 'child_added', 'Child account created: ' . $childAccount);

            ToastMagic::success('Child account created: Username: ' . $childUsername . ' Password: ' . $password);
            return redirect()->route('customer.show', ['customer' => encrypt($parent->id)]);
        } catch (\Exception $e) {
            ToastMagic::error('Error creating child account: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    // ============================================
    // PAYMENT RESOLUTION
    // ============================================

    public function resolvePayment(Request $request, $id)
    {
        $request->validate([
            'mpesacode' => 'required|string',
        ]);

        $customer = Customer::findOrFail($id);
        $TransID = $request->mpesacode;
        $createdBy = Auth::user()->creatorId();

        $transaction = MpesaTransaction::where('TransID', $TransID)
            ->where('created_by', $createdBy)
            ->first();

        if (!$transaction) {
            ToastMagic::error('Transaction not found.');
            return redirect()->back();
        }

        if ($transaction->status) {
            ToastMagic::warning('Transaction already processed.');
            return redirect()->back();
        }

        $package = $this->getCustomerPackage($customer);
        $depositAmount = (int)$transaction->TransAmount;

        // Process the deposit
        $result = $this->handleDeposit($customer, $depositAmount, $package);

        // Mark transaction as processed
        $transaction->status = true;
        $transaction->customer = $customer->account;
        $transaction->save();

        // Log activity
        $this->logCustomerActivity($customer->id, 'payment_resolved', 'Payment resolved: ' . $TransID, [
            'amount' => $depositAmount,
            'resolved_by' => Auth::user()->name
        ]);

        if ($result['success']) {
            ToastMagic::success('Payment resolved: ' . $result['message']);
        } else {
            ToastMagic::error('Payment resolution failed: ' . $result['message']);
        }

        return redirect()->route('customer.show', ['customer' => encrypt($id)]);
    }

    // ============================================
    // SMS & COMMUNICATION
    // ============================================

    public function sendSMS(Request $request, $id)
    {
        $request->validate([
            'sender' => 'required|string',
            'message' => 'required|string',
        ]);

        $customer = Customer::findOrFail($id);
        $settings = Utility::settings(Auth::user()->creatorId());
        $createdBy = Auth::user()->creatorId();

        $phone = $customer->contact;
        $templateText = $request->message;

        $txt = str_replace(
            ['{username}', '{account}', '{fullname}', '{company}', '{balance}', '{support}', '{package}', '{expiry}'],
            [
                $customer->username,
                $customer->account,
                $customer->fullname,
                $settings['company_name'] ?? 'Our Company',
                $customer->balance,
                $settings['company_telephone'] ?? '',
                $customer->package,
                $customer->expiry
            ],
            $templateText
        );

        $gateway = $request->sender;
        if ($gateway == 'sms') {
            CustomHelper::sendSMS($phone, $txt, $createdBy);
        } elseif ($gateway == 'whatsapp') {
            CustomHelper::sendWhatsapp($phone, $txt, $createdBy);
        } elseif ($gateway == 'both') {
            CustomHelper::sendSMS($phone, $txt, $createdBy);
            CustomHelper::sendWhatsapp($phone, $txt, $createdBy);
        }

        // Log activity
        $this->logCustomerActivity($customer->id, 'sms_sent', 'Message sent via ' . $gateway);

        ToastMagic::success('Message sent successfully.');
        return redirect()->back();
    }

    // ============================================
    // FUP MANAGEMENT
    // ============================================

    private function getCustomerFupStatus($customer)
    {
        $package = $customer->package_id
            ? Package::with('bandwidth')->find($customer->package_id)
            : Package::with('bandwidth')
                ->where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();

        if (!$package || !$package->fup_limit_status) {
            return null;
        }

        return [
            'status' => $this->fupService->checkFupStatus($customer),
            'package' => $package,
        ];
    }

    private function getCustomerOffPeakStatus($customer)
    {
        $settings = OffPeakSettings::getSettings($customer->created_by);

        if (!$settings || !$settings->is_enabled) {
            return null;
        }

        $now = Carbon::now();
        $currentTime = $now->format('H:i:s');
        $currentDay = strtolower($now->format('l'));

        $startTime = $settings->start_time;
        $endTime = $settings->end_time;

        $daysActive = $settings->days_active ?? [];
        $isDayActive = empty($daysActive) || in_array($currentDay, $daysActive);

        $isOffPeakTime = false;
        if ($isDayActive) {
            if ($startTime > $endTime) {
                $isOffPeakTime = ($currentTime >= $startTime || $currentTime <= $endTime);
            } else {
                $isOffPeakTime = ($currentTime >= $startTime && $currentTime <= $endTime);
            }
        }

        $packageRule = null;
        if (!$settings->apply_to_all_packages && $customer->package_id) {
            $packageRule = OffPeakPackageRule::where('package_id', $customer->package_id)
                ->where('created_by', $customer->created_by)
                ->where('is_enabled', true)
                ->first();
        }

        return [
            'settings' => $settings,
            'package_rule' => $packageRule,
            'is_off_peak_now' => $isOffPeakTime,
            'current_day' => $currentDay,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ];
    }

    public function fupThrottle(Request $request, $id)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($id);

        if ($customer->fup_triggered) {
            ToastMagic::warning('Customer is already throttled.');
            return redirect()->back();
        }

        $result = $this->fupService->applyFupThrottle($customer);

        if ($result) {
            $this->logCustomerActivity($customer->id, 'fup_throttled', 'FUP throttle applied manually');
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

    public function fupRestore(Request $request, $id)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($id);

        if (!$customer->fup_triggered) {
            ToastMagic::warning('Customer is not currently throttled.');
            return redirect()->back();
        }

        $result = $this->fupService->removeFupThrottle($customer);

        if ($result) {
            $this->logCustomerActivity($customer->id, 'fup_restored', 'FUP throttle removed manually');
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

    public function fupReset(Request $request, $id)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($id);

        $this->fupService->resetFup($customer);
        $this->logCustomerActivity($customer->id, 'fup_reset', 'FUP counter reset manually');

        ToastMagic::success("FUP reset for {$customer->username}");
        Log::info("Manual FUP reset", [
            'customer' => $customer->username,
            'by_user' => Auth::user()->id
        ]);

        return redirect()->back();
    }

    public function fupBulkThrottle(Request $request)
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

    public function fupBulkRestore(Request $request)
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

    public function fupProcessAll(Request $request)
    {
        if (!Auth::user()->can('manage customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creatorId = Auth::user()->creatorId();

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

    public function fupStats()
    {
        if (!Auth::user()->can('manage customer')) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $creatorId = Auth::user()->creatorId();

        $fupPackageIds = Package::where('created_by', $creatorId)
            ->where('fup_limit_status', 1)
            ->pluck('id')
            ->toArray();

        $dailyThrottled = Customer::where('created_by', $creatorId)
            ->where('fup_triggered', 1)
            ->whereNotNull('fup_triggered_at')
            ->where('fup_triggered_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(fup_triggered_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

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

    // ============================================
    // MIKROTIK HELPER METHODS
    // ============================================

    private function getMikroTikHotspotSession($router, $username)
    {
        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username,
                'pass' => $router->secret ?? $router->password,
                'port' => (int)($router->api_port ?? 8728),
                'timeout' => 5,
            ]);

            $query = new Query('/ip/hotspot/active/print');
            $query->where('user', $username);
            $responses = $client->query($query)->read();

            if (!empty($responses)) {
                return $responses[0];
            }

            $query2 = new Query('/ip/hotspot/active/print');
            $query2->where('mac-address', $username);
            $responses2 = $client->query($query2)->read();

            if (!empty($responses2)) {
                return $responses2[0];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('MikroTik Hotspot API failed: ' . $e->getMessage(), [
                'router' => $router->ip_address,
                'username' => $username
            ]);
            return null;
        }
    }

    private function getMikroTikPPPoESession($router, $username)
    {
        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username,
                'pass' => $router->secret ?? $router->password,
                'port' => (int)($router->api_port ?? 8728),
                'timeout' => 5,
            ]);

            $query = new Query('/ppp/active/print');
            $query->where('name', $username);
            $responses = $client->query($query)->read();

            if (!empty($responses)) {
                return $responses[0];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('MikroTik PPPoE API failed: ' . $e->getMessage(), [
                'router' => $router->ip_address,
                'username' => $username
            ]);
            return null;
        }
    }

    private function parseMikroTikBytes($value)
    {
        if (is_numeric($value)) {
            return (int)$value;
        }
        return (int)preg_replace('/[^0-9]/', '', $value);
    }

    private function formatUptime($seconds)
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($days > 0) {
            return sprintf("%dd %02d:%02d:%02d", $days, $hours, $minutes, $secs);
        }
        return sprintf("%02d:%02d:%02d", $hours, $minutes, $secs);
    }

    private function formatBytes($bytes, $precision = 2)
    {
        if ($bytes == 0) return '0 B';

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    // ============================================
    // UTILITY METHODS
    // ============================================

    /**
     * Get customer's package
     */
    private function getCustomerPackage($customer)
    {
        return $customer->package_id ?
            Package::with('bandwidth')->find($customer->package_id) :
            Package::with('bandwidth')
                ->where('name_plan', $customer->package)
                ->where('created_by', $customer->created_by)
                ->first();
    }

    /**
     * Format phone number to 254 format
     */
    private function formatPhoneNumber($phone)
    {
        if (!$phone) return null;

        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (preg_match('/^(07|01)(\d{8})$/', $phone)) {
            $phone = '254' . substr($phone, 1);
        } elseif (preg_match('/^7\d{8}$/', $phone)) {
            $phone = '254' . $phone;
        } elseif (preg_match('/^1\d{8}$/', $phone)) {
            $phone = '254' . $phone;
        }

        if (!preg_match('/^254[17][0-9]{8}$/', $phone)) {
            return null;
        }

        return $phone;
    }

    /**
     * Mask phone number for display
     */
    private function maskPhoneNumber($phone)
    {
        if (strlen($phone) >= 9) {
            return substr($phone, 0, 6) . '***' . substr($phone, -2);
        }
        return $phone;
    }

    function customerNumber()
    {
        $latest = Customer::where('created_by', '=', Auth::user()->creatorId())->latest()->first();
        if (!$latest) {
            return 1;
        }
        return $latest->customer_id + 1;
    }

    private function convertBandwidth($rate, $unit)
    {
        $multipliers = ['K' => 1000, 'M' => 1000000, 'G' => 1000000000];
        return isset($multipliers[$unit]) ? ($rate * $multipliers[$unit]) : $rate;
    }

    private function convertDataLimit($data, $unit)
    {
        $multipliers = [
            'MB' => 1048576,
            'GB' => 1073741824,
            'TB' => 1099511627776
        ];
        return isset($multipliers[$unit]) ? ($data * $multipliers[$unit]) : 0;
    }

    // ============================================
    // TRANSACTIONS & PAYMENTS
    // ============================================

    public function payment(Request $request)
    {
        if (Auth::user()->can('manage customer payment')) {
            $category = [
                'Invoice' => 'Invoice',
                'Deposit' => 'Deposit',
                'Sales' => 'Sales',
            ];

            $query = Transaction::where('user_id', Auth::user()->id)->where('user_type', 'Customer')->where('type', 'Payment');
            if (!empty($request->date)) {
                $date_range = explode(' - ', $request->date);
                $query->whereBetween('date', $date_range);
            }

            if (!empty($request->category)) {
                $query->where('category', '=', $request->category);
            }
            $payments = $query->get();

            return view('customer.payment', compact('payments', 'category'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function transaction(Request $request)
    {
        if (Auth::user()->can('manage customer payment')) {
            $category = [
                'Invoice' => 'Invoice',
                'Deposit' => 'Deposit',
                'Sales' => 'Sales',
            ];

            $query = Transaction::where('user_id', Auth::user()->id)->where('user_type', 'Customer');

            if (!empty($request->date)) {
                $date_range = explode(' - ', $request->date);
                $query->whereBetween('date', $date_range);
            }

            if (!empty($request->category)) {
                $query->where('category', '=', $request->category);
            }
            $transactions = $query->get();

            return view('customer.transaction', compact('transactions', 'category'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function transactionData(Request $request)
    {
        if (!Auth::user()->can('manage customer payment')) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $query = Transaction::where('user_id', Auth::user()->id)
            ->where('user_type', 'Customer');

        if (!empty($request->date)) {
            $date_range = explode(' - ', $request->date);
            $query->whereBetween('date', $date_range);
        }

        if (!empty($request->category)) {
            $query->where('category', '=', $request->category);
        }

        return DataTables::of($query)
            ->editColumn('date', function ($transaction) {
                return Auth::user()->dateFormat($transaction->date);
            })
            ->editColumn('amount', function ($transaction) {
                return Auth::user()->priceFormat($transaction->amount);
            })
            ->editColumn('account', function ($transaction) {
                return !empty($transaction->bankAccount())
                    ? $transaction->bankAccount()->bank_name . ' ' . $transaction->bankAccount()->holder_name
                    : '';
            })
            ->rawColumns(['date', 'amount', 'account'])
            ->make(true);
    }

    // ============================================
    // PROFILE & CUSTOMER PORTAL
    // ============================================

    public function customerLogout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        return redirect()->route('customer.login');
    }

    public function profile()
    {
        $userDetail = Auth::user();
        $userDetail->customField = CustomField::getData($userDetail, 'customer');
        $customFields = CustomField::where('created_by', '=', Auth::user()->creatorId())->where('module', '=', 'customer')->get();

        return view('customer.profile', compact('userDetail', 'customFields'));
    }

    public function editprofile(Request $request)
    {
        $userDetail = Auth::user();
        $user = Customer::findOrFail($userDetail['id']);

        $this->validate(
            $request,
            [
                'name' => 'required|max:120',
                'contact' => 'required',
                'email' => 'required|email|unique:users,email,' . $userDetail['id'],
            ]
        );

        if ($request->hasFile('profile')) {
            $filenameWithExt = $request->file('profile')->getClientOriginalName();
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension = $request->file('profile')->getClientOriginalExtension();
            $fileNameToStore = $filename . '_' . time() . '.' . $extension;

            $dir = storage_path('uploads/avatar/');
            $image_path = $dir . $userDetail['avatar'];

            if (File::exists($image_path)) {
                File::delete($image_path);
            }

            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }

            $path = $request->file('profile')->storeAs('uploads/avatar/', $fileNameToStore);
        }

        if (!empty($request->profile)) {
            $user['avatar'] = $fileNameToStore;
        }
        $user['name'] = $request['name'];
        $user['email'] = $request['email'];
        $user['contact'] = $request['contact'];
        $user->save();
        CustomField::saveData($user, $request->customField);
        ToastMagic::success('Profile successfully updated.', $user);
        return redirect()->back();
    }

    // ============================================
    // EXPORT & IMPORT
    // ============================================

    public function export()
    {
        try {
            $name = 'customer_' . date('Y-m-d_H-i-s');

            ob_start();
            $data = Excel::download(new CustomerExport(), $name . '.xlsx');
            ob_clean();

            return $data;
        } catch (\Exception $e) {
            Log::error('Customer export error: ' . $e->getMessage());
            ob_end_clean();
            ToastMagic::error('Export failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    public function importFile()
    {
        return view('customer.import');
    }

    public function directCustomerImport(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|mimes:csv,txt|max:2048'
            ]);

            $file = $request->file('file');
            $filePath = $file->getRealPath();

            $handle = fopen($filePath, "r");
            if (!$handle) {
                ToastMagic::error('Unable to open CSV file');
                return response()->json(['error' => 'Unable to open CSV file'], 400);
            }

            $headers = fgetcsv($handle);
            if (!$headers) {
                ToastMagic::error('CSV file is empty or missing headers');
                return response()->json(['error' => 'CSV file is empty or missing headers'], 400);
            }

            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) == count($headers)) {
                    $rows[] = array_combine($headers, $row);
                }
            }
            fclose($handle);

            foreach ($rows as $data) {
                $email = isset($data['username']) ? strtolower($data['username']) . '@isp.net' : null;

                $latest = Customer::where('created_by', '=', Auth::user()->creatorId())->latest()->first();

                if (!$latest || empty($latest->account)) {
                    $customerN = Auth::user()->customerNumberFormat(1);
                } else {
                    preg_match('/\d+$/', $latest->account, $matches);
                    $nextNumber = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
                    $customerN = Auth::user()->customerNumberFormat($nextNumber);
                }

                $expiryDate = $data['expiry'] ?? null;
                $cleanDate = null;

                if ($expiryDate) {
                    try {
                        $cleanDate = Carbon::parse($expiryDate)->format('Y-m-d H:i:s');
                    } catch (\Exception $e) {
                        $cleanDate = null;
                    }
                }

                $service = $data['service'] ?? null;

                if ($service === "PPPOE" || $service === "pppoe") {
                    $service = "PPPoE";
                } elseif ($service === "HOTSPOT" || $service === "hotspot") {
                    $service = "Hotspot";
                }

                $customer = new Customer();
                $customer->customer_id = $this->customerNumber();
                $customer->fullname = $data['fullname'] ?? null;
                $customer->password = $data['password'] ?? null;
                $customer->username = $data['username'] ?? null;
                $customer->account = $data['account'] ?? null;
                $customer->email = $email;
                $customer->contact = $data['contact'] ?? null;
                $customer->service = $data['service'] ?? null;
                $customer->package = $data['package'] ?? null;
                $customer->apartment = $data['apartment'] ?? null;
                $customer->location = $data['location'] ?? null;
                $customer->housenumber = $data['housenumber'] ?? null;
                $customer->expiry = $cleanDate;
                $customer->status = 'on';
                $customer->lang = $data['lang'] ?? 'en';
                $customer->balance = $data['balance'] ?? '0.00';
                $customer->mac_address = $data['mac_address'] ?? null;
                $customer->charges = $data['charges'] ?? null;
                $customer->avatar = $data['avatar'] ?? '';
                $customer->auto_renewal = $data['auto_renewal'] ?? 1;
                $customer->created_by = Auth::user()->creatorId();
                $customer->is_active = 1;
                $customer->save();

                $radiusUsername = $customer->username ?? $customer->account;
                $radiusPassword = $customer->password;
                $importPackage = $customer->package;
                $createdBy = Auth::user()->creatorId();
                $radiusGroup = 'Expired_Plan';
                $MikroRate = '';

                if ($importPackage) {
                    $package = $customer->package_id ?
                        Package::find($customer->package_id) :
                        Package::where('name_plan', $importPackage)->first();

                    if ($package) {
                        $radiusGroup = 'package_' . $package->id;
                        $customer->package_id = $package->id;
                        $customer->save();

                        $bandwidth = Bandwidth::where('package_id', $package->id)->first();
                        $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
                    }
                }

                if ($expiryDate && strtotime($expiryDate) < strtotime(now())) {
                    $radiusGroup = 'Expired_Plan';
                }

                DB::table('radcheck')->insert([
                    'username' => $radiusUsername,
                    'attribute' => 'Cleartext-Password',
                    'op' => ':=',
                    'value' => $radiusPassword,
                    'created_by' => $createdBy,
                ]);
                DB::table('radreply')->insert([
                    ['username' => $radiusUsername, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
                ]);
                DB::table('radusergroup')->insert([
                    'username' => $radiusUsername,
                    'groupname' => $radiusGroup,
                    'priority' => 1,
                    'created_by' => $createdBy,
                ]);
            }

            ToastMagic::success('Customers imported successfully');
            return redirect()->back();
        } catch (\Exception $e) {
            ToastMagic::error('Something went wrong. Check logs.' . $e->getMessage());
            return redirect()->back();
        }
    }

    public function searchCustomers(Request $request)
    {
        if (Auth::user()->can('manage customer')) {
            $customers = [];
            $search = $request->search;
            if ($request->ajax() && isset($search) && !empty($search)) {
                $customers = Customer::select('id as value', 'name as label', 'email')
                    ->where('is_active', '=', 1)
                    ->where('created_by', '=', Auth::user()->getCreatedBy())
                    ->where('name', 'LIKE', '%' . $search . '%')
                    ->orWhere('email', 'LIKE', '%' . $search . '%')
                    ->get();

                return json_encode($customers);
            }

            return $customers;
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    // ============================================
    // LIVE USAGE & DATA
    // ============================================

    public function getLiveUsage($username)
{
    try {
        // Get customer
        $customer = Customer::where('username', $username)
            ->where('created_by', Auth::user()->creatorId())
            ->first();
            
        if (!$customer) {
            Log::warning("getLiveUsage: Customer not found", ['username' => $username]);
            return response()->json([
                'download' => 0,
                'upload' => 0,
                'timestamp' => now()->format('H:i:s'),
                'error' => 'Customer not found'
            ]);
        }

        // Check if customer is online via radacct
        $activeSession = DB::table('radacct')
            ->where('username', $username)
            ->where('created_by', $customer->created_by)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if (!$activeSession) {
            return response()->json([
                'download' => 0,
                'upload' => 0,
                'timestamp' => now()->format('H:i:s'),
                'online' => false,
                'message' => 'Customer offline'
            ]);
        }

        // Find the router based on NAS IP from active session
        $router = Router::where('ip_address', $activeSession->nasipaddress)
            ->where('created_by', $customer->created_by)
            ->first();

        if (!$router) {
            Log::warning("getLiveUsage: Router not found", [
                'nas_ip' => $activeSession->nasipaddress,
                'username' => $username
            ]);
            
            // Fallback: return 0 since we can't get live data
            return response()->json([
                'download' => 0,
                'upload' => 0,
                'timestamp' => now()->format('H:i:s'),
                'online' => true,
                'source' => 'none',
                'message' => 'Router not found for NAS IP: ' . $activeSession->nasipaddress
            ]);
        }

        Log::info("getLiveUsage: Fetching live traffic", [
            'username' => $username,
            'router_ip' => $router->ip_address,
            'router_user' => $router->username,
            'service' => $customer->service
        ]);

        // Get live traffic from MikroTik using NetworkHelper
        // FIXED: Using correct parameters
        $trafficData = NetworkHelper::getLiveTrafficSpeed(
            $router->ip_address,           // Router IP
            $router->username ?? 'Radiax', // API Username (from Router model)
            $router->password,             // API Password (from Router model)
            $router->api_port ?? 8728,     // API Port
            $username,                     // Customer username
            $customer->service,            // PPPoE or Hotspot
            1                              // Wait 1 second between measurements
        );

        if (!$trafficData) {
            Log::warning("getLiveUsage: No traffic data returned", [
                'username' => $username,
                'router' => $router->ip_address
            ]);
            
            return response()->json([
                'download' => 0,
                'upload' => 0,
                'timestamp' => now()->format('H:i:s'),
                'online' => true,
                'source' => 'mikrotik',
                'message' => 'No traffic data - user may be idle or disconnected'
            ]);
        }

        // Convert from kbps to Mbps for the chart
        $downloadMbps = round(($trafficData['download_kbps'] ?? 0) / 1000, 2);
        $uploadMbps = round(($trafficData['upload_kbps'] ?? 0) / 1000, 2);

        Log::info("getLiveUsage: Traffic data retrieved", [
            'username' => $username,
            'download_mbps' => $downloadMbps,
            'upload_mbps' => $uploadMbps
        ]);

        return response()->json([
            'download' => $downloadMbps,
            'upload' => $uploadMbps,
            'timestamp' => now()->format('H:i:s'),
            'online' => true,
            'source' => 'mikrotik',
            'raw' => [
                'download_bps' => $trafficData['download_bps'] ?? 0,
                'upload_bps' => $trafficData['upload_bps'] ?? 0,
                'download_kbps' => $trafficData['download_kbps'] ?? 0,
                'upload_kbps' => $trafficData['upload_kbps'] ?? 0,
            ]
        ]);

    } catch (\Exception $e) {
        Log::error("getLiveUsage error", [
            'username' => $username,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'download' => 0,
            'upload' => 0,
            'timestamp' => now()->format('H:i:s'),
            'error' => $e->getMessage()
        ]);
    }
}
    public function useBalance(Request $request, $customerId)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'type' => 'required|in:installation,package',
        ]);

        $customer = Customer::findOrFail($customerId);

        if ($customer->balance < $request->amount) {
            ToastMagic::error('Insufficient balance');
            return back();
        }

        $invoice = CustomHelper::generateInvoice($customer, $request->type, $request->amount);
        $invoicePayment = CustomHelper::recordInvoicePayment($customer, $invoice, $request->amount);
        CustomHelper::updateInvoiceStatus($invoice);
        $invoicePayment->refresh();
        Utility::updateUserBalance('customer', $invoice->customer_id, $request->amount, 'credit');

        // Log activity
        $this->logCustomerActivity($customer->id, 'balance_used', 'Balance used for ' . $request->type, [
            'amount' => $request->amount,
            'type' => $request->type
        ]);

        ToastMagic::success('Transaction completed successfully!');
        return back();
    }

    public function refreshCustomerRadiusRecords(Request $request)
    {
        if (!Auth::user()->can('create customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $createdBy = Auth::user()->creatorId();
        RefreshCustomerRadiusRecordsJob::dispatch($createdBy);

        return redirect()->back()->with('success', __('Radius records refresh started. It will complete in the background.'));
    }
}