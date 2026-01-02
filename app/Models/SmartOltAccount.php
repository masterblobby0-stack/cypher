<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartOltAccount extends Model
{
    protected $fillable = [
        'name', 'domain', 'token', 'created_by', 'deactivate_onu',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    } 

}
