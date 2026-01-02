<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class PlanInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'company_id',
        'plan_id',
        'invoice_type',
        'is_custom',
        'custom_description',
        'custom_items',
        'billing_period_start',
        'billing_period_end',
        'pppoe_client_count',
        'pppoe_amount',
        'hotspot_sales',
        'hotspot_percentage',
        'hotspot_commission',
        'hotspot_minimum',
        'hotspot_amount',
        'fixed_amount',
        'subtotal',
        'tax',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'balance',
        'status',
        'due_date',
        'paid_date',
        'paid_at',
        'payment_method',
        'payment_reference',
        'notes',
        'breakdown',
        'reminder_count',
        'last_reminder_at',
    ];

    protected $casts = [
        'billing_period_start' => 'date',
        'billing_period_end' => 'date',
        'due_date' => 'date',
        'paid_date' => 'date',
        'paid_at' => 'datetime',
        'last_reminder_at' => 'datetime',
        'pppoe_amount' => 'decimal:2',
        'hotspot_sales' => 'decimal:2',
        'hotspot_percentage' => 'decimal:2',
        'hotspot_commission' => 'decimal:2',
        'hotspot_minimum' => 'decimal:2',
        'hotspot_amount' => 'decimal:2',
        'fixed_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance' => 'decimal:2',
        'breakdown' => 'array',
        'custom_items' => 'array',
        'is_custom' => 'boolean',
        'reminder_count' => 'integer',
    ];

    /**
     * Generate unique invoice number
     */
    public static function generateInvoiceNumber()
    {
        $prefix = 'INV';
        $date = now()->format('Ymd');
        $lastInvoice = self::whereDate('created_at', today())->orderBy('id', 'desc')->first();
        
        if ($lastInvoice) {
            $lastNumber = (int) substr($lastInvoice->invoice_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }
        
        return "{$prefix}-{$date}-{$newNumber}";
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the company that owns the invoice
     */
    public function company()
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    /**
     * Get the plan associated with the invoice
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Get all payments for this invoice
     */
    public function payments()
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Check if invoice is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status !== 'paid' && 
               $this->status !== 'cancelled' && 
               $this->due_date && 
               $this->due_date->isPast();
    }

    /**
     * Check if invoice is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Check if invoice is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if invoice is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Get status badge color
     */
    public function getStatusColor(): string
    {
        return match($this->status) {
            'draft' => 'gray',
            'pending' => 'yellow',
            'partial' => 'blue',
            'partially_paid' => 'blue',
            'paid' => 'green',
            'overdue' => 'red',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            'draft' => 'Draft',
            'pending' => 'Pending',
            'partial' => 'Partial',
            'partially_paid' => 'Partially Paid',
            'paid' => 'Paid',
            'overdue' => 'Overdue',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get invoice type label
     */
    public function getTypeLabel(): string
    {
        return match($this->invoice_type) {
            'initial' => 'Initial Setup',
            'recurring' => 'Recurring',
            'custom' => 'Custom',
            'adjustment' => 'Adjustment',
            default => ucfirst($this->invoice_type ?? 'recurring'),
        };
    }

    /**
     * Get billing period as string
     */
    public function getBillingPeriod(): string
    {
        if (!$this->billing_period_start || !$this->billing_period_end) {
            return 'N/A';
        }
        return $this->billing_period_start->format('M d, Y') . ' - ' . $this->billing_period_end->format('M d, Y');
    }

    /**
     * Get days until due
     */
    public function getDaysUntilDue(): int
    {
        if (!$this->due_date) {
            return 0;
        }
        return (int) now()->diffInDays($this->due_date, false);
    }

    /**
     * Get days overdue
     */
    public function getDaysOverdue(): int
    {
        if (!$this->due_date || !$this->isOverdue()) {
            return 0;
        }
        return (int) $this->due_date->diffInDays(now());
    }

    /**
     * Record a payment
     */
    public function recordPayment(float $amount, string $method = 'mpesa', ?string $reference = null, ?array $data = null): InvoicePayment
    {
        $payment = $this->payments()->create([
            'amount' => $amount,
            'payment_method' => $method,
            'transaction_id' => $reference,
            'mpesa_receipt' => $method === 'mpesa' ? $reference : null,
            'payment_data' => $data,
            'paid_at' => now(),
        ]);

        // Update invoice
        $this->amount_paid = (float) $this->amount_paid + $amount;
        $this->balance = (float) $this->total_amount - (float) $this->amount_paid;

        if ($this->balance <= 0) {
            $this->status = 'paid';
            $this->paid_at = now();
            $this->paid_date = now();
            $this->balance = 0;
        } elseif ($this->amount_paid > 0) {
            $this->status = 'partial';
        }

        $this->payment_method = $method;
        $this->payment_reference = $reference;
        $this->save();

        // Update company stats
        $this->updateCompanyStats();

        return $payment;
    }

    /**
     * Update company invoice statistics
     */
    public function updateCompanyStats(): void
    {
        if (!$this->company) {
            return;
        }

        $company = $this->company;
        
        $company->unpaid_invoices_count = self::where('company_id', $company->id)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->count();

        $company->total_outstanding_balance = self::where('company_id', $company->id)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->sum('balance');

        $company->save();
    }

    /**
     * Cancel the invoice
     */
    public function cancel(?string $reason = null): bool
    {
        if ($this->status === 'paid') {
            return false;
        }

        $this->status = 'cancelled';
        if ($reason) {
            $this->notes = ($this->notes ? $this->notes . "\n" : '') . "Cancelled: " . $reason;
        }
        $this->save();

        $this->updateCompanyStats();

        return true;
    }

    /**
     * Mark as overdue
     */
    public function markAsOverdue(): bool
    {
        if ($this->status === 'paid' || $this->status === 'cancelled') {
            return false;
        }

        $this->status = 'overdue';
        $this->save();

        return true;
    }

    /**
     * Send reminder
     */
    public function sendReminder(): bool
    {
        $this->reminder_count = ($this->reminder_count ?? 0) + 1;
        $this->last_reminder_at = now();
        $this->save();

        // TODO: Implement actual SMS/email sending
        // You can dispatch a job or notification here

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue')
                     ->orWhere(function ($q) {
                         $q->whereNotIn('status', ['paid', 'cancelled'])
                           ->where('due_date', '<', now());
                     });
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', ['pending', 'partial', 'overdue']);
    }

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
                     ->whereYear('created_at', now()->year);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('invoice_type', $type);
    }
}