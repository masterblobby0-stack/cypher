<?php
// app/Http/Controllers/CheckoutController.php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\CustomerCheckoutToken;
use App\Models\User;
use App\Helpers\CustomHelper;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Carbon\Carbon;

class CheckoutController extends Controller
{
    /**
     * Show the checkout page
     */
    public function show($token)
    {
        $checkoutToken = CustomerCheckoutToken::where('token', $token)
            ->where('is_active', true)
            ->with(['customer', 'creator'])
            ->first();

        if (!$checkoutToken) {
            return view('checkout.invalid');
        }

        $customer = $checkoutToken->customer;
        
        if (!$customer || !$customer->is_active) {
            return view('checkout.inactive', compact('checkoutToken'));
        }

        $isp = User::find($customer->created_by);
        $settings = DB::table('settings')
            ->where('created_by', $customer->created_by)
            ->pluck('value', 'name')
            ->toArray();

        // Get package info
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        // Calculate amounts
        $packagePrice = (int)($package->price ?? 0);
        $balance = (int)($customer->balance ?? 0);
        $charges = (int)($customer->charges ?? 0);
        $effectiveBalance = $balance - $charges;
        
        // Amount needed to renew
        $renewalAmount = max(0, $packagePrice - max(0, $effectiveBalance));
        
        // Check if expired
        $isExpired = $customer->status === 'off' || 
                     ($customer->expiry && Carbon::parse($customer->expiry)->isPast());

        // Get enabled payment gateways
        $enabledGateways = PaymentGatewayFactory::getEnabledHotspotGateways($customer->created_by);
        
        // Get Paystack public key if enabled
        $paystackPublicKey = $enabledGateways['paystack']['public_key'] ?? null;

        // Get branding
        $branding = $this->getBranding($customer->created_by, $settings);

        return view('checkout.index', compact(
            'checkoutToken',
            'customer',
            'isp',
            'settings',
            'package',
            'packagePrice',
            'balance',
            'charges',
            'effectiveBalance',
            'renewalAmount',
            'isExpired',
            'enabledGateways',
            'paystackPublicKey',
            'branding'
        ));
    }

    /**
     * Get branding settings
     */
    private function getBranding($createdBy, $settings)
    {
        return [
            'company_name' => $settings['company_name'] ?? 'Internet Service',
            'company_logo' => $settings['company_logo'] ?? null,
            'company_favicon' => $settings['company_favicon'] ?? null,
            'company_telephone' => $settings['company_telephone'] ?? null,
            'primary_color' => $settings['primary_color'] ?? '#6366f1',
            'accent_color' => $settings['accent_color'] ?? '#8b5cf6',
        ];
    }

