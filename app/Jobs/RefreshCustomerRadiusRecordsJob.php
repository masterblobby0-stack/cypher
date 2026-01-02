<?php
namespace App\Jobs;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Helpers\CustomHelper;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class RefreshCustomerRadiusRecordsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $createdBy;
    public $timeout = 300;

    public function __construct($createdBy)
    {
        $this->createdBy = $createdBy;

    }

    public function handle()
    {
        // Log::info("Created by:  {$this->createdBy}");
        DB::beginTransaction();
        try {
            DB::table('radcheck')->where('created_by', $this->createdBy)->delete();
            DB::table('radreply')->where('created_by', $this->createdBy)->delete();
            DB::table('radusergroup')->where('created_by', $this->createdBy)->delete();

            $customers = Customer::where('created_by', $this->createdBy)
                ->whereNotNull('expiry')
                ->get();

            foreach ($customers as $customer) {
                $radiusUsername = $customer->username ?? $customer->account;
                $radiusPassword = $customer->password;
                $importPackage  = $customer->package;
                $expiryDate     = $customer->expiry;
                $radiusGroup    = 'Expired_Plan';
                $MikroRate = '';
                $shared = $down = $up = '';

                $now = Carbon::now();
                $expired = $customer->status === 'off' || ($expiryDate && Carbon::parse($expiryDate)->lt($now));

                if ($expired && strtolower(trim($customer->service)) === 'hotspot') {
                    continue;
                }

                if ($importPackage) {
                    $package = Package::where('name_plan', $importPackage)->first();
                    if ($package) {
                        $bandwidth = Bandwidth::where('package_id', $package->id)->first();
                        $radiusGroup = $expired ? 'Expired_Plan' : 'package_' . $package->id;

                        if ($bandwidth) {
                            $shared = $package->shared_users;
                            $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
                        }
                    }
                }

                DB::table('radcheck')->insert([
                    ['username' => $radiusUsername, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $radiusPassword, 'created_by' => $this->createdBy],
                ]);
                DB::table('radreply')->insert([
                    ['username' => $radiusUsername, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => $MikroRate, 'created_by' => $this->createdBy],
                ]);
                DB::table('radusergroup')->insert([
                    ['username' => $radiusUsername, 'groupname' => $radiusGroup, 'priority' => 1, 'created_by' => $this->createdBy],
                ]);

                CustomHelper::refreshCustomerInRadius($customer);
            }

            DB::commit();
            Log::info("Refreshed Radius Records for created_by: {$this->createdBy}");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Radius refresh failed: " . $e->getMessage());
        }
    }
}
