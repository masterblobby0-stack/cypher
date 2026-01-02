<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FirmwareFile extends Model
{

    protected $fillable = [
        'name',
        'created_by',
        'type',
        'oui',
        'product_class',
        'version',
        'path',
    ];

    // Relationship to user (creator)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
