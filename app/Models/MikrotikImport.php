<?php
// app/Models/MikrotikImport.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MikrotikImport extends Model
{
    protected $fillable = [
        'batch_id',
        'router_id',
        'name',
        'password',
        'profile',
        'service',
        'caller_id',
        'remote_address',
        'local_address',
        'comment',
        'disabled',
        'last_logged_out',
        'package_id',
        'expiry',
        'status',
        'error_message',
        'selected',
        'created_by',
    ];

    protected $casts = [
        'disabled' => 'boolean',
        'selected' => 'boolean',
        'last_logged_out' => 'datetime',
        'expiry' => 'datetime',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function router()
    {
        return $this->belongsTo(Router::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSelected($query)
    {
        return $query->where('selected', true);
    }
}