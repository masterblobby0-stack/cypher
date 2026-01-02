<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nas extends Model
{
    protected $table = 'nas';
    
    protected $fillable = [
        'nasname',
        'shortname',
        'type',
        'ports',
        'secret',
        'server',
        'community',
        'description',
        'api_port',
        'nasapi',
        'created_by',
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

    public function routers()
    {
        return $this->hasMany(Router::class, 'nas_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
