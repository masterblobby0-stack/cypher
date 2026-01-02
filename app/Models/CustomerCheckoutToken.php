<?php
// app/Models/CustomerCheckoutToken.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CustomerCheckoutToken extends Model
{
    protected $fillable = [
        'token',
        'customer_id',
        'created_by',
        'is_active',
        'last_used_at',
        'total_payments',
        'total_amount_paid',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'total_amount_paid' => 'decimal:2',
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

    /**
     * Generate a secure, permanent token for a customer
     */
    public static function generateToken(): string
    {
        do {
            // Use a shorter, cleaner token
            $token = strtolower(Str::random(12));
        } while (self::where('token', $token)->exists());
        
        return $token;
    }

    /**
     * Get or create checkout token for a customer
     */
    public static function getOrCreateForCustomer(Customer $customer): self
    {
        return self::firstOrCreate(
            ['customer_id' => $customer->id],
            [
                'token' => self::generateToken(),
                'created_by' => $customer->created_by,
                'is_active' => true,
            ]
        );
    }

    /**
     * Get the checkout URL
     */
    public function getCheckoutUrl(): string
    {
        return "https://checkout.radiaxisp.com/{$this->token}";
    }

    /**
     * Record a successful payment
     */
    public function recordPayment(float $amount): void
    {
        $this->increment('total_payments');
        $this->increment('total_amount_paid', $amount);
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Regenerate token (for security if compromised)
     */
    public function regenerateToken(): string
    {
        $newToken = self::generateToken();
        $this->update(['token' => $newToken]);
        return $newToken;
    }
}