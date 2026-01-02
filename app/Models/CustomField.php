<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomField extends Model
{
    protected $fillable = [
        'name',
        'type',
        'module',
        'created_by',
    ];

    public static function getData($model, $module)
    {
        return [];
    }

    public static function saveData($model, $data)
    {
        // Handle custom field saving
    }
}