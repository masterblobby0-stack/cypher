<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\Voucher;
use App\Models\Utility;
use App\Models\User;
use App\Models\Nas;
use App\Models\Router;
use App\Models\RouterPackage;
use App\Models\Plan;
use App\Models\Customer;
use App\Models\CaptiveAd;
use App\Models\QrPaymentSession;
use App\Models\SubscriptionDeviceLink;
use Auth;
use Carbon\Carbon;
use App\Helpers\CustomHelper;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use App\Services\PaymentGateways\PaystackGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class CaptivePortalController extends Controller
{
    /**
     * Show the captive portal login page
     */
    public function showLogin(Request $request, $nas_ip, $mac = null)
    {
        if (!$nas_ip) {
            return abort(400, 'NAS IP is required');
        }

        $router = Router::where('ip_address', $nas_ip)->first();
        if (!$router) {
            return abort(404, 'Router not found');
        }
        
        $createdby = $router->created_by;

        // Get branding
        $branding = \App\Models\CaptivePortalBranding::where('created_by', $createdby)
            ->where('is_active', true)
            ->first();
        
        if (!$branding) {
            $branding = \App\Models\CaptivePortalBranding::getDefaults($createdby);
        }

        // Get ads
        $ads = CaptiveAd::where('created_by', $createdby)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            ->where(function ($q) use ($router) {
                $q->whereHas('routers', function ($r) use ($router) {
                    $r->where('router_id', $router->id);
                })->orWhereDoesntHave('routers');
            })
            ->orderBy('display_order')
            ->orderBy('type')
            ->get()
            ->groupBy('type');

        // Get packages for this router
        $packageIds = RouterPackage::where('router_id', $router->id)->pluck('package_id');
        $packages = Package::with('bandwidth')
            ->whereIn('id', $packageIds)
            ->where('created_by', $createdby)
            ->where('type', 'Hotspot')
            ->get();

        // Generate cookie
        $randomBytes = random_bytes(5);
        $cookieValue = strtoupper(bin2hex($randomBytes));
        $minutesIn30Days = 30 * 24 * 60;
        $cookie = cookie('unique_cookie', $cookieValue, $minutesIn30Days);

        // Get company info
        $company = User::find($createdby);
        $settings = DB::table('settings')
            ->where('created_by', $createdby)
            ->pluck('value', 'name')
            ->toArray();

        $CustomerCare = $branding->support_phone ?? $settings['company_telephone'] ?? null;

        // Handle login link
        if ($request->query('loginLink')) {
            session(['hotspot_login.loginLink' => $request->query('loginLink')]);
        }
        $loginLink = session('hotspot_login.loginLink');

        if (!$loginLink) {
            return abort(400, 'Missing loginLink');
        }

        $chapID = $request->query('chapID') ?? session('hotspot_login.chapID');
        $chapChallenge = $request->query('chapChallenge') ?? session('hotspot_login.chapChallenge');

        $mac = $mac ?? $request->query('mac') ?? $request->input('mac');

        $invalidMacs = ['$(mac)', null, '', 'undefined'];
        if (in_array($mac, $invalidMacs, true)) {
            return abort(403, 'Invalid MAC address. Please try again.');
        }

        if ($request->getQueryString()) {
            return redirect()->route('captive.showLogin', ['nas_ip' => $nas_ip, 'mac' => $mac]);
        }

        // Get enabled payment gateways for this ISP
        $enabledGateways = PaymentGatewayFactory::getEnabledHotspotGateways($createdby);
        
        // Get Paystack public key if enabled
        $paystackPublicKey = null;
        $paystackCurrency = 'KES';
        if (isset($enabledGateways['paystack'])) {
            $paystackPublicKey = $enabledGateways['paystack']['public_key'] ?? null;
            $paystackCurrency = $enabledGateways['paystack']['currency'] ?? 'KES';
        }

        // Store session data
        session([
            'hotspot_login' => [
                'nas_ip' => $nas_ip,
                'mac' => $mac,
                'cookie' => $cookie,
                'ip' => $request->query('ip'),
                'loginLink' => $loginLink,
                'chapID' => $chapID,
                'chapChallenge' => $chapChallenge,
            ],
            'packages' => $packages,
            'company' => $company,
            'CustomerCare' => $CustomerCare,
            'ads' => $ads,
            'branding' => $branding,
            'enabledGateways' => $enabledGateways,
            'paystackPublicKey' => $paystackPublicKey,
        ]);

        return view('captive.login', compact(
            'nas_ip', 
            'cookieValue', 
            'packages', 
            'company', 
            'mac', 
            'loginLink', 
            'chapID', 
            'chapChallenge', 
            'CustomerCare',
            'ads',
            'branding',
            'enabledGateways',
            'paystackPublicKey',
            'paystackCurrency'
        ));
    }

    /**
     * Clean login page (for Buy Package link)
     */
    public function cleanLogin(Request $request, $nas_ip)
    {
        return $this->showLogin($request, $nas_ip);
    }

/**
 * Initialize ZenoPay payment (phone only, no email required)
 */
public function initializeZenopayPayment(Request $request)
{
    $rules = [
        'nas_ip'       => 'required',
        'package_id'   => 'required|integer',
        'phone_number' => 'required|string',
        'mac_address'  => 'required',
    ];

    $validator = \Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
    }

    $router = Router::where('ip_address', $request->nas_ip)->first();
    if (!$router) {
        return response()->json(['success' => false, 'message' => 'Router not found']);
    }

    $package = Package::where('id', $request->package_id)
        ->where('created_by', $router->created_by)
        ->where('type', 'Hotspot')
        ->first();

    if (!$package) {
        return response()->json(['success' => false, 'message' => 'Package not found']);
    }

    // Get ZenoPay config
    $config = PaymentGatewayFactory::getGatewayConfig('zenopay', $router->created_by);
    if (empty($config) || empty($config['zenopay_api_key'])) {
        return response()->json(['success' => false, 'message' => 'ZenoPay is not configured']);
    }

    // Format phone number for Tanzania (255)
    $phone = $this->formatTanzanianPhone($request->phone_number);
    if (!$phone) {
        return response()->json(['success' => false, 'message' => 'Invalid phone number format']);
    }

    // Create/update customer
    $customer = Customer::where('username', $request->mac_address)
        ->where('created_by', $router->created_by)
        ->first();

    if (!$customer) {
        $customer = Customer::create([
            'mac_address'  => $request->mac_address,
            'fullname'     => $phone,
            'username'     => $request->mac_address,
            'password'     => $request->mac_address,
            'contact'      => $phone,
            'created_by'   => $router->created_by,
            'service'      => 'Hotspot',
            'auto_renewal' => 1,
            'is_active'    => 1,
            'package'      => $package->name_plan,
            'package_id'   => $package->id,
            'account'      => strtoupper(bin2hex(random_bytes(5)))
        ]);
    } else {
        $customer->update([
            'contact'    => $phone,
            'package'    => $package->name_plan,
            'package_id' => $package->id,
        ]);
    }

    // Generate reference
    $reference = 'ZP' . strtoupper(uniqid());

    // Call ZenoPay API
    try {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $config['zenopay_api_key'],
            'Content-Type' => 'application/json',
        ])->post('https://api.zeno.africa/v1/payment/request', [
            'account_id' => $config['zenopay_account_id'] ?? '',
            'amount' => $package->price,
            'phone' => $phone,
            'reference' => $reference,
            'callback_url' => route('webhooks.zenopay'),
        ]);

        $data = $response->json();

        if ($response->successful() && ($data['status'] ?? '') === 'success') {
            // Store transaction
            DB::table('transactions')->insert([
                'user_id'     => $customer->id,
                'site'        => $router->ip_address,
                'checkout_id' => $reference,
                'status'      => 0,
                'gateway'     => 'ZenoPay',
                'package_id'  => $package->id,
                'category'    => 'Hotspot',
                'date'        => now(),
                'created_by'  => $router->created_by,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            return response()->json([
                'success'   => true,
                'reference' => $reference,
                'message'   => 'Payment request sent'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $data['message'] ?? 'Failed to initiate payment'
        ]);

    } catch (\Exception $e) {
        Log::error('ZenoPay init error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Payment gateway error']);
    }
}

