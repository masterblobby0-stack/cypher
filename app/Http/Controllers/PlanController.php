<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\User;
use App\Models\Order;
use App\Models\Utility;
use App\Models\Customer;
use App\Models\PlanInvoice;
use App\Models\CompanyStatusLog;
use App\Helpers\CustomHelper;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PlanController extends Controller
{
    /**
     * Display plans index page
     */
    public function index()
    {
        if (!Auth::user()->can('manage plan')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $currentUser = Auth::user();
        $currentPlan = null;
        $currentBill = null;
        $pendingInvoices = collect();
        $recentInvoices = collect();
        $companyStats = null;
        $invoiceStats = null;

        if ($currentUser->type == 'super admin') {
            $plans = Plan::withCount(['companies' => function ($query) {
                $query->where('type', 'company');
            }])->paginate(6);

            // Get company statistics for admin dashboard
            $companyStats = [
                'total' => User::where('type', 'company')->count(),
                'active' => User::where('type', 'company')->where('company_status', 'active')->count(),
                'trial' => User::where('type', 'company')->where('company_status', 'trial')->count(),
                'suspended' => User::where('type', 'company')->where('company_status', 'suspended')->count(),
                'deactivated' => User::where('type', 'company')->where('company_status', 'deactivated')->count(),
            ];

            // Invoice statistics
            $invoiceStats = [
                'total' => PlanInvoice::count(),
                'pending' => PlanInvoice::where('status', 'pending')->count(),
                'overdue' => PlanInvoice::where('status', 'overdue')->count(),
                'paid' => PlanInvoice::where('status', 'paid')->count(),
                'total_revenue' => PlanInvoice::where('status', 'paid')->sum('amount_paid'),
                'outstanding' => PlanInvoice::whereIn('status', ['pending', 'overdue'])->sum('balance'),
            ];
        } else {
            $plans = Plan::where('is_disable', 1)->paginate(6);

            if ($currentUser->type == 'company' && $currentUser->plan) {
                $currentPlan = Plan::find($currentUser->plan);

                if ($currentPlan) {
                    $currentBill = $this->calculateCompanyBill($currentUser, $currentPlan);
                }

                $pendingInvoices = PlanInvoice::where('company_id', $currentUser->id)
                    ->whereIn('status', ['pending', 'overdue'])
                    ->orderBy('due_date', 'asc')
                    ->get();

                $recentInvoices = PlanInvoice::where('company_id', $currentUser->id)
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get();
            }
        }

        $arrDuration = [
            'Lifetime' => __('Lifetime'),
            'Month' => __('Per 30 Days'),
        ];

        $admin_payment_setting = Utility::getAdminPaymentSetting();
        $companyOrders = Order::where('user_id', '=', $currentUser->id)->paginate(5, ['*'], 'orders_page');
        $companyPlans = Plan::where('is_disable', 1)->paginate(4, ['*'], 'plans_page');

        return view('plan.index', compact(
            'plans',
            'admin_payment_setting',
            'currentPlan',
            'currentUser',
            'arrDuration',
            'companyOrders',
            'companyPlans',
            'currentBill',
            'pendingInvoices',
            'recentInvoices',
            'companyStats',
            'invoiceStats'
        ));
    }

    /**
     * Store a new plan
     */
    public function store(Request $request)
    {
        if (!Auth::user()->can('create plan')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $rules = [
            'name' => 'required|unique:plans',
            'pricing_type' => 'required|in:fixed,hybrid',
            'duration' => 'required',
            'max_customers' => 'required|numeric',
            'trial_days' => 'nullable|integer|min:0',
            'initial_fee' => 'nullable|numeric|min:0',
            'max_unpaid_invoices' => 'nullable|integer|min:1',
            'grace_period_days' => 'nullable|integer|min:1',
        ];

        if ($request->pricing_type === 'fixed') {
            $rules['price'] = 'required|numeric|min:0';
        } elseif ($request->pricing_type === 'hybrid') {
            $rules['hotspot_percentage'] = 'required|numeric|min:0|max:100';
            $rules['pppoe_rate_tier1'] = 'required|numeric|min:0';
            $rules['pppoe_rate_tier2'] = 'required|numeric|min:0';
            $rules['pppoe_rate_tier3'] = 'nullable|numeric|min:0';
            $rules['pppoe_tier1_limit'] = 'required|integer|min:1';
            $rules['pppoe_tier2_limit'] = 'nullable|integer|min:1';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back()->withInput();
        }

        $post = [
            'name' => $request->name,
            'pricing_type' => $request->pricing_type,
            'duration' => $request->duration,
            'max_customers' => $request->max_customers,
            'trial_days' => $request->trial_days ?? 7,
            'initial_fee' => $request->initial_fee ?? 0,
            'max_unpaid_invoices' => $request->max_unpaid_invoices ?? 3,
            'grace_period_days' => $request->grace_period_days ?? 7,
            'created_by' => Auth::id(),
        ];

        if ($request->pricing_type === 'fixed') {
            $post['price'] = $request->price;
            $post['hotspot_percentage'] = null;
            $post['pppoe_rate_tier1'] = null;
            $post['pppoe_rate_tier2'] = null;
            $post['pppoe_rate_tier3'] = null;
            $post['pppoe_tier1_limit'] = null;
            $post['pppoe_tier2_limit'] = null;
        } else {
            $post['price'] = 0;
            $post['hotspot_percentage'] = $request->hotspot_percentage;
            $post['pppoe_rate_tier1'] = $request->pppoe_rate_tier1;
            $post['pppoe_rate_tier2'] = $request->pppoe_rate_tier2;
            $post['pppoe_rate_tier3'] = $request->pppoe_rate_tier3;
            $post['pppoe_tier1_limit'] = $request->pppoe_tier1_limit;
            $post['pppoe_tier2_limit'] = $request->pppoe_tier2_limit;
        }

        if (Plan::create($post)) {
            ToastMagic::success('Plan successfully created.');
            return redirect()->back();
        } else {
            ToastMagic::error('Something went wrong.');
            return redirect()->back();
        }
    }

    /**
     * Show edit plan form
     */
    public function edit($plan_id)
    {
        if (!Auth::user()->can('edit plan')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $arrDuration = Plan::$arrDuration ?? [
            'Lifetime' => 'Lifetime',
            'Month' => 'Per 30 Days',
        ];
        $plan = Plan::find($plan_id);

        if (!$plan) {
            ToastMagic::error('Plan not found.');
            return redirect()->back();
        }

        return view('plan.edit', compact('plan', 'arrDuration'));
    }

    /**
     * Update a plan
     */
    public function update(Request $request, $plan_id)
    {
        if (!Auth::user()->can('edit plan')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $plan = Plan::find($plan_id);

        if (!$plan) {
            ToastMagic::error('Plan not found.');
            return redirect()->back();
        }

        $rules = [
            'name' => 'required|unique:plans,name,' . $plan_id,
            'pricing_type' => 'required|in:fixed,hybrid',
            'max_customers' => 'required|numeric',
            'trial_days' => 'nullable|integer|min:0',
            'initial_fee' => 'nullable|numeric|min:0',
            'max_unpaid_invoices' => 'nullable|integer|min:1',
            'grace_period_days' => 'nullable|integer|min:1',
        ];

        if ($plan_id != 1) {
            $rules['duration'] = 'required';
        }

        if ($request->pricing_type === 'fixed') {
            $rules['price'] = 'required|numeric|min:0';
        } elseif ($request->pricing_type === 'hybrid') {
            $rules['hotspot_percentage'] = 'required|numeric|min:0|max:100';
            $rules['pppoe_rate_tier1'] = 'required|numeric|min:0';
            $rules['pppoe_rate_tier2'] = 'required|numeric|min:0';
            $rules['pppoe_rate_tier3'] = 'nullable|numeric|min:0';
            $rules['pppoe_tier1_limit'] = 'required|integer|min:1';
            $rules['pppoe_tier2_limit'] = 'nullable|integer|min:1';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        $post = [
            'name' => $request->name,
            'pricing_type' => $request->pricing_type,
            'duration' => $request->duration,
            'max_customers' => $request->max_customers,
            'trial_days' => $request->trial_days ?? $plan->trial_days ?? 7,
            'initial_fee' => $request->initial_fee ?? $plan->initial_fee ?? 0,
            'max_unpaid_invoices' => $request->max_unpaid_invoices ?? $plan->max_unpaid_invoices ?? 3,
            'grace_period_days' => $request->grace_period_days ?? $plan->grace_period_days ?? 7,
        ];

        if ($request->pricing_type === 'fixed') {
            $post['price'] = $request->price;
            $post['hotspot_percentage'] = null;
            $post['pppoe_rate_tier1'] = null;
            $post['pppoe_rate_tier2'] = null;
            $post['pppoe_rate_tier3'] = null;
            $post['pppoe_tier1_limit'] = null;
            $post['pppoe_tier2_limit'] = null;
        } else {
            $post['price'] = 0;
            $post['hotspot_percentage'] = $request->hotspot_percentage;
            $post['pppoe_rate_tier1'] = $request->pppoe_rate_tier1;
            $post['pppoe_rate_tier2'] = $request->pppoe_rate_tier2;
            $post['pppoe_rate_tier3'] = $request->pppoe_rate_tier3;
            $post['pppoe_tier1_limit'] = $request->pppoe_tier1_limit;
            $post['pppoe_tier2_limit'] = $request->pppoe_tier2_limit;
        }

        if ($plan->update($post)) {
            ToastMagic::success('Plan successfully updated.');
            return redirect()->back();
        } else {
            ToastMagic::error('Something went wrong.');
            return redirect()->back();
        }
    }

    /**
     * Delete a plan
     */
    public function destroy(Request $request, $id)
    {
        if (!Auth::user()->can('delete plan')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $userPlan = User::where('plan', $id)->first();
        if ($userPlan != null) {
            ToastMagic::error('The company has subscribed to this plan, so it cannot be deleted.');
            return redirect()->back();
        }

        $plan = Plan::find($id);
        if ($plan) {
            $plan->delete();
            ToastMagic::success('Plan deleted successfully');
            return redirect()->back();
        } else {
            ToastMagic::error('Something went wrong');
            return redirect()->back();
        }
    }

    /**
     * Show plan (redirect to index)
     */
    public function show($id)
    {
        return redirect()->route('plans.index');
    }

    /**
     * Enable/Disable a plan
     */
    public function planDisable(Request $request)
    {
        if (!Auth::user()->can('edit plan')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $userPlan = User::where('plan', $request->id)->first();
        if ($userPlan != null && $request->is_disable == 0) {
            ToastMagic::error('The company has subscribed to this plan, so it cannot be disabled.');
            return redirect()->back();
        }

        Plan::where('id', $request->id)->update(['is_disable' => $request->is_disable]);

        if ($request->is_disable == 1) {
            ToastMagic::success('Plan successfully enabled.');
        } else {
            ToastMagic::success('Plan successfully disabled.');
        }

        return redirect()->back();
    }

    /**
     * Assign free plan to user
     */
    public function userPlan(Request $request)
    {
        $objUser = Auth::user();
        $planID = Crypt::decrypt($request->code);
        $plan = Plan::find($planID);

        if ($plan) {
            if ($plan->price <= 0 && $plan->pricing_type === 'fixed') {
                $objUser->assignPlan($plan->id);
                ToastMagic::success('Plan successfully activated.');
                return redirect()->route('plans.index');
            } else {
                ToastMagic::error('Something went wrong.');
                return redirect()->back();
            }
        } else {
            ToastMagic::error('Plan not found.');
            return redirect()->back();
        }
    }

    /**
     * Start trial for a plan
     */
    public function planTrial(Request $request, $plan)
    {
        $objUser = Auth::user();
        $planID = Crypt::decrypt($plan);
        $plan = Plan::find($planID);

        if ($plan) {
            $user = User::find($objUser->id);

            // Set trial period
            $trialDays = $plan->trial_days ?? 7;
            $user->trial_plan = $planID;
            $user->trial_ends_at = now()->addDays($trialDays);
            $user->company_status = 'trial';
            $user->current_billing_start = now();
            $user->current_billing_end = now()->addDays($trialDays);
            $user->save();

            $objUser->assignPlan($planID);

            // Log status change
            $this->logStatusChange($user, null, 'trial', 'Trial started for plan: ' . $plan->name);

            ToastMagic::success('Trial started! You have ' . $trialDays . ' days to explore.');
            return redirect()->route('plans.index');
        } else {
            ToastMagic::error('Plan not found.');
            return redirect()->back();
        }
    }
/**
 * Calculate company bill based on plan type
 */
public function calculateCompanyBill(User $company, Plan $plan = null)
{
    if (!$plan) {
        $plan = Plan::find($company->plan);
    }

    if (!$plan) {
        return [
            'total' => 0,
            'breakdown' => [],
            'pricing_type' => 'unknown',
            'items' => [],
            'billing_period' => [
                'start' => now()->subDays(30),
                'end' => now(),
            ]
        ];
    }

    $breakdown = [];
    $items = [];
    $total = 0;
    $creatorId = $company->creatorId();

    // Ensure billing dates are Carbon instances
    $billingStart = $company->current_billing_start 
        ? Carbon::parse($company->current_billing_start) 
        : now()->subDays(30);
    $billingEnd = $company->current_billing_end 
        ? Carbon::parse($company->current_billing_end) 
        : now();

    if ($plan->pricing_type === 'fixed') {
        $total = $plan->price;
        $breakdown['fixed'] = [
            'amount' => $plan->price,
            'description' => 'Fixed monthly price'
        ];
        $items[] = [
            'description' => "Monthly Subscription - {$plan->name}",
            'quantity' => 1,
            'unit_price' => $plan->price,
            'amount' => $plan->price,
            'type' => 'subscription',
        ];
    } else {
        // PPPoE calculation - FLAT RATE based on tier
        $pppoeCount = $this->getActivePPPoECount($creatorId);
        $pppoeResult = $this->calculatePPPoECost($pppoeCount, $plan);

        $breakdown['pppoe'] = [
            'count' => $pppoeCount,
            'current_tier' => $pppoeResult['tier'],
            'current_rate' => $pppoeResult['rate'],
            'tier1_limit' => $plan->pppoe_tier1_limit ?? 100,
            'tier2_limit' => $plan->pppoe_tier2_limit ?? 500,
            'tier1_rate' => $plan->pppoe_rate_tier1 ?? 0,
            'tier2_rate' => $plan->pppoe_rate_tier2 ?? 0,
            'tier3_rate' => $plan->pppoe_rate_tier3 ?? 0,
            'cost' => $pppoeResult['cost'],
            'amount' => $pppoeResult['cost'],
            'description' => $pppoeResult['description']
        ];
        $total += $pppoeResult['cost'];

        if ($pppoeCount > 0) {
            $items[] = [
                'description' => "PPPoE Service - {$pppoeCount} active clients ({$pppoeResult['tier']})",
                'quantity' => $pppoeCount,
                'unit_price' => $pppoeResult['rate'],
                'amount' => $pppoeResult['cost'],
                'type' => 'pppoe',
                'details' => $pppoeResult['description'],
            ];
        }

        // Hotspot calculation
        $hotspotSales = $this->getMonthlyHotspotSales($creatorId, $billingStart, $billingEnd);
        $hotspotPercentage = $plan->hotspot_percentage ?? 0;
        $hotspotCommission = ($hotspotSales * $hotspotPercentage) / 100;

        $hotspotMinimum = 500;
        $hotspotCost = $hotspotSales > 0 ? max($hotspotCommission, $hotspotMinimum) : 0;

        $breakdown['hotspot'] = [
            'sales' => $hotspotSales,
            'percentage' => $hotspotPercentage,
            'commission' => $hotspotCommission,
            'minimum' => $hotspotMinimum,
            'minimum_applied' => ($hotspotSales > 0 && $hotspotCommission < $hotspotMinimum),
            'amount' => $hotspotCost,
            'cost' => $hotspotCost,
            'description' => $hotspotPercentage . "% of KSH " . number_format($hotspotSales) . " = KSH " . number_format($hotspotCost)
        ];
        $total += $hotspotCost;

        if ($hotspotSales > 0 || $hotspotCost > 0) {
            $items[] = [
                'description' => "Hotspot Commission ({$hotspotPercentage}% of KSH " . number_format($hotspotSales) . ")",
                'quantity' => 1,
                'unit_price' => $hotspotCost,
                'amount' => $hotspotCost,
                'type' => 'hotspot',
                'details' => $hotspotCommission < $hotspotMinimum ? "Minimum KSH {$hotspotMinimum} applied" : null,
            ];
        }
    }

    return [
        'total' => round($total, 2),
        'breakdown' => $breakdown,
        'items' => $items,
        'pricing_type' => $plan->pricing_type ?? 'fixed',
        'plan' => $plan,
        'billing_period' => [
            'start' => $billingStart,  // Now guaranteed to be Carbon
            'end' => $billingEnd,      // Now guaranteed to be Carbon
        ]
    ];
}

    /**
     * Calculate PPPoE cost using FLAT RATE based on tier
     */
    protected function calculatePPPoECost($count, $plan)
    {
        $tier1Limit = $plan->pppoe_tier1_limit ?? 100;
        $tier2Limit = $plan->pppoe_tier2_limit ?? 500;
        $tier1Rate = $plan->pppoe_rate_tier1 ?? 20;
        $tier2Rate = $plan->pppoe_rate_tier2 ?? 18;
        $tier3Rate = $plan->pppoe_rate_tier3 ?? 15;

        if ($count == 0) {
            return [
                'cost' => 0,
                'rate' => 0,
                'tier' => 'None',
                'description' => 'No active PPPoE clients'
            ];
        }

        if ($count <= $tier1Limit) {
            $rate = $tier1Rate;
            $cost = $count * $rate;
            $tier = 'Tier 1';
            $description = "{$count} clients × KSH {$rate} (0-{$tier1Limit} range)";
        } elseif ($count <= $tier2Limit) {
            $rate = $tier2Rate;
            $cost = $count * $rate;
            $tier = 'Tier 2';
            $description = "{$count} clients × KSH {$rate} (" . ($tier1Limit + 1) . "-{$tier2Limit} range)";
        } else {
            $rate = $tier3Rate;
            $cost = $count * $rate;
            $tier = 'Tier 3';
            $description = "{$count} clients × KSH {$rate} ({$tier2Limit}+ range)";
        }

        return [
            'cost' => $cost,
            'rate' => $rate,
            'tier' => $tier,
            'description' => $description
        ];
    }

    /**
     * Get monthly hotspot sales
     */
    protected function getMonthlyHotspotSales($creatorId, $start = null, $end = null)
    {
        $query = DB::table('transactions')
            ->where('created_by', $creatorId)
            ->where(function ($query) {
                $query->where('category', 'Hotspot')
                    ->orWhere('category', 'hotspot')
                    ->orWhere('category', 'Hotspot-Renewal')
                    ->orWhere('category', 'like', '%Hotspot%');
            })
            ->where('status', 1);

        if ($start && $end) {
            $query->whereBetween('date', [$start, $end]);
        } else {
            $query->whereMonth('date', now()->month)
                ->whereYear('date', now()->year);
        }

        return $query->sum('amount');
    }

    /**
     * Get active PPPoE count
     */
    protected function getActivePPPoECount($creatorId)
    {
        return Customer::where('created_by', $creatorId)
            ->where(function ($query) {
                $query->where('service', 'PPPoE')
                    ->orWhere('service', 'pppoe');
            })
            ->where('is_active', 1)
            ->count();
    }

    /**
     * Calculate bill via AJAX
     */
    public function calculateBill(Request $request)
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

            $bill = $this->calculateCompanyBill($user, $plan);

            return response()->json([
                'success' => true,
                'data' => $bill
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Generate monthly invoice for a company
     */
    public function generateMonthlyInvoice(User $company, Plan $plan = null)
    {
        if (!$plan) {
            $plan = Plan::find($company->plan);
        }

        if (!$plan) {
            Log::warning("Cannot generate invoice - no plan for company {$company->id}");
            return null;
        }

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
            'total_invoices_generated' => $company->total_invoices_generated + 1,
        ]);

        $this->updateCompanyInvoiceStats($company);

        return $invoice;
    }

    /**
     * Generate initial setup invoice after trial
     */
    public function generateInitialInvoice(User $company, Plan $plan = null)
    {
        if (!$plan) {
            $plan = Plan::find($company->plan);
        }

        if (!$plan) {
            throw new \Exception('Company has no assigned plan');
        }

        $invoiceNumber = $this->generateInvoiceNumber();

        $items = [];
        $subtotal = 0;

        // Add initial setup fee if exists
        if ($plan->initial_fee > 0) {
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
            $estimatedFirstMonth = $this->calculateMinimumMonthlyFee($plan);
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
            'total_invoices_generated' => $company->total_invoices_generated + 1,
        ]);

        $this->updateCompanyInvoiceStats($company);

        return $invoice;
    }

    /**
     * Create custom invoice
     */
    public function createCustomInvoice(Request $request)
    {
        if (!Auth::user()->can('create invoice')) {
            return response()->json(['success' => false, 'message' => 'Permission denied']);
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

            $company->update([
                'total_invoices_generated' => $company->total_invoices_generated + 1,
            ]);

            $this->updateCompanyInvoiceStats($company);

            return response()->json([
                'success' => true,
                'message' => 'Custom invoice created successfully',
                'invoice' => $invoice
            ]);
        } catch (\Exception $e) {
            Log::error('Custom invoice creation failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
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
     * Calculate minimum monthly fee for hybrid plans
     */
    protected function calculateMinimumMonthlyFee(Plan $plan)
    {
        $pppoeMin = $plan->pppoe_rate_tier1 ?? 0;
        $hotspotMin = 500;

        return max(1000, $pppoeMin + $hotspotMin);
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

        $company->save();
    }

    /**
     * Start trial for a company
     */
    public function startCompanyTrial(User $company, Plan $plan = null)
    {
        $plan = $plan ?? Plan::find($company->plan);
        $trialDays = $plan ? ($plan->trial_days ?? 7) : 7;

        $company->update([
            'company_status' => 'trial',
            'trial_ends_at' => now()->addDays($trialDays),
            'current_billing_start' => now(),
            'current_billing_end' => now()->addDays($trialDays),
        ]);

        $this->logStatusChange($company, null, 'trial', 'New company registration - trial started');

        return $company;
    }

    /**
     * Activate a company
     */
    public function activateCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            DB::beginTransaction();

            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;
            $plan = Plan::find($company->plan);

            if (!$plan) {
                throw new \Exception('Company has no assigned plan');
            }

            // Generate initial invoice if not done yet
            if (!$company->initial_invoice_generated) {
                $this->generateInitialInvoice($company, $plan);
            }

            // Set up billing cycle
            $company->update([
                'company_status' => 'active',
                'activated_at' => now(),
                'deactivated_at' => null,
                'deactivation_reason' => null,
                'is_enable_login' => 1,
                'current_billing_start' => now(),
                'current_billing_end' => now()->addDays(30),
                'next_invoice_date' => now()->addDays(30),
            ]);

            $this->logStatusChange($company, $previousStatus, 'active', 'Company activated by admin', Auth::id());

            DB::commit();

            ToastMagic::success('Company activated successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Company activation failed: ' . $e->getMessage());
            ToastMagic::error('Activation failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Suspend a company
     */
    public function suspendCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;
            $reason = $request->input('reason', 'Manual suspension by admin');

            $company->update([
                'company_status' => 'suspended',
                'deactivation_reason' => $reason,
            ]);

            $this->logStatusChange($company, $previousStatus, 'suspended', $reason, Auth::id());

            ToastMagic::success('Company suspended successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Company suspension failed: ' . $e->getMessage());
            ToastMagic::error('Suspension failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Deactivate a company
     */
    public function deactivateCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;
            $reason = $request->input('reason', 'Manual deactivation by admin');

            $company->update([
                'company_status' => 'deactivated',
                'deactivated_at' => now(),
                'deactivation_reason' => $reason,
                'is_enable_login' => 0,
            ]);

            $this->logStatusChange($company, $previousStatus, 'deactivated', $reason, Auth::id());

            ToastMagic::success('Company deactivated successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Company deactivation failed: ' . $e->getMessage());
            ToastMagic::error('Deactivation failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Reactivate a company
     */
    public function reactivateCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;

            $company->update([
                'company_status' => 'active',
                'deactivated_at' => null,
                'deactivation_reason' => null,
                'is_enable_login' => 1,
            ]);

            $this->logStatusChange($company, $previousStatus, 'active', 'Company reactivated by admin', Auth::id());

            ToastMagic::success('Company reactivated successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Company reactivation failed: ' . $e->getMessage());
            ToastMagic::error('Reactivation failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * View company status history
     */
    public function companyStatusHistory($id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $company = User::with(['statusLogs' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }, 'statusLogs.changedByUser'])->findOrFail($id);

        return view('user.status_history', compact('company'));
    }

    /**
     * Log status change
     */
    protected function logStatusChange(User $company, ?string $from, string $to, string $reason, int $changedBy = null)
    {
        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by' => $changedBy ?? Auth::id(),
        ]);
    }

    /**
     * Process trial expirations (called by scheduler)
     */
    public function processTrialExpirations()
    {
        $expiredTrials = User::where('type', 'company')
            ->where('company_status', 'trial')
            ->where('trial_ends_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expiredTrials as $company) {
            try {
                $plan = Plan::find($company->plan);

                // Generate initial invoice if not done yet
                if ($plan && !$company->initial_invoice_generated) {
                    $this->generateInitialInvoice($company, $plan);
                }

                // Suspend until initial invoice is paid
                $company->update([
                    'company_status' => 'suspended',
                    'deactivation_reason' => 'Trial expired - pending initial payment',
                ]);

                $this->logStatusChange($company, 'trial', 'suspended', 'Trial expired - awaiting payment');
                $count++;
            } catch (\Exception $e) {
                Log::error("Failed to process trial expiration for company {$company->id}: " . $e->getMessage());
            }
        }

        return response()->json(['success' => true, 'processed' => $count]);
    }

    /**
     * Process monthly invoicing (called by scheduler)
     */
    public function processMonthlyInvoicing()
    {
        $companies = User::where('type', 'company')
            ->where('company_status', 'active')
            ->where('next_invoice_date', '<=', now())
            ->get();

        $generated = 0;
        $errors = [];

        foreach ($companies as $company) {
            try {
                $this->generateMonthlyInvoice($company);
                $generated++;
            } catch (\Exception $e) {
                $errors[] = "Company {$company->id}: {$e->getMessage()}";
                Log::error("Invoice generation failed for company {$company->id}: " . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'generated' => $generated,
            'errors' => $errors
        ]);
    }

    /**
     * Mark overdue invoices (called by scheduler)
     */
    public function markOverdueInvoices()
    {
        $count = PlanInvoice::where('status', 'pending')
            ->where('due_date', '<', now())
            ->update(['status' => 'overdue']);

        return response()->json(['success' => true, 'marked' => $count]);
    }

    /**
     * Check and suspend companies with too many unpaid invoices
     */
    public function processUnpaidInvoiceSuspensions()
    {
        $companies = User::where('type', 'company')
            ->where('company_status', 'active')
            ->get();

        $suspended = 0;

        foreach ($companies as $company) {
            $this->updateCompanyInvoiceStats($company);

            $plan = Plan::find($company->plan);
            $maxUnpaid = $plan ? ($plan->max_unpaid_invoices ?? 3) : 3;

            if ($company->unpaid_invoices_count >= $maxUnpaid) {
                $company->update([
                    'company_status' => 'suspended',
                    'deactivation_reason' => 'Maximum unpaid invoices reached (' . $company->unpaid_invoices_count . ')',
                ]);

                $this->logStatusChange(
                    $company,
                    'active',
                    'suspended',
                    'Auto-suspended: Maximum unpaid invoices reached'
                );

                $suspended++;
            }
        }

        return response()->json(['success' => true, 'suspended' => $suspended]);
    }

    /**
     * Get M-Pesa access token
     */
    public function getAccessToken($consumerKey, $consumerSecret)
    {
        $tokenUrl = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $tokenUrl);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf8']);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error || $httpCode != 200) {
            Log::error("Failed to get access token", [
                'error' => $error,
                'http_code' => $httpCode,
                'response' => $response
            ]);
            return null;
        }

        $tokenData = json_decode($response, true);
        return $tokenData['access_token'] ?? null;
    }

    /**
     * Initiate renewal payment
     */
    public function initiateRenewal(Request $request)
    {
        if (preg_match('/^(07|01)(\d{8})$/', $request->phone, $matches)) {
            $request->merge([
                'phone' => '254' . substr($matches[0], 1),
            ]);
        }

        $rules = [
            'plan' => 'required',
            'cID' => 'required',
            'phone' => ['required', 'regex:/^254(7|1)[0-9]{8}$/'],
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        $plan = Plan::findOrFail($request->plan);
        $user = User::findOrFail($request->cID);

        $amount = $this->calculateDynamicAmount($plan, $user);

        if ($amount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'No billable amount calculated. Please check your plan configuration.'
            ]);
        }

        $consumerKey = config('services.mpesa.consumer_key', '3AmVP1WFDQn7GrDH8GcSSKxcAvnJdZGC');
        $consumerSecret = config('services.mpesa.consumer_secret', '71Lybl6jUtxM0F35');
        $passkey = config('services.mpesa.passkey', 'aaebecea73082fa56af852606106b1316d5b4dfa2f12d0088800b0b88e4bb6e3');
        $shortcode = config('services.mpesa.shortcode', 4122323);
        $paybill = config('services.mpesa.paybill', 542542);
        $account = config('services.mpesa.account', '00106298786150');

        $access_token = self::getAccessToken($consumerKey, $consumerSecret);

        if (!$access_token) {
            Log::error("Invalid access token response");
            return response()->json([
                'success' => false,
                'message' => 'Failed to get access token.'
            ]);
        }

        $stk_url = 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
        $Timestamp = date("YmdHis", time());
        $Password = base64_encode($shortcode . $passkey . $Timestamp);
        $CallBackURL = config('services.mpesa.callback_url', 'https://app.nexpayisp.com/api/sys/system-callback');

        $curl_post_data = [
            'BusinessShortCode' => $shortcode,
            'Password' => $Password,
            'Timestamp' => $Timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int) $amount,
            'PartyA' => $request->phone,
            'PartyB' => $paybill,
            'PhoneNumber' => $request->phone,
            'CallBackURL' => $CallBackURL,
            'AccountReference' => $account,
            'TransactionDesc' => 'Plan Renewal - ' . $plan->name
        ];

        $data_string = json_encode($curl_post_data);

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $stk_url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);

        $curl_response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error || $httpCode >= 400) {
            Log::error("STK push failed", [
                'error' => $error,
                'http_code' => $httpCode,
                'response' => $curl_response
            ]);
            return response()->json([
                'success' => false,
                'message' => 'STK push request failed.'
            ]);
        }

        $response = json_decode($curl_response);

        if (!isset($response->CheckoutRequestID)) {
            Log::error('CheckoutRequestID not found', ['response' => $response]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment.'
            ]);
        }

        $checkoutRequestID = $response->CheckoutRequestID;

        $txnId = DB::table('system_transactions')->insertGetId([
            'checkout' => $checkoutRequestID,
            'status' => 0,
            'payment_method' => 'MPesa',
            'plan_id' => $plan->id,
            'company_id' => $user->company_id,
            'created_by' => $user->id,
            'amount' => $amount,
            'description' => 'Company Package Renewal - ' . $plan->name . ' (' . ucfirst($plan->pricing_type ?? 'fixed') . ')',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderID = 'NP' . strtoupper(substr(str_replace('.', '', uniqid('', true)), -8));

        DB::table('orders')->insert([
            'order_id' => $orderID,
            'checkout' => $checkoutRequestID,
            'txn_id' => $txnId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment request sent',
            'checkoutRequestID' => $checkoutRequestID,
            'cID' => $request->cID,
            'txn_id' => $txnId,
            'amount' => $amount
        ]);
    }

    /**
     * Calculate dynamic amount using FLAT RATE tier system
     */
    protected function calculateDynamicAmount(Plan $plan, User $user)
    {
        if ($plan->pricing_type === 'fixed') {
            return $plan->price;
        }

        $creatorId = $user->creatorId();

        // PPPoE - flat rate based on tier
        $pppoeCount = $this->getActivePPPoECount($creatorId);
        $pppoeResult = $this->calculatePPPoECost($pppoeCount, $plan);
        $pppoeCost = $pppoeResult['cost'];

        // Hotspot commission
        $hotspotSales = $this->getMonthlyHotspotSales($creatorId);
        $hotspotPercentage = $plan->hotspot_percentage ?? 0;
        $hotspotCommission = ($hotspotSales * $hotspotPercentage) / 100;
        $hotspotCost = $hotspotSales > 0 ? max($hotspotCommission, 500) : 0;

        $total = $pppoeCost + $hotspotCost;

        // Minimum charge of 100 if there's any activity
        if ($total < 100 && ($pppoeCount > 0 || $hotspotSales > 0)) {
            $total = 100;
        }

        return $total;
    }

    /**
     * Verify renewal payment
     */
    public function verifyRenewal(Request $request)
    {
        $rules = [
            'ref' => 'required',
            'cID' => 'required',
            'txn_id' => 'required'
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $trxId = $request->ref;
        $txnId = $request->txn_id;

        $consumerKey = config('services.mpesa.consumer_key', '3AmVP1WFDQn7GrDH8GcSSKxcAvnJdZGC');
        $consumerSecret = config('services.mpesa.consumer_secret', '71Lybl6jUtxM0F35');
        $passkey = config('services.mpesa.passkey', 'aaebecea73082fa56af852606106b1316d5b4dfa2f12d0088800b0b88e4bb6e3');
        $shortcode = config('services.mpesa.shortcode', 4122323);
        $timestamp = Carbon::rawParse('now')->format('YmdHis');
        $password = base64_encode($shortcode . $passkey . $timestamp);

        $access_token = self::getAccessToken($consumerKey, $consumerSecret);

        $stkQueryData = [
            "BusinessShortCode" => $shortcode,
            "Password" => $password,
            "Timestamp" => $timestamp,
            "CheckoutRequestID" => $trxId
        ];

        $url = "https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($stkQueryData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode((string) $response);

        $status = 'pending';
        $entry = DB::table('system_transactions')->where('checkout', $trxId)->first();

        if (!$entry) {
            return response()->json([
                'success' => false,
                'status' => 'not_found',
                'message' => 'Transaction not found'
            ]);
        }

        $plan = Plan::findOrFail($entry->plan_id);
        $user = Auth::user();

        if (isset($result->errorCode) && $result->errorCode === '500.001.1001') {
            $status = 'processing';
        } elseif (isset($result->ResultCode)) {
            switch ((int) $result->ResultCode) {
                case 0:
                    $status = 'confirmed';

                    $assignPlan = $this->updateExpiry($user->id, $plan->id);

                    if (is_array($assignPlan) && ($assignPlan['is_success'] ?? false)) {
                        Order::where('txn_id', $txnId)->update([
                            'email' => $user->email,
                            'name' => $user->name,
                            'plan_name' => $plan->name,
                            'plan_id' => $plan->id,
                            'price' => $entry->amount,
                            'price_currency' => $user->planPrice()['currency'] ?? 'KES',
                            'payment_status' => 'success',
                            'payment_type' => 'Mpesa',
                            'user_id' => $user->id,
                            'updated_at' => now(),
                        ]);

                        DB::table('system_transactions')
                            ->where('checkout', $trxId)
                            ->update(['status' => 1]);
                    }
                    break;

                case 1032:
                    $status = 'cancelled';
                    DB::table('orders')->where('checkout', $trxId)->delete();
                    DB::table('system_transactions')->where('checkout', $trxId)->delete();
                    break;

                case 1:
                    $status = 'insufficient_funds';
                    DB::table('orders')->where('checkout', $trxId)->delete();
                    DB::table('system_transactions')->where('checkout', $trxId)->delete();
                    break;

                default:
                    $status = 'failed';
                    DB::table('system_transactions')->where('checkout', $trxId)->delete();
                    DB::table('orders')->where('checkout', $trxId)->delete();
                    break;
            }
        }

        return response()->json([
            'success' => true,
            'status' => $status,
        ]);
    }

    /**
     * Update expiry date
     */
    public function updateExpiry($id, $planId)
    {
        try {
            $user = User::findOrFail($id);
            $plan = Plan::find($planId);

            // Update billing cycle
            $user->plan = $planId;
            $user->company_status = 'active';
            $user->current_billing_start = now();
            $user->current_billing_end = now()->addDays(30);
            $user->next_invoice_date = now()->addDays(30);
            $user->plan_expire_date = now()->addDays(30);
            $user->save();

            // Log if reactivated from suspension
            if ($user->wasChanged('company_status')) {
                $this->logStatusChange($user, 'suspended', 'active', 'Payment received - account reactivated');
            }

            return ['is_success' => true];
        } catch (\Exception $e) {
            Log::error('Error updating expiry', ['error' => $e->getMessage()]);
            return ['is_success' => false];
        }
    }

    /**
     * Show available plans
     */
    public function available()
    {
        $plans = Plan::where('is_disable', 1)->get();
        $admin_payment_setting = Utility::getAdminPaymentSetting();

        return view('plan.available', compact('plans', 'admin_payment_setting'));
    }

    /**
     * Get companies by plan
     */
    public function companiesByPlan($planId)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $plan = Plan::findOrFail($planId);
        $companies = User::where('type', 'company')
            ->where('plan', $planId)
            ->with(['planInvoices' => function ($query) {
                $query->orderBy('created_at', 'desc')->limit(5);
            }])
            ->paginate(10);

        return view('plan.companies', compact('plan', 'companies'));
    }

    /**
     * Get plan statistics
     */
    public function planStatistics($planId)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied']);
        }

        $plan = Plan::findOrFail($planId);

        $stats = [
            'total_companies' => User::where('type', 'company')->where('plan', $planId)->count(),
            'active_companies' => User::where('type', 'company')->where('plan', $planId)->where('company_status', 'active')->count(),
            'trial_companies' => User::where('type', 'company')->where('plan', $planId)->where('company_status', 'trial')->count(),
            'suspended_companies' => User::where('type', 'company')->where('plan', $planId)->where('company_status', 'suspended')->count(),
            'total_invoices' => PlanInvoice::where('plan_id', $planId)->count(),
            'total_revenue' => PlanInvoice::where('plan_id', $planId)->where('status', 'paid')->sum('amount_paid'),
            'outstanding_balance' => PlanInvoice::where('plan_id', $planId)->whereIn('status', ['pending', 'overdue'])->sum('balance'),
        ];

        return response()->json(['success' => true, 'data' => $stats]);
    }

    /**
     * Bulk generate invoices for all active companies
     */
    public function bulkGenerateInvoices(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied']);
        }

        $companies = User::where('type', 'company')
            ->where('company_status', 'active')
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

                $this->generateMonthlyInvoice($company);
                $generated++;
            } catch (\Exception $e) {
                $errors[] = "Company {$company->name} ({$company->id}): {$e->getMessage()}";
            }
        }

        return response()->json([
            'success' => true,
            'generated' => $generated,
            'skipped' => $skipped,
            'errors' => $errors,
        ]);
    }

    /**
     * Export plan data
     */
    public function export(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $plans = Plan::withCount(['companies' => function ($query) {
            $query->where('type', 'company');
        }])->get();

        // Return CSV or Excel based on request
        $format = $request->input('format', 'csv');

        if ($format === 'csv') {
            $filename = 'plans_export_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ];

            $callback = function () use ($plans) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['ID', 'Name', 'Pricing Type', 'Price', 'Trial Days', 'Initial Fee', 'Companies Count', 'Status', 'Created At']);

                foreach ($plans as $plan) {
                    fputcsv($file, [
                        $plan->id,
                        $plan->name,
                        $plan->pricing_type,
                        $plan->price,
                        $plan->trial_days,
                        $plan->initial_fee,
                        $plan->companies_count,
                        $plan->is_disable ? 'Enabled' : 'Disabled',
                        $plan->created_at->format('Y-m-d H:i:s'),
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        return redirect()->back();
    }
}