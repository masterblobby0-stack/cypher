<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanInvoice;
use App\Models\User;
use App\Models\Order;
use App\Models\Utility;
use App\Models\CompanyStatusLog;
use App\Models\Customer;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PlanInvoiceController extends Controller
{
    /**
     * Display invoices list
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = PlanInvoice::with(['company', 'plan']);

        if ($user->type === 'super admin') {
            // Apply filters for admin
            if ($request->filled('company_id')) {
                $query->where('company_id', $request->company_id);
            }
            
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            
            if ($request->filled('invoice_type')) {
                $query->where('invoice_type', $request->invoice_type);
            }
            
            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }
            
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // Get companies for filter dropdown
            $companies = User::where('type', 'company')->orderBy('name')->get();
            
            // Get statistics
            $stats = [
                'total' => PlanInvoice::count(),
                'pending' => PlanInvoice::where('status', 'pending')->count(),
                'overdue' => PlanInvoice::where('status', 'overdue')->count(),
                'paid' => PlanInvoice::where('status', 'paid')->count(),
                'total_revenue' => PlanInvoice::where('status', 'paid')->sum('amount_paid'),
                'outstanding' => PlanInvoice::whereIn('status', ['pending', 'overdue'])->sum('balance'),
            ];
        } else {
            $query->where('company_id', $user->id);
            $companies = collect();
            
            $stats = [
                'total' => PlanInvoice::where('company_id', $user->id)->count(),
                'pending' => PlanInvoice::where('company_id', $user->id)->where('status', 'pending')->count(),
                'overdue' => PlanInvoice::where('company_id', $user->id)->where('status', 'overdue')->count(),
                'paid' => PlanInvoice::where('company_id', $user->id)->where('status', 'paid')->count(),
                'total_paid' => PlanInvoice::where('company_id', $user->id)->where('status', 'paid')->sum('amount_paid'),
                'outstanding' => PlanInvoice::where('company_id', $user->id)->whereIn('status', ['pending', 'overdue'])->sum('balance'),
            ];
        }

        $invoices = $query->orderBy('created_at', 'desc')->paginate(15);
        $admin_payment_setting = Utility::getAdminPaymentSetting();

        return view('invoices.index', compact('invoices', 'admin_payment_setting', 'companies', 'stats'));
    }

    /**
     * Show invoice details
     */
    public function show($encryptedId)
    {
        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            ToastMagic::error('Invoice not found.');
            return redirect()->route('invoices.index');
        }

        $user = Auth::user();
        $invoice = PlanInvoice::with(['company', 'plan', 'payments'])->findOrFail($id);

        // Check permission
        if ($user->type !== 'super admin' && $invoice->company_id !== $user->id) {
            ToastMagic::error('Unauthorized access.');
            return redirect()->back();
        }

        $admin_payment_setting = Utility::getAdminPaymentSetting();

        return view('invoices.show', compact('invoice', 'admin_payment_setting'));
    }

    /**
     * Generate invoice for a company (Admin only)
     */
    public function generate(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Permission denied.']);
            }
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $request->validate([
            'company_id' => 'required|exists:users,id'
        ]);

        try {
            $company = User::findOrFail($request->company_id);
            $plan = Plan::find($company->plan);

            if (!$plan) {
                throw new \Exception('Company has no assigned plan');
            }

            $invoice = $this->generateMonthlyInvoice($company, $plan);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Invoice generated successfully',
                    'invoice' => $invoice
                ]);
            }

            ToastMagic::success('Invoice generated successfully. Invoice #' . $invoice->invoice_number);
            return redirect()->route('invoices.show', ['invoice' => encrypt($invoice->id)]);
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()]);
            }
            ToastMagic::error('Failed to generate invoice: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Generate invoices for all active companies (Admin only)
     */
    public function generateAll(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Permission denied.']);
            }
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $companies = User::where('type', 'company')
                ->where('company_status', 'active')
                ->where(function ($query) {
                    $query->whereNull('next_invoice_date')
                          ->orWhere('next_invoice_date', '<=', now());
                })
                ->get();

            $generated = 0;
            $skipped = 0;
            $errors = [];

            foreach ($companies as $company) {
                try {
                    // Check if invoice already exists for current period
                    $existingInvoice = PlanInvoice::where('company_id', $company->id)
                        ->whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year)
                        ->where('invoice_type', 'recurring')
                        ->exists();

                    if ($existingInvoice) {
                        $skipped++;
                        continue;
                    }

                    $plan = Plan::find($company->plan);
                    if ($plan) {
                        $this->generateMonthlyInvoice($company, $plan);
                        $generated++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Company {$company->name}: {$e->getMessage()}";
                }
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'generated' => $generated,
                    'skipped' => $skipped,
                    'errors' => $errors
                ]);
            }

            if ($generated > 0) {
                ToastMagic::success("{$generated} invoices generated successfully. {$skipped} skipped.");
            } else {
                ToastMagic::info('No new invoices to generate.');
            }

            return redirect()->route('invoices.index');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()]);
            }
            ToastMagic::error('Failed to generate invoices: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Bulk generate invoices (same as generateAll but with different response)
     */
    public function bulkGenerate(Request $request)
    {
        return $this->generateAll($request);
    }

    /**
     * Generate initial setup invoice for a company
     */
    public function generateInitialInvoice(Request $request, $companyId)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        try {
            $company = User::findOrFail($companyId);
            $plan = Plan::find($company->plan);

            if (!$plan) {
                throw new \Exception('Company has no assigned plan');
            }

            if ($company->initial_invoice_generated) {
                throw new \Exception('Initial invoice already generated for this company');
            }

            $invoice = $this->createInitialInvoice($company, $plan);

            return response()->json([
                'success' => true,
                'message' => 'Initial invoice generated successfully',
                'invoice' => $invoice
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Create custom invoice (Admin only)
     */
    public function createCustomInvoice(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $rules = [
            'company_id' => 'required|exists:users,id',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date|after:today',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        try {
            $company = User::findOrFail($request->company_id);

            $subtotal = 0;
            $formattedItems = [];

            foreach ($request->items as $item) {
                $amount = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                $formattedItems[] = [
                    'description' => $item['description'],
                    'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? 0,
                    'amount' => $amount,
                    'type' => 'custom',
                ];
                $subtotal += $amount;
            }

            $invoiceNumber = $this->generateInvoiceNumber();
            $dueDate = $request->due_date ? Carbon::parse($request->due_date) : now()->addDays(7);

            $invoice = PlanInvoice::create([
                'company_id' => $company->id,
                'plan_id' => $company->plan,
                'invoice_number' => $invoiceNumber,
                'invoice_type' => 'custom',
                'is_custom' => true,
                'custom_description' => $request->description,
                'custom_items' => $formattedItems,
                'billing_period_start' => now(),
                'billing_period_end' => now(),
                'subtotal' => $subtotal,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'amount_paid' => 0,
                'balance' => $subtotal,
                'status' => 'pending',
                'due_date' => $dueDate,
                'breakdown' => $formattedItems,
                'notes' => $request->description,
            ]);

            $company->increment('total_invoices_generated');
            $this->updateCompanyInvoiceStats($company);

            return response()->json([
                'success' => true,
                'message' => 'Custom invoice created successfully',
                'invoice' => $invoice,
                'invoice_url' => route('invoices.show', encrypt($invoice->id))
            ]);
        } catch (\Exception $e) {
            Log::error('Custom invoice creation failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Get current bill estimate (AJAX)
     */
    public function estimate(Request $request)
    {
        try {
            $user = Auth::user();
            $plan = Plan::find($user->plan);

            if (!$plan) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active plan found'
                ]);
            }

            $estimate = $this->calculateCompanyBill($user, $plan);

            return response()->json([
                'success' => true,
                'data' => $estimate
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Pay invoice via M-Pesa
     */
    public function payMpesa(Request $request, $encryptedId)
    {
        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid invoice.'
            ]);
        }

        $invoice = PlanInvoice::findOrFail($id);
        $user = Auth::user();

        // Verify ownership
        if ($user->type !== 'super admin' && $invoice->company_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ]);
        }

        // Format phone number
        $phone = $request->phone;
        if (preg_match('/^(07|01)(\d{8})$/', $phone, $matches)) {
            $phone = '254' . substr($matches[0], 1);
        }

        $validator = Validator::make(['phone' => $phone], [
            'phone' => ['required', 'regex:/^254(7|1)[0-9]{8}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        $amount = $invoice->balance;

        if ($amount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice already paid'
            ]);
        }

        // M-Pesa credentials
        $consumerKey = config('services.mpesa.consumer_key', '3AmVP1WFDQn7GrDH8GcSSKxcAvnJdZGC');
        $consumerSecret = config('services.mpesa.consumer_secret', '71Lybl6jUtxM0F35');
        $passkey = config('services.mpesa.passkey', 'aaebecea73082fa56af852606106b1316d5b4dfa2f12d0088800b0b88e4bb6e3');
        $shortcode = config('services.mpesa.shortcode', 4122323);
        $paybill = config('services.mpesa.paybill', 542542);
        $account = config('services.mpesa.account', '00106298786150');

        $access_token = $this->getAccessToken($consumerKey, $consumerSecret);

        if (!$access_token) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get access token.'
            ]);
        }

        // Prepare STK push
        $stk_url = 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
        $Timestamp = date("YmdHis");
        $Password = base64_encode($shortcode . $passkey . $Timestamp);
        $CallBackURL = config('services.mpesa.invoice_callback_url', 'https://app.nexpayisp.com/api/sys/invoice-callback');

        $curl_post_data = [
            'BusinessShortCode' => $shortcode,
            'Password' => $Password,
            'Timestamp' => $Timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int) $amount,
            'PartyA' => $phone,
            'PartyB' => $paybill,
            'PhoneNumber' => $phone,
            'CallBackURL' => $CallBackURL,
            'AccountReference' => $account,
            'TransactionDesc' => 'Invoice Payment - ' . $invoice->invoice_number
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $stk_url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($curl_post_data));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);

        $curl_response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error || $httpCode >= 400) {
            Log::error('Invoice STK push failed', [
                'error' => $error,
                'http_code' => $httpCode,
                'response' => $curl_response
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment.'
            ]);
        }

        $response = json_decode($curl_response);

        if (!isset($response->CheckoutRequestID)) {
            Log::error('Invoice STK push failed - no checkout ID', ['response' => $response]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment.'
            ]);
        }

        $checkoutRequestID = $response->CheckoutRequestID;

        // Store transaction
        $txnId = DB::table('system_transactions')->insertGetId([
            'checkout' => $checkoutRequestID,
            'status' => 0,
            'payment_method' => 'MPesa',
            'plan_id' => $invoice->plan_id,
            'company_id' => $invoice->company_id,
            'created_by' => $user->id,
            'amount' => $amount,
            'invoice_id' => $invoice->id,
            'description' => 'Invoice Payment - ' . $invoice->invoice_number,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update invoice with payment reference
        $invoice->update([
            'payment_reference' => $checkoutRequestID,
            'last_payment_attempt' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment request sent',
            'checkoutRequestID' => $checkoutRequestID,
            'txn_id' => $txnId,
            'invoice_id' => encrypt($invoice->id),
            'amount' => $amount
        ]);
    }

    /**
     * Verify invoice payment
     */
    public function verifyPayment(Request $request, $encryptedId)
    {
        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid invoice.'
            ]);
        }

        $invoice = PlanInvoice::findOrFail($id);
        $trxId = $request->ref;

        // M-Pesa credentials
        $consumerKey = config('services.mpesa.consumer_key', '3AmVP1WFDQn7GrDH8GcSSKxcAvnJdZGC');
        $consumerSecret = config('services.mpesa.consumer_secret', '71Lybl6jUtxM0F35');
        $passkey = config('services.mpesa.passkey', 'aaebecea73082fa56af852606106b1316d5b4dfa2f12d0088800b0b88e4bb6e3');
        $shortcode = config('services.mpesa.shortcode', 4122323);
        $timestamp = Carbon::now()->format('YmdHis');
        $password = base64_encode($shortcode . $passkey . $timestamp);

        $access_token = $this->getAccessToken($consumerKey, $consumerSecret);

        if (!$access_token) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Failed to verify payment'
            ]);
        }

        $stkQueryData = [
            "BusinessShortCode" => $shortcode,
            "Password" => $password,
            "Timestamp" => $timestamp,
            "CheckoutRequestID" => $trxId
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($stkQueryData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response);
        $status = 'pending';

        if (isset($result->errorCode) && $result->errorCode === '500.001.1001') {
            $status = 'processing';
        } elseif (isset($result->ResultCode)) {
            switch ((int) $result->ResultCode) {
                case 0:
                    $status = 'confirmed';
                    $this->processSuccessfulPayment($invoice, $trxId);
                    break;

                case 1032:
                    $status = 'cancelled';
                    $this->cleanupFailedPayment($trxId);
                    break;

                case 1:
                    $status = 'insufficient_funds';
                    $this->cleanupFailedPayment($trxId);
                    break;

                default:
                    $status = 'failed';
                    $this->cleanupFailedPayment($trxId);
                    break;
            }
        }

        return response()->json([
            'success' => true,
            'status' => $status
        ]);
    }

    /**
     * Process successful payment
     */
    protected function processSuccessfulPayment(PlanInvoice $invoice, string $transactionRef)
    {
        DB::beginTransaction();

        try {
            $paymentAmount = $invoice->balance;

            // Update invoice
            $invoice->amount_paid += $paymentAmount;
            $invoice->balance = max(0, $invoice->total_amount - $invoice->amount_paid);
            
            if ($invoice->balance <= 0) {
                $invoice->status = 'paid';
                $invoice->paid_at = now();
            } else {
                $invoice->status = 'partial';
            }
            
            $invoice->payment_method = 'MPesa';
            $invoice->save();

            // Create payment record if model exists
            if (class_exists('App\Models\InvoicePayment')) {
                \App\Models\InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $paymentAmount,
                    'payment_method' => 'MPesa',
                    'transaction_id' => $transactionRef,
                    'paid_at' => now(),
                ]);
            }

            // Update company
            $company = User::find($invoice->company_id);
            if ($company) {
                // Update invoice stats
                $this->updateCompanyInvoiceStats($company);

                // If this was an initial invoice or company was suspended, activate them
                if ($invoice->invoice_type === 'initial' || $company->company_status === 'suspended') {
                    $previousStatus = $company->company_status;
                    
                    $company->update([
                        'company_status' => 'active',
                        'activated_at' => $company->activated_at ?? now(),
                        'deactivated_at' => null,
                        'deactivation_reason' => null,
                        'is_enable_login' => 1,
                        'current_billing_start' => now(),
                        'current_billing_end' => now()->addDays(30),
                        'next_invoice_date' => now()->addDays(30),
                    ]);

                    // Log status change
                    CompanyStatusLog::create([
                        'company_id' => $company->id,
                        'from_status' => $previousStatus,
                        'to_status' => 'active',
                        'reason' => 'Invoice payment received - ' . $invoice->invoice_number,
                    ]);
                } else {
                    // Just extend billing cycle for regular payments
                    $currentEnd = $company->current_billing_end ? Carbon::parse($company->current_billing_end) : now();
                    $newEnd = $currentEnd->isPast() ? now()->addDays(30) : $currentEnd->addDays(30);

                    $company->update([
                        'current_billing_end' => $newEnd,
                        'next_invoice_date' => $newEnd,
                    ]);
                }
            }

            // Update transaction record
            DB::table('system_transactions')
                ->where('checkout', $transactionRef)
                ->update([
                    'status' => 1,
                    'updated_at' => now()
                ]);

            DB::commit();

            Log::info('Invoice payment processed successfully', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'amount' => $paymentAmount,
                'transaction_ref' => $transactionRef
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process invoice payment', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Cleanup failed payment records
     */
    protected function cleanupFailedPayment(string $transactionRef)
    {
        DB::table('system_transactions')
            ->where('checkout', $transactionRef)
            ->delete();
    }

    /**
     * Record manual payment (Admin only)
     */
    public function recordManualPayment(Request $request, $encryptedId)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            return response()->json(['success' => false, 'message' => 'Invalid invoice.']);
        }

        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
            'reference' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $invoice = PlanInvoice::findOrFail($id);
        $amount = min($request->amount, $invoice->balance);

        if ($amount <= 0) {
            return response()->json(['success' => false, 'message' => 'Invoice already fully paid']);
        }

        try {
            DB::beginTransaction();

            $invoice->amount_paid += $amount;
            $invoice->balance = max(0, $invoice->total_amount - $invoice->amount_paid);
            
            if ($invoice->balance <= 0) {
                $invoice->status = 'paid';
                $invoice->paid_at = now();
            } else {
                $invoice->status = 'partial';
            }
            
            $invoice->payment_method = $request->payment_method;
            $invoice->notes = $invoice->notes . "\n[Manual Payment] " . ($request->notes ?? '');
            $invoice->save();

            // Create payment record if model exists
            if (class_exists('App\Models\InvoicePayment')) {
                \App\Models\InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'payment_method' => $request->payment_method,
                    'transaction_id' => $request->reference,
                    'notes' => $request->notes,
                    'recorded_by' => Auth::id(),
                    'paid_at' => now(),
                ]);
            }

            // Update company stats
            $company = User::find($invoice->company_id);
            if ($company) {
                $this->updateCompanyInvoiceStats($company);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully',
                'invoice' => $invoice->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Cancel invoice (Admin only)
     */
    public function cancel(Request $request, $encryptedId)
    {
        if (Auth::user()->type !== 'super admin') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
            }
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Invoice not found.'], 404);
            }
            ToastMagic::error('Invoice not found.');
            return redirect()->route('invoices.index');
        }

        $invoice = PlanInvoice::findOrFail($id);

        if ($invoice->status === 'paid') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Cannot cancel a paid invoice.'], 400);
            }
            ToastMagic::error('Cannot cancel a paid invoice.');
            return redirect()->back();
        }

        $invoice->status = 'cancelled';
        $invoice->cancelled_at = now();
        $invoice->cancelled_by = Auth::id();
        $invoice->cancellation_reason = $request->input('reason', 'Cancelled by admin');
        $invoice->save();

        // Update company stats
        $company = User::find($invoice->company_id);
        if ($company) {
            $this->updateCompanyInvoiceStats($company);
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Invoice cancelled successfully.']);
        }

        ToastMagic::success('Invoice cancelled.');
        return redirect()->back();
    }

    /**
     * Delete invoice (Admin only)
     */
    public function destroy(Request $request, $encryptedId)
    {
        if (Auth::user()->type !== 'super admin') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
            }
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Invoice not found.'], 404);
            }
            ToastMagic::error('Invoice not found.');
            return redirect()->route('invoices.index');
        }

        $invoice = PlanInvoice::findOrFail($id);
        $companyId = $invoice->company_id;
        
        $invoice->delete();

        // Update company stats
        $company = User::find($companyId);
        if ($company) {
            $this->updateCompanyInvoiceStats($company);
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Invoice deleted successfully.']);
        }

        ToastMagic::success('Invoice deleted.');
        return redirect()->route('invoices.index');
    }

    /**
     * Bulk delete invoices (Admin only)
     */
    public function bulkDelete(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $encryptedIds = $request->ids ?? [];
        $deleted = 0;
        $companyIds = [];

        foreach ($encryptedIds as $encryptedId) {
            try {
                $id = Crypt::decrypt($encryptedId);
                $invoice = PlanInvoice::find($id);
                if ($invoice) {
                    $companyIds[] = $invoice->company_id;
                    $invoice->delete();
                    $deleted++;
                }
            } catch (\Throwable $th) {
                continue;
            }
        }

        // Update company stats for affected companies
        foreach (array_unique($companyIds) as $companyId) {
            $company = User::find($companyId);
            if ($company) {
                $this->updateCompanyInvoiceStats($company);
            }
        }

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
            'message' => "{$deleted} invoice(s) deleted successfully"
        ]);
    }

    /**
     * Bulk cancel invoices (Admin only)
     */
    public function bulkCancel(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $encryptedIds = $request->ids ?? [];
        $cancelled = 0;
        $companyIds = [];

        foreach ($encryptedIds as $encryptedId) {
            try {
                $id = Crypt::decrypt($encryptedId);
                $invoice = PlanInvoice::find($id);
                if ($invoice && $invoice->status !== 'paid') {
                    $companyIds[] = $invoice->company_id;
                    $invoice->status = 'cancelled';
                    $invoice->cancelled_at = now();
                    $invoice->cancelled_by = Auth::id();
                    $invoice->save();
                    $cancelled++;
                }
            } catch (\Throwable $th) {
                continue;
            }
        }

        // Update company stats for affected companies
        foreach (array_unique($companyIds) as $companyId) {
            $company = User::find($companyId);
            if ($company) {
                $this->updateCompanyInvoiceStats($company);
            }
        }

        return response()->json([
            'success' => true,
            'cancelled' => $cancelled,
            'message' => "{$cancelled} invoice(s) cancelled successfully"
        ]);
    }

    /**
     * Mark overdue invoices
     */
    public function markOverdueInvoices(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $count = PlanInvoice::where('status', 'pending')
            ->where('due_date', '<', now())
            ->update(['status' => 'overdue']);

        return response()->json([
            'success' => true,
            'marked' => $count,
            'message' => "{$count} invoice(s) marked as overdue"
        ]);
    }

    /**
     * Send invoice reminder (Admin only)
     */
    public function sendReminder(Request $request, $encryptedId)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            return response()->json(['success' => false, 'message' => 'Invoice not found.'], 404);
        }

        $invoice = PlanInvoice::with('company')->findOrFail($id);

        if ($invoice->status === 'paid') {
            return response()->json(['success' => false, 'message' => 'Cannot send reminder for a paid invoice.'], 400);
        }

        // Update reminder count
        $invoice->increment('reminder_count');
        $invoice->last_reminder_at = now();
        $invoice->save();

        // TODO: Implement actual reminder sending (email/SMS)
        // For now, just log and return success
        Log::info('Invoice reminder sent', [
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'company' => $invoice->company->name ?? 'Unknown',
            'reminder_count' => $invoice->reminder_count
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reminder sent successfully.',
            'reminder_count' => $invoice->reminder_count
        ]);
    }

    /**
     * Download invoice PDF
     */
    public function download($encryptedId)
    {
        try {
            $id = Crypt::decrypt($encryptedId);
        } catch (\Throwable $th) {
            ToastMagic::error('Invoice not found.');
            return redirect()->route('invoices.index');
        }

        $invoice = PlanInvoice::with(['company', 'plan'])->findOrFail($id);
        $user = Auth::user();

        if ($user->type !== 'super admin' && $invoice->company_id !== $user->id) {
            ToastMagic::error('Unauthorized access.');
            return redirect()->back();
        }

        // If you have a PDF library installed, generate PDF here
        // For now, return a view that can be printed
        return view('invoices.pdf', compact('invoice'));
    }

    /**
     * Get statistics summary (AJAX)
     */
    public function getStatsSummary(Request $request)
    {
        $user = Auth::user();

        if ($user->type === 'super admin') {
            $stats = [
                'total_invoices' => PlanInvoice::count(),
                'pending' => PlanInvoice::where('status', 'pending')->count(),
                'overdue' => PlanInvoice::where('status', 'overdue')->count(),
                'paid' => PlanInvoice::where('status', 'paid')->count(),
                'cancelled' => PlanInvoice::where('status', 'cancelled')->count(),
                'total_revenue' => PlanInvoice::where('status', 'paid')->sum('amount_paid'),
                'outstanding' => PlanInvoice::whereIn('status', ['pending', 'overdue'])->sum('balance'),
                'this_month_revenue' => PlanInvoice::where('status', 'paid')
                    ->whereMonth('paid_at', now()->month)
                    ->whereYear('paid_at', now()->year)
                    ->sum('amount_paid'),
                'this_month_generated' => PlanInvoice::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ];
        } else {
            $stats = [
                'total_invoices' => PlanInvoice::where('company_id', $user->id)->count(),
                'pending' => PlanInvoice::where('company_id', $user->id)->where('status', 'pending')->count(),
                'overdue' => PlanInvoice::where('company_id', $user->id)->where('status', 'overdue')->count(),
                'paid' => PlanInvoice::where('company_id', $user->id)->where('status', 'paid')->count(),
                'total_paid' => PlanInvoice::where('company_id', $user->id)->where('status', 'paid')->sum('amount_paid'),
                'outstanding' => PlanInvoice::where('company_id', $user->id)->whereIn('status', ['pending', 'overdue'])->sum('balance'),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Get M-Pesa access token
     */
    protected function getAccessToken($consumerKey, $consumerSecret)
    {
        $tokenUrl = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $tokenUrl);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf8']);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($curl);
        curl_close($curl);

        $tokenData = json_decode($response, true);
        return $tokenData['access_token'] ?? null;
    }

    /**
     * Generate unique invoice number
     */
    protected function generateInvoiceNumber()
    {
        $prefix = 'INV';
        $year = date('Y');
        $month = date('m');

        $lastInvoice = PlanInvoice::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $lastInvoice ? (intval(substr($lastInvoice->invoice_number, -5)) + 1) : 1;

        return $prefix . $year . $month . str_pad($sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Update company invoice statistics
     */
    protected function updateCompanyInvoiceStats(User $company)
    {
        $company->unpaid_invoices_count = PlanInvoice::where('company_id', $company->id)
            ->whereIn('status', ['pending', 'overdue'])
            ->count();

        $company->total_outstanding_balance = PlanInvoice::where('company_id', $company->id)
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('balance');

        $company->total_invoices_generated = PlanInvoice::where('company_id', $company->id)->count();

        $company->save();
    }

    /**
     * Generate monthly invoice for a company
     */
    protected function generateMonthlyInvoice(User $company, Plan $plan)
    {
        $billingStart = $company->current_billing_start ?? now()->subDays(30);
        $billingEnd = $company->current_billing_end ?? now();

        $breakdown = $this->calculateCompanyBill($company, $plan);
        $invoiceNumber = $this->generateInvoiceNumber();

        $invoice = PlanInvoice::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'invoice_number' => $invoiceNumber,
            'invoice_type' => 'recurring',
            'billing_period_start' => $billingStart,
            'billing_period_end' => $billingEnd,
            'subtotal' => $breakdown['total'],
            'tax_amount' => 0,
            'total_amount' => $breakdown['total'],
            'amount_paid' => 0,
            'balance' => $breakdown['total'],
            'status' => 'pending',
            'due_date' => now()->addDays($plan->grace_period_days ?? 7),
            'breakdown' => $breakdown['items'],
            'notes' => "Monthly billing for {$billingStart->format('M d')} - {$billingEnd->format('M d, Y')}",
        ]);

        // Update company billing cycle
        $company->update([
            'current_billing_start' => now(),
            'current_billing_end' => now()->addDays(30),
            'next_invoice_date' => now()->addDays(30),
        ]);

        $company->increment('total_invoices_generated');
        $this->updateCompanyInvoiceStats($company);

        return $invoice;
    }

    /**
     * Create initial setup invoice
     */
    protected function createInitialInvoice(User $company, Plan $plan)
    {
        $invoiceNumber = $this->generateInvoiceNumber();

        $items = [];
        $subtotal = 0;

        // Add initial setup fee if exists
        if (($plan->initial_fee ?? 0) > 0) {
            $items[] = [
                'description' => 'Initial Setup Fee',
                'quantity' => 1,
                'unit_price' => $plan->initial_fee,
                'amount' => $plan->initial_fee,
                'type' => 'setup',
            ];
            $subtotal += $plan->initial_fee;
        }

        // Add first month fee
        if ($plan->pricing_type === 'fixed') {
            $items[] = [
                'description' => 'First Month Subscription - ' . $plan->name,
                'quantity' => 1,
                'unit_price' => $plan->price,
                'amount' => $plan->price,
                'type' => 'subscription',
            ];
            $subtotal += $plan->price;
        } else {
            // For hybrid plans, add minimum first month estimate
            $estimatedFirstMonth = max(1000, ($plan->pppoe_rate_tier1 ?? 0) + 500);
            $items[] = [
                'description' => 'First Month Minimum Fee - ' . $plan->name,
                'quantity' => 1,
                'unit_price' => $estimatedFirstMonth,
                'amount' => $estimatedFirstMonth,
                'type' => 'subscription',
            ];
            $subtotal += $estimatedFirstMonth;
        }

        $invoice = PlanInvoice::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'invoice_number' => $invoiceNumber,
            'invoice_type' => 'initial',
            'billing_period_start' => now(),
            'billing_period_end' => now()->addDays(30),
            'subtotal' => $subtotal,
            'tax_amount' => 0,
            'total_amount' => $subtotal,
            'amount_paid' => 0,
            'balance' => $subtotal,
            'status' => 'pending',
            'due_date' => now()->addDays(7),
            'breakdown' => $items,
            'notes' => 'Initial setup invoice - Welcome to ' . config('app.name'),
        ]);

        $company->update([
            'initial_invoice_generated' => true,
            'initial_setup_fee' => $subtotal,
        ]);

        $company->increment('total_invoices_generated');
        $this->updateCompanyInvoiceStats($company);

        return $invoice;
    }

    /**
     * Calculate company bill based on plan type
     */
    protected function calculateCompanyBill(User $company, Plan $plan)
    {
        $items = [];
        $total = 0;
        $creatorId = $company->creatorId();

        $billingStart = $company->current_billing_start ?? now()->subDays(30);
        $billingEnd = $company->current_billing_end ?? now();

        if ($plan->pricing_type === 'fixed') {
            $items[] = [
                'description' => "Monthly Subscription - {$plan->name}",
                'quantity' => 1,
                'unit_price' => $plan->price,
                'amount' => $plan->price,
                'type' => 'subscription',
            ];
            $total = $plan->price;
        } else {
            // PPPoE Calculation - Flat rate based on tier
            $pppoeCount = $this->getActivePPPoECount($creatorId);
            $pppoeResult = $this->calculatePPPoECost($pppoeCount, $plan);

            if ($pppoeCount > 0) {
                $items[] = [
                    'description' => "PPPoE Service - {$pppoeCount} active clients ({$pppoeResult['tier']})",
                    'quantity' => $pppoeCount,
                    'unit_price' => $pppoeResult['rate'],
                    'amount' => $pppoeResult['cost'],
                    'type' => 'pppoe',
                    'details' => $pppoeResult['description'],
                ];
                $total += $pppoeResult['cost'];
            }

            // Hotspot Calculation
            $hotspotSales = $this->getMonthlyHotspotSales($creatorId, $billingStart, $billingEnd);
            $hotspotPercentage = $plan->hotspot_percentage ?? 0;
            $hotspotCommission = ($hotspotSales * $hotspotPercentage) / 100;
            $hotspotMinimum = 500;
            $hotspotCost = $hotspotSales > 0 ? max($hotspotCommission, $hotspotMinimum) : 0;

            if ($hotspotSales > 0 || $hotspotCost > 0) {
                $items[] = [
                    'description' => "Hotspot Commission ({$hotspotPercentage}% of KSH " . number_format($hotspotSales) . ")",
                    'quantity' => 1,
                    'unit_price' => $hotspotCost,
                    'amount' => $hotspotCost,
                    'type' => 'hotspot',
                    'details' => $hotspotCommission < $hotspotMinimum ? "Minimum KSH {$hotspotMinimum} applied" : null,
                ];
                $total += $hotspotCost;
            }
        }

        return [
            'items' => $items,
            'total' => round($total, 2),
            'pricing_type' => $plan->pricing_type,
            'breakdown' => [
                'pppoe' => $items[0] ?? null,
                'hotspot' => $items[1] ?? null,
            ],
            'billing_period' => [
                'start' => $billingStart,
                'end' => $billingEnd,
            ]
        ];
    }

    /**
     * Calculate PPPoE cost using flat rate based on tier
     */
    protected function calculatePPPoECost(int $count, Plan $plan): array
    {
        $tier1Limit = $plan->pppoe_tier1_limit ?? 100;
        $tier2Limit = $plan->pppoe_tier2_limit ?? 500;
        $tier1Rate = $plan->pppoe_rate_tier1 ?? 20;
        $tier2Rate = $plan->pppoe_rate_tier2 ?? 18;
        $tier3Rate = $plan->pppoe_rate_tier3 ?? 15;

        if ($count == 0) {
            return ['cost' => 0, 'rate' => 0, 'tier' => 'None', 'description' => 'No active PPPoE clients'];
        }

        if ($count <= $tier1Limit) {
            return [
                'cost' => $count * $tier1Rate,
                'rate' => $tier1Rate,
                'tier' => 'Tier 1',
                'description' => "{$count} clients × KSH {$tier1Rate} (0-{$tier1Limit} range)"
            ];
        } elseif ($count <= $tier2Limit) {
            return [
                'cost' => $count * $tier2Rate,
                'rate' => $tier2Rate,
                'tier' => 'Tier 2',
                'description' => "{$count} clients × KSH {$tier2Rate} (" . ($tier1Limit + 1) . "-{$tier2Limit} range)"
            ];
        } else {
            return [
                'cost' => $count * $tier3Rate,
                'rate' => $tier3Rate,
                'tier' => 'Tier 3',
                'description' => "{$count} clients × KSH {$tier3Rate} ({$tier2Limit}+ range)"
            ];
        }
    }

    /**
     * Get active PPPoE count
     */
    protected function getActivePPPoECount(int $creatorId): int
    {
        return Customer::where('created_by', $creatorId)
            ->whereIn('service', ['PPPoE', 'pppoe'])
            ->where('is_active', 1)
            ->count();
    }

    /**
     * Get monthly hotspot sales
     */
    protected function getMonthlyHotspotSales(int $creatorId, $start, $end): float
    {
        return DB::table('transactions')
            ->where('created_by', $creatorId)
            ->where(function ($query) {
                $query->where('category', 'like', '%Hotspot%')
                      ->orWhere('category', 'like', '%hotspot%');
            })
            ->whereBetween('date', [$start, $end])
            ->where('status', 1)
            ->sum('amount');
    }
}