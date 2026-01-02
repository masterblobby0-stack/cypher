<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QrPaymentSession extends Model
{
    protected $fillable = [
        'session_token',
        'device_mac',
        'device_type',
        'device_name',
        'nas_ip',
        'router_id',
        'package_id',
        'created_by',
        'status',
        'payer_phone',
        'payer_mac',
        'checkout_request_id',
        'scanned_at',
        'completed_at',
        'expires_at',
        'metadata'
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'completed_at' => 'datetime',
        'expires_at' => 'datetime',
        'metadata' => 'array'
    ];

    public static function generateToken(): string
    {
        return Str::random(32) . bin2hex(random_bytes(8));
    }

    public function router()
    {
        return $this->belongsTo(Router::class);
    }

    public function package() 
    {
        return $this->belongsTo(Package::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isValid(): bool
    {
        return !$this->isExpired() && in_array($this->status, ['pending', 'scanned', 'processing']);
    }

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now())
                     ->whereIn('status', ['pending', 'scanned', 'processing']);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending')
                     ->where('expires_at', '>', now());
    }
}