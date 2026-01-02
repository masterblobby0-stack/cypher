<?php

namespace App\Http\Controllers;

use App\Models\OffPeakSettings;
use App\Models\OffPeakPackageRule;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class OffPeakSettingsController extends Controller
{
    public function index()
    {
        if (!Auth::user()->can('manage package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $userId = Auth::user()->creatorId();
        $settings = OffPeakSettings::getSettings($userId);
        $packages = Package::with('bandwidth')->where('created_by', $userId)->get();

        $packageRules = OffPeakPackageRule::where('created_by', $userId)
            ->get()
            ->keyBy('package_id');

        $daysOfWeek = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday',
        ];

        $boostTypes = [
            'unlimited' => 'Unlimited Speed',
            'double' => 'Double Speed (2x)',
            'custom' => 'Custom Multiplier',
        ];

        $packageBoostTypes = [
            'unlimited' => 'Unlimited Speed',
            'double' => 'Double Speed (2x)',
            'custom' => 'Custom Multiplier',
            'specific' => 'Specific Speed',
        ];

        $arrSpeed = [
            'K' => 'Kbps',
            'M' => 'Mbps',
        ];

        return view('settings.off-peak', compact(
            'settings',
            'packages',
            'packageRules',
            'daysOfWeek',
            'boostTypes',
            'packageBoostTypes',
            'arrSpeed'
        ));
    }

    public function store(Request $request)
    {
        if (!Auth::user()->can('manage package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $request->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'boost_type' => 'required|in:unlimited,double,custom',
            'custom_multiplier' => 'nullable|integer|min:2|max:10',
            'days_active' => 'nullable|array',
            'days_active.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
        ]);

        $userId = Auth::user()->creatorId();

        OffPeakSettings::updateOrCreate(
            ['created_by' => $userId],
            [
                'is_enabled' => $request->boolean('is_enabled'),
                'start_time' => $request->start_time . ':00',
                'end_time' => $request->end_time . ':00',
                'boost_type' => $request->boost_type,
                'custom_multiplier' => $request->boost_type === 'custom' ? $request->custom_multiplier : null,
                'days_active' => $request->days_active ?? [],
                'apply_to_all_packages' => $request->boolean('apply_to_all_packages', true),
            ]
        );

        ToastMagic::success('Off-peak settings saved successfully.');
        return redirect()->back();
    }

    public function updatePackageRule(Request $request, $packageId)
    {
        if (!Auth::user()->can('manage package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $request->validate([
            'boost_type' => 'required|in:unlimited,double,custom,specific',
            'custom_multiplier' => 'nullable|integer|min:2|max:10',
            'off_peak_down_speed' => 'nullable|integer|min:1',
            'off_peak_down_unit' => 'nullable|in:K,M',
            'off_peak_up_speed' => 'nullable|integer|min:1',
            'off_peak_up_unit' => 'nullable|in:K,M',
        ]);

        $userId = Auth::user()->creatorId();

        // Verify package belongs to this user
        $package = Package::where('id', $packageId)->where('created_by', $userId)->first();
        if (!$package) {
            ToastMagic::error('Package not found.');
            return redirect()->back();
        }

        OffPeakPackageRule::updateOrCreate(
            [
                'package_id' => $packageId,
                'created_by' => $userId,
            ],
            [
                'is_enabled' => $request->boolean('is_enabled'),
                'boost_type' => $request->boost_type,
                'custom_multiplier' => $request->boost_type === 'custom' ? $request->custom_multiplier : null,
                'off_peak_down_speed' => $request->boost_type === 'specific' ? $request->off_peak_down_speed : null,
                'off_peak_down_unit' => $request->boost_type === 'specific' ? $request->off_peak_down_unit : null,
                'off_peak_up_speed' => $request->boost_type === 'specific' ? $request->off_peak_up_speed : null,
                'off_peak_up_unit' => $request->boost_type === 'specific' ? $request->off_peak_up_unit : null,
            ]
        );

        ToastMagic::success('Package off-peak rule saved successfully.');
        return redirect()->back();
    }

    public function deletePackageRule($packageId)
    {
        if (!Auth::user()->can('manage package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $userId = Auth::user()->creatorId();

        OffPeakPackageRule::where('package_id', $packageId)
            ->where('created_by', $userId)
            ->delete();

        ToastMagic::success('Package rule deleted.');
        return redirect()->back();
    }
}