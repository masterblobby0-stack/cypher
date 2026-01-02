<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\Utility;
use App\Models\User;
use App\Models\Customer;
use App\Models\Nas;
use App\Models\Router;
use App\Models\RouterPackage;
use App\Models\NetPointsSettings;
use App\Models\NetPointsPackageRule;
use App\Models\OffPeakSettings;
use App\Models\OffPeakPackageRule;
use App\Helpers\CustomHelper;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class PackageController extends Controller
{

    public function index()
    {
        if (Auth::user()->can('manage package')) {
            $packages = Package::with('bandwidth')->where('created_by', Auth::user()->creatorId())->get();
            $admin_payment_setting = Utility::getCompanyPaymentSetting(Auth::user()->creatorId());
            
            foreach ($packages as $package) {
                $package->status = $this->isPackageAssigned($package->id) ? 'Active' : 'Inactive';
                $package->assigned_sites_count = RouterPackage::where('package_id', $package->id)->count();
            }

            $pppoePackages = $packages->where('type', 'PPPoE');
            $hotspotPackages = $packages->where('type', 'Hotspot');
            
            $arrDevices = [
                'Radius' => __('Radius'),
                'API' => __('API'),
            ];
            $arrValidity = [
                'Minutes' => __('Minutes'),
                'Hours' => __('Hours'),
                'Days' => __('Days'),
                'Months' => __('Months'),
            ];
            $arrSpeed = [
                'K' => __('Kbps'),
                'M' => __('Mbps'),
            ];
            $arrfup = [
                'MB' => __('MB'),
                'GB' => __('GB'),
                'TB' => __('TB'),
            ];
            $arrdata = [
                'MB' => __('MB'),
                'GB' => __('GB'),
                'TB' => __('TB'),
            ];
            $arrType = [
                'PPPoE' => __('PPPoE'),
                'Hotspot' => __('Hotspot'),
            ];
            $arrTax = [
                'Inclusive' => __('Inclusive'),
                'Exclusive' => __('Exclusive'),
            ];
            
            $routers = Router::where('created_by', Auth::user()->creatorId())->get();
            $netpointsSettings = NetPointsSettings::getSettings(Auth::user()->id);
            $offPeakSettings = OffPeakSettings::getSettings(Auth::user()->creatorId());
            
            return view('package.index', compact(
                'pppoePackages', 
                'hotspotPackages', 
                'admin_payment_setting', 
                'arrDevices', 
                'arrValidity', 
                'arrSpeed', 
                'arrType', 
                'arrTax', 
                'arrfup', 
                'arrdata',
                'routers',
                'netpointsSettings',
                'offPeakSettings'
            ));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    private function isPackageAssigned($packageId)
    {
        return RouterPackage::where('package_id', $packageId)->exists();
    }

    public function create()
    {
        if (\Auth::user()->can('create package')) {
            $arrDevices = [
                'Radius' => __('Radius'),
                'API' => __('API'),
            ];
            $arrValidity = [
                'Minutes' => __('Minutes'),
                'Hours' => __('Hours'),
                'Days' => __('Days'),
                'Months' => __('Months'),
            ];
            $arrSpeed = [
                'K' => __('Kbps'),
                'M' => __('Mbps'),
            ];
            $arrfup = [
                'MB' => __('MB'),
                'GB' => __('GB'),
                'TB' => __('TB'),
            ];
            $arrdata = [
                'MB' => __('MB'),
                'GB' => __('GB'),
                'TB' => __('TB'),
            ];
            $arrType = [
                'PPPoE' => __('PPPoE'),
                'Hotspot' => __('Hotspot'),
            ];
            $arrTax = [
                'Inclusive' => __('Inclusive'),
                'Exclusive' => __('Exclusive'),
            ];

            $netpointsSettings = NetPointsSettings::getSettings(\Auth::user()->id);
            $routers = Router::where('created_by', \Auth::user()->creatorId())->get();
            $offPeakSettings = OffPeakSettings::getSettings(\Auth::user()->creatorId());

            return view('package.create', compact(
                'arrDevices',
                'arrValidity',
                'arrSpeed',
                'arrType',
                'arrTax',
                'arrfup',
                'arrdata',
                'netpointsSettings',
                'routers',
                'offPeakSettings'
            ));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function store(Request $request)
    {
        if (!Auth::user()->can('create package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $rules = [
            'name_plan' => [
                'required',
                Rule::unique('packages', 'name_plan')
                    ->where(fn($query) => $query->where('created_by', Auth::user()->id))
            ],
            'price'             => 'required|numeric',
            'validity'          => 'required|integer',
            'validity_unit'     => 'required|string',
            'rate_down'         => 'required|integer',
            'rate_down_unit'    => 'required|string',
            'rate_up'           => 'required|integer',
            'rate_up_unit'      => 'required|string',
            'tax_value'         => 'nullable|integer',
            'tax_type'          => 'nullable|string',
            'burst'             => 'nullable|string',
            'type'              => 'required|string',
            'shared_users'      => 'nullable|integer',
            'data_limit'        => 'nullable|numeric',
            'data_unit'         => 'nullable|string',
            'fup_limit'         => 'nullable|numeric',
            'fup_unit'          => 'nullable|string',
            'fup_down_speed'    => 'nullable|numeric',
            'fup_down_unit'     => 'nullable|string',
            'fup_up_speed'      => 'nullable|numeric',
            'fup_up_unit'       => 'nullable|string',
            'netpoints_enabled'    => 'nullable',
            'netpoints_multiplier' => 'nullable|numeric|min:0.1|max:10',
            'netpoints_bonus'      => 'nullable|integer|min:0',
            'router_ids'        => 'nullable|array',
            'router_ids.*'      => 'exists:routers,id',
            'offpeak_enabled'      => 'nullable',
            'offpeak_boost_type'   => 'nullable|in:unlimited,double,custom,specific',
            'offpeak_multiplier'   => 'nullable|integer|min:2|max:10',
            'offpeak_down_speed'   => 'nullable|integer|min:1',
            'offpeak_down_unit'    => 'nullable|in:K,M',
            'offpeak_up_speed'     => 'nullable|integer|min:1',
            'offpeak_up_unit'      => 'nullable|in:K,M',
        ];

        $validator = \Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->route('packages.index');
        }

        DB::beginTransaction();

        if ($request->tax_type == 'Inclusive') {
            $finalPrice = $request->price;
        } elseif ($request->tax_type == 'Exclusive') {
            $taxAmount  = ($request->price * $request->tax_value) / 100;
            $finalPrice = $request->price + $taxAmount;
        } else {
            $finalPrice = $request->price;
        }

        try {
            $packageData = [
                'device'          => 'Radius',
                'name_plan'       => $request->name_plan,
                'price'           => $finalPrice,
                'type'            => $request->type,
                'shared_users'    => $request->shared_users ?? null,
                'validity'        => $request->validity,
                'validity_unit'   => $request->validity_unit,
                'tax_value'       => $request->tax_value ?? null,
                'tax_type'        => $request->tax_type ?? null,
                'data_limit'      => $request->data_limit ?? null,
                'data_unit'       => $request->data_unit ?? null,
                'created_by'      => Auth::user()->id,
            ];

            if ($request->enable_limit == 1) {
                $packageData['typebp'] = 'Limited';
            } else {
                $packageData['typebp'] = 'Unlimited';
            }

            if ($request->enable_fup == 1) {
                $packageData['fup_limit_status']  = 1;
                $packageData['fup_limit']         = $request->fup_limit;
                $packageData['fup_unit']          = $request->fup_unit;
                $packageData['fup_down_speed']    = $request->fup_down_speed;
                $packageData['fup_down_unit']     = $request->fup_down_unit;
                $packageData['fup_up_speed']      = $request->fup_up_speed;
                $packageData['fup_up_unit']       = $request->fup_up_unit;
            }

            $package = Package::create($packageData);

            $bandwidth = Bandwidth::create([
                'package_id'     => $package->id,
                'name_plan'      => $package->name_plan,
                'rate_down'      => $request->rate_down,
                'rate_down_unit' => $request->rate_down_unit,
                'rate_up'        => $request->rate_up,
                'rate_up_unit'   => $request->rate_up_unit,
                'burst'          => $request->burst,
                'created_by'     => Auth::user()->id,
            ]);

            $assignedCount = 0;
            if ($request->has('router_ids') && is_array($request->router_ids)) {
                foreach ($request->router_ids as $routerId) {
                    RouterPackage::create([
                        'router_id'  => $routerId,
                        'package_id' => $package->id,
                    ]);
                    $assignedCount++;
                }
                Log::info("Package {$package->id} assigned to routers: " . implode(', ', $request->router_ids));
            }

            $netpointsSettings = NetPointsSettings::getSettings(Auth::user()->id);
            if ($netpointsSettings && $netpointsSettings->is_enabled) {
                NetPointsPackageRule::create([
                    'package_id'   => $package->id,
                    'created_by'   => Auth::user()->id,
                    'is_active'    => $request->boolean('netpoints_enabled', true),
                    'multiplier'   => $request->netpoints_multiplier ?? 1.0,
                    'bonus_points' => $request->netpoints_bonus ?? 0,
                ]);
            }

            $offPeakSettings = OffPeakSettings::getSettings(Auth::user()->creatorId());
            if ($offPeakSettings && $offPeakSettings->is_enabled) {
                OffPeakPackageRule::create([
                    'package_id'          => $package->id,
                    'created_by'          => Auth::user()->creatorId(),
                    'is_enabled'          => $request->boolean('offpeak_enabled', false),
                    'boost_type'          => $request->offpeak_boost_type ?? 'double',
                    'custom_multiplier'   => $request->offpeak_boost_type === 'custom' ? $request->offpeak_multiplier : null,
                    'off_peak_down_speed' => $request->offpeak_boost_type === 'specific' ? $request->offpeak_down_speed : null,
                    'off_peak_down_unit'  => $request->offpeak_boost_type === 'specific' ? $request->offpeak_down_unit : null,
                    'off_peak_up_speed'   => $request->offpeak_boost_type === 'specific' ? $request->offpeak_up_speed : null,
                    'off_peak_up_unit'    => $request->offpeak_boost_type === 'specific' ? $request->offpeak_up_unit : null,
                ]);
            }

            $group_name = 'package_' . $package->id;
            $down = $this->convertBandwidth($bandwidth->rate_down, $bandwidth->rate_down_unit);
            $up = $this->convertBandwidth($bandwidth->rate_up, $bandwidth->rate_up_unit);
            $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
            $createdBy = Auth::user()->id;
            $shared_users = $package->shared_users;

            DB::table('radgroupcheck')->insert([
                ['groupname' => $group_name, 'attribute' => 'Auth-Type', 'op' => ':=', 'value' => 'Accept', 'created_by' => $createdBy],
                ['groupname' => $group_name, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
            ]);

            $radgroupreplyData = [
                ['groupname' => $group_name, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
                ['groupname' => $group_name, 'attribute' => 'Ascend-Data-Rate', 'op' => ':=', 'value' => $up, 'created_by' => $createdBy],
                ['groupname' => $group_name, 'attribute' => 'Ascend-Xmit-Rate', 'op' => ':=', 'value' => $down, 'created_by' => $createdBy],
            ];

            if ($request->enable_limit == 1 && $request->data_limit && $request->data_unit) {
                $dataLimitBytes = $this->convertDataLimit($request->data_limit, $request->data_unit);

                if ($dataLimitBytes > 4294967295) {
                    $gigawords = floor($dataLimitBytes / 4294967296);
                    $octets = $dataLimitBytes % 4294967296;

                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $octets, 'created_by' => $createdBy];
                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit-Gigawords', 'op' => ':=', 'value' => $gigawords, 'created_by' => $createdBy];
                } else {
                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $dataLimitBytes, 'created_by' => $createdBy];
                }

                Log::info("Data limit set for package {$package->id}: {$request->data_limit} {$request->data_unit} = {$dataLimitBytes} bytes");
            }

            if ($shared_users && $shared_users > 0) {
                $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Simultaneous-Use', 'op' => ':=', 'value' => $shared_users, 'created_by' => $createdBy];
            }

            DB::table('radgroupreply')->insert($radgroupreplyData);

            DB::commit();

            $message = 'Package & Bandwidth Created Successfully.';
            if ($assignedCount > 0) {
                $message .= " Assigned to {$assignedCount} site(s).";
            }
            
            ToastMagic::success($message);
            return redirect()->route('packages.index');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating package: " . $e->getMessage());
            ToastMagic::error("Error creating package: " . $e->getMessage());
            return redirect()->route('packages.index');
        }
    }

    public function refreshRadiusRecords(Request $request)
    {
        if (!Auth::check() || !Auth::user()->can('create package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $createdBy = Auth::user()->id;

        DB::beginTransaction();
        try {
            DB::table('radgroupcheck')->where('created_by', $createdBy)->delete();
            DB::table('radgroupreply')->where('created_by', $createdBy)->delete();

            $packages = Package::where('created_by', $createdBy)->get();

            foreach ($packages as $package) {
                $bandwidth = Bandwidth::where('package_id', $package->id)->first();
                if (!$bandwidth) {
                    continue;
                }

                $group_name = 'package_' . $package->id;
                $down = $this->convertBandwidth($bandwidth->rate_down, $bandwidth->rate_down_unit);
                $up = $this->convertBandwidth($bandwidth->rate_up, $bandwidth->rate_up_unit);
                $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
                $shared_users = $package->shared_users;

                DB::table('radgroupcheck')->insert([
                    ['groupname' => $group_name, 'attribute' => 'Auth-Type', 'op' => ':=', 'value' => 'Accept', 'created_by' => $createdBy],
                    ['groupname' => $group_name, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
                ]);

                $radgroupreplyData = [
                    ['groupname' => $group_name, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
                    ['groupname' => $group_name, 'attribute' => 'Ascend-Data-Rate', 'op' => ':=', 'value' => $up, 'created_by' => $createdBy],
                    ['groupname' => $group_name, 'attribute' => 'Ascend-Xmit-Rate', 'op' => ':=', 'value' => $down, 'created_by' => $createdBy],
                ];

                if ($package->typebp === 'Limited' && $package->data_limit && $package->data_unit) {
                    $dataLimitBytes = $this->convertDataLimit($package->data_limit, $package->data_unit);

                    if ($dataLimitBytes > 4294967295) {
                        $gigawords = floor($dataLimitBytes / 4294967296);
                        $octets = $dataLimitBytes % 4294967296;

                        $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $octets, 'created_by' => $createdBy];
                        $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit-Gigawords', 'op' => ':=', 'value' => $gigawords, 'created_by' => $createdBy];
                    } else {
                        $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $dataLimitBytes, 'created_by' => $createdBy];
                    }

                    Log::info("Data limit refreshed for package {$package->id}: {$package->data_limit} {$package->data_unit} = {$dataLimitBytes} bytes");
                }

                if ($shared_users && $shared_users > 0) {
                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Simultaneous-Use', 'op' => ':=', 'value' => $shared_users, 'created_by' => $createdBy];
                }

                DB::table('radgroupreply')->insert($radgroupreplyData);
            }

            DB::commit();
            ToastMagic::success("Successfully refreshed radius records");
            return redirect()->back();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error refreshing radius records: " . $e->getMessage());
            ToastMagic::error("Error refreshing radius records: " . $e->getMessage());
            return redirect()->back();
        }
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

    public function addPackage($name_plan, $price) 
    {
        // Placeholder method
    }

    public function show(Package $package)
    {
        //
    }

    public function edit(Package $package)
    {
        if (\Auth::user()->can('edit package')) {
            $arrDevices = [
                'Radius' => __('Radius'),
                'API' => __('API'),
            ];
            $arrValidity = [
                'Minutes' => __('Minutes'),
                'Hours' => __('Hours'),
                'Days' => __('Days'),
                'Months' => __('Months'),
            ];
            $arrSpeed = [
                'K' => __('Kbps'),
                'M' => __('Mbps'),
            ];
            $arrfup = [
                'MB' => __('MB'),
                'GB' => __('GB'),
                'TB' => __('TB'),
            ];
            $arrdata = [
                'MB' => __('MB'),
                'GB' => __('GB'),
                'TB' => __('TB'),
            ];
            $arrType = [
                'PPPoE' => __('PPPoE'),
                'Hotspot' => __('Hotspot'),
            ];
            $arrTax = [
                'Inclusive' => __('Inclusive'),
                'Exclusive' => __('Exclusive'),
            ];

            $netpointsSettings = NetPointsSettings::getSettings(Auth::user()->id);
            $netpointsPackageRule = NetPointsPackageRule::where('package_id', $package->id)
                ->where('created_by', Auth::user()->id)
                ->first();
            
            $routers = Router::where('created_by', Auth::user()->creatorId())->get();
            
            $assignedRouterIds = RouterPackage::where('package_id', $package->id)
                ->pluck('router_id')
                ->toArray();

            $offPeakSettings = OffPeakSettings::getSettings(Auth::user()->creatorId());
            $offPeakPackageRule = OffPeakPackageRule::where('package_id', $package->id)
                ->where('created_by', Auth::user()->creatorId())
                ->first();

            return view('package.edit', compact(
                'arrDevices',
                'arrValidity',
                'arrSpeed',
                'arrType',
                'arrTax',
                'arrfup',
                'arrdata',
                'package',
                'netpointsSettings',
                'netpointsPackageRule',
                'routers',
                'assignedRouterIds',
                'offPeakSettings',
                'offPeakPackageRule'
            ));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function update(Request $request, Package $package)
    {
        if (!Auth::user()->can('edit package')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $rules = [
            'name_plan' => [
                'required',
                Rule::unique('packages', 'name_plan')
                    ->ignore($package->id)
                    ->where(fn($query) => $query->where('created_by', Auth::user()->id))
            ],
            'price'             => 'required|numeric',
            'validity'          => 'required|integer',
            'validity_unit'     => 'required|string',
            'rate_down'         => 'required|integer',
            'rate_down_unit'    => 'required|string',
            'rate_up'           => 'required|integer',
            'rate_up_unit'      => 'required|string',
            'tax_value'         => 'nullable|integer',
            'tax_type'          => 'nullable|string',
            'burst'             => 'nullable|string',
            'type'              => 'required|string',
            'shared_users'      => 'nullable|integer',
            'data_limit'        => 'nullable|numeric',
            'data_unit'         => 'nullable|string',
            'fup_limit'         => 'nullable|numeric',
            'fup_unit'          => 'nullable|string',
            'fup_down_speed'    => 'nullable|numeric',
            'fup_down_unit'     => 'nullable|string',
            'fup_up_speed'      => 'nullable|numeric',
            'fup_up_unit'       => 'nullable|string',
            'netpoints_enabled'    => 'nullable',
            'netpoints_multiplier' => 'nullable|numeric|min:0.1|max:10',
            'netpoints_bonus'      => 'nullable|integer|min:0',
            'router_ids'        => 'nullable|array',
            'router_ids.*'      => 'exists:routers,id',
            'offpeak_enabled'      => 'nullable',
            'offpeak_boost_type'   => 'nullable|in:unlimited,double,custom,specific',
            'offpeak_multiplier'   => 'nullable|integer|min:2|max:10',
            'offpeak_down_speed'   => 'nullable|integer|min:1',
            'offpeak_down_unit'    => 'nullable|in:K,M',
            'offpeak_up_speed'     => 'nullable|integer|min:1',
            'offpeak_up_unit'      => 'nullable|in:K,M',
        ];

        $validator = \Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->route('packages.index');
        }

        DB::beginTransaction();

        if ($request->tax_type == 'Inclusive') {
            $finalPrice = $request->price;
        } elseif ($request->tax_type == 'Exclusive') {
            $taxAmount  = ($request->price * $request->tax_value) / 100;
            $finalPrice = $request->price + $taxAmount;
        } else {
            $finalPrice = $request->price;
        }

        try {
            $packageData = [
                'device'          => $package->device ?? 'Radius',
                'name_plan'       => $request->name_plan,
                'price'           => $finalPrice,
                'type'            => $request->type,
                'shared_users'    => $request->shared_users ?? null,
                'validity'        => $request->validity,
                'validity_unit'   => $request->validity_unit,
                'tax_value'       => $request->tax_value ?? null,
                'tax_type'        => $request->tax_type ?? null,
                'data_limit'      => $request->data_limit ?? null,
                'data_unit'       => $request->data_unit ?? null,
            ];

            if ($request->enable_limit == 1) {
                $packageData['typebp'] = 'Limited';
            } else {
                $packageData['typebp'] = 'Unlimited';
                $packageData['data_limit'] = null;
                $packageData['data_unit'] = null;
            }

            if ($request->enable_fup == 1) {
                $packageData['fup_limit_status']  = 1;
                $packageData['fup_limit']         = $request->fup_limit;
                $packageData['fup_unit']          = $request->fup_unit;
                $packageData['fup_down_speed']    = $request->fup_down_speed;
                $packageData['fup_down_unit']     = $request->fup_down_unit;
                $packageData['fup_up_speed']      = $request->fup_up_speed;
                $packageData['fup_up_unit']       = $request->fup_up_unit;
            } else {
                $packageData['fup_limit_status']  = 0;
                $packageData['fup_limit']         = null;
                $packageData['fup_unit']          = null;
                $packageData['fup_down_speed']    = null;
                $packageData['fup_down_unit']     = null;
                $packageData['fup_up_speed']      = null;
                $packageData['fup_up_unit']       = null;
            }

            $package->update($packageData);

            $bandwidth = Bandwidth::where('package_id', $package->id)->first();
            if ($bandwidth) {
                $bandwidth->update([
                    'package_id'     => $package->id,
                    'name_plan'      => $package->name_plan,
                    'rate_down'      => $request->rate_down,
                    'rate_down_unit' => $request->rate_down_unit,
                    'rate_up'        => $request->rate_up,
                    'rate_up_unit'   => $request->rate_up_unit,
                    'burst'          => $request->burst,
                    'created_by'     => Auth::user()->id,
                ]);
            } else {
                $bandwidth = Bandwidth::create([
                    'package_id'     => $package->id,
                    'name_plan'      => $package->name_plan,
                    'rate_down'      => $request->rate_down,
                    'rate_down_unit' => $request->rate_down_unit,
                    'rate_up'        => $request->rate_up,
                    'rate_up_unit'   => $request->rate_up_unit,
                    'burst'          => $request->burst,
                    'created_by'     => Auth::user()->id,
                ]);
            }

            $selectedRouterIds = $request->router_ids ?? [];
            $existingRouterIds = RouterPackage::where('package_id', $package->id)
                ->pluck('router_id')
                ->toArray();

            $routersToRemove = array_diff($existingRouterIds, $selectedRouterIds);
            if (!empty($routersToRemove)) {
                RouterPackage::where('package_id', $package->id)
                    ->whereIn('router_id', $routersToRemove)
                    ->delete();
                Log::info("Package {$package->id}: Removed from routers: " . implode(', ', $routersToRemove));
            }

            $routersToAdd = array_diff($selectedRouterIds, $existingRouterIds);
            foreach ($routersToAdd as $routerId) {
                RouterPackage::create([
                    'router_id'  => $routerId,
                    'package_id' => $package->id,
                ]);
            }
            
            if (!empty($routersToAdd)) {
                Log::info("Package {$package->id}: Added to routers: " . implode(', ', $routersToAdd));
            }

            $netpointsSettings = NetPointsSettings::getSettings(Auth::user()->id);
            if ($netpointsSettings && $netpointsSettings->is_enabled) {
                NetPointsPackageRule::updateOrCreate(
                    [
                        'package_id' => $package->id,
                        'created_by' => Auth::user()->id,
                    ],
                    [
                        'is_active'    => $request->boolean('netpoints_enabled', true),
                        'multiplier'   => $request->netpoints_multiplier ?? 1.0,
                        'bonus_points' => $request->netpoints_bonus ?? 0,
                    ]
                );
            }

            $offPeakSettings = OffPeakSettings::getSettings(Auth::user()->creatorId());
            if ($offPeakSettings && $offPeakSettings->is_enabled) {
                if ($request->boolean('offpeak_enabled')) {
                    OffPeakPackageRule::updateOrCreate(
                        [
                            'package_id' => $package->id,
                            'created_by' => Auth::user()->creatorId(),
                        ],
                        [
                            'is_enabled'          => true,
                            'boost_type'          => $request->offpeak_boost_type ?? 'double',
                            'custom_multiplier'   => $request->offpeak_boost_type === 'custom' ? $request->offpeak_multiplier : null,
                            'off_peak_down_speed' => $request->offpeak_boost_type === 'specific' ? $request->offpeak_down_speed : null,
                            'off_peak_down_unit'  => $request->offpeak_boost_type === 'specific' ? $request->offpeak_down_unit : null,
                            'off_peak_up_speed'   => $request->offpeak_boost_type === 'specific' ? $request->offpeak_up_speed : null,
                            'off_peak_up_unit'    => $request->offpeak_boost_type === 'specific' ? $request->offpeak_up_unit : null,
                        ]
                    );
                } else {
                    OffPeakPackageRule::where('package_id', $package->id)
                        ->where('created_by', Auth::user()->creatorId())
                        ->update(['is_enabled' => false]);
                }
            }

            $group_name = 'package_' . $package->id;
            $down = $this->convertBandwidth($bandwidth->rate_down, $bandwidth->rate_down_unit);
            $up = $this->convertBandwidth($bandwidth->rate_up, $bandwidth->rate_up_unit);
            $MikroRate = "{$bandwidth->rate_up}{$bandwidth->rate_up_unit}/{$bandwidth->rate_down}{$bandwidth->rate_down_unit}";
            Log::info("Package Speed: " . $MikroRate);
            $createdBy = Auth::user()->id;
            $shared_users = $package->shared_users;

            DB::table('radgroupcheck')->where('groupname', $group_name)->where('created_by', $createdBy)->delete();
            DB::table('radgroupreply')->where('groupname', $group_name)->where('created_by', $createdBy)->delete();

            DB::table('radgroupcheck')->insert([
                ['groupname' => $group_name, 'attribute' => 'Auth-Type', 'op' => ':=', 'value' => 'Accept', 'created_by' => $createdBy],
                ['groupname' => $group_name, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
            ]);

            $radgroupreplyData = [
                ['groupname' => $group_name, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
                ['groupname' => $group_name, 'attribute' => 'Ascend-Data-Rate', 'op' => ':=', 'value' => $up, 'created_by' => $createdBy],
                ['groupname' => $group_name, 'attribute' => 'Ascend-Xmit-Rate', 'op' => ':=', 'value' => $down, 'created_by' => $createdBy],
            ];

            if ($request->enable_limit == 1 && $request->data_limit && $request->data_unit) {
                $dataLimitBytes = $this->convertDataLimit($request->data_limit, $request->data_unit);

                if ($dataLimitBytes > 4294967295) {
                    $gigawords = floor($dataLimitBytes / 4294967296);
                    $octets = $dataLimitBytes % 4294967296;

                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $octets, 'created_by' => $createdBy];
                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit-Gigawords', 'op' => ':=', 'value' => $gigawords, 'created_by' => $createdBy];
                } else {
                    $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $dataLimitBytes, 'created_by' => $createdBy];
                }

                Log::info("Data limit updated for package {$package->id}: {$request->data_limit} {$request->data_unit} = {$dataLimitBytes} bytes");
            }

            if ($shared_users && $shared_users > 0) {
                $radgroupreplyData[] = ['groupname' => $group_name, 'attribute' => 'Simultaneous-Use', 'op' => ':=', 'value' => $shared_users, 'created_by' => $createdBy];
            }

            DB::table('radgroupreply')->insert($radgroupreplyData);

            DB::commit();

            $customers = Customer::where('package_id', $package->id)
                ->orWhere('package', $package->name_plan)->get();

            foreach ($customers as $customer) {
                DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();

                $radreplyData = [
                    ['username' => $customer->username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $createdBy],
                ];

                if ($package->typebp === 'Limited' && $package->data_limit && $package->data_unit) {
                    $dataLimitBytes = $this->convertDataLimit($package->data_limit, $package->data_unit);

                    if ($dataLimitBytes > 4294967295) {
                        $gigawords = floor($dataLimitBytes / 4294967296);
                        $octets = $dataLimitBytes % 4294967296;

                        $radreplyData[] = ['username' => $customer->username, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $octets, 'created_by' => $createdBy];
                        $radreplyData[] = ['username' => $customer->username, 'attribute' => 'Mikrotik-Total-Limit-Gigawords', 'op' => ':=', 'value' => $gigawords, 'created_by' => $createdBy];
                    } else {
                        $radreplyData[] = ['username' => $customer->username, 'attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => $dataLimitBytes, 'created_by' => $createdBy];
                    }
                }

                DB::table('radreply')->insert($radreplyData);

                CustomHelper::refreshCustomerInRadius($customer);
            }

            ToastMagic::success('Package & Bandwidth Updated Successfully.');
            return redirect()->route('packages.index');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error updating package: " . $e->getMessage());
            ToastMagic::error("Error updating package: " . $e->getMessage());
            return redirect()->route('packages.index');
        }
    }

    public function destroy(Package $package) 
    {
        if (\Auth::user()->can('delete package')) {
            if ($package->created_by != \Auth::user()->creatorId()) {
                ToastMagic::error('Permission denied.');
                return redirect()->back();
            }

            DB::beginTransaction();
            
            try {
                RouterPackage::where('package_id', $package->id)->delete();

                NetPointsPackageRule::where('package_id', $package->id)
                    ->where('created_by', Auth::user()->id)
                    ->delete();

                OffPeakPackageRule::where('package_id', $package->id)
                    ->where('created_by', Auth::user()->creatorId())
                    ->delete();

                Bandwidth::where('package_id', $package->id)->delete();

                $group_name = 'package_' . $package->id;
                DB::table('radgroupcheck')->where('groupname', $group_name)->where('created_by', Auth::user()->id)->delete();
                DB::table('radgroupreply')->where('groupname', $group_name)->where('created_by', Auth::user()->id)->delete();

                $package->delete();

                DB::commit();

                ToastMagic::success('Package deleted successfully.');
                return redirect()->route('packages.index');

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Error deleting package: " . $e->getMessage());
                ToastMagic::error("Error deleting package: " . $e->getMessage());
                return redirect()->route('packages.index');
            }
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }
}