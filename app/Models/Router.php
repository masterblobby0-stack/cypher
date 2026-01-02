<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Router extends Model
{
    protected $table = 'routers';
    
    protected $fillable = [
        'created_by',
        'nas_id',
        'name',
        'ip_address',
        'type',
        'location',
        'secret',
        'api_port',
        'username',
        'password',
        'vpn_type',
        'subdomain',
        'webfig_url',
        'winbox_url',
        'ssh_url',
        'wg_public_key',
        'wg_client_private_key',
        'wg_server_public_key',
        'wg_preshared_key',
        'wg_client_address',
        'wg_endpoint',
        'wg_config_content',
        'mikrotik_script',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    public function nas()
    {
        return $this->belongsTo(Nas::class, 'nas_id', 'id');
    }

    public function packages()
    {
        return $this->belongsToMany(Package::class, 'router_packages');
    }
}