    /**
     * Initiate M-Pesa STK Push
     */
    public function initiateMpesa(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'purpose' => 'required|in:renewal,deposit,charges',
        ]);

        // Rate limiting - 5 attempts per minute per token
        $key = 'checkout-mpesa:' . $request->token;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'success' => false,
                'message' => 'Too many attempts. Please wait a moment.',
            ], 429);
        }
        RateLimiter::hit($key, 60);

        $checkoutToken = CustomerCheckoutToken::where('token', $request->token)
            ->where('is_active', true)
            ->first();

        if (!$checkoutToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid checkout session.',
            ]);
        }

        $customer = $checkoutToken->customer;
        $phone = $this->formatPhoneNumber($request->phone);

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number format. Use 254XXXXXXXXX',
            ]);
        }

        $amount = (int) $request->amount;

        // Initiate STK Push
        $mpesaResponse = CustomHelper::fastInitiateSTKPush(
            $customer->account,
            $phone,
            $amount,
            $customer->created_by,
            'PPPoE'
        );

        $mpesaResponse = (array) $mpesaResponse;
        $checkoutRequestID = $mpesaResponse['CheckoutRequestID'] ?? null;

        if ($checkoutRequestID) {
            // Store transaction
            DB::table('transactions')->insert([
                'user_id' => $customer->id,
                'user_type' => 'Customer',
                'checkout_id' => $checkoutRequestID,
                'status' => 0,
                'gateway' => 'MPesa',
                'package_id' => $customer->package_id,
                'amount' => $amount,
                'category' => 'PPPoE-Checkout',
                'date' => now(),
                'created_by' => $customer->created_by,
                'phone' => $phone,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Log::info('Checkout STK Push initiated', [
                'customer_id' => $customer->id,
                'checkout_id' => $checkoutRequestID,
                'amount' => $amount,
                'purpose' => $request->purpose,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Check your phone for M-Pesa prompt',
                'checkoutRequestID' => $checkoutRequestID,
            ]);
        }

        Log::error('Checkout STK Push failed', ['response' => $mpesaResponse]);

        return response()->json([
            'success' => false,
            'message' => $mpesaResponse['errorMessage'] ?? 'Failed to initiate payment. Try again.',
        ]);
    }

    /**
     * Query M-Pesa payment status
     */
    public function queryMpesa(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'checkout_id' => 'required|string',
            'purpose' => 'required|in:renewal,deposit,charges',
        ]);

        $checkoutToken = CustomerCheckoutToken::where('token', $request->token)
            ->where('is_active', true)
            ->first();

        if (!$checkoutToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid session.',
            ]);
        }

        $customer = $checkoutToken->customer;
        $checkoutId = $request->checkout_id;

        // Check if already processed
        $transaction = DB::table('transactions')
            ->where('checkout_id', $checkoutId)
            ->first();

        if ($transaction && $transaction->status == 1) {
            return response()->json([
                'success' => true,
                'message' => 'Payment successful!',
                'ResultCode' => '0',
                'completed' => true,
            ]);
        }

        // Query M-Pesa
        $mpesaStatus = CustomHelper::fastMpesaQuery($checkoutId, $customer->created_by, 'PPPoE');
        $mpesaStatus = (array) $mpesaStatus;
        $resultCode = $mpesaStatus['ResultCode'] ?? null;

        // Still pending
        if ($resultCode == "4999" || $resultCode === null) {
            return response()->json([
                'success' => false,
                'pending' => true,
                'message' => 'Waiting for payment...',
                'ResultCode' => $resultCode,
            ]);
        }

        // Success
        if ($resultCode == "0") {
            $this->processSuccessfulPayment($checkoutToken, $customer, $transaction, $request->purpose);

            return response()->json([
                'success' => true,
                'message' => 'Payment successful! Your service is now active.',
                'ResultCode' => '0',
                'completed' => true,
            ]);
        }

        // Failed
        $errorMessages = [
            '1' => 'Insufficient M-Pesa balance',
            '1032' => 'Payment cancelled',
            '1037' => 'Timeout - please try again',
            '2001' => 'Wrong PIN entered',
            '1001' => 'Unable to process',
        ];

        return response()->json([
            'success' => false,
            'message' => $errorMessages[$resultCode] ?? ($mpesaStatus['ResultDesc'] ?? 'Payment failed'),
            'ResultCode' => $resultCode,
        ]);
    }

    /**
     * Process successful payment
     */
    private function processSuccessfulPayment($checkoutToken, $customer, $transaction, $purpose)
    {
        $amount = $transaction ? (int)$transaction->amount : 0;

        // Update transaction with idempotency check
        $updated = DB::table('transactions')
            ->where('id', $transaction->id)
            ->where('status', 0)
            ->update([
                'status' => 1,
                'updated_at' => now(),
            ]);

        if ($updated == 0) {
            Log::info('Payment already processed', ['transaction_id' => $transaction->id]);
            return;
        }

        // Get package
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        if ($package) {
            // Use existing payment handler
            CustomHelper::handlePayments(
                $amount,
                $package,
                $customer,
                now(),
                $transaction->checkout_id,
                $customer->created_by,
                'MPESA'
            );
        }

        // Record payment in checkout token stats
        $checkoutToken->recordPayment($amount);

        Log::info('Checkout payment processed', [
            'customer_id' => $customer->id,
            'amount' => $amount,
            'purpose' => $purpose,
        ]);
    }

    /**
     * Get fresh customer data (for polling)
     */
    public function getCustomerStatus(Request $request)
    {
        $request->validate(['token' => 'required|string']);

        $checkoutToken = CustomerCheckoutToken::where('token', $request->token)
            ->where('is_active', true)
            ->first();

        if (!$checkoutToken) {
            return response()->json(['success' => false]);
        }

        $customer = $checkoutToken->customer->fresh();
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        $packagePrice = (int)($package->price ?? 0);
        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;
        $renewalAmount = max(0, $packagePrice - max(0, $effectiveBalance));
        $isExpired = $customer->status === 'off' || 
                     ($customer->expiry && Carbon::parse($customer->expiry)->isPast());

        return response()->json([
            'success' => true,
            'customer' => [
                'status' => $customer->status,
                'balance' => (int)$customer->balance,
                'charges' => (int)$customer->charges,
                'effective_balance' => $effectiveBalance,
                'expiry' => $customer->expiry ? Carbon::parse($customer->expiry)->format('M d, Y H:i') : null,
                'is_expired' => $isExpired,
            ],
            'renewal_amount' => $renewalAmount,
            'package_price' => $packagePrice,
        ]);
    }

