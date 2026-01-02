<?php
// app/Models/NetPointsTransaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetPointsTransaction extends Model
{
    protected $table = 'netpoints_transactions';
    
    protected $fillable = [
        'customer_id',
        'created_by',
        'type',
        'points',
        'balance_after',
        'description',
        'reference_type',
        'reference_id',
        'expires_at',
    ];

    protected $casts = [
        'points' => 'integer',
        'balance_after' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}