<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Package;
use Illuminate\Support\Str;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Helpers\CustomHelper;

class CheckExpired extends Command
{
    protected $signature = 'customer:checkexpiry';
    protected $description = 'Check and update customer expiry status';
    
    public function __construct()
    {
        parent::__construct();
    }
    
    public function handle()
    {
        Log::info('Processing customers...');

        $customers = Customer::where('corporate', 0)
            ->where('expiry', '<', now())
            ->where(function ($query) {
                $query->where('status', 'on')
                    ->orWhere(function ($q) {
                        $q->where('status', 'off')
                            ->where('balance', '>', 0);
                    });
            })
            ->get();

        foreach ($customers as $customer) {
            $balance = (int) $customer->balance;
            $charges = (int) $customer->charges;
            $effectiveBalance = $balance - $charges;

            if ($customer->extension_expiry && Carbon::parse($customer->extension_expiry)->isFuture()) {
                continue;
            }

            $package = Package::where(function ($q) use ($customer) {
                    if ($customer->package_id) {
                        $q->where('id', $customer->package_id);
                    } else {
                        $q->where('name_plan', $customer->package);
                    }
                })
                ->where('created_by', $customer->created_by)
                ->first();

            if (!$package) {
                Log::error("Package not found for customer ID {$customer->id}");
                $customer->update(['status' => 'off']);
                CustomHelper::handleExpiry($customer);
                continue;
            }

            $packagePrice = (int) $package->price;

            if ($effectiveBalance < $packagePrice && $customer->status === 'on') {
                // Insufficient balance - expire the customer
                Log::info("Expiring customer ID {$customer->id} – insufficient balance ({$effectiveBalance} < {$packagePrice})");
                $customer->update(['status' => 'off']);
                CustomHelper::handleExpiry($customer);
                
            } elseif ($effectiveBalance >= $packagePrice && $customer->status === 'off') {
                // Has enough balance - RENEW FROM BALANCE (not deposit)
                Log::info("Renewing customer ID {$customer->id} from balance ({$effectiveBalance} >= {$packagePrice})");
                
                $this->renewFromBalance($customer, $package, $packagePrice);
                
            } elseif ($customer->status === 'on') {
                // Status is ON but expired - force expire
                $customer->update(['status' => 'off']);
                CustomHelper::handleExpiry($customer);
            }
        }

        return 0;
    }
    
    /**
     * Renew customer subscription by deducting from their balance
     */
    private function renewFromBalance($customer, $package, $packagePrice)
    {
        $isp = $customer->created_by;
        $transactionDate = Carbon::now();
        $TransID = "REN-" . strtoupper(Str::random(6));
        
        // Step 1: DEDUCT the package price from balance
        $customer->balance -= $packagePrice;
        
        // Step 2: Clear charges if any (they should already be factored into effectiveBalance)
        if ($customer->charges > 0) {
            $customer->charges = 0;
        }
        
        // Step 3: Reset FUP status
        $customer->fup_triggered = false;
        $customer->fup_triggered_at = null;
        $customer->current_speed_mode = 'normal';
        $customer->data_exhausted = false;
        $customer->data_exhausted_at = null;
        
        $customer->save();
        
        Log::info("Balance deducted for renewal", [
            'customer_id' => $customer->id,
            'new_balance' => $customer->balance,
            'deducted' => $packagePrice
        ]);
        
        // Step 4: Activate the customer (this sets expiry, updates RADIUS, etc.)
        // Pass null for packagePrice since we already deducted
        CustomHelper::activateWithDepositm($customer->id, null);
        
        // Step 5: Create transaction records
        try {
            $invoice = CustomHelper::generateInvoiceP($customer, 'PPPoE', $packagePrice);
            $invoicePayment = CustomHelper::recordInvoicePaymentP($customer, $invoice, $packagePrice);
            CustomHelper::updateInvoiceStatusP($invoice);
            
            CustomHelper::processTransactionP(
                $invoicePayment,
                $customer->id,
                $isp,
                $customer->account,
                $TransID,
                $transactionDate,
                $customer,
                $package
            );
            
            // Award NetPoints
            CustomHelper::awardNetPoints($customer, $package, $packagePrice, 'pppoe_renewal', $TransID);
            
        } catch (\Exception $e) {
            Log::error('Failed to create renewal transaction records', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage()
            ]);
        }
        
        // Step 6: Send renewal SMS
        $this->sendRenewalSms($customer, $package);
        
        // Step 7: Update children if any
        CustomHelper::updateChildrenExpiry($customer);
    }
    
    /**
     * Send renewal notification SMS
     */
    private function sendRenewalSms($customer, $package)
    {
        $smsTemplate = \App\Models\SmsAlert::where('type', 'Package-Renewed')
            ->where('created_by', $customer->created_by)
            ->first();
            
        $templateText = $smsTemplate->template ?? 
            'Dear {fullname}, your {package} has been renewed. New expiry: {expiry}. Balance: KES {balance}';
            
        $txt = str_replace(
            ['{username}', '{fullname}', '{package}', '{expiry}', '{balance}', '{account}'],
            [
                $customer->username,
                $customer->fullname,
                $package->name_plan,
                Carbon::parse($customer->expiry)->format('M d, Y H:i'),
                $customer->balance,
                $customer->account
            ],
            $templateText
        );
        
        CustomHelper::sendAutoSMS($customer->contact, $txt, $customer->created_by);
    }
}