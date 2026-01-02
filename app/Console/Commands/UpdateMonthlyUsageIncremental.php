<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\MonthlyUsage;
use Carbon\Carbon;

class UpdateMonthlyUsageIncremental extends Command
{
    protected $signature = 'usage:update-incremental';
    protected $description = 'Update monthly usage from radacct, storing in corresponding months and updating last_seen.';

    public function handle()
    {
        $radaccts = DB::table('radacct')
            ->whereNotNull('acctstoptime')
            ->get();

        $processed = 0;
        $deleteIds = [];

        foreach ($radaccts as $acct) {
            if (!$acct->acctstarttime || !$acct->acctstoptime) {
                continue;
            }

            // Match customer by username and created_by
            $customer = DB::table('customers')
                ->where('username', $acct->username)
                ->where('created_by', $acct->created_by)
                ->first();

            if (!$customer) {
                continue;
            }

            // Update last_seen
            DB::table('customers')
                ->where('id', $customer->id)
                ->update([
                    'last_seen' => $acct->acctstoptime,
                ]);

            // Determine usage period
            $start = Carbon::parse($acct->acctstarttime);
            $year = $start->year;
            $month = $start->month;

            $download = (int) $acct->acctoutputoctets;
            $upload = (int) $acct->acctinputoctets;

            // Update or create monthly usage
            $usage = MonthlyUsage::firstOrNew([
                'customer_id' => $customer->id,
                'year' => $year,
                'month' => $month,
            ]);

            $usage->created_by = $customer->created_by;
            $usage->upload += $upload;
            $usage->download += $download;
            $usage->save();

            $deleteIds[] = $acct->radacctid;
            $processed++;
        }

        // Delete all processed radacct entries
        if (!empty($deleteIds)) {
            DB::table('radacct')->whereIn('radacctid', $deleteIds)->delete();
        }

        $this->info("Processed and stored usage for {$processed} sessions. Deleted {$processed} radacct entries.");
    }
}
