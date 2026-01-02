<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerDataUsage extends Model
{
    protected $table = 'customer_data_usage';

    protected $fillable = [
        'customer_id',
        'package_id',
        'upload_bytes',
        'download_bytes',
        'total_bytes',
        'limit_bytes',
        'cycle_start',
        'cycle_end',
        'last_session_id',
        'last_updated',
        'created_by',
    ];

    protected $casts = [
        'cycle_start' => 'datetime',
        'cycle_end' => 'datetime',
        'last_updated' => 'datetime',
        'upload_bytes' => 'integer',
        'download_bytes' => 'integer',
        'total_bytes' => 'integer',
        'limit_bytes' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function getRemainingBytes(): int
    {
        return max(0, $this->limit_bytes - $this->total_bytes);
    }

    public function getUsagePercentage(): float
    {
        if ($this->limit_bytes <= 0) return 0;
        return min(100, round(($this->total_bytes / $this->limit_bytes) * 100, 2));
    }

    public function isExhausted(): bool
    {
        return $this->limit_bytes > 0 && $this->total_bytes >= $this->limit_bytes;
    }
}