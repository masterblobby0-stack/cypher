<?php
// app/Http/Controllers/NetPointsController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Package;
use App\Models\NetPointsSettings;
use App\Models\NetPointsBalance;
use App\Models\NetPointsTransaction;
use App\Models\NetPointsPackageRule;
use App\Models\NetPointsReward;
use App\Models\NetPointsRedemption;
use App\Models\NetPointsLeaderboardPrize;
use App\Services\NetPointsService;
use Auth;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class NetPointsController extends Controller
{
    protected $netPointsService;

    public function __construct(NetPointsService $netPointsService)
    {
        $this->netPointsService = $netPointsService;
    }

    /**
     * Dashboard/Overview
     */
    public function index()
    {
        $createdBy = Auth::user()->creatorId();
        $settings = NetPointsSettings::getSettings($createdBy);
        
        // Statistics
        $totalPointsIssued = NetPointsTransaction::where('created_by', $createdBy)
            ->whereIn('type', ['earned', 'bonus', 'referral', 'new_client'])
            ->sum('points');
            
        $totalPointsRedeemed = NetPointsTransaction::where('created_by', $createdBy)
            ->where('type', 'redeemed')
            ->sum('points');
            
        $activeMembers = NetPointsBalance::where('created_by', $createdBy)
            ->where('available_points', '>', 0)
            ->count();
            
        $totalRedemptions = NetPointsRedemption::where('created_by', $createdBy)
            ->where('status', 'completed')
            ->count();

        // Referral stats
        $totalReferrals = NetPointsBalance::where('created_by', $createdBy)
            ->sum('referral_count');

        $referralPointsAwarded = NetPointsTransaction::where('created_by', $createdBy)
            ->where('type', 'referral')
            ->sum('points');

        // Leaderboard
        $leaderboard = $this->netPointsService->getLeaderboard($createdBy);
        $leaderboardPrizes = $this->netPointsService->getLeaderboardPrizes($createdBy);

        // Recent transactions
        $recentTransactions = NetPointsTransaction::where('created_by', $createdBy)
            ->with('customer')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        // Rewards breakdown
        $rewardsByType = NetPointsRedemption::where('netpoints_redemptions.created_by', $createdBy)
            ->where('status', 'completed')
            ->join('netpoints_rewards', 'netpoints_redemptions.reward_id', '=', 'netpoints_rewards.id')
            ->selectRaw('netpoints_rewards.type, count(*) as count, sum(points_used) as points')
            ->groupBy('netpoints_rewards.type')
            ->get()
            ->keyBy('type');

        return view('netpoints.index', compact(
            'settings',
            'totalPointsIssued',
            'totalPointsRedeemed',
            'activeMembers',
            'totalRedemptions',
            'totalReferrals',
            'referralPointsAwarded',
            'leaderboard',
            'leaderboardPrizes',
            'recentTransactions',
            'rewardsByType'
        ));
    }

    /**
     * Settings page
     */
    public function settings()
    {
        $createdBy = Auth::user()->creatorId();
        $settings = NetPointsSettings::getSettings($createdBy);
        $packages = Package::where('created_by', $createdBy)->get();
        
        $packageRules = NetPointsPackageRule::where('created_by', $createdBy)
            ->with('package')
            ->get()
            ->keyBy('package_id');

        $leaderboardPrizes = NetPointsLeaderboardPrize::where('created_by', $createdBy)
            ->orderBy('position')
            ->get();

        return view('netpoints.settings', compact('settings', 'packages', 'packageRules', 'leaderboardPrizes'));
    }

    /**
     * Update settings
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'is_enabled' => 'boolean',
            'points_per_shilling' => 'required|numeric|min:0.01',
            'points_expiry_days' => 'nullable|integer|min:1',
            'enable_purchase_points' => 'boolean',
            'enable_referral_bonus' => 'boolean',
            'enable_new_client_bonus' => 'boolean',
            'enable_leaderboard' => 'boolean',
            'enable_time_rewards' => 'boolean',
            'enable_data_rewards' => 'boolean',
            'enable_balance_rewards' => 'boolean',
            'award_on_renewal' => 'boolean',
            'award_on_first_purchase' => 'boolean',
            'referral_bonus_points' => 'nullable|integer|min:0',
            'referee_bonus_points' => 'nullable|integer|min:0',
            'new_client_bonus_points' => 'nullable|integer|min:0',
            'new_client_bonus_on_first_purchase' => 'boolean',
            'leaderboard_period' => 'nullable|in:weekly,monthly,all_time',
            'leaderboard_top_count' => 'nullable|integer|min:3|max:100',
            'leaderboard_show_prizes' => 'boolean',
            'bonus_multiplier' => 'nullable|numeric|min:1',
            'bonus_start_date' => 'nullable|date',
            'bonus_end_date' => 'nullable|date|after:bonus_start_date',
            'min_redemption_points' => 'required|integer|min:1',
        ]);

        $createdBy = Auth::user()->creatorId();
        $settings = NetPointsSettings::getSettings($createdBy);
        
        $settings->update($request->only([
            'is_enabled',
            'points_per_shilling',
            'points_expiry_days',
            'enable_purchase_points',
            'enable_referral_bonus',
            'enable_new_client_bonus',
            'enable_leaderboard',
            'enable_time_rewards',
            'enable_data_rewards',
            'enable_balance_rewards',
            'award_on_renewal',
            'award_on_first_purchase',
            'referral_bonus_points',
            'referee_bonus_points',
            'new_client_bonus_points',
            'new_client_bonus_on_first_purchase',
            'leaderboard_period',
            'leaderboard_top_count',
            'leaderboard_show_prizes',
            'bonus_multiplier',
            'bonus_start_date',
            'bonus_end_date',
            'min_redemption_points',
        ]));

        ToastMagic::success('NetPoints settings updated successfully!');
        return redirect()->back();
    }

    /**
     * Update package rules
     */
    public function updatePackageRules(Request $request)
    {
        $request->validate([
            'packages' => 'required|array',
            'packages.*.is_active' => 'boolean',
            'packages.*.bonus_points' => 'nullable|integer|min:0',
            'packages.*.multiplier' => 'nullable|numeric|min:0.1|max:10',
        ]);

        $createdBy = Auth::user()->creatorId();

        foreach ($request->packages as $packageId => $ruleData) {
            NetPointsPackageRule::updateOrCreate(
                [
                    'package_id' => $packageId,
                    'created_by' => $createdBy,
                ],
                [
                    'is_active' => $ruleData['is_active'] ?? false,
                    'bonus_points' => $ruleData['bonus_points'] ?? 0,
                    'multiplier' => $ruleData['multiplier'] ?? 1.0,
                ]
            );
        }

        ToastMagic::success('Package rules updated successfully!');
        return redirect()->back();
    }

    /**
     * Update leaderboard prizes
     */
    public function updateLeaderboardPrizes(Request $request)
    {
        $request->validate([
            'prizes' => 'array',
            'prizes.*.position' => 'required|integer|min:1',
            'prizes.*.prize_name' => 'required|string|max:255',
            'prizes.*.prize_description' => 'nullable|string',
            'prizes.*.prize_type' => 'required|in:points,time,data,custom',
            'prizes.*.prize_value' => 'required|numeric|min:0',
            'prizes.*.is_active' => 'boolean',
        ]);

        $createdBy = Auth::user()->creatorId();

        // Clear existing prizes
        NetPointsLeaderboardPrize::where('created_by', $createdBy)->delete();

        // Insert new prizes
        if ($request->prizes) {
            foreach ($request->prizes as $prize) {
                NetPointsLeaderboardPrize::create([
                    'created_by' => $createdBy,
                    'position' => $prize['position'],
                    'prize_name' => $prize['prize_name'],
                    'prize_description' => $prize['prize_description'] ?? null,
                    'prize_type' => $prize['prize_type'],
                    'prize_value' => $prize['prize_value'],
                    'is_active' => $prize['is_active'] ?? true,
                ]);
            }
        }

        ToastMagic::success('Leaderboard prizes updated successfully!');
        return redirect()->back();
    }

    /**
     * Rewards management
     */
    public function rewards()
    {
        $createdBy = Auth::user()->creatorId();
        $settings = NetPointsSettings::getSettings($createdBy);
        
        $rewards = NetPointsReward::where('created_by', $createdBy)
            ->with('package')
            ->orderBy('sort_order')
            ->orderBy('points_required')
            ->get();
            
        $packages = Package::where('created_by', $createdBy)->get();

        return view('netpoints.rewards', compact('rewards', 'packages', 'settings'));
    }

   /**
 * Store new reward
 */
public function storeReward(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'type' => 'required|in:account_credit,time_extension,data_bonus',
        'points_required' => 'required|integer|min:1',
        'value' => 'nullable|numeric|min:0',
        'time_value' => 'nullable|numeric|min:1',
        'time_unit' => 'nullable|in:minutes,hours,days',
        'data_amount_mb' => 'nullable|integer|min:1',
        'data_value' => 'nullable|numeric|min:0',
        'package_id' => 'nullable|exists:packages,id',
        'usage_limit' => 'nullable|integer|min:1',
        'sort_order' => 'nullable|integer|min:0',
    ]);

    $createdBy = Auth::user()->creatorId();

    // Calculate value based on type
    $value = 0;
    $timeUnit = null;
    $dataAmountMb = null;

    switch ($request->type) {
        case 'account_credit':
            $value = $request->value ?? 0;
            break;
            
        case 'time_extension':
            $timeValue = $request->time_value ?? 0;
            $timeUnit = $request->time_unit ?? 'minutes';
            
            // Convert to minutes for storage
            $value = match($timeUnit) {
                'hours' => $timeValue * 60,
                'days' => $timeValue * 1440,
                default => $timeValue,
            };
            break;
            
        case 'data_bonus':
            $dataAmountMb = $request->data_amount_mb ?? 0;
            $value = $request->data_value ?? 0; // KES equivalent
            break;
    }

    NetPointsReward::create([
        'created_by' => $createdBy,
        'name' => $request->name,
        'description' => $request->description,
        'type' => $request->type,
        'points_required' => $request->points_required,
        'value' => $value,
        'time_unit' => $timeUnit,
        'data_amount_mb' => $dataAmountMb,
        'package_id' => $request->package_id ?: null,
        'is_active' => true,
        'usage_limit' => $request->usage_limit ?: null,
        'sort_order' => $request->sort_order ?? 0,
    ]);

    ToastMagic::success('Reward created successfully!');
    return redirect()->back();
}

    /**
     * Update reward
     */
    public function updateReward(Request $request, $id)
    {
        $reward = NetPointsReward::where('created_by', Auth::user()->creatorId())
            ->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'points_required' => 'required|integer|min:1',
            'value' => 'required|numeric|min:0',
            'time_unit' => 'nullable|in:minutes,hours,days',
            'data_amount_mb' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        // Calculate value in minutes if time_unit is provided
        $value = $request->value;
        if ($reward->type === 'time_extension' && $request->time_unit) {
            $value = match($request->time_unit) {
                'hours' => $request->value * 60,
                'days' => $request->value * 1440,
                default => $request->value,
            };
        }

        $reward->update([
            'name' => $request->name,
            'description' => $request->description,
            'points_required' => $request->points_required,
            'value' => $value,
            'time_unit' => $request->time_unit ?? $reward->time_unit,
            'data_amount_mb' => $request->data_amount_mb ?? $reward->data_amount_mb,
            'is_active' => $request->is_active ?? false,
            'sort_order' => $request->sort_order ?? 0,
        ]);

        ToastMagic::success('Reward updated successfully!');
        return redirect()->back();
    }

    /**
     * Delete reward
     */
    public function deleteReward($id)
    {
        $reward = NetPointsReward::where('created_by', Auth::user()->creatorId())
            ->findOrFail($id);
            
        $reward->delete();

        ToastMagic::success('Reward deleted successfully!');
        return redirect()->back();
    }

    /**
     * Leaderboard page
     */
    public function leaderboard()
    {
        $createdBy = Auth::user()->creatorId();
        $settings = NetPointsSettings::getSettings($createdBy);

        if (!$settings->enable_leaderboard) {
            ToastMagic::error('Leaderboard is not enabled.');
            return redirect()->route('netpoints.index');
        }

        $leaderboard = $this->netPointsService->getLeaderboard($createdBy);
        $prizes = $this->netPointsService->getLeaderboardPrizes($createdBy);

        return view('netpoints.leaderboard', compact('settings', 'leaderboard', 'prizes'));
    }

    /**
     * View customer NetPoints
     */
    public function customerPoints($customerId)
    {
        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);
            
        $summary = $this->netPointsService->getCustomerSummary($customer);
        
        $transactions = NetPointsTransaction::where('customer_id', $customer->id)
            ->where('created_by', $customer->created_by)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
            
        $redemptions = NetPointsRedemption::where('customer_id', $customer->id)
            ->where('created_by', $customer->created_by)
            ->with('reward')
            ->orderBy('created_at', 'desc')
            ->get();

        $availableRewards = $this->netPointsService->getAvailableRewards($customer->created_by, $customer);

        return view('netpoints.customer', compact('customer', 'summary', 'transactions', 'redemptions', 'availableRewards'));
    }

    /**
     * Award manual points to customer
     */
    public function awardPoints(Request $request, $customerId)
    {
        $request->validate([
            'points' => 'required|integer|min:1',
            'description' => 'required|string|max:255',
        ]);

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);

        $this->netPointsService->awardBonusPoints(
            $customer,
            $request->points,
            $request->description,
            'manual_award'
        );

        ToastMagic::success("Awarded {$request->points} points to {$customer->fullname}");
        return redirect()->back();
    }

    /**
     * Redeem points for customer (admin action)
     */
    public function redeemForCustomer(Request $request, $customerId)
    {
        $request->validate([
            'reward_id' => 'required|exists:netpoints_rewards,id',
        ]);

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);
            
        $reward = NetPointsReward::where('created_by', Auth::user()->creatorId())
            ->findOrFail($request->reward_id);

        $result = $this->netPointsService->redeemPoints($customer, $reward);

        if ($result['success']) {
            ToastMagic::success($result['message']);
        } else {
            ToastMagic::error($result['message']);
        }

        return redirect()->back();
    }

    /**
     * Apply referral code for customer
     */
    public function applyReferralCode(Request $request, $customerId)
    {
        $request->validate([
            'referral_code' => 'required|string|max:20',
        ]);

        $customer = Customer::where('created_by', Auth::user()->creatorId())
            ->findOrFail($customerId);

        $result = $this->netPointsService->applyReferralCode($customer, $request->referral_code);

        if ($result['success']) {
            ToastMagic::success($result['message']);
        } else {
            ToastMagic::error($result['message']);
        }

        return redirect()->back();
    }

    /**
     * API: Get available rewards for customer
     */
    public function getAvailableRewards(Request $request)
    {
        $createdBy = $request->created_by ?? Auth::user()->creatorId();
        $customerId = $request->customer_id;
        
        $customer = $customerId ? Customer::find($customerId) : null;
        $rewards = $this->netPointsService->getAvailableRewards($createdBy, $customer);

        return response()->json($rewards);
    }

    /**
     * API: Redeem points (for captive portal)
     */
    public function apiRedeem(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'reward_id' => 'required|exists:netpoints_rewards,id',
        ]);

        $customer = Customer::findOrFail($request->customer_id);
        $reward = NetPointsReward::findOrFail($request->reward_id);

        $result = $this->netPointsService->redeemPoints($customer, $reward);

        return response()->json($result);
    }

    /**
     * API: Apply referral code (for captive portal)
     */
    public function apiApplyReferral(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'referral_code' => 'required|string|max:20',
        ]);

        $customer = Customer::findOrFail($request->customer_id);
        $result = $this->netPointsService->applyReferralCode($customer, $request->referral_code);

        return response()->json($result);
    }

    /**
     * API: Get customer summary (for captive portal)
     */
    public function apiCustomerSummary(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
        ]);

        $customer = Customer::findOrFail($request->customer_id);
        $summary = $this->netPointsService->getCustomerSummary($customer);

        return response()->json($summary);
    }

    /**
     * API: Get leaderboard (for captive portal)
     */
    public function apiLeaderboard(Request $request)
    {
        $createdBy = $request->created_by;
        
        if (!$createdBy) {
            return response()->json(['error' => 'created_by is required'], 400);
        }

        $settings = NetPointsSettings::getSettings($createdBy);
        
        if (!$settings->enable_leaderboard) {
            return response()->json(['error' => 'Leaderboard is not enabled'], 403);
        }

        $leaderboard = $this->netPointsService->getLeaderboard($createdBy);
        $prizes = $settings->leaderboard_show_prizes 
            ? $this->netPointsService->getLeaderboardPrizes($createdBy) 
            : [];

        return response()->json([
            'leaderboard' => $leaderboard,
            'prizes' => $prizes,
            'period' => $settings->leaderboard_period,
        ]);
    }
}