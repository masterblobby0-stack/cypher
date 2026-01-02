<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'user_type',
        'account',
        'site',
        'type',
        'amount',
        'description',
        'date',
        'created_by',
        'payment_id',
        'category',
        'gateway',
        'checkout_id',
        'mpesa_code',
        'package_id',
        'phone',
        'status',
        'processed_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'date' => 'datetime',
        'processed_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to only include completed/successful transactions
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 1);
    }

    /**
     * Scope to only include pending transactions
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePending($query)
    {
        return $query->where('status', 0);
    }

    /**
     * Scope to filter by creator
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $creatorId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByCreator($query, $creatorId)
    {
        return $query->where('created_by', $creatorId);
    }

    /**
     * Scope to filter by category (PPPoE, Hotspot, etc.)
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $category
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to filter transactions for today
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeToday($query)
    {
        return $query->whereDate('date', now()->toDateString());
    }

    /**
     * Scope to filter transactions for this month
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeThisMonth($query)
    {
        return $query->whereMonth('date', now()->month)
                     ->whereYear('date', now()->year);
    }

    /**
     * Scope to filter transactions for this week
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeThisWeek($query)
    {
        return $query->whereBetween('date', [
            now()->startOfWeek()->toDateString(),
            now()->endOfWeek()->toDateString()
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get formatted amount with currency
     * 
     * @return string
     */
    public function getFormattedAmountAttribute()
    {
        return 'KES ' . number_format($this->amount, 2);
    }

    /**
     * Get status label
     * 
     * @return string
     */
    public function getStatusLabelAttribute()
    {
        return match((int)$this->status) {
            1 => 'Completed',
            0 => 'Pending',
            2 => 'Failed',
            default => 'Unknown'
        };
    }

    /**
     * Get status badge color for UI
     * 
     * @return string
     */
    public function getStatusColorAttribute()
    {
        return match((int)$this->status) {
            1 => 'success',
            0 => 'warning',
            2 => 'danger',
            default => 'secondary' 
        };
    }

    /**
     * Check if transaction is completed
     * 
     * @return bool
     */
    public function isCompleted()
    {
        return (int)$this->status === 1;
    }

    /**
     * Check if transaction is pending
     * 
     * @return bool
     */
    public function isPending()
    {
        return (int)$this->status === 0;
    }
}