/**
 * Get or create checkout link for customer (Admin)
 */
public function getOrCreateLink($customerId)
{
    $customer = Customer::where('created_by', auth()->user()->creatorId())
        ->findOrFail($customerId);
    
    $token = CustomerCheckoutToken::getOrCreateForCustomer($customer);
    
    return response()->json([
        'success' => true,
        'url' => $token->getCheckoutUrl(),
        'token' => $token->token,
        'stats' => [
            'total_payments' => $token->total_payments,
            'total_amount_paid' => $token->total_amount_paid,
            'last_used_at' => $token->last_used_at?->format('M d, Y H:i'),
        ],
    ]);
}

/**
 * Regenerate checkout link (Admin)
 */
public function regenerateLink(Request $request, $customerId)
{
    $customer = Customer::where('created_by', auth()->user()->creatorId())
        ->findOrFail($customerId);
    
    $token = CustomerCheckoutToken::where('customer_id', $customer->id)->first();
    
    if ($token) {
        $newToken = $token->regenerateToken();
    } else {
        $token = CustomerCheckoutToken::getOrCreateForCustomer($customer);
        $newToken = $token->token;
    }
    
    if ($request->ajax()) {
        return response()->json([
            'success' => true,
            'url' => $token->getCheckoutUrl(),
            'message' => 'Checkout link regenerated',
        ]);
    }
    
    return redirect()->back()->with('success', 'Checkout link regenerated');
}

/**
 * Send checkout link via SMS/WhatsApp (Admin)
 */
public function sendLink(Request $request, $customerId)
{
    $request->validate([
        'method' => 'required|in:sms,whatsapp,both',
    ]);
    
    $customer = Customer::where('created_by', auth()->user()->creatorId())
        ->findOrFail($customerId);
    
    $token = CustomerCheckoutToken::getOrCreateForCustomer($customer);
    $settings = DB::table('settings')
        ->where('created_by', $customer->created_by)
        ->pluck('value', 'name')
        ->toArray();
    
    $companyName = $settings['company_name'] ?? 'Internet Service';
    $message = "Dear {$customer->fullname}, pay your internet subscription easily: {$token->getCheckoutUrl()} - {$companyName}";
    
    if ($request->method === 'sms' || $request->method === 'both') {
        CustomHelper::sendAutoSMS($customer->contact, $message, $customer->created_by);
    }
    
    if ($request->method === 'whatsapp' || $request->method === 'both') {
        CustomHelper::sendWhatsapp($customer->contact, $message, $customer->created_by);
    }
    
    if ($request->ajax()) {
        return response()->json([
            'success' => true,
            'message' => 'Checkout link sent',
        ]);
    }
    
    return redirect()->back()->with('success', 'Checkout link sent via ' . ucfirst($request->method));
}

    /**
     * Format phone number
     */
    private function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) return null;

        $phone = preg_replace('/[^0-9]/', '', $phone);
        $phone = ltrim($phone, '+');

        if (substr($phone, 0, 1) === '0') {
            $phone = '254' . substr($phone, 1);
        } elseif (preg_match('/^[17]\d{8}$/', $phone)) {
            $phone = '254' . $phone;
        }

        if (!preg_match('/^254[17]\d{8}$/', $phone)) {
            return null;
        }

        return $phone;
    }
}