/**
 * Verify ZenoPay payment
 */
public function verifyZenopayPayment(Request $request)
{
    $rules = [
        'reference'   => 'required|string',
        'nas_ip'      => 'required',
        'mac_address' => 'required',
    ];

    $validator = \Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
    }

    $transaction = DB::table('transactions')
        ->where('checkout_id', $request->reference)
        ->first();

    if (!$transaction) {
        return response()->json(['success' => false, 'message' => 'Transaction not found', 'status' => 'pending']);
    }

    if ($transaction->status == 1) {
        return response()->json(['success' => true, 'status' => 'success', 'message' => 'Payment confirmed']);
    }

    return response()->json(['success' => false, 'status' => 'pending', 'message' => 'Payment pending']);
}

/**
 * Handle ZenoPay webhook
 */
public function handleZenopayWebhook(Request $request)
{
    Log::info('ZenoPay webhook received', $request->all());

    $reference = $request->input('reference');
    $status = $request->input('status');

    if ($status !== 'success' || !$reference) {
        return response()->json(['status' => 'ignored']);
    }

    $transaction = DB::table('transactions')
        ->where('checkout_id', $reference)
        ->where('status', 0)
        ->first();

    if ($transaction) {
        $customer = Customer::find($transaction->user_id);

        if ($customer) {
            CustomHelper::rechargeUser(
                $customer,
                $transaction->package_id,
                $transaction->created_by,
                $reference
            );

            DB::table('transactions')
                ->where('checkout_id', $reference)
                ->update(['status' => 1, 'updated_at' => now()]);

            Log::info('ZenoPay payment activated', ['reference' => $reference]);
        }
    }

    return response()->json(['status' => 'success']);
}

/**
 * Format Tanzanian phone number
 */
