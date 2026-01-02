<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class Customer extends Authenticatable
{
    use HasRoles;
    use Notifiable;

    protected $guard_name = 'web';

    protected $fillable = [
        'customer_id',
        'fullname',
        'username',
        'account',
        'extension_start',
        'extension_expiry',
        'is_extended',
        'email',
        'contact',
        'corporate',
        'avatar',
        'created_by',
        'is_active',
        'email_verified_at',
        'password',
        'service',
        'auto_renewal',
        'mac_address',
        'maclock',
        'site',
        'package_id',
        'charges',
        'package',
        'apartment',
        'location',
        'housenumber',
        'expiry',
        'status',
        'lang',
        'balance',
        'is_suspended',
        'suspended_at',
        'connectionstatus',
        'parent_id',
        'inherit_expiry',
        'override_download',
        'override_download_unit',
        'override_upload',
        'override_upload_unit',
        'is_override',
        'last_seen',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_seen' => 'datetime',
        'balance' => 'float',
        'charges' => 'float',
        'is_active' => 'boolean',
        'extension_start' => 'datetime',
        'extension_expiry' => 'datetime',
        'is_extended' => 'boolean',
        'expiry' => 'datetime',
        'auto_renewal' => 'boolean',
        'created_by' => 'integer',
        'package_id' => 'integer',
        'parent_id' => 'integer',
        'is_suspended' => 'boolean',
        'suspended_at' => 'datetime',
        'corporate' => 'integer',
        'connectionstatus' => 'integer',
        'maclock' => 'integer',
        'inherit_expiry' => 'boolean',
        'is_override' => 'boolean',
    ];

    public $settings;

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get charges - ensures it's always a float, never null
     *
     * @param mixed $value
     * @return float
     */
    public function getChargesAttribute($value): float
    {
        return (float)($value ?? 0);
    }

    /**
     * Get balance - ensures it's always a float, never null
     *
     * @param mixed $value
     * @return float
     */
    public function getBalanceAttribute($value): float
    {
        return (float)($value ?? 0);
    }

    /**
     * Get effective balance (balance minus pending charges)
     * Useful for calculating actual available funds
     *
     * @return float
     */
    public function getEffectiveBalanceAttribute(): float
    {
        return $this->balance - $this->charges;
    }

    /**
     * Check if customer has pending charges
     *
     * @return bool
     */
    public function getHasChargesAttribute(): bool
    {
        return $this->charges > 0;
    }

    /**
     * Check if customer has positive balance
     *
     * @return bool
     */
    public function getHasBalanceAttribute(): bool
    {
        return $this->balance > 0;
    }

    /**
     * Check if customer can afford a package renewal
     *
     * @return bool
     */
    public function getCanRenewFromBalanceAttribute(): bool
    {
        $package = $this->subscribedPackage;
        if (!$package) {
            return false;
        }
        return $this->effective_balance >= (float)$package->price;
    }

    /**
     * Get the shortfall amount needed for package renewal
     *
     * @return float
     */
    public function getRenewalShortfallAttribute(): float
    {
        $package = $this->subscribedPackage;
        if (!$package) {
            return 0;
        }
        $shortfall = (float)$package->price - $this->effective_balance;
        return max(0, $shortfall);
    }

    /**
     * Check if customer's package is expired
     *
     * @return bool
     */
    public function getIsExpiredAttribute(): bool
    {
        if (!$this->expiry) {
            return false;
        }
        return $this->expiry->isPast();
    }

    /**
     * Get days until expiry (negative if expired)
     *
     * @return int|null
     */
    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->expiry) {
            return null;
        }
        return now()->startOfDay()->diffInDays($this->expiry->startOfDay(), false);
    }

    /*
    |--------------------------------------------------------------------------
    | Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Mutator to convert '07' and '01' numbers to '254' format
     *
     * @param string $value
     * @return void
     */
    public function setContactAttribute($value)
    {
        if (preg_match('/^(07|01)(\d{8})$/', $value, $matches)) {
            $value = '254' . $matches[1] . $matches[2];
        }
        $this->attributes['contact'] = $value;
    }

    /**
     * Ensure charges is stored as a numeric value
     *
     * @param mixed $value
     * @return void
     */
    public function setChargesAttribute($value)
    {
        $this->attributes['charges'] = (float)($value ?? 0);
    }

    /**
     * Ensure balance is stored as a numeric value
     *
     * @param mixed $value
     * @return void
     */
    public function setBalanceAttribute($value)
    {
        $this->attributes['balance'] = (float)($value ?? 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication & Identity
    |--------------------------------------------------------------------------
    */

    public function authId()
    {
        return $this->id;
    }

    public function creatorId()
    {
        return $this->created_by ?: 1;
    }

    public function currentLanguage()
    {
        return $this->lang;
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the package relationship
     */
    public function packageRelation()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    /**
     * Relationship to Package model
     */
    public function subscribedPackage()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'user_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'customer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id', 'id');
    }

    public function radiusUser()
    {
        return $this->hasOne(RadiusUser::class, 'customer_id');
    }

    /**
     * Parent-child relationship - Get parent customer
     */
    public function parent()
    {
        return $this->belongsTo(Customer::class, 'parent_id');
    }

    /**
     * Parent-child relationship - Get child customers
     */
    public function children()
    {
        return $this->hasMany(Customer::class, 'parent_id');
    }

    /**
     * Check if customer is a child account
     */
    public function isChild(): bool
    {
        return !is_null($this->parent_id);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to filter by creator
     */
    public function scopeByCreator($query, $creatorId)
    {
        return $query->where('created_by', $creatorId);
    }

    /**
     * Scope to get active customers
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get inactive customers
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope to get expired customers
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'off')
            ->orWhere('expiry', '<', now());
    }

    /**
     * Scope to get customers with balance
     */
    public function scopeWithBalance($query)
    {
        return $query->where('balance', '>', 0);
    }

    /**
     * Scope to get customers with pending charges
     */
    public function scopeWithCharges($query)
    {
        return $query->where('charges', '>', 0);
    }

    /**
     * Scope to get suspended customers
     */
    public function scopeSuspended($query)
    {
        return $query->where('is_suspended', true);
    }

    /**
     * Scope to get PPPoE customers
     */
    public function scopePppoe($query)
    {
        return $query->where('service', 'PPPoE');
    }

    /**
     * Scope to get Hotspot customers
     */
    public function scopeHotspot($query)
    {
        return $query->where('service', 'Hotspot');
    }

    /**
     * Scope to get parent accounts only (not children)
     */
    public function scopeParentsOnly($query)
    {
        return $query->whereNull('parent_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Formatting Helpers
    |--------------------------------------------------------------------------
    */

    public function priceFormat($price)
    {
        $settings = Utility::settings();

        return (($settings['site_currency_symbol_position'] == "pre") ? $settings['site_currency_symbol'] : '') 
            . number_format((float)$price, Utility::getValByName('decimal_number')) 
            . (($settings['site_currency_symbol_position'] == "post") ? $settings['site_currency_symbol'] : '');
    }

    public function currencySymbol()
    {
        $settings = Utility::settings();
        return $settings['site_currency_symbol'];
    }

    public function dateFormat($date)
    {
        $settings = Utility::settings();
        return date($settings['site_date_format'], strtotime($date));
    }

    public function timeFormat($time)
    {
        $settings = Utility::settings();
        return date($settings['site_time_format'], strtotime($time));
    }

    public function invoiceNumberFormat($number)
    {
        $settings = Utility::settings();
        return $settings["invoice_prefix"] . sprintf("%05d", $number);
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Methods
    |--------------------------------------------------------------------------
    */

    public function invoiceChartData()
    {
        $month[] = __('January');
        $month[] = __('February');
        $month[] = __('March');
        $month[] = __('April');
        $month[] = __('May');
        $month[] = __('June');
        $month[] = __('July');
        $month[] = __('August');
        $month[] = __('September');
        $month[] = __('October');
        $month[] = __('November');
        $month[] = __('December');
        $data['month'] = $month;

        $data['currentYear'] = date('M-Y');

        $totalInvoice = Invoice::where('customer_id', \Auth::user()->id)->count();

        for ($i = 1; $i <= 12; $i++) {
            $unpaidInvoice = Invoice::where('customer_id', \Auth::user()->id)
                ->whereRaw('year(`send_date`) = ?', [date('Y')])
                ->whereRaw('month(`send_date`) = ?', $i)
                ->where('status', '1')
                ->where('due_date', '>', date('Y-m-d'))
                ->get();

            $paidInvoice = Invoice::where('customer_id', \Auth::user()->id)
                ->whereRaw('year(`send_date`) = ?', [date('Y')])
                ->whereRaw('month(`send_date`) = ?', $i)
                ->where('status', '4')
                ->get();

            $partialInvoice = Invoice::where('customer_id', \Auth::user()->id)
                ->whereRaw('year(`send_date`) = ?', [date('Y')])
                ->whereRaw('month(`send_date`) = ?', $i)
                ->where('status', '3')
                ->get();

            $dueInvoice = Invoice::where('customer_id', \Auth::user()->id)
                ->whereRaw('year(`send_date`) = ?', [date('Y')])
                ->whereRaw('month(`send_date`) = ?', $i)
                ->where('status', '1')
                ->where('due_date', '<', date('Y-m-d'))
                ->get();

            $totalUnpaid = 0;
            foreach ($unpaidInvoice as $invoice) {
                $totalUnpaid += $invoice->getDue();
            }

            $totalPaid = 0;
            foreach ($paidInvoice as $invoice) {
                $totalPaid += $invoice->getTotal();
            }

            $totalPartial = 0;
            foreach ($partialInvoice as $invoice) {
                $totalPartial += $invoice->getDue();
            }

            $totalDue = 0;
            foreach ($dueInvoice as $invoice) {
                $totalDue += $invoice->getDue();
            }

            $unpaidData[] = $totalUnpaid;
            $paidData[] = $totalPaid;
            $partialData[] = $totalPartial;
            $dueData[] = $totalDue;

            $statusData['unpaid'] = $unpaidData;
            $statusData['paid'] = $paidData;
            $statusData['partial'] = $partialData;
            $statusData['due'] = $dueData;
        }

        $data['data'] = $statusData;

        $unpaidInvoice = Invoice::where('customer_id', \Auth::user()->id)
            ->whereRaw('year(`send_date`) = ?', [date('Y')])
            ->where('status', '1')
            ->where('due_date', '>', date('Y-m-d'))
            ->get();

        $paidInvoice = Invoice::where('customer_id', \Auth::user()->id)
            ->whereRaw('year(`send_date`) = ?', [date('Y')])
            ->where('status', '4')
            ->get();

        $partialInvoice = Invoice::where('customer_id', \Auth::user()->id)
            ->whereRaw('year(`send_date`) = ?', [date('Y')])
            ->where('status', '3')
            ->get();

        $dueInvoice = Invoice::where('customer_id', \Auth::user()->id)
            ->whereRaw('year(`send_date`) = ?', [date('Y')])
            ->where('status', '1')
            ->where('due_date', '<', date('Y-m-d'))
            ->get();

        $progressData['totalInvoice'] = $totalInvoice = Invoice::where('customer_id', \Auth::user()->id)
            ->whereRaw('year(`send_date`) = ?', [date('Y')])
            ->count();

        $progressData['totalUnpaidInvoice'] = $totalUnpaidInvoice = count($unpaidInvoice);
        $progressData['totalPaidInvoice'] = $totalPaidInvoice = count($paidInvoice);
        $progressData['totalPartialInvoice'] = $totalPartialInvoice = count($partialInvoice);
        $progressData['totalDueInvoice'] = $totalDueInvoice = count($dueInvoice);

        $progressData['unpaidPr'] = ($totalInvoice != 0) ? ($totalUnpaidInvoice * 100) / $totalInvoice : 0;
        $progressData['paidPr'] = ($totalInvoice != 0) ? ($totalPaidInvoice * 100) / $totalInvoice : 0;
        $progressData['partialPr'] = ($totalInvoice != 0) ? ($totalPartialInvoice * 100) / $totalInvoice : 0;
        $progressData['duePr'] = ($totalInvoice != 0) ? ($totalDueInvoice * 100) / $totalInvoice : 0;

        $progressData['unpaidColor'] = '#fc544b';
        $progressData['paidColor'] = '#63ed7a';
        $progressData['partialColor'] = '#6777ef';
        $progressData['dueColor'] = '#ffa426';

        $data['progressData'] = $progressData;

        return $data;
    }

    public function customerInvoice($customerId)
    {
        return Invoice::where('customer_id', $customerId)
            ->orderBy('issue_date', 'desc')
            ->get();
    }

    public function customerOverdue($customerId)
    {
        $dueInvoices = Invoice::where('customer_id', $customerId)
            ->whereNotIn('status', ['0', '4'])
            ->where('due_date', '<', date('Y-m-d'))
            ->get();

        $due = 0;
        foreach ($dueInvoices as $invoice) {
            $due += $invoice->getDue();
        }

        return $due;
    }

    public function customerTotalInvoiceSum($customerId)
    {
        return $this->invoices()
            ->with('items')
            ->get()
            ->sum->getTotal();
    }

    public function customerTotalInvoice($customerId)
    {
        return Invoice::where('customer_id', $customerId)->count();
    }

    public static function customer_id($customer_name)
    {
        $customer = DB::table('customers')
            ->where('name', $customer_name)
            ->where('created_by', Auth::user()->creatorId())
            ->select('id')
            ->first();

        return ($customer != null) ? $customer->id : 0;
    }
}