<?php
// app/Http/Controllers/CustomerPaymentPortalController.php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\PaymentLink;
use App\Models\User;
use App\Models\Transaction;
use App\Helpers\CustomHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Carbon\Carbon;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class CustomerPaymentPortalController extends Controller
{
    // ==========================================
    // ADMIN: Generate Payment Links
    // ==========================================

    /**
     * Show payment link generation form (called from customer.show)
     */
    public function generateLinkForm($customerId)
    {
        $customer = Customer::where('created_by', auth()->user()->creatorId())
            ->findOrFail($customerId);
        
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;
        $renewalAmount = $package ? max(0, (int)$package->price - $effectiveBalance) : 0;

        return view('customer.payment-link-form', compact(
            'customer', 
            'package', 
            'effectiveBalance', 
            'renewalAmount'
        ));
    }

    /**
     * Generate a new payment link
     */
    public function generateLink(Request $request, $customerId)
    {
        $request->validate([
            'purpose' => 'required|in:renewal,deposit,charges,custom',
            'amount' => 'nullable|numeric|min:1',
            'description' => 'nullable|string|max:255',
            'expires_in' => 'required|in:1,6,12,24,48,72,168', // hours
            'send_via' => 'nullable|in:sms,whatsapp,both,none',
        ]);

        $customer = Customer::where('created_by', auth()->user()->creatorId())
            ->findOrFail($customerId);

        // Create the payment link
        $paymentLink = PaymentLink::create([
            'token' => PaymentLink::generateToken(),
            'customer_id' => $customer->id,
            'created_by' => auth()->id(),
            'amount' => $request->purpose === 'custom' ? $request->amount : null,
            'purpose' => $request->purpose,
            'description' => $request->description,
            'expires_at' => now()->addHours((int)$request->expires_in),
            'metadata' => [
                'generated_by' => auth()->user()->name,
                'customer_phone' => $customer->contact,
                'customer_name' => $customer->fullname,
            ],
        ]);

        // Send notification if requested
        if ($request->send_via && $request->send_via !== 'none') {
            $this->sendPaymentLinkNotification($paymentLink, $request->send_via);
        }

        // Log activity
        $this->logCustomerActivity($customer->id, 'payment_link_generated', 'Payment link generated', [
            'purpose' => $request->purpose,
            'expires_at' => $paymentLink->expires_at->toDateTimeString(),
            'generated_by' => auth()->user()->name,
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Payment link generated successfully',
                'link' => $paymentLink->getPublicUrl(),
                'token' => $paymentLink->token,
                'expires_at' => $paymentLink->expires_at->format('M d, Y H:i'),
            ]);
        }

        ToastMagic::success('Payment link generated successfully.');
        return redirect()->back()->with('payment_link', $paymentLink->getPublicUrl());
    }

    /**
     * Send payment link via SMS/WhatsApp
     */
    private function sendPaymentLinkNotification(PaymentLink $paymentLink, string $method)
    {
        $customer = $paymentLink->customer;
        $isp = User::find($paymentLink->created_by);
        $settings = \App\Models\Utility::settings($paymentLink->created_by);
        
        $amount = $paymentLink->getEffectiveAmount();
        $link = $paymentLink->getPublicUrl();
        
        $message = "Dear {$customer->fullname}, pay KES " . number_format($amount) . " for your internet subscription. Click here to pay: {$link} - {$settings['company_name']}";

        if ($method === 'sms' || $method === 'both') {
            CustomHelper::sendAutoSMS($customer->contact, $message, $paymentLink->created_by);
        }

        if ($method === 'whatsapp' || $method === 'both') {
            CustomHelper::sendWhatsapp($customer->contact, $message, $paymentLink->created_by);
        }

        Log::info('Payment link sent', [
            'customer_id' => $customer->id,
            'method' => $method,
            'link_token' => $paymentLink->token,
        ]);
    }

    /**
     * Resend payment link notification
     */
    public function resendLink(Request $request, $linkId)
    {
        $paymentLink = PaymentLink::where('created_by', auth()->user()->creatorId())
            ->findOrFail($linkId);

        if (!$paymentLink->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'This payment link has expired or been used.',
            ]);
        }

        $method = $request->input('method', 'sms');
        $this->sendPaymentLinkNotification($paymentLink, $method);

        return response()->json([
            'success' => true,
            'message' => 'Payment link sent successfully.',
        ]);
    }

    /**
     * List all payment links for a customer
     */
    public function listLinks($customerId)
    {
        $customer = Customer::where('created_by', auth()->user()->creatorId())
            ->findOrFail($customerId);

        $links = PaymentLink::where('customer_id', $customerId)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'links' => $links->map(function ($link) {
                return [
                    'id' => $link->id,
                    'token' => $link->token,
                    'url' => $link->getPublicUrl(),
                    'purpose' => ucfirst($link->purpose),
                    'amount' => $link->getEffectiveAmount(),
                    'expires_at' => $link->expires_at->format('M d, Y H:i'),
                    'expires_in' => $link->getExpiryText(),
                    'is_valid' => $link->isValid(),
                    'is_used' => $link->is_used,
                    'used_at' => $link->used_at?->format('M d, Y H:i'),
                    'created_at' => $link->created_at->format('M d, Y H:i'),
                ];
            }),
        ]);
    }

    /**
     * Revoke/cancel a payment link
     */
    public function revokeLink($linkId)
    {
        $paymentLink = PaymentLink::where('created_by', auth()->user()->creatorId())
            ->findOrFail($linkId);

        $paymentLink->update([
            'expires_at' => now()->subMinute(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment link revoked.',
        ]);
    }

    // ==========================================
    // PUBLIC: Customer Payment Portal
    // ==========================================

    /**
     * Show the payment portal page
     */
    public function showPortal($token)
    {
        $paymentLink = PaymentLink::where('token', $token)
            ->with(['customer', 'creator'])
            ->first();

        if (!$paymentLink) {
            return view('payment-portal.invalid', [
                'error' => 'Invalid Link',
                'message' => 'This payment link is not valid or has been removed.',
            ]);
        }

        if ($paymentLink->is_used) {
            return view('payment-portal.used', [
                'paymentLink' => $paymentLink,
                'message' => 'This payment link has already been used.',
            ]);
        }

        if ($paymentLink->isExpired()) {
            return view('payment-portal.expired', [
                'paymentLink' => $paymentLink,
                'message' => 'This payment link has expired. Please contact support for a new link.',
            ]);
        }

        $customer = $paymentLink->customer;
        $isp = User::find($customer->created_by);
        $settings = DB::table('settings')
            ->where('created_by', $customer->created_by)
            ->pluck('value', 'name')
            ->toArray();

        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;
        $amount = $paymentLink->getEffectiveAmount();

        // Get enabled payment gateways
        $enabledGateways = \App\Services\PaymentGateways\PaymentGatewayFactory::getEnabledHotspotGateways($customer->created_by);

        return view('payment-portal.index', compact(
            'paymentLink',
            'customer',
            'isp',
            'settings',
            'package',
            'effectiveBalance',
            'amount',
            'enabledGateways'
        ));
    }

    /**
     * Show simple account lookup page (no token required)
     */
    public function showLookup($ispSlug = null)
    {
        // If ISP slug provided, show branded page
        $isp = null;
        $settings = [];

        if ($ispSlug) {
            $isp = User::where('slug', $ispSlug)
                       ->orWhere('id', $ispSlug)
                       ->first();

            if ($isp) {
                $settings = DB::table('settings')
                    ->where('created_by', $isp->id)
                    ->pluck('value', 'name')
                    ->toArray();
            }
        }

        return view('payment-portal.lookup', compact('isp', 'settings'));
    }

    /**
     * Lookup customer account
     */
    public function lookupAccount(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
            'isp_id' => 'nullable|integer',
        ]);

        $identifier = $request->identifier;
        
        // Build query
        $query = Customer::query();

        // If ISP specified, limit to that ISP
        if ($request->isp_id) {
            $query->where('created_by', $request->isp_id);
        }

        // Search by account number, phone, or username
        $customer = $query->where(function ($q) use ($identifier) {
            $q->where('account', $identifier)
              ->orWhere('contact', $identifier)
              ->orWhere('contact', $this->formatPhoneNumber($identifier))
              ->orWhere('username', $identifier);
        })->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this identifier. Please check and try again.',
            ]);
        }

        // Get customer details for display
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        $effectiveBalance = (int)$customer->balance - (int)$customer->charges;
        $renewalAmount = $package ? max(0, (int)$package->price - $effectiveBalance) : 0;

        $isp = User::find($customer->created_by);
        $settings = DB::table('settings')
            ->where('created_by', $customer->created_by)
            ->pluck('value', 'name')
            ->toArray();

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->fullname,
                'account' => $customer->account,
                'phone' => $this->maskPhoneNumber($customer->contact),
                'package' => $customer->package,
                'package_price' => $package ? (int)$package->price : 0,
                'balance' => (int)$customer->balance,
                'charges' => (int)$customer->charges,
                'effective_balance' => $effectiveBalance,
                'renewal_amount' => $renewalAmount,
                'status' => $customer->status,
                'expiry' => $customer->expiry ? Carbon::parse($customer->expiry)->format('M d, Y H:i') : null,
                'is_expired' => $customer->status === 'off',
            ],
            'isp' => [
                'name' => $settings['company_name'] ?? $isp->name ?? 'Internet Service',
                'phone' => $settings['company_telephone'] ?? null,
            ],
        ]);
    }

    // ==========================================
    // PUBLIC: Payment Processing
    // ==========================================

    /**
     * Initiate M-Pesa STK Push from portal
     */
    public function initiatePayment(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'phone' => 'required|string',
            'amount' => 'nullable|numeric|min:1',
        ]);

        $paymentLink = PaymentLink::where('token', $request->token)
            ->valid()
            ->first();

        if (!$paymentLink) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired payment link.',
            ]);
        }

        $customer = $paymentLink->customer;
        $phone = $this->formatPhoneNumber($request->phone);

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number format.',
            ]);
        }

        // Use provided amount or calculated amount
        $amount = $request->amount ?? $paymentLink->getEffectiveAmount();

        if ($amount < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payment amount.',
            ]);
        }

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
                'category' => 'PPPoE-Portal',
                'date' => now(),
                'created_by' => $customer->created_by,
                'phone' => $phone,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Store link reference in metadata
            $paymentLink->update([
                'metadata' => array_merge($paymentLink->metadata ?? [], [
                    'last_checkout_id' => $checkoutRequestID,
                    'last_attempt_at' => now()->toDateTimeString(),
                ]),
            ]);

            Log::info('Portal STK Push initiated', [
                'customer_id' => $customer->id,
                'checkout_id' => $checkoutRequestID,
                'amount' => $amount,
                'link_token' => $paymentLink->token,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment request sent to ' . $this->maskPhoneNumber($phone),
                'checkoutRequestID' => $checkoutRequestID,
            ]);
        }

        Log::error('Portal STK Push failed', [
            'response' => $mpesaResponse,
            'customer_id' => $customer->id,
        ]);

        return response()->json([
            'success' => false,
            'message' => $mpesaResponse['errorMessage'] ?? 'Failed to initiate payment. Please try again.',
        ]);
    }

    /**
     * Query payment status from portal
     */
    public function queryPayment(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'checkout_id' => 'required|string',
        ]);

        $paymentLink = PaymentLink::where('token', $request->token)->first();

        if (!$paymentLink) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payment link.',
            ]);
        }

        $customer = $paymentLink->customer;
        $checkoutId = $request->checkout_id;

        // Check if already processed
        $transaction = DB::table('transactions')
            ->where('checkout_id', $checkoutId)
            ->first();

        if ($transaction && $transaction->status == 1) {
            // Mark link as used
            $paymentLink->markAsUsed($checkoutId);

            return response()->json([
                'success' => true,
                'message' => 'Payment completed successfully!',
                'ResultCode' => '0',
                'completed' => true,
            ]);
        }

        // Query M-Pesa
        $mpesaStatus = CustomHelper::fastMpesaQuery($checkoutId, $customer->created_by, 'PPPoE');
        $mpesaStatus = (array) $mpesaStatus;
        $resultCode = $mpesaStatus['ResultCode'] ?? null;

        Log::info('Portal payment query', [
            'checkout_id' => $checkoutId,
            'result_code' => $resultCode,
        ]);

        // Still pending
        if ($resultCode == "4999") {
            return response()->json([
                'success' => false,
                'pending' => true,
                'message' => 'Processing payment...',
                'ResultCode' => $resultCode,
            ]);
        }

        // Success
        if ($resultCode == "0") {
            // Process the payment
            $this->processSuccessfulPayment($paymentLink, $checkoutId, $transaction);

            return response()->json([
                'success' => true,
                'message' => 'Payment successful! Your service has been activated.',
                'ResultCode' => '0',
                'completed' => true,
            ]);
        }

        // Failed
        $errorMessages = [
            '1' => 'Insufficient M-Pesa balance',
            '1032' => 'Request cancelled by user',
            '1037' => 'Timeout - no response',
            '2001' => 'Wrong PIN entered',
            '1001' => 'Unable to process request',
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
    private function processSuccessfulPayment(PaymentLink $paymentLink, string $checkoutId, $transaction)
    {
        $customer = $paymentLink->customer;
        $amount = $transaction ? (int)$transaction->amount : $paymentLink->getEffectiveAmount();

        // Get package
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        if (!$package) {
            Log::error('Package not found for portal payment', ['customer_id' => $customer->id]);
            return;
        }

        // Update transaction status with idempotency
        $updated = DB::table('transactions')
            ->where('checkout_id', $checkoutId)
            ->whereNull('processed_at')
            ->update([
                'status' => 1,
                'processed_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated == 0) {
            Log::info('Portal payment already processed', ['checkout_id' => $checkoutId]);
            return;
        }

        // Process based on purpose
        switch ($paymentLink->purpose) {
            case 'renewal':
                $this->processRenewalPayment($customer, $amount, $package, $checkoutId);
                break;
            
            case 'charges':
                $this->processChargesPayment($customer, $amount);
                break;
            
            case 'deposit':
            case 'custom':
            default:
                $this->processDepositPayment($customer, $amount, $package, $checkoutId);
                break;
        }

        // Mark link as used
        $paymentLink->markAsUsed($checkoutId);

        // Send confirmation SMS
        $this->sendPaymentConfirmation($customer, $amount, $paymentLink->purpose);

        Log::info('Portal payment processed', [
            'customer_id' => $customer->id,
            'amount' => $amount,
            'purpose' => $paymentLink->purpose,
            'checkout_id' => $checkoutId,
        ]);
    }

    /**
     * Process renewal payment
     */
    private function processRenewalPayment($customer, $amount, $package, $checkoutId)
    {
        $packagePrice = (int)$package->price;
        $currentBalance = (int)$customer->balance;
        $charges = (int)$customer->charges;

        DB::beginTransaction();
        try {
            $remaining = $amount;

            // Clear charges first
            if ($charges > 0) {
                if ($remaining >= $charges) {
                    $remaining -= $charges;
                    $customer->charges = 0;
                } else {
                    $customer->charges -= $remaining;
                    $remaining = 0;
                }
            }

            // Add to balance
            $customer->balance = $currentBalance + $remaining;
            $customer->save();

            // Check if can renew
            $effectiveBalance = (int)$customer->balance - (int)$customer->charges;

            if ($effectiveBalance >= $packagePrice && $customer->status === 'off') {
                // Deduct and activate
                $customer->balance -= $packagePrice;
                $customer->save();
                
                CustomHelper::activateWithDeposit($customer->id);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Renewal payment processing failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Process charges payment
     */
    private function processChargesPayment($customer, $amount)
    {
        $charges = (int)$customer->charges;

        if ($amount >= $charges) {
            $customer->charges = 0;
            $customer->balance += ($amount - $charges);
        } else {
            $customer->charges -= $amount;
        }

        $customer->save();
    }

    /**
     * Process deposit payment
     */
    private function processDepositPayment($customer, $amount, $package, $checkoutId)
    {
        // Use the existing handlePayments logic
        CustomHelper::handlePayments(
            $amount,
            $package,
            $customer,
            now(),
            $checkoutId,
            $customer->created_by,
            'MPESA'
        );
    }

    /**
     * Send payment confirmation SMS
     */
    private function sendPaymentConfirmation($customer, $amount, $purpose)
    {
        $settings = DB::table('settings')
            ->where('created_by', $customer->created_by)
            ->pluck('value', 'name')
            ->toArray();

        $purposeText = match($purpose) {
            'renewal' => 'subscription renewal',
            'charges' => 'installation fee',
            'deposit' => 'account deposit',
            default => 'payment',
        };

        $message = "Dear {$customer->fullname}, we have received your {$purposeText} of KES " . number_format($amount) . ". Balance: KES " . number_format($customer->balance) . ". Thank you! - {$settings['company_name']}";

        CustomHelper::sendAutoSMS($customer->contact, $message, $customer->created_by);
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * Format phone number to 254 format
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

    /**
     * Mask phone number
     */
    private function maskPhoneNumber(string $phone): string
    {
        if (strlen($phone) >= 9) {
            return substr($phone, 0, 6) . '****' . substr($phone, -2);
        }
        return $phone;
    }

    /**
     * Log customer activity
     */
    private function logCustomerActivity($customerId, $action, $description, $metadata = null)
    {
        try {
            DB::table('customer_activities')->insert([
                'customer_id' => $customerId,
                'user_id' => auth()->id(),
                'action' => $action,
                'description' => $description,
                'metadata' => $metadata ? json_encode($metadata) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to log activity', ['error' => $e->getMessage()]);
        }
    }
}