private function formatTanzanianPhone(?string $phone): ?string
{
    if (empty($phone)) return null;

    $phone = preg_replace('/[^0-9]/', '', $phone);
    $phone = ltrim($phone, '+');

    if (substr($phone, 0, 1) === '0') {
        $phone = '255' . substr($phone, 1);
    } elseif (substr($phone, 0, 1) === '7' || substr($phone, 0, 1) === '6') {
        $phone = '255' . $phone;
    }

    // Validate Tanzania format
    if (!preg_match('/^255[67]\d{8}$/', $phone)) {
        return null;
    }

    return $phone;
}

    // ==========================================
    // M-PESA PAYMENT METHODS
    // ==========================================

    /**
     * Process customer payment via M-Pesa STK Push
     */
    public function processCustomer(Request $request)
    {
        $rules = [
            'nas_ip'       => 'required',
            'cookie'       => 'required',
            'package_id'   => 'required',
            'phone_number' => 'required',
            'mac_address'  => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'NAS not found']);
        }

        $package = Package::with('bandwidth')
            ->where('id', $request->package_id)
            ->where('created_by', $router->created_by)
            ->where('type', 'Hotspot')
            ->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Package not found']);
        }

        $user = User::find($router->created_by);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'ISP not found']);
        }

        // Format phone number
        $phone = $this->formatKenyanPhone($request->phone_number);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'Invalid phone number format']);
        }

        // Create or update customer
        $customer = Customer::where('username', $request->mac_address)
            ->where('created_by', $router->created_by)
            ->first();

        if ($customer) {
            $customer->fullname     = $phone ?? $customer->fullname;
            $customer->contact      = $phone;
            $customer->package      = $package->name_plan;
            $customer->package_id   = $package->id;
            $customer->is_active    = 1;
            $customer->auto_renewal = 1;
            $customer->account      = $request->cookie ?? $customer->account;
            $customer->save();
        } else {
            $customer = new Customer();
            $customer->mac_address  = $request->mac_address;
            $customer->fullname     = $phone;
            $customer->username     = $request->mac_address;
            $customer->account      = $request->cookie;
            $customer->password     = $request->mac_address;
            $customer->contact      = $phone;
            $customer->created_by   = $router->created_by;
            $customer->service      = 'Hotspot';
            $customer->auto_renewal = 1;
            $customer->is_active    = 1;
            $customer->package      = $package->name_plan;
            $customer->package_id   = $package->id;
            $customer->save();
        }

        $cID = $customer->id;

        // Initiate M-Pesa STK Push
        $mpesaResponse = CustomHelper::fastInitiateSTKPush(
            $request->mac_address,
            $phone,
            $package->price,
            $router->created_by,
            'Hotspot'
        );

        $mpesaResponse = (array) $mpesaResponse;
        $checkoutRequestID = $mpesaResponse['CheckoutRequestID'] ?? null;

        if ($checkoutRequestID) {
            DB::table('transactions')->insert([
                'user_id'      => $cID,
                'site'         => $router->ip_address,
                'checkout_id'  => $checkoutRequestID,
                'status'       => 0,
                'gateway'      => 'MPesa',
                'package_id'   => $package->id,
                'category'     => 'Hotspot',
                'date'         => now(),
                'created_by'   => $router->created_by,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment request sent',
                'checkoutRequestID' => $checkoutRequestID,
                'cID' => $cID
            ]);
        }

        Log::error('M-Pesa STK Push failed', ['response' => $mpesaResponse]);

        return response()->json([
            'success' => false,
            'message' => $mpesaResponse['errorMessage'] ?? 'Failed to initiate payment'
        ]);
    }

    /**
     * Query M-Pesa payment status
     */
    public function processQueryMpesa(Request $request)
    {
        $rules = [
            'ref'          => 'required',
            'nas_ip'       => 'required',
            'package_id'   => 'required',
            'phone_number' => 'required',
            'mac_address'  => 'required',
            'cID'          => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'NAS not found']);
        }

        $customer = Customer::find($request->cID);
        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found']);
        }

        $mpesastatus = CustomHelper::fastMpesaQuery($request->ref, $router->created_by, 'Hotspot');
        $mpesastatus = (array) $mpesastatus;
        
        Log::info("M-Pesa STK Query Response:", $mpesastatus);

        $ResultCode = $mpesastatus['ResultCode'] ?? null;
        $ResultDesc = $mpesastatus['ResultDesc'] ?? null;

        if ($ResultCode !== "0") {
            return response()->json([
                'success' => false,
                'message' => 'Payment failed',
                'ResultCode' => $ResultCode,
                'ResultDesc' => $ResultDesc
            ]);
        }

        // Payment successful - recharge user
        CustomHelper::rechargeUser($customer, $request->package_id, $router->created_by, $request->ref);

        return response()->json([
            'success' => true,
            'message' => 'Payment successful',
            'ResultCode' => $ResultCode,
            'ResultDesc' => $ResultDesc
        ]);
    }

    // ==========================================
    // PAYSTACK PAYMENT METHODS
    // ==========================================

    /**
     * Initialize Paystack payment
     */
    public function initializePaystackPayment(Request $request)
    {
        $rules = [
            'nas_ip'      => 'required',
            'package_id'  => 'required|integer',
            'email'       => 'required|email',
            'mac_address' => 'required',
            'phone'       => 'nullable|string',
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        $package = Package::where('id', $request->package_id)
            ->where('created_by', $router->created_by)
            ->where('type', 'Hotspot')
            ->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Package not found']);
        }

        // Get Paystack gateway
        $gateway = PaymentGatewayFactory::getPaystack($router->created_by);
        if (!$gateway) {
            return response()->json(['success' => false, 'message' => 'Paystack is not configured for this network']);
        }

        // Create or update customer
        $customer = Customer::where('username', $request->mac_address)
            ->where('created_by', $router->created_by)
            ->first();

        if (!$customer) {
            $customer = Customer::create([
                'mac_address'  => $request->mac_address,
                'fullname'     => $request->email,
                'username'     => $request->mac_address,
                'password'     => $request->mac_address,
                'contact'      => $request->phone ?? $request->email,
                'email'        => $request->email,
                'created_by'   => $router->created_by,
                'service'      => 'Hotspot',
                'auto_renewal' => 1,
                'is_active'    => 1,
                'package'      => $package->name_plan,
                'package_id'   => $package->id,
                'account'      => strtoupper(bin2hex(random_bytes(5)))
            ]);
        } else {
            $customer->update([
                'email'      => $request->email,
                'contact'    => $request->phone ?? $customer->contact,
                'package'    => $package->name_plan,
                'package_id' => $package->id,
            ]);
        }

        // Initialize Paystack payment
        $result = $gateway->initializePayment([
            'email'        => $request->email,
            'amount'       => $package->price,
            'currency'     => $gateway->getCurrency(),
            'customer_id'  => $customer->id,
            'package_id'   => $package->id,
            'mac_address'  => $request->mac_address,
            'nas_ip'       => $request->nas_ip,
            'payment_type' => 'Hotspot',
            'phone'        => $request->phone,
            'callback_url' => route('captive.paystack.callback', [
                'nas_ip' => $request->nas_ip,
                'mac'    => $request->mac_address
            ]),
        ]);

        if ($result['success']) {
            // Store transaction
            DB::table('transactions')->insert([
                'user_id'     => $customer->id,
                'site'        => $router->ip_address,
                'checkout_id' => $result['reference'],
                'status'      => 0,
                'gateway'     => 'Paystack',
                'package_id'  => $package->id,
                'category'    => 'Hotspot',
                'date'        => now(),
                'created_by'  => $router->created_by,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            Log::info('Paystack payment initialized', [
                'reference'   => $result['reference'],
                'customer_id' => $customer->id,
                'package_id'  => $package->id,
            ]);

            return response()->json([
                'success'           => true,
                'access_code'       => $result['access_code'],
                'authorization_url' => $result['authorization_url'],
                'reference'         => $result['reference'],
                'message'           => 'Payment initialized successfully'
            ]);
        }

        Log::error('Paystack initialization failed', ['result' => $result]);

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? 'Failed to initialize payment'
        ]);
    }

    /**
     * Handle Paystack callback (redirect after payment)
     */
    public function handlePaystackCallback(Request $request, $nas_ip, $mac)
    {
        $reference = $request->query('reference') ?? $request->query('trxref');

        Log::info('Paystack callback received', [
            'nas_ip'    => $nas_ip,
            'mac'       => $mac,
            'reference' => $reference
        ]);

        if (!$reference) {
            return view('captive.payment-result', [
                'success' => false,
                'message' => 'No payment reference found'
            ]);
        }

        $router = Router::where('ip_address', $nas_ip)->first();
        if (!$router) {
            return view('captive.payment-result', [
                'success' => false,
                'message' => 'Network not found'
            ]);
        }

        // Get Paystack gateway and verify payment
        $gateway = PaymentGatewayFactory::getPaystack($router->created_by);
        if (!$gateway) {
            return view('captive.payment-result', [
                'success' => false,
                'message' => 'Payment gateway not available'
            ]);
        }

        $result = $gateway->verifyPayment($reference);

        Log::info('Paystack verification result', ['result' => $result]);

        if ($result['success'] && $result['status'] === 'success') {
            // Find and activate customer
            $customer = Customer::where('username', $mac)
                ->where('created_by', $router->created_by)
                ->first();

            if ($customer) {
                // Recharge user
                CustomHelper::rechargeUser(
                    $customer,
                    $customer->package_id,
                    $router->created_by,
                    $reference
                );

                // Update transaction status
                DB::table('transactions')
                    ->where('checkout_id', $reference)
                    ->update(['status' => 1, 'updated_at' => now()]);

                Log::info('Paystack payment activated', [
                    'reference'   => $reference,
                    'customer_id' => $customer->id
                ]);

                // Get login link from session
                $loginLink = session('hotspot_login.loginLink');

                return view('captive.payment-result', [
                    'success'    => true,
                    'message'    => 'Payment successful! Connecting you to the internet...',
                    'auto_login' => true,
                    'login_url'  => $loginLink,
                    'mac'        => $mac
                ]);
            }

            return view('captive.payment-result', [
                'success' => false,
                'message' => 'Customer not found. Please contact support.'
            ]);
        }

        return view('captive.payment-result', [
            'success' => false,
            'message' => $result['message'] ?? 'Payment verification failed'
        ]);
    }

    /**
     * Verify Paystack payment via AJAX (polling)
     */
    public function verifyPaystackPayment(Request $request)
    {
        $rules = [
            'reference'   => 'required|string',
            'nas_ip'      => 'required',
            'mac_address' => 'required',
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        $gateway = PaymentGatewayFactory::getPaystack($router->created_by);
        if (!$gateway) {
            return response()->json(['success' => false, 'message' => 'Payment gateway not available']);
        }

        $result = $gateway->verifyPayment($request->reference);

        if ($result['success'] && $result['status'] === 'success') {
            $customer = Customer::where('username', $request->mac_address)
                ->where('created_by', $router->created_by)
                ->first();

            if ($customer) {
                CustomHelper::rechargeUser(
                    $customer,
                    $customer->package_id,
                    $router->created_by,
                    $request->reference
                );

                DB::table('transactions')
                    ->where('checkout_id', $request->reference)
                    ->update(['status' => 1, 'updated_at' => now()]);

                return response()->json([
                    'success'      => true,
                    'message'      => 'Payment successful!',
                    'should_login' => true
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? 'Payment not confirmed yet',
            'status'  => $result['status'] ?? 'pending'
        ]);
    }

    /**
     * Handle Paystack webhook
     */
    public function handlePaystackWebhook(Request $request)
    {
        $signature = $request->header('x-paystack-signature');
        $payload = $request->getContent();

        Log::info('Paystack webhook received', [
            'event' => $request->input('event'),
            'has_signature' => !empty($signature)
        ]);

        // Find matching ISP by validating signature
        $users = User::whereNotNull('payment_settings')->get();
        $matchedUser = null;

        foreach ($users as $user) {
            $settings = json_decode($user->payment_settings, true);
            $secretKey = $settings['paystack']['secret_key'] ?? null;

            if ($secretKey) {
                $expectedSignature = hash_hmac('sha512', $payload, $secretKey);
                
                if (hash_equals($expectedSignature, $signature ?? '')) {
                    $matchedUser = $user;
                    break;
                }
            }
        }

        if (!$matchedUser) {
            Log::warning('Paystack webhook: Invalid signature');
            return response()->json(['status' => 'invalid signature'], 400);
        }

        $event = $request->input('event');
        $data = $request->input('data');

        Log::info('Paystack webhook processing', [
            'event'     => $event,
            'reference' => $data['reference'] ?? null,
            'user_id'   => $matchedUser->id
        ]);

        if ($event === 'charge.success') {
            $reference = $data['reference'];

            // Find pending transaction
            $transaction = DB::table('transactions')
                ->where('checkout_id', $reference)
                ->where('status', 0)
                ->first();

            if ($transaction) {
                $customer = Customer::find($transaction->user_id);

                if ($customer) {
                    CustomHelper::rechargeUser(
                        $customer,
                        $transaction->package_id,
                        $transaction->created_by,
                        $reference
                    );

                    DB::table('transactions')
                        ->where('checkout_id', $reference)
                        ->update(['status' => 1, 'updated_at' => now()]);

                    Log::info('Paystack webhook: Payment activated', [
                        'reference'   => $reference,
                        'customer_id' => $customer->id
                    ]);
                }
            } else {
                Log::info('Paystack webhook: Transaction not found or already processed', [
                    'reference' => $reference
                ]);
            }
        }

        return response()->json(['status' => 'success']);
    }

    // ==========================================
    // QR CODE PAYMENT METHODS
    // ==========================================

    /**
     * Generate QR code for payment
     */
    public function generatePaymentQR(Request $request)
    {
        $rules = [
            'nas_ip'      => 'required',
            'mac_address' => 'required',
            'device_type' => 'nullable|string|max:50',
            'device_name' => 'nullable|string|max:100',
            'package_id'  => 'nullable|exists:packages,id'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        // Cancel any existing pending sessions for this device
        QrPaymentSession::where('device_mac', $request->mac_address)
            ->where('created_by', $router->created_by)
            ->whereIn('status', ['pending', 'scanned'])
            ->update(['status' => 'cancelled']);

        // Create new QR session
        $session = QrPaymentSession::create([
            'session_token' => QrPaymentSession::generateToken(),
            'device_mac'    => $request->mac_address,
            'device_type'   => $request->device_type ?? 'unknown',
            'device_name'   => $request->device_name ?? 'Device',
            'nas_ip'        => $request->nas_ip,
            'router_id'     => $router->id,
            'package_id'    => $request->package_id,
            'created_by'    => $router->created_by,
            'status'        => 'pending',
            'expires_at'    => now()->addMinutes(10),
            'metadata'      => [
                'user_agent'          => $request->userAgent(),
                'ip'                  => $request->ip(),
                'created_at_timestamp' => now()->timestamp
            ]
        ]);

        // Generate QR code URL
        $qrUrl = route('captive.scanPayment', ['token' => $session->session_token]);

        // Generate QR code image
        try {
            $options = new QROptions([
                'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
                'eccLevel'     => QRCode::ECC_M,
                'scale'        => 8,
                'imageBase64'  => true,
                'addQuietzone' => true,
                'quietzoneSize' => 2,
            ]);

            $qrCode = (new QRCode($options))->render($qrUrl);
        } catch (\Exception $e) {
            Log::error('QR Code generation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate QR code'
            ]);
        }

        return response()->json([
            'success'       => true,
            'session_token' => $session->session_token,
            'qr_url'        => $qrUrl,
            'qr_image'      => $qrCode,
            'expires_at'    => $session->expires_at->toIso8601String(),
            'expires_in'    => 600,
            'device_type'   => $session->device_type
        ]);
    }

    /**
     * Page shown when QR is scanned by phone
     */
    public function scanPayment(Request $request, $token)
    {
        $session = QrPaymentSession::where('session_token', $token)
            ->with(['router', 'package'])
            ->first();

        if (!$session) {
            return view('captive.qr-error', [
                'error'   => 'Invalid QR Code',
                'message' => 'This QR code is not valid or has been cancelled.'
            ]);
        }

        if ($session->isExpired()) {
            return view('captive.qr-error', [
                'error'   => 'QR Code Expired',
                'message' => 'This QR code has expired. Please generate a new one on your device.'
            ]);
        }

        if ($session->status === 'completed') {
            return view('captive.qr-success', [
                'message' => 'This payment has already been completed. The device should now be connected.'
            ]);
        }

        // Mark session as scanned
        if ($session->status === 'pending') {
            $session->update([
                'status'     => 'scanned',
                'scanned_at' => now(),
                'payer_mac'  => $request->input('mac')
            ]);
        }

        // Get available packages
        $packageIds = RouterPackage::where('router_id', $session->router_id)->pluck('package_id');
        $packages = Package::with('bandwidth')
            ->whereIn('id', $packageIds)
            ->where('created_by', $session->created_by)
            ->where('type', 'Hotspot')
            ->orderBy('price')
            ->get();

        $company = User::find($session->created_by);

        $branding = \App\Models\CaptivePortalBranding::where('created_by', $session->created_by)
            ->where('is_active', true)
            ->first();

        if (!$branding) {
            $branding = \App\Models\CaptivePortalBranding::getDefaults($session->created_by);
        }

        // Get enabled gateways
        $enabledGateways = PaymentGatewayFactory::getEnabledHotspotGateways($session->created_by);
        $paystackPublicKey = $enabledGateways['paystack']['public_key'] ?? null;

        return view('captive.qr-payment', compact(
            'session',
            'packages',
            'company',
            'branding',
            'enabledGateways',
            'paystackPublicKey'
        ));
    }

    /**
     * Process payment from scanned QR (M-Pesa)
     */
    public function processQRPayment(Request $request)
    {
        $rules = [
            'session_token' => 'required|string',
            'package_id'    => 'required|integer',
            'phone_number'  => 'required|string'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $session = QrPaymentSession::where('session_token', $request->session_token)
            ->with('router')
            ->first();

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found']);
        }

        if (!$session->isValid()) {
            return response()->json(['success' => false, 'message' => 'Session expired or invalid']);
        }

        $router = $session->router;
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        $package = Package::with('bandwidth')
            ->where('id', $request->package_id)
            ->where('created_by', $session->created_by)
            ->where('type', 'Hotspot')
            ->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Package not found']);
        }

        // Format phone number
        $phone = $this->formatKenyanPhone($request->phone_number);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'Invalid phone number format']);
        }

        // Create or update customer for the TARGET device (the one showing QR)
        $customer = Customer::where('username', $session->device_mac)
            ->where('created_by', $session->created_by)
            ->first();

        if ($customer) {
            $customer->update([
                'fullname'     => $phone,
                'contact'      => $phone,
                'package'      => $package->name_plan,
                'package_id'   => $package->id,
                'is_active'    => 1,
                'auto_renewal' => 1
            ]);
        } else {
            $customer = Customer::create([
                'mac_address'  => $session->device_mac,
                'fullname'     => $phone,
                'username'     => $session->device_mac,
                'password'     => $session->device_mac,
                'contact'      => $phone,
                'created_by'   => $session->created_by,
                'service'      => 'Hotspot',
                'auto_renewal' => 1,
                'is_active'    => 1,
                'package'      => $package->name_plan,
                'package_id'   => $package->id,
                'account'      => strtoupper(bin2hex(random_bytes(5)))
            ]);
        }

        // Update session status
        $session->update([
            'status'      => 'processing',
            'payer_phone' => $phone,
            'package_id'  => $package->id
        ]);

        // Initiate M-Pesa STK Push
        $mpesaResponse = CustomHelper::fastInitiateSTKPush(
            $session->device_mac,
            $phone,
            $package->price,
            $session->created_by,
            'Hotspot'
        );

        $mpesaResponse = (array) $mpesaResponse;
        $checkoutRequestID = $mpesaResponse['CheckoutRequestID'] ?? null;

        if ($checkoutRequestID) {
            // Store transaction
            DB::table('transactions')->insert([
                'user_id'     => $customer->id,
                'site'        => $router->ip_address,
                'checkout_id' => $checkoutRequestID,
                'status'      => 0,
                'gateway'     => 'MPesa',
                'package_id'  => $package->id,
                'category'    => 'Hotspot',
                'date'        => now(),
                'created_by'  => $session->created_by,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // Update session with checkout ID
            $session->update(['checkout_request_id' => $checkoutRequestID]);

            return response()->json([
                'success'           => true,
                'message'           => 'Payment request sent to ' . $this->maskPhone($phone),
                'checkoutRequestID' => $checkoutRequestID,
                'session_token'     => $session->session_token,
                'customer_id'       => $customer->id
            ]);
        }

        // Reset session status if payment initiation failed
        $session->update(['status' => 'scanned']);

        return response()->json([
            'success' => false,
            'message' => 'Failed to initiate payment. Please try again.'
        ]);
    }

    /**
     * Query M-Pesa payment status for QR payment
     */
    public function queryQRPayment(Request $request)
    {
        $rules = [
            'session_token'       => 'required|string',
            'checkout_request_id' => 'required|string'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $session = QrPaymentSession::where('session_token', $request->session_token)
            ->where('checkout_request_id', $request->checkout_request_id)
            ->first();

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found']);
        }

        // Query M-Pesa status
        $mpesaStatus = CustomHelper::fastMpesaQuery(
            $request->checkout_request_id,
            $session->created_by,
            'Hotspot'
        );

        $mpesaStatus = (array) $mpesaStatus;
        Log::info("QR Payment M-Pesa Query Response:", $mpesaStatus);

        $ResultCode = $mpesaStatus['ResultCode'] ?? null;
        $ResultDesc = $mpesaStatus['ResultDesc'] ?? 'Unknown error';

        if ($ResultCode === "0") {
            // Payment successful - activate the device
            $customer = Customer::where('username', $session->device_mac)
                ->where('created_by', $session->created_by)
                ->first();

            if ($customer) {
                CustomHelper::rechargeUser($customer, $session->package_id, $session->created_by, $request->checkout_request_id);
            }

            // Update session as completed
            $session->update([
                'status'       => 'completed',
                'completed_at' => now()
            ]);

            return response()->json([
                'success'    => true,
                'message'    => 'Payment successful! The device is now connected.',
                'ResultCode' => $ResultCode,
                'ResultDesc' => 'Payment completed successfully',
                'device_mac' => $session->device_mac,
                'completed'  => true
            ]);
        }

        // Handle specific error codes
        $errorMessages = [
            '1'    => 'Insufficient balance',
            '1032' => 'Request cancelled by user',
            '1037' => 'Timeout waiting for user input',
            '2001' => 'Wrong PIN entered',
            '1001' => 'Unable to process request'
        ];

        $friendlyMessage = $errorMessages[$ResultCode] ?? $ResultDesc;

        return response()->json([
            'success'    => false,
            'message'    => $friendlyMessage,
            'ResultCode' => $ResultCode,
            'ResultDesc' => $ResultDesc,
            'completed'  => false
        ]);
    }

    /**
     * Check QR session status (polled by the device showing QR)
     */
    public function checkQRSessionStatus(Request $request)
    {
        $rules = [
            'session_token' => 'required|string'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first(), 'status' => 'error']);
        }

        $session = QrPaymentSession::where('session_token', $request->session_token)->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found',
                'status'  => 'invalid'
            ]);
        }

        $response = [
            'success'           => true,
            'status'            => $session->status,
            'is_expired'        => $session->isExpired(),
            'expires_at'        => $session->expires_at->toIso8601String(),
            'seconds_remaining' => max(0, $session->expires_at->diffInSeconds(now(), false) * -1)
        ];

        switch ($session->status) {
            case 'pending':
                $response['message'] = 'Waiting for QR code to be scanned...';
                break;
            case 'scanned':
                $response['message'] = 'QR code scanned! Waiting for payment...';
                break;
            case 'processing':
                $response['message'] = 'Payment in progress...';
                break;
            case 'completed':
                $response['message'] = 'Payment successful! Connecting device...';
                $response['should_login'] = true;
                break;
            case 'expired':
            case 'cancelled':
                $response['message'] = 'Session expired or cancelled';
                $response['is_expired'] = true;
                break;
        }

        if ($session->isExpired() && $session->status !== 'completed') {
            $response['status'] = 'expired';
            $response['message'] = 'QR code has expired';
            $response['is_expired'] = true;
        }

        return response()->json($response);
    }

    // ==========================================
    // DEVICE (TV) PAYMENT METHODS
    // ==========================================

    /**
     * Pay for another device (TV, etc) from phone
     */
    public function payForDevice(Request $request)
    {
        $rules = [
            'nas_ip'       => 'required',
            'package_id'   => 'required|integer',
            'phone_number' => 'required',
            'device_mac'   => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        $package = Package::where('id', $request->package_id)
            ->where('created_by', $router->created_by)
            ->where('type', 'Hotspot')
            ->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Package not found']);
        }

        // Normalize MAC
        $mac = CustomHelper::normalizeMac($request->device_mac);
        if (strlen(preg_replace('/[^A-F0-9]/i', '', $mac)) !== 12) {
            return response()->json(['success' => false, 'message' => 'Invalid MAC address format']);
        }

        // Format phone
        $phone = $this->formatKenyanPhone($request->phone_number);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'Invalid phone number']);
        }

        // Create or update customer for the device
        $customer = Customer::where('mac_address', $mac)
            ->where('created_by', $router->created_by)
            ->first();

        if ($customer) {
            $customer->update([
                'contact'    => $phone,
                'package'    => $package->name_plan,
                'package_id' => $package->id,
                'is_active'  => 1,
            ]);
        } else {
            $customer = Customer::create([
                'mac_address'  => $mac,
                'fullname'     => 'TV/Device - ' . substr($mac, -8),
                'username'     => $mac,
                'password'     => $mac,
                'contact'      => $phone,
                'created_by'   => $router->created_by,
                'service'      => 'Hotspot',
                'auto_renewal' => 1,
                'is_active'    => 1,
                'package'      => $package->name_plan,
                'package_id'   => $package->id,
                'account'      => 'TV-' . strtoupper(bin2hex(random_bytes(4))),
            ]);
        }

        // Initiate STK Push
        $mpesaResponse = CustomHelper::fastInitiateSTKPush(
            $mac,
            $phone,
            $package->price,
            $router->created_by,
            'Hotspot'
        );

        $mpesaResponse = (array) $mpesaResponse;
        $checkoutRequestID = $mpesaResponse['CheckoutRequestID'] ?? null;

        if ($checkoutRequestID) {
            DB::table('transactions')->insert([
                'user_id'     => $customer->id,
                'site'        => $router->ip_address,
                'checkout_id' => $checkoutRequestID,
                'status'      => 0,
                'gateway'     => 'MPesa',
                'package_id'  => $package->id,
                'category'    => 'Hotspot-TV',
                'date'        => now(),
                'created_by'  => $router->created_by,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            return response()->json([
                'success'           => true,
                'message'           => 'Payment request sent',
                'checkoutRequestID' => $checkoutRequestID,
                'customer_id'       => $customer->id,
                'device_mac'        => $mac
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $mpesaResponse['errorMessage'] ?? 'Failed to initiate payment'
        ]);
    }

/**
 * Login using Receipt Number or M-Pesa Code
 */
public function loginWithReceipt(Request $request)
{
    $rules = [
        'nas_ip'       => 'required',
        'receipt_code' => 'required|string|min:8|max:20',
        'mac_address'  => 'required'
    ];

    $validator = \Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
    }

    $router = Router::where('ip_address', $request->nas_ip)->first();
    if (!$router) {
        return response()->json(['success' => false, 'message' => 'Router not found']);
    }

    $receiptCode = strtoupper(trim($request->receipt_code));

    // Search in transactions table for the receipt/mpesa code
    $transaction = DB::table('transactions')
        ->where('created_by', $router->created_by)
        ->where('status', 1) // Only successful payments
        ->where(function($q) use ($receiptCode) {
            $q->where('mpesa_code', $receiptCode)
              ->orWhere('checkout_id', $receiptCode);
        })
        ->orderBy('created_at', 'desc')
        ->first();

    if (!$transaction) {
        // Also check MpesaTransaction table
        $mpesaTx = \App\Models\MpesaTransaction::where('TransID', $receiptCode)
            ->where('created_by', $router->created_by)
            ->where('status', true)
            ->first();

        if (!$mpesaTx) {
            return response()->json([
                'success' => false,
                'message' => 'Receipt code not found or payment not completed'
            ]);
        }

        // Find customer from MpesaTransaction
        $customer = Customer::where('account', $mpesaTx->customer)
            ->where('created_by', $router->created_by)
            ->first();

        if (!$customer) {
            $customer = Customer::where('contact', $mpesaTx->MSISDN)
                ->where('created_by', $router->created_by)
                ->first();
        }
    } else {
        // Find customer from transaction
        $customer = Customer::find($transaction->user_id);
    }

    if (!$customer) {
        return response()->json([
            'success' => false,
            'message' => 'No account found for this receipt'
        ]);
    }

    // Check if subscription is still active
    if ($customer->status !== 'on' || !$customer->expiry || Carbon::parse($customer->expiry)->isPast()) {
        return response()->json([
            'success' => false,
            'message' => 'Subscription has expired. Please purchase a new package.'
        ]);
    }

    // Update customer MAC address if different
    if ($customer->mac_address !== $request->mac_address) {
        $customer->mac_address = $request->mac_address;
        $customer->username = $request->mac_address;
        $customer->password = $request->mac_address;
        $customer->save();

        // Refresh RADIUS
        CustomHelper::refreshCustomerInRadius($customer);
    }

    return response()->json([
        'success' => true,
        'message' => 'Login successful! Connecting...',
        'expiry' => Carbon::parse($customer->expiry)->format('M d, Y H:i'),
        'package' => $customer->package
    ]);
}

    /**
     * Query payment status and activate device
     */
    public function queryDevicePayment(Request $request)
    {
        $rules = [
            'checkout_id' => 'required',
            'device_mac'  => 'required',
            'nas_ip'      => 'required',
            'package_id'  => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        $mac = CustomHelper::normalizeMac($request->device_mac);

        // Query M-Pesa
        $mpesaStatus = CustomHelper::fastMpesaQuery(
            $request->checkout_id,
            $router->created_by,
            'Hotspot'
        );

        $mpesaStatus = (array) $mpesaStatus;
        $ResultCode = $mpesaStatus['ResultCode'] ?? null;
        $ResultDesc = $mpesaStatus['ResultDesc'] ?? 'Unknown error';

        Log::info("Device Payment Query - MAC: $mac, ResultCode: $ResultCode, ResultDesc: $ResultDesc");

        if ($ResultCode === "0") {
            // Payment successful!
            $customer = Customer::where('mac_address', $mac)
                ->where('created_by', $router->created_by)
                ->first();

            if (!$customer) {
                return response()->json([
                    'success'    => false,
                    'message'    => 'Customer not found',
                    'ResultCode' => $ResultCode
                ]);
            }

            // Add to RADIUS
            CustomHelper::rechargeUser(
                $customer,
                $request->package_id,
                $router->created_by,
                $request->checkout_id
            );

            // Add IP Binding (bypasses captive portal - TV connects immediately!)
            $bindingResult = CustomHelper::addHotspotBinding($request->nas_ip, $mac, $customer);

            Log::info("IP Binding result for $mac: " . json_encode($bindingResult));

            // Update transaction status
            DB::table('transactions')
                ->where('checkout_id', $request->checkout_id)
                ->update(['status' => 1, 'updated_at' => now()]);

            return response()->json([
                'success'    => true,
                'message'    => 'Payment successful! Your TV/Device is now connected.',
                'ResultCode' => $ResultCode,
                'ResultDesc' => 'Payment successful',
                'binding'    => $bindingResult,
                'expiry'     => $customer->expiry
            ]);
        }

        // Handle error codes
        $errorMessages = [
            '1'    => 'Insufficient M-Pesa balance',
            '1032' => 'Request cancelled by user',
            '1037' => 'Timeout - no response',
            '2001' => 'Wrong PIN entered',
            '1001' => 'Unable to process request',
        ];

        $friendlyMessage = $errorMessages[$ResultCode] ?? $ResultDesc;

        return response()->json([
            'success'    => false,
            'message'    => $friendlyMessage,
            'ResultCode' => $ResultCode,
            'ResultDesc' => $ResultDesc
        ]);
    }

    // ==========================================
    // SUBSCRIPTION SHARING METHODS
    // ==========================================

    /**
     * Generate subscription sharing link/QR
     */
    public function generateShareLink(Request $request)
    {
        $rules = [
            'nas_ip'      => 'required',
            'mac_address' => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        // Find customer with active subscription
        $customer = Customer::where('username', $request->mac_address)
            ->where('created_by', $router->created_by)
            ->where('status', 'on')
            ->whereNotNull('expiry')
            ->where('expiry', '>', now())
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscription found on this device'
            ]);
        }

        // Check sharing limits
        $package = Package::find($customer->package_id);
        $maxDevices = $package->shared_users ?? 1;

        $linkedCount = SubscriptionDeviceLink::where('primary_customer_id', $customer->id)
            ->where('is_active', true)
            ->count();

        if ($linkedCount >= ($maxDevices - 1)) {
            return response()->json([
                'success' => false,
                'message' => "Maximum of {$maxDevices} devices allowed. You have reached the limit."
            ]);
        }

        // Generate share URL
        $linkToken = SubscriptionDeviceLink::generateLinkToken();
        $shareUrl = route('captive.joinSubscription', ['token' => $linkToken, 'customer' => $customer->id]);

        // Generate QR code
        try {
            $options = new QROptions([
                'outputType'  => QRCode::OUTPUT_IMAGE_PNG,
                'eccLevel'    => QRCode::ECC_M,
                'scale'       => 8,
                'imageBase64' => true,
            ]);

            $qrCode = (new QRCode($options))->render($shareUrl);
        } catch (\Exception $e) {
            Log::error('Share QR generation failed: ' . $e->getMessage());
            $qrCode = null;
        }

        return response()->json([
            'success'             => true,
            'share_url'           => $shareUrl,
            'share_token'         => $linkToken,
            'qr_image'            => $qrCode,
            'expires_in'          => 300,
            'current_devices'     => $linkedCount + 1,
            'max_devices'         => $maxDevices,
            'subscription_expiry' => $customer->expiry
        ]);
    }

    /**
     * Join an existing subscription (from another device)
     */
    public function joinSubscription(Request $request, $token, $customerId)
    {
        $primaryCustomer = Customer::where('id', $customerId)
            ->where('status', 'on')
            ->whereNotNull('expiry')
            ->where('expiry', '>', now())
            ->first();

        if (!$primaryCustomer) {
            return view('captive.qr-error', [
                'error'   => 'Subscription Not Found',
                'message' => 'The subscription you are trying to join is no longer active or has expired.'
            ]);
        }

        $branding = \App\Models\CaptivePortalBranding::where('created_by', $primaryCustomer->created_by)
            ->where('is_active', true)
            ->first();

        if (!$branding) {
            $branding = \App\Models\CaptivePortalBranding::getDefaults($primaryCustomer->created_by);
        }

        $package = Package::find($primaryCustomer->package_id);
        $company = User::find($primaryCustomer->created_by);

        // Get router info for NAS IP
        $router = Router::where('created_by', $primaryCustomer->created_by)->first();

        return view('captive.join-subscription', compact(
            'primaryCustomer',
            'package',
            'token',
            'branding',
            'company',
            'router'
        ));
    }

    /**
     * Process joining a subscription
     */
    public function processJoinSubscription(Request $request)
    {
        $rules = [
            'token'               => 'required|string',
            'primary_customer_id' => 'required|integer',
            'mac_address'         => 'required|string',
            'nas_ip'              => 'required|string'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $primaryCustomer = Customer::find($request->primary_customer_id);
        if (!$primaryCustomer || $primaryCustomer->status !== 'on' || $primaryCustomer->expiry < now()) {
            return response()->json(['success' => false, 'message' => 'Primary subscription is not active']);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        // Check device limits
        $package = Package::find($primaryCustomer->package_id);
        $maxDevices = $package->shared_users ?? 1;

        $linkedCount = SubscriptionDeviceLink::where('primary_customer_id', $primaryCustomer->id)
            ->where('is_active', true)
            ->count();

        if ($linkedCount >= ($maxDevices - 1)) {
            return response()->json(['success' => false, 'message' => 'Maximum devices limit reached']);
        }

        // Check if this device is already linked
        $existingLink = SubscriptionDeviceLink::whereHas('linkedCustomer', function ($q) use ($request) {
            $q->where('username', $request->mac_address);
        })->where('is_active', true)->first();

        if ($existingLink) {
            return response()->json(['success' => false, 'message' => 'This device is already linked to a subscription']);
        }

        // Create or update linked customer
        $linkedCustomer = Customer::where('username', $request->mac_address)
            ->where('created_by', $primaryCustomer->created_by)
            ->first();

        if (!$linkedCustomer) {
            $linkedCustomer = Customer::create([
                'mac_address'  => $request->mac_address,
                'fullname'     => 'Linked Device - ' . substr($request->mac_address, -6),
                'username'     => $request->mac_address,
                'password'     => $request->mac_address,
                'contact'      => $primaryCustomer->contact,
                'created_by'   => $primaryCustomer->created_by,
                'service'      => 'Hotspot',
                'is_active'    => 1,
                'package'      => $primaryCustomer->package,
                'package_id'   => $primaryCustomer->package_id,
                'expiry'       => $primaryCustomer->expiry,
                'status'       => 'on',
                'account'      => strtoupper(bin2hex(random_bytes(5)))
            ]);
        } else {
            $linkedCustomer->update([
                'package'    => $primaryCustomer->package,
                'package_id' => $primaryCustomer->package_id,
                'expiry'     => $primaryCustomer->expiry,
                'status'     => 'on',
                'is_active'  => 1
            ]);
        }

        // Create device link record
        SubscriptionDeviceLink::create([
            'primary_customer_id' => $primaryCustomer->id,
            'linked_customer_id'  => $linkedCustomer->id,
            'link_token'          => $request->token,
            'is_active'           => true,
            'created_by'          => $primaryCustomer->created_by,
            'linked_at'           => now(),
            'expires_at'          => $primaryCustomer->expiry
        ]);

        // Setup RADIUS for linked device
        CustomHelper::refreshCustomerInRadius($linkedCustomer);

        return response()->json([
            'success'      => true,
            'message'      => 'Device linked successfully! You can now connect to the internet.',
            'should_login' => true,
            'expiry'       => $primaryCustomer->expiry->format('M d, Y H:i')
        ]);
    }

    // ==========================================
    // VOUCHER METHODS
    // ==========================================

    /**
     * Redeem a voucher code
     */
    public function reedemVoucher(Request $request)
    {
        $rules = [
            'nas_ip'       => 'required',
            'phone_number' => 'required',
            'code'         => 'required',
            'cookie'       => 'required',
            'mac_address'  => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        $router = Router::where('ip_address', $request->nas_ip)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'NAS not found']);
        }

        $voucher = Voucher::where('code', $request->code)
            ->where('created_by', $router->created_by)
            ->first();

        if (!$voucher) {
            return response()->json(['success' => false, 'message' => 'Voucher code not found']);
        }

        if ($voucher->status === true) {
            return response()->json(['success' => false, 'message' => 'Voucher already used']);
        }

        $package = Package::with('bandwidth')
            ->where('id', $voucher->package_id)
            ->where('created_by', $router->created_by)
            ->where('type', 'Hotspot')
            ->first();

        if (!$package) {
            return response()->json(['success' => false, 'message' => 'Package not found']);
        }

        $user = User::find($router->created_by);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'ISP not found']);
        }

        // Format phone
        $phone = $this->formatKenyanPhone($request->phone_number);

        // Create or update customer
        $customer = Customer::where('fullname', $phone)
            ->where('mac_address', $request->mac_address)
            ->first();

        if ($customer) {
            $customer->fullname     = $phone ?? $customer->fullname;
            $customer->contact      = $phone;
            $customer->package      = $package->name_plan;
            $customer->package_id   = $package->id;
            $customer->is_active    = 1;
            $customer->auto_renewal = 1;
            $customer->account      = $request->cookie ?? $customer->account;
            $customer->save();
        } else {
            $customer = new Customer();
            $customer->fullname     = $phone;
            $customer->username     = $request->mac_address;
            $customer->account      = $request->cookie;
            $customer->password     = $request->mac_address;
            $customer->contact      = $phone;
            $customer->created_by   = $router->created_by;
            $customer->service      = 'Hotspot';
            $customer->auto_renewal = 1;
            $customer->is_active    = 1;
            $customer->mac_address  = $request->mac_address;
            $customer->package      = $package->name_plan;
            $customer->package_id   = $package->id;
            $customer->save();
        }

        // Calculate time limit
        $timeLimit = match ($package->validity_unit) {
            'Minutes' => $package->validity * 60,
            'Hours'   => $package->validity * 3600,
            'Days'    => $package->validity * 86400,
            'Months'  => $package->validity * 2592000,
            default   => 0,
        };

        $expiry = Carbon::now()->addSeconds($timeLimit);
        $customer->expiry = $expiry->toDateTimeString();
        $customer->status = 'on';
        $customer->save();

        // Setup RADIUS
        $groupName = 'package_' . $package->id;
        $bandwidth = Bandwidth::where('package_id', $package->id)->first();

        if ($customer->is_override) {
            $MikroRate = "{$customer->override_download}{$customer->override_download_unit}/{$customer->override_upload}{$customer->override_upload_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
        }

        DB::table('radcheck')->where('username', $customer->username)->where('created_by', $router->created_by)->delete();
        DB::table('radreply')->where('username', $customer->username)->where('created_by', $router->created_by)->delete();
        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $router->created_by)->delete();

        DB::table('radcheck')->insert([
            'username'   => $customer->username,
            'attribute'  => 'Cleartext-Password',
            'op'         => ':=',
            'value'      => $customer->password,
            'created_by' => $router->created_by,
        ]);

        DB::table('radreply')->insert([
            'username'   => $customer->username,
            'attribute'  => 'Mikrotik-Rate-Limit',
            'op'         => ':=',
            'value'      => $MikroRate,
            'created_by' => $router->created_by,
        ]);

        DB::table('radusergroup')->insert([
            'username'   => $customer->username,
            'groupname'  => $groupName,
            'priority'   => 1,
            'created_by' => $router->created_by,
        ]);

        // Calculate new expiry
        $baseTime = Carbon::now();
        if ($package->validity_unit === 'Months') {
            $newExpiry = ($customer->status === 'off' || Carbon::now()->gt($baseTime))
                ? Carbon::now()->addMonths($package->validity)
                : $baseTime->copy()->addMonths($package->validity);
        } else {
            $baseTime = ($customer->status === 'off' || Carbon::now()->gt($baseTime))
                ? Carbon::now()
                : $baseTime;
            $newExpiry = $baseTime->copy()->addSeconds($timeLimit);
        }

        $customer->expiry = $newExpiry->toDateTimeString();
        $customer->status = 'on';
        $customer->save();

        // Mark voucher as used
        $voucher->status = true;
        $voucher->used_by = $request->mac_address;
        $voucher->save();

        return response()->json([
            'success' => true,
            'message' => 'Voucher redeemed successfully',
        ]);
    }

    // ==========================================
    // CHECK PAID / SESSION METHODS
    // ==========================================

    /**
     * Check if user has already paid (cookie-based)
     */
    public function checkPaid(Request $request)
    {
        $rules = [
            'nas_ip'      => 'required',
            'cookie'      => 'required',
            'mac_address' => 'required'
        ];

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'code'    => '0'
            ]);
        }

        $nasIp = $request->nas_ip;
        $cookie = $request->cookie;
        $macAddress = $request->mac_address;

        $router = Router::where('ip_address', $nasIp)->first();
        if (!$router) {
            return response()->json([
                'success' => false,
                'message' => 'Router not found',
                'code'    => '0'
            ]);
        }

        $createdBy = $router->created_by;

        // Find customer by cookie
        $customer = Customer::where('account', $cookie)
            ->where('status', 'on')
            ->where('created_by', $createdBy)
            ->whereNotNull('expiry')
            ->where('service', 'Hotspot')
            ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'No User Account Found',
                'code'    => '0'
            ]);
        }

        $package = Package::with('bandwidth')
            ->where('name_plan', $customer->package)
            ->where('created_by', $router->created_by)
            ->where('type', 'Hotspot')
            ->first();

        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found',
                'code'    => '0'
            ]);
        }

        // Check for active session
        $activeSession = DB::table('radacct')
            ->where('username', $customer->username)
            ->where('created_by', $customer->created_by)
            ->where('nasipaddress', $nasIp)
            ->whereNull('acctstoptime')
            ->orderBy('acctstarttime', 'desc')
            ->first();

        if ($activeSession) {
            $nasObj = DB::table('nas')->where('nasname', $activeSession->nasipaddress)->first();

            if ($nasObj) {
                $attributes = [
                    'acctSessionID'   => $activeSession->acctsessionid,
                    'framedIPAddress' => $activeSession->framedipaddress,
                ];
                CustomHelper::kickOutUsersByRadius($nasObj, $customer, $attributes);
            } else {
                Log::warning("NAS not found for IP: {$activeSession->nasipaddress}");
            }
        }

        // Setup RADIUS
        $radiusGroup = 'package_' . $package->id;
        $bandwidth = $package->bandwidth;
        $shared = $package->shared_users;

        $down = $this->convertBandwidth($bandwidth->rate_down, $bandwidth->rate_down_unit);
        $up = $this->convertBandwidth($bandwidth->rate_up, $bandwidth->rate_up_unit);

        if ($customer->is_override) {
            $MikroRate = "{$customer->override_download}{$customer->override_download_unit}/{$customer->override_upload}{$customer->override_upload_unit}";
        } else {
            $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
        }

        // Check if MAC matches
        if ($customer->mac_address == $macAddress) {
            DB::table('radcheck')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
            DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
            DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $createdBy)->delete();

            DB::beginTransaction();
            try {
                DB::table('radcheck')->insert([
                    'username'   => $customer->username,
                    'attribute'  => 'Cleartext-Password',
                    'op'         => ':=',
                    'value'      => $customer->password,
                    'created_by' => $createdBy,
                ]);

                DB::table('radreply')->insert([
                    'username'   => $customer->username,
                    'attribute'  => 'Mikrotik-Rate-Limit',
                    'op'         => ':=',
                    'value'      => $MikroRate,
                    'created_by' => $createdBy,
                ]);

                DB::table('radusergroup')->insert([
                    'username'   => $customer->username,
                    'groupname'  => $radiusGroup,
                    'priority'   => 1,
                    'created_by' => $createdBy,
                ]);

                CustomHelper::refreshCustomerInRadius($customer);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Active User Account Found. Syncing Mac',
                    'code'    => '1'
                ]);
            } catch (\Exception $e) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Error syncing MAC address: ' . $e->getMessage(),
                    'code'    => '0'
                ]);
            }
        }

        // MAC doesn't match - update customer
        $customer->mac_address = $request->mac_address;
        $customer->username    = $request->mac_address;
        $customer->password    = $request->mac_address;
        $customer->save();

        DB::beginTransaction();
        try {
            DB::table('radcheck')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
            DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
            DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $createdBy)->delete();

            DB::table('radcheck')->insert([
                'username'   => $customer->username,
                'attribute'  => 'Cleartext-Password',
                'op'         => ':=',
                'value'      => $customer->password,
                'created_by' => $createdBy,
            ]);

            DB::table('radreply')->insert([
                'username'   => $customer->username,
                'attribute'  => 'Mikrotik-Rate-Limit',
                'op'         => ':=',
                'value'      => $MikroRate,
                'created_by' => $createdBy,
            ]);

            DB::table('radusergroup')->insert([
                'username'   => $customer->username,
                'groupname'  => $radiusGroup,
                'priority'   => 1,
                'created_by' => $createdBy,
            ]);

            CustomHelper::refreshCustomerInRadius($customer);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Active User Account Found. Syncing Mac',
                'code'    => '2'
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error syncing MAC address: ' . $e->getMessage(),
                'code'    => '0'
            ]);
        }
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Format Kenyan phone number to 254 format
     */
    private function formatKenyanPhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);
        $phone = ltrim($phone, '+');

        if (substr($phone, 0, 1) === '0') {
            $phone = '254' . substr($phone, 1);
        } elseif (substr($phone, 0, 1) === '7') {
            $phone = '254' . $phone;
        } elseif (substr($phone, 0, 1) === '1') {
            $phone = '254' . $phone;
        }

        // Validate format
        if (!preg_match('/^254[17]\d{8}$/', $phone)) {
            return null;
        }

        return $phone;
    }

    /**
     * Mask phone number for display
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) >= 9) {
            return substr($phone, 0, 6) . '***' . substr($phone, -2);
        }
        return $phone;
    }

    /**
     * Convert bandwidth to bits
     */
    private function convertBandwidth($rate, $unit): int
    {
        $multipliers = ['K' => 1000, 'M' => 1000000, 'G' => 1000000000];
        return isset($multipliers[$unit]) ? ($rate * $multipliers[$unit]) : $rate;
    }

    /**
     * Convert data limit to bytes
     */
    private function convertDataLimit($data, $unit): int
    {
        $multipliers = [
            'MB' => 1048576,
            'GB' => 1073741824,
            'TB' => 1099511627776
        ];
        return isset($multipliers[$unit]) ? ($data * $multipliers[$unit]) : 0;
    }

}