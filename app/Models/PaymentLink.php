<?php
// app/Models/PaymentLink.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PaymentLink extends Model
{
    protected $fillable = [
        'token',
        'customer_id',
        'created_by',
        'amount',
        'purpose',
        'description',
        'expires_at',
        'is_used',
        'used_at',
        'payment_reference',
        'metadata',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'is_used' => 'boolean',
        'metadata' => 'array',
        // Remove the decimal cast - we'll handle it manually
    ];

    // Relationships
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeValid($query)
    {
        return $query->where('is_used', false)
                     ->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    // Helpers
    public static function generateToken(): string
    {
        do {
            $token = Str::random(32);
        } while (self::where('token', $token)->exists());
        
        return $token;
    }

    public function isValid(): bool
    {
        return !$this->is_used && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function markAsUsed(string $paymentReference = null): void
    {
        $this->update([
            'is_used' => true,
            'used_at' => now(),
            'payment_reference' => $paymentReference,
        ]);
    }

    /**
     * Get the effective amount for this payment link
     * Handles null/empty amounts gracefully
     */
    public function getEffectiveAmount(): int
    {
        // Check if amount is set and not empty
        if (!empty($this->amount) && is_numeric($this->amount) && (float)$this->amount > 0) {
            return (int) $this->amount;
        }

        // Calculate based on purpose
        $customer = $this->customer;
        
        if (!$customer) {
            return 0;
        }
        
        $package = $customer->package_id 
            ? Package::find($customer->package_id)
            : Package::where('name_plan', $customer->package)
                     ->where('created_by', $customer->created_by)
                     ->first();

        if (!$package) {
            return 0;
        }

        switch ($this->purpose) {
            case 'renewal':
                $effectiveBalance = (int)($customer->balance ?? 0) - (int)($customer->charges ?? 0);
                return max(0, (int)$package->price - $effectiveBalance);
            
            case 'charges':
                return (int)($customer->charges ?? 0);
            
            case 'deposit':
            case 'custom':
            default:
                return (int)$package->price;
        }
    }

    public function getPublicUrl(): string
    {
        return route('payment.portal', ['token' => $this->token]);
    }

    public function getExpiryText(): string
    {
        if ($this->isExpired()) {
            return 'Expired';
        }

        $diff = now()->diff($this->expires_at);
        
        if ($diff->days > 0) {
            return $diff->days . ' day' . ($diff->days > 1 ? 's' : '');
        } elseif ($diff->h > 0) {
            return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '');
        } else {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '');
        }
    }
    
    /**
     * Mutator to ensure amount is properly stored
     */
    public function setAmountAttribute($value)
    {
        // Store null if empty, otherwise store as decimal
        $this->attributes['amount'] = (!empty($value) && is_numeric($value) && (float)$value > 0) 
            ? (float)$value 
            : null;
    }
    
    /**
     * Accessor to get amount safely
     */
    public function getAmountAttribute($value)
    {
        return $value !== null ? (float)$value : null;
    }
}