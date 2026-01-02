<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CompanyStatusLog extends Model
{
    use HasFactory;

    protected $table = 'company_status_logs';

    protected $fillable = [
        'company_id',
        'from_status',
        'to_status',
        'reason',
        'notes',
        'changed_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the company this log belongs to
     */
    public function company()
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    /**
     * Get the user who made the change
     */
    public function changedByUser()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get status change description
     */
    public function getChangeDescription(): string
    {
        $from = $this->from_status ? ucfirst($this->from_status) : 'None';
        $to = ucfirst($this->to_status);
        
        return "{$from} ? {$to}";
    }

    /**
     * Get status badge color for 'to_status'
     */
    public function getStatusColor(): string
    {
        return match($this->to_status) {
            'active' => 'green',
            'trial' => 'blue',
            'suspended' => 'yellow',
            'deactivated' => 'red',
            default => 'gray',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeRecent($query, $limit = 10)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }
}