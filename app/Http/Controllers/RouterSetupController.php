<?php

namespace App\Http\Controllers;

use App\Models\Nas;
use App\Models\Router;
use App\Models\RouterTask;
use Auth;
use RouterOS\Client;
use RouterOS\Query;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class RouterSetupController extends Controller
{
    const HOTSPOT_NETWORK = '10.201.0.0/16';
    const HOTSPOT_GATEWAY = '10.201.0.1';
    const HOTSPOT_POOL = '10.201.0.2-10.201.255.254';
    
    const PPPOE_NETWORK = '172.16.0.0/16';
    const PPPOE_GATEWAY = '172.16.0.1';
    const PPPOE_POOL = '172.16.0.2-172.16.255.254';
    const EXPIRED_POOL = '90.90.0.2-90.90.255.254';
    const DISABLED_POOL = '64.64.0.2-64.64.255.254';
    
    const BRIDGE_NAME = 'radiax_bridge';
    const MONITOR_SCRIPT_NAME = 'radiax-monitor';
    const MONITOR_SCHEDULER_NAME = 'radiax-monitor-scheduler';
    
    const RADIUS_SERVER = '10.7.0.1';
    const RADIUS_AUTH_PORT = 1812;
    const RADIUS_ACCT_PORT = 1813;
    const RADIUS_COA_PORT = 3799;

    /**
     * Show the auto-configuration wizard
     */
    public function wizard($nas)
    {
        try {
            $id = Crypt::decrypt($nas);
        } catch (\Exception $e) {
            ToastMagic::error('Site Not Found.');
            return redirect()->back();
        }

        $nasModel = Nas::findOrFail($id);
        $router = Router::where('nas_id', $id)->first();

        if (!$router) {
            ToastMagic::error('Router configuration not found.');
            return redirect()->route('nas.index');
        }

        $bridgeName = self::BRIDGE_NAME;
        
        // Generate device_id and auth_key if not exists
        if (!$router->device_id) {
            $router->device_id = Str::uuid()->toString();
            $router->auth_key = hash('sha256', Str::random(64));
            $router->save();
        }

        return view('nas.wizard', [
            'nas' => $nasModel,
            'router' => $router,
            'bridgeName' => $bridgeName,
            'scripts' => $this->generatePreviewScripts($nasModel, $router)
        ]);
    }

    /**
     * Generate preview scripts (for display in UI)
     */
    private function generatePreviewScripts($nas, $router)
    {
        $nasIp = $router->ip_address;
        $secret = $nas->secret;
        $srcAddress = $nas->nasname;
        
        return [
            'vpn' => $router->mikrotik_script ?? '# VPN Script not available - Please generate from site settings',
            
            'radius' => "# RADIUS Configuration Script
/radius add service=ppp,hotspot,login address=" . self::RADIUS_SERVER . " secret=\"{$secret}\" timeout=3s src-address={$srcAddress} authentication-port=" . self::RADIUS_AUTH_PORT . " accounting-port=" . self::RADIUS_ACCT_PORT . " comment=\"Radiax RADIUS Server\"
/radius incoming set accept=yes port=" . self::RADIUS_COA_PORT,
        ];
    }

    /**
     * Get current timestamp
     */
    private function now(): string
    {
        return now()->format('Y-m-d H:i:s');
    }

    /**
     * Download the initial setup RSC script
     */
    public function downloadInitialSetup($nas)
    {
        try {
            $id = Crypt::decrypt($nas);
        } catch (\Exception $e) {
            abort(404, 'Site not found');
        }

        $nasModel = Nas::findOrFail($id);
        $router = Router::where('nas_id', $id)->first();

        if (!$router) {
            abort(404, 'Router not found');
        }

        // Generate unique device ID and auth key if not exists
        if (!$router->device_id) {
            $router->device_id = Str::uuid()->toString();
            $router->auth_key = hash('sha256', Str::random(64));
            $router->save();
        }

        $content = $this->generateInitialSetupRsc($router, $nasModel);
        $filename = "radiax-setup-{$router->id}.rsc";

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

   /**
 * Generate the initial setup RSC script - Radiax Cloud Connect
 */
private function generateInitialSetupRsc(Router $router, Nas $nas): string
{
    $deviceId = $router->device_id;
    $authKey = $router->auth_key;
    $routerName = $router->name;
    $wgPrivateKey = $router->wg_client_private_key ?? '';
    $wgServerPublicKey = $router->wg_server_public_key ?? '';
    $wgPresharedKey = $router->wg_preshared_key ?? '';
    $wgClientAddress = $router->wg_client_address ?? '';
    $wgEndpoint = $router->wg_endpoint ?? 'vpn.radiaxisp.com:9000';
    
    $endpointParts = explode(':', $wgEndpoint);
    $endpointIp = $endpointParts[0];
    $endpointPort = $endpointParts[1] ?? '9000';
    
    $cloudUrl = route('api.mikrotik.tasks');
    $timestamp = $this->now();

    return <<<'RSC'
#################################################################
#                                                               #
#   ¦¦¦¦¦¦+  ¦¦¦¦¦+ ¦¦¦¦¦¦+ ¦¦+ ¦¦¦¦¦+ ¦¦+  ¦¦+               #
#   ¦¦+--¦¦+¦¦+--¦¦+¦¦+--¦¦+¦¦¦¦¦+--¦¦++¦¦+¦¦++               #
#   ¦¦¦¦¦¦++¦¦¦¦¦¦¦¦¦¦¦  ¦¦¦¦¦¦¦¦¦¦¦¦¦¦ +¦¦¦++                #
#   ¦¦+--¦¦+¦¦+--¦¦¦¦¦¦  ¦¦¦¦¦¦¦¦+--¦¦¦ ¦¦+¦¦+                #
#   ¦¦¦  ¦¦¦¦¦¦  ¦¦¦¦¦¦¦¦¦++¦¦¦¦¦¦  ¦¦¦¦¦++ ¦¦+               #
#   +-+  +-++-+  +-++-----+ +-++-+  +-++-+  +-+               #
#                                                               #
#   CLOUD CONNECT - Automated Router Management                 #
#   https://radiaxisp.com                                       #
#                                                               #
#################################################################
#
RSC
. <<<RSC
#   Site: {$routerName}
#   Cloud ID: {$deviceId}
#   Provisioned: {$timestamp}
#
#   This script establishes a secure connection between your
#   router and Radiax Cloud for automated management.
#
#################################################################

:global radiaxCloudId "{$deviceId}"
:global radiaxCloudKey "{$authKey}"
:global radiaxCloudUrl "{$cloudUrl}"

:local scriptVersion "2.0.0"
:local logTag "RADIAX-CLOUD"

# ---------------------------------------------------------------
#  PHASE 1: SYSTEM PREPARATION
# ---------------------------------------------------------------

:log info "\$logTag: Initializing Radiax Cloud Connect v\$scriptVersion"
:log info "\$logTag: Preparing system for cloud management..."

# Create secure management account
:local mgmtUser "radiax-cloud"
:local mgmtPass "{$router->password}"

:if ([:len [/user find name=\$mgmtUser]] = 0) do={
    /user add name=\$mgmtUser password=\$mgmtPass group=full comment="Radiax Cloud Management Account"
    :log info "\$logTag: Management account created"
} else={
    :log info "\$logTag: Management account exists"
}

:delay 300ms

# ---------------------------------------------------------------
#  PHASE 2: SECURE TUNNEL ESTABLISHMENT
# ---------------------------------------------------------------

:log info "\$logTag: Establishing secure cloud tunnel..."

:local tunnelName "cloud-radiax"
:local tunnelPort 13231

# Create WireGuard tunnel interface
:if ([:len [/interface wireguard find name=\$tunnelName]] = 0) do={
    /interface wireguard add \\
        name=\$tunnelName \\
        listen-port=\$tunnelPort \\
        private-key="{$wgPrivateKey}" \\
        comment="Radiax Cloud Tunnel"
    :log info "\$logTag: Cloud tunnel interface created"
} else={
    :log info "\$logTag: Cloud tunnel interface exists"
}

:delay 300ms

# Configure cloud gateway peer
:if ([:len [/interface wireguard peers find interface=\$tunnelName]] = 0) do={
    /interface wireguard peers add \\
        interface=\$tunnelName \\
        public-key="{$wgServerPublicKey}" \\
        preshared-key="{$wgPresharedKey}" \\
        endpoint-address={$endpointIp} \\
        endpoint-port={$endpointPort} \\
        allowed-address=0.0.0.0/0 \\
        persistent-keepalive=25s \\
        comment="Radiax Cloud Gateway"
    :log info "\$logTag: Cloud gateway peer configured"
}

:delay 300ms

# Assign tunnel address
:if ([:len [/ip address find interface=\$tunnelName]] = 0) do={
    /ip address add \\
        address={$wgClientAddress}/24 \\
        interface=\$tunnelName \\
        comment="Radiax Cloud Tunnel IP"
    :log info "\$logTag: Tunnel IP assigned"
}

:delay 200ms

# Add cloud network route
:if ([:len [/ip route find comment~"Radiax Cloud"]] = 0) do={
    /ip route add \\
        dst-address=10.7.0.0/24 \\
        gateway=\$tunnelName \\
        comment="Radiax Cloud Network"
    :log info "\$logTag: Cloud route added"
}

# ---------------------------------------------------------------
#  PHASE 3: FIREWALL CONFIGURATION
# ---------------------------------------------------------------

:log info "\$logTag: Configuring firewall rules..."

# Allow tunnel establishment
:if ([:len [/ip firewall filter find comment="Radiax-Allow-Tunnel"]] = 0) do={
    /ip firewall filter add \\
        chain=input \\
        action=accept \\
        protocol=udp \\
        dst-port=\$tunnelPort \\
        comment="Radiax-Allow-Tunnel" \\
        place-before=0
}

# Allow cloud management traffic
:if ([:len [/ip firewall filter find comment="Radiax-Cloud-Mgmt"]] = 0) do={
    /ip firewall filter add \\
        chain=input \\
        action=accept \\
        in-interface=\$tunnelName \\
        comment="Radiax-Cloud-Mgmt" \\
        place-before=0
}

:delay 200ms

# ---------------------------------------------------------------
#  PHASE 4: CLOUD SYNC ENGINE
# ---------------------------------------------------------------

:log info "\$logTag: Installing cloud sync engine..."

:local syncScriptName "radiax-cloud-sync"
:local syncInterval 30s

# Remove old sync components
:do { /system script remove [find name=\$syncScriptName] } on-error={}
:do { /system scheduler remove [find name=\$syncScriptName] } on-error={}

:delay 200ms

# Install cloud sync script
/system script add name=\$syncScriptName policy=read,write,policy,test,sensitive dont-require-permissions=yes source="
# Radiax Cloud Sync Engine v2.0
:local logTag \"RADIAX-SYNC\"

# Gather device telemetry
:local sysArch [/system resource get architecture-name]
:local sysVersion [/system resource get version]
:local sysBoard [/system resource get board-name]
:local sysPlatform [/system resource get platform]
:local sysUptime [/system resource get uptime]
:local sysCpu [/system resource get cpu-load]
:local sysMem ((100 - (100 * [/system resource get free-memory] / [/system resource get total-memory])))

# Build sync payload
:local syncData \"{\\\"device_id\\\":\\\"\$radiaxCloudId\\\",\\\"auth_key\\\":\\\"\$radiaxCloudKey\\\",\\\"arch\\\":\\\"\$sysArch\\\",\\\"version\\\":\\\"\$sysVersion\\\",\\\"board\\\":\\\"\$sysBoard\\\",\\\"platform\\\":\\\"\$sysPlatform\\\",\\\"uptime\\\":\\\"\$sysUptime\\\",\\\"cpu\\\":\$sysCpu,\\\"memory\\\":\$sysMem}\"

# Sync with cloud
:do {
    /tool fetch \\
        http-method=post \\
        http-header-field=\"Content-Type:application/json,X-Radiax-Client:RouterOS\" \\
        http-data=\$syncData \\
        dst-path=\"radiax-cloud-cmd.rsc\" \\
        check-certificate=no \\
        url=\$radiaxCloudUrl
    
    :delay 500ms
    
    # Execute cloud commands
    :if ([:len [/file find name=\"radiax-cloud-cmd.rsc\"]] > 0) do={
        /import file-name=\"radiax-cloud-cmd.rsc\"
        :delay 200ms
        /file remove \"radiax-cloud-cmd.rsc\"
    }
    
    :log info \"\$logTag: Cloud sync completed\"
} on-error={
    :log warning \"\$logTag: Cloud sync failed - will retry\"
}
"

:delay 200ms

# Schedule periodic sync
/system scheduler add \\
    name=\$syncScriptName \\
    interval=\$syncInterval \\
    on-event="/system script run \$syncScriptName" \\
    start-time=startup \\
    comment="Radiax Cloud Sync Schedule"

# ---------------------------------------------------------------
#  PHASE 5: FINALIZATION
# ---------------------------------------------------------------

:log info "\$logTag: Finalizing cloud connection..."

# Set system identity tag
:local currentIdentity [/system identity get name]
:if ([:find \$currentIdentity "Radiax"] < 0) do={
    # Don't change identity, just log
    :log info "\$logTag: Router identity: \$currentIdentity"
}

# Configure DNS
/ip dns set servers=8.8.8.8,1.1.1.1 allow-remote-requests=yes

:log info "\$logTag: --------------------------------------------"
:log info "\$logTag: RADIAX CLOUD CONNECT INSTALLATION COMPLETE"
:log info "\$logTag: Cloud ID: \$radiaxCloudId"
:log info "\$logTag: Sync Interval: \$syncInterval"
:log info "\$logTag: --------------------------------------------"

# Perform initial sync
:delay 2s
/system script run \$syncScriptName
RSC;
}

    /**
     * Get interfaces from router
     */
    public function getInterfaces($nas)
    {
        try {
            $id = Crypt::decrypt($nas);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid site ID'
            ]);
        }

        try {
            $router = Router::where('nas_id', $id)->first();

            if (!$router) {
                return response()->json([
                    'success' => false,
                    'message' => 'Router not found'
                ]);
            }

            $client = $this->getRouterClient($router);
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot connect to router. Make sure VPN is configured.'
                ]);
            }

            // Get ethernet interfaces
            $ethQuery = new Query('/interface/ethernet/print');
            $ethInterfaces = $client->query($ethQuery)->read();

            $ports = [];
            foreach ($ethInterfaces as $eth) {
                $ports[] = [
                    'name' => $eth['name'],
                    'default_name' => $eth['default-name'] ?? $eth['name'],
                    'running' => ($eth['running'] ?? 'false') === 'true',
                    'disabled' => ($eth['disabled'] ?? 'false') === 'true',
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'interfaces' => $ports,
                    'total_ports' => count($ports)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get interfaces failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to get interfaces: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Queue configuration tasks
     */
    public function queueConfiguration(Request $request, $nas)
    {
        try {
            $id = Crypt::decrypt($nas);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Invalid site ID']);
        }

        $router = Router::where('nas_id', $id)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        // Clear pending tasks
        RouterTask::where('router_id', $router->id)->where('status', 'pending')->delete();

        // Create full setup task
        $task = RouterTask::create([
            'router_id' => $router->id,
            'type' => RouterTask::TYPE_FULL_SETUP,
            'data' => [
                'bridge_name' => $request->input('bridge_name', self::BRIDGE_NAME),
                'bridge_ports' => $request->input('bridge_ports', []),
                'wan_port' => $request->input('wan_port'),
                'enable_pppoe' => $request->input('enable_pppoe', true),
                'enable_hotspot' => $request->input('enable_hotspot', false),
            ],
            'status' => RouterTask::STATUS_PENDING,
            'priority' => 10,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Configuration task queued. Router will pick it up within 30 seconds.',
            'task_id' => $task->id,
        ]);
    }

    /**
     * Get task status
     */
    public function getTaskStatus($nas)
    {
        try {
            $id = Crypt::decrypt($nas);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Invalid site ID']);
        }

        $router = Router::where('nas_id', $id)->first();
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found']);
        }

        $tasks = RouterTask::where('router_id', $router->id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        // Check if router is online (last seen within 2 minutes)
        $isOnline = $router->last_seen && $router->last_seen->diffInMinutes(now()) < 2;

        return response()->json([
            'success' => true,
            'data' => [
                'router_online' => $isOnline,
                'last_seen' => $router->last_seen ? $router->last_seen->diffForHumans() : 'Never',
                'pending_tasks' => $tasks->where('status', 'pending')->count(),
                'processing_tasks' => $tasks->where('status', 'processing')->count(),
                'tasks' => $tasks->map(function ($t) {
                    return [
                        'id' => $t->id,
                        'type' => $t->type_name ?? ucwords(str_replace('_', ' ', $t->type)),
                        'status' => $t->status,
                        'error' => $t->error_message,
                        'created_at' => $t->created_at->diffForHumans(),
                        'completed_at' => $t->completed_at ? $t->completed_at->diffForHumans() : null,
                    ];
                }),
            ],
        ]);
    }

    /**
     * Get RouterOS client
     */
    private function getRouterClient(Router $router)
    {
        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username ?? 'Radiax',
                'pass' => $router->password ?? '',
                'port' => (int) ($router->api_port ?? 8728),
                'timeout' => 15,
            ]);
            
            return $client;
        } catch (\Exception $e) {
            Log::error('RouterOS client connection failed', [
                'ip' => $router->ip_address,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Configure router directly (fallback method)
     */
    public function configure(Request $request, $nas)
    {
        // This method is kept for backwards compatibility
        // but now just queues a task instead of configuring directly
        return $this->queueConfiguration($request, $nas);
    }

    /**
     * Get scripts (AJAX endpoint)
     */
    public function getScripts($nas)
    {
        try {
            $id = Crypt::decrypt($nas);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid site ID'
            ]);
        }

        $nasModel = Nas::findOrFail($id);
        $router = Router::where('nas_id', $id)->first();

        if (!$router) {
            return response()->json([
                'success' => false,
                'message' => 'Router not found'
            ]);
        }

        $scripts = $this->generatePreviewScripts($nasModel, $router);

        return response()->json([
            'success' => true,
            'scripts' => $scripts
        ]);
    }
}
