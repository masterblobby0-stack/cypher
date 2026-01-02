<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SubscriptionDeviceLink extends Model
{
    protected $fillable = [
        'primary_customer_id',
        'linked_customer_id',
        'link_token',
        'is_active',
        'created_by',
        'linked_at',
        'expires_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'linked_at' => 'datetime',
        'expires_at' => 'datetime'
    ];

    public static function generateLinkToken(): string
    {
        return strtoupper(Str::random(8));
    }

    public function primaryCustomer()
    {
        return $this->belongsTo(Customer::class, 'primary_customer_id');
    }

    public function linkedCustomer()
    {
        return $this->belongsTo(Customer::class, 'linked_customer_id');
    }
}