<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Nas;
use App\Models\Router;
use App\Models\Package;
use App\Models\RouterPackage;
use Auth;
use RouterOS\Client;
use RouterOS\Query;
use RouterOS\Exceptions\ConnectException;
use RouterOS\Exceptions\ClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use ZipArchive;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Support\Facades\DB;

class NasController extends Controller
{
    // WireGuard VPN API Configuration
    const WG_VPN_SERVER_URL = 'https://crm.radiaxisp.com/wg_vpn.php';
    const WG_AUTH_KEY = '7f9a2c8e1b4d6f3a9c5e8b2d4f7a1c6e9b3f5a8d2c7e4b9f1a6d3c8e5b7f2a9c4d';
    const BASE_DOMAIN = 'radiaxisp.com';
    const DEFAULT_USERNAME = 'Radiax';
    const API_TIMEOUT = 60;

    /**
     * Make API request to WireGuard VPN server
     */

/**
 * Get router system information via RouterOS API
 */

 /**
     * Display router dashboard
     */
    public function dashboard($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
        } catch (\Exception $e) {
            ToastMagic::error('Site Not Found.');
            return redirect()->back();
        }

        $nas = Nas::findOrFail($id);
        $router = Router::where('nas_id', $id)->first();

        if (!$router) {
            ToastMagic::error('Router configuration not found.');
            return redirect()->route('nas.index');
        }

        return view('nas.dashboard', compact('nas', 'router'));
    }

    /**
     * Get router system information via RouterOS API
     */
    public function getRouterInfo($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
            $router = Router::where('nas_id', $id)->first();

            if (!$router) {
                return response()->json([
                    'success' => false,
                    'error' => 'Router not found',
                    'status' => 'offline'
                ]);
            }

            // Check if router is online first
            $isOnline = $this->isNasOnline($router->ip_address, $router->api_port ?? 8728);
            
            if (!$isOnline) {
                return response()->json([
                    'success' => false,
                    'error' => 'Router is offline or unreachable',
                    'status' => 'offline',
                    'data' => $this->getDefaultRouterData()
                ]);
            }

            // Connect to RouterOS API and fetch data
            $routerData = $this->fetchRouterData($router);

            return response()->json([
                'success' => true,
                'data' => $routerData
            ]);

        } catch (\Exception $e) {
            Log::error('Router info fetch error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'status' => 'error',
                'data' => $this->getDefaultRouterData()
            ]);
        }
    }

    /**
     * Fetch comprehensive router data via RouterOS API
     */
    private function fetchRouterData(Router $router): array
    {
        try {
            // Create RouterOS API client
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username ?? 'Radiax',
                'pass' => $router->password ?? '',
                'port' => (int) ($router->api_port ?? 8728),
                'timeout' => 10,
            ]);

            // System Resource
            $resourceQuery = new Query('/system/resource/print');
            $resource = $client->query($resourceQuery)->read();
            $resource = $resource[0] ?? [];

            // System Identity
            $identityQuery = new Query('/system/identity/print');
            $identity = $client->query($identityQuery)->read();
            $identityName = $identity[0]['name'] ?? $router->name;

            // System Routerboard
            $routerboard = [];
            try {
                $rbQuery = new Query('/system/routerboard/print');
                $routerboard = $client->query($rbQuery)->read();
                $routerboard = $routerboard[0] ?? [];
            } catch (\Exception $e) {
                Log::debug('Routerboard info not available', ['error' => $e->getMessage()]);
            }

            // System Health
            $health = [];
            try {
                $healthQuery = new Query('/system/health/print');
                $health = $client->query($healthQuery)->read();
                // Handle different health response formats
                if (!empty($health)) {
                    if (isset($health[0]['name'])) {
                        // New format (ROS 7.x)
                        $healthFormatted = [];
                        foreach ($health as $item) {
                            $healthFormatted[$item['name']] = $item['value'] ?? null;
                        }
                        $health = $healthFormatted;
                    } else {
                        $health = $health[0] ?? [];
                    }
                }
            } catch (\Exception $e) {
                Log::debug('Health info not available', ['error' => $e->getMessage()]);
            }

            // Active PPPoE Sessions
            $pppActive = [];
            try {
                $pppQuery = new Query('/ppp/active/print');
                $pppActive = $client->query($pppQuery)->read();
            } catch (\Exception $e) {
                Log::debug('PPP active not available', ['error' => $e->getMessage()]);
            }

            // Active Hotspot Sessions
            $hotspotActive = [];
            try {
                $hsQuery = new Query('/ip/hotspot/active/print');
                $hotspotActive = $client->query($hsQuery)->read();
            } catch (\Exception $e) {
                Log::debug('Hotspot active not available', ['error' => $e->getMessage()]);
            }

            // Interfaces
            $interfaces = [];
            try {
                $ifaceQuery = new Query('/interface/print');
                $interfaces = $client->query($ifaceQuery)->read();
            } catch (\Exception $e) {
                Log::debug('Interface info not available', ['error' => $e->getMessage()]);
            }

            // System Clock
            $clock = [];
            try {
                $clockQuery = new Query('/system/clock/print');
                $clock = $client->query($clockQuery)->read();
                $clock = $clock[0] ?? [];
            } catch (\Exception $e) {
                Log::debug('Clock info not available', ['error' => $e->getMessage()]);
            }

            // License
            $license = [];
            try {
                $licQuery = new Query('/system/license/print');
                $license = $client->query($licQuery)->read();
                $license = $license[0] ?? [];
            } catch (\Exception $e) {
                Log::debug('License info not available', ['error' => $e->getMessage()]);
            }

            // Calculate memory and storage
            $totalMemory = $this->parseBytes($resource['total-memory'] ?? 0);
            $freeMemory = $this->parseBytes($resource['free-memory'] ?? 0);
            $usedMemory = $totalMemory - $freeMemory;

            $totalHdd = $this->parseBytes($resource['total-hdd-space'] ?? 0);
            $freeHdd = $this->parseBytes($resource['free-hdd-space'] ?? 0);
            $usedHdd = $totalHdd - $freeHdd;

            // Get temperature
            $temperature = $health['cpu-temperature'] ?? $health['temperature'] ?? $health['board-temperature1'] ?? null;

            return [
                'identity' => $identityName,
                'status' => 'online',

                // System Resource
                'uptime' => $resource['uptime'] ?? 'N/A',
                'version' => $resource['version'] ?? 'N/A',
                'build_time' => $resource['build-time'] ?? 'N/A',
                'factory_software' => $resource['factory-software'] ?? 'N/A',

                // CPU
                'cpu' => $resource['cpu'] ?? 'N/A',
                'cpu_count' => $resource['cpu-count'] ?? 1,
                'cpu_frequency' => $resource['cpu-frequency'] ?? 0,
                'cpu_load' => $resource['cpu-load'] ?? 0,

                // Memory
                'total_memory' => $totalMemory,
                'free_memory' => $freeMemory,
                'used_memory' => $usedMemory,
                'memory_percentage' => $this->calculatePercentage($usedMemory, $totalMemory),

                // Storage
                'total_hdd' => $totalHdd,
                'free_hdd' => $freeHdd,
                'used_hdd' => $usedHdd,
                'hdd_percentage' => $this->calculatePercentage($usedHdd, $totalHdd),

                // Board
                'board_name' => $resource['board-name'] ?? 'N/A',
                'architecture' => $resource['architecture-name'] ?? 'N/A',
                'platform' => $resource['platform'] ?? 'MikroTik',

                // Routerboard specific
                'model' => $routerboard['model'] ?? $resource['board-name'] ?? 'N/A',
                'serial_number' => $routerboard['serial-number'] ?? 'N/A',
                'firmware_type' => $routerboard['firmware-type'] ?? 'N/A',
                'factory_firmware' => $routerboard['factory-firmware'] ?? 'N/A',
                'current_firmware' => $routerboard['current-firmware'] ?? 'N/A',
                'upgrade_firmware' => $routerboard['upgrade-firmware'] ?? 'N/A',

                // Health
                'temperature' => $temperature,
                'voltage' => $health['voltage'] ?? null,

                // Sessions
                'ppp_active_count' => count($pppActive),
                'hotspot_active_count' => count($hotspotActive),
                'total_active_users' => count($pppActive) + count($hotspotActive),

                // Interfaces
                'interface_count' => count($interfaces),
                'interfaces' => array_map(function ($iface) {
                    return [
                        'name' => $iface['name'] ?? '',
                        'type' => $iface['type'] ?? '',
                        'running' => ($iface['running'] ?? 'false') === 'true',
                        'disabled' => ($iface['disabled'] ?? 'false') === 'true',
                        'rx_byte' => $this->parseBytes($iface['rx-byte'] ?? 0),
                        'tx_byte' => $this->parseBytes($iface['tx-byte'] ?? 0),
                    ];
                }, array_slice($interfaces, 0, 15)),

                // Clock
                'date' => $clock['date'] ?? date('M/d/Y'),
                'time' => $clock['time'] ?? date('H:i:s'),
                'timezone' => $clock['time-zone-name'] ?? 'UTC',

                // License
                'license_level' => $license['level'] ?? $license['nlevel'] ?? 'N/A',

                // Timestamps
                'fetched_at' => now()->format('Y-m-d H:i:s'),
            ];

        } catch (ConnectException $e) {
            Log::error('RouterOS connection failed', [
                'ip' => $router->ip_address,
                'error' => $e->getMessage()
            ]);
            return array_merge($this->getDefaultRouterData(), [
                'status' => 'offline',
                'error' => 'Connection failed: ' . $e->getMessage()
            ]);
        } catch (ClientException $e) {
            Log::error('RouterOS client error', [
                'ip' => $router->ip_address,
                'error' => $e->getMessage()
            ]);
            return array_merge($this->getDefaultRouterData(), [
                'status' => 'error',
                'error' => 'API error: ' . $e->getMessage()
            ]);
        } catch (\Exception $e) {
            Log::error('RouterOS API error', [
                'ip' => $router->ip_address,
                'error' => $e->getMessage()
            ]);
            return array_merge($this->getDefaultRouterData(), [
                'status' => 'error',
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Parse bytes from string or int
     */
    private function parseBytes($value): int
    {
        if (is_numeric($value)) {
            return (int) $value;
        }
        return 0;
    }

    /**
     * Default router data structure
     */
    private function getDefaultRouterData(): array
    {
        return [
            'identity' => 'N/A',
            'status' => 'offline',
            'uptime' => 'N/A',
            'version' => 'N/A',
            'cpu' => 'N/A',
            'cpu_count' => 0,
            'cpu_frequency' => 0,
            'cpu_load' => 0,
            'total_memory' => 0,
            'free_memory' => 0,
            'used_memory' => 0,
            'memory_percentage' => 0,
            'total_hdd' => 0,
            'free_hdd' => 0,
            'used_hdd' => 0,
            'hdd_percentage' => 0,
            'board_name' => 'N/A',
            'architecture' => 'N/A',
            'platform' => 'N/A',
            'model' => 'N/A',
            'serial_number' => 'N/A',
            'temperature' => null,
            'ppp_active_count' => 0,
            'hotspot_active_count' => 0,
            'total_active_users' => 0,
            'interface_count' => 0,
            'interfaces' => [],
            'license_level' => 'N/A',
        ];
    }

    /**
     * Calculate percentage safely
     */
    private function calculatePercentage($used, $total): float
    {
        if ($total <= 0) return 0;
        return round(($used / $total) * 100, 1);
    }


    private function wgApiRequest(string $action, array $data = [], bool $debug = false): array
    {
        try {
            $response = Http::timeout(self::API_TIMEOUT)
                ->asForm()
                ->post(self::WG_VPN_SERVER_URL, array_merge([
                    'action' => $action,
                    'auth_key' => self::WG_AUTH_KEY,
                    'debug' => $debug ? '1' : '0'
                ], $data));

            if ($response->successful()) {
                return $response->json() ?? ['success' => false, 'error' => 'Invalid response'];
            }

            return ['success' => false, 'error' => 'HTTP Error: ' . $response->status()];
        } catch (\Exception $e) {
            Log::error('WireGuard API Error', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Generate subdomain for router
     */
    private function getSubdomain(string $routerName): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $routerName)) . '.' . self::BASE_DOMAIN;
    }

    /**
     * Sanitize router name
     */
    private function sanitizeRouterName(string $name): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
    }

    /**
     * Generate secure password
     */
    private function generateSecurePassword(int $length = 16): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $password = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'[random_int(0, 25)];
        $password .= 'abcdefghijklmnopqrstuvwxyz'[random_int(0, 25)];
        $password .= '0123456789'[random_int(0, 9)];

        for ($i = 3; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return str_shuffle($password);
    }

    /**
     * Validate router name
     */
    private function validateRouterName(string $name): array
    {
        $errors = [];

        if (empty($name)) {
            $errors[] = 'Router name is required';
        }

        if (strlen($name) < 2 || strlen($name) > 20) {
            $errors[] = 'Name must be 2-20 characters';
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
            $errors[] = 'Only letters, numbers, underscore, and hyphen allowed';
        }

        $reserved = ['www', 'mail', 'ftp', 'admin', 'api', 'vpn', 'crm', 'hotspot'];
        if (in_array(strtolower($name), $reserved)) {
            $errors[] = "'{$name}' is a reserved name";
        }

        return $errors;
    }

    /**
     * Check if NAS is online
     */
    private function isNasOnline(string $nasIp, int $port = 8728): bool
    {
        $timeout = 3;

        try {
            if (function_exists('fsockopen')) {
                $connection = @fsockopen($nasIp, $port, $errno, $errstr, $timeout);
                if ($connection) {
                    fclose($connection);
                    return true;
                }
            } elseif (function_exists('stream_socket_client')) {
                $connection = @stream_socket_client("tcp://{$nasIp}:{$port}", $errno, $errstr, $timeout);
                if ($connection) {
                    fclose($connection);
                    return true;
                }
            }
        } catch (\Exception $e) {
            Log::debug("NAS connection check failed", ['ip' => $nasIp, 'error' => $e->getMessage()]);
        }

        return false;
    }

    /**
     * Generate MikroTik WireGuard setup script
     */
    private function generateMikrotikScript(array $routerData): array
    {
        $password = $routerData['password'] ?? $this->generateSecurePassword();
        $subdomain = $routerData['subdomain'] ?? $this->getSubdomain($routerData['name']);

        $endpointParts = explode(':', $routerData['wg_endpoint'] ?? 'vpn.radiaxisp.com:9000');
        $endpointIp = $endpointParts[0];
        $endpointPort = $endpointParts[1] ?? '9000';

        $script = <<<SCRIPT
# ============================================
# MikroTik WireGuard Setup Script
# Router: {$routerData['name']}
# Access: https://{$subdomain}
# Generated: {$this->now()}
# ============================================

# Create Management User
/user add name=Radiax password="{$password}" group=full comment="Radiax Management - DO NOT DELETE"

# Set Router Identity
/system identity set name="{$routerData['name']}"

# WireGuard Interface
/interface wireguard add name=wg-radiax listen-port=13231 private-key="{$routerData['wg_client_private_key']}" comment="Radiax VPN"

# WireGuard Peer
/interface wireguard peers add interface=wg-radiax public-key="{$routerData['wg_server_public_key']}" preshared-key="{$routerData['wg_preshared_key']}" endpoint-address={$endpointIp} endpoint-port={$endpointPort} allowed-address=0.0.0.0/0 persistent-keepalive=25s comment="Radiax VPN Server"

# IP Address
/ip address add address={$routerData['wg_client_address']}/24 interface=wg-radiax comment="Radiax VPN Address"

# Route
/ip route add dst-address=10.7.0.0/24 gateway=wg-radiax comment="Radiax VPN Route"

# Firewall
/ip firewall filter add chain=input action=accept protocol=udp dst-port=13231 comment="Allow WireGuard VPN"
/ip firewall filter add chain=forward action=accept in-interface=wg-radiax comment="Allow VPN Traffic"

# DNS
/ip dns set servers=8.8.8.8,8.8.4.4 allow-remote-requests=yes

# ============================================
# ACCESS INFO
# WebFig: https://{$subdomain}
# Winbox: {$subdomain}
# Username: Radiax
# Password: {$password}
# ============================================

SCRIPT;

        return [
            'script' => $script,
            'password' => $password,
        ];
    }

    private function now(): string
    {
        return now()->format('Y-m-d H:i:s');
    }

    /**
     * Display a listing of NAS devices
     */
    public function index()
    {
        if (!Auth::user()->can('manage nas')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $nases = Nas::with('routers.packages.bandwidth')
            ->where('created_by', Auth::user()->creatorId())
            ->paginate(10);

        // Check status for each NAS
        foreach ($nases as $nas) {
            $nas->status = $this->isNasOnline($nas->nasname, $nas->api_port ?? 8728) ? 'Online' : 'Offline';
        }

        return view('nas.index', compact('nases'));
    }

    /**
     * Check NAS status via AJAX
     */
    public function checkStatus(Request $request)
    {
        try {
            $ip = $request->query('ip');
            $port = $request->query('port', 8728);
            $online = $this->isNasOnline($ip, (int) $port);

            return response()->json(['status' => $online ? 'Online' : 'Offline']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'Offline']);
        }
    }

    /**
     * Get NAS status for all routers
     */
    public function getNasStatusCheck()
    {
        if (!Auth::user()->can('manage nas')) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $routers = Router::where('created_by', Auth::user()->creatorId())->get();

        $nasStatus = $routers->map(function ($router) {
            return [
                'id' => $router->id,
                'ip' => $router->ip_address,
                'status' => $this->isNasOnline($router->ip_address, $router->api_port ?? 8728) ? 'online' : 'offline',
            ];
        });

        return response()->json(['nas' => $nasStatus]);
    }

    /**
     * Batch status check for all NAS devices
     */
    public function statusCheck()
    {
        if (!Auth::user()->can('manage nas')) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $nases = Nas::where('created_by', Auth::user()->creatorId())->get();
        $results = [];

        foreach ($nases as $nas) {
            $results[] = [
                'id' => $nas->id,
                'ip' => $nas->nasname,
                'status' => $this->isNasOnline($nas->nasname, $nas->api_port ?? 8728) ? 'online' : 'offline',
            ];
        }

        return response()->json(['nas' => $results]);
    }

    /**
     * Show the form for creating a new NAS
     */
    public function create()
    {
        if (!Auth::user()->can('create nas')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        return view('nas.create');
    }

   /**
 * Store a newly created NAS with WireGuard VPN
 * Creates both NAS (for RADIUS) and Router (for API management)
 */
public function store(Request $request)
{
    if (!Auth::user()->can('create nas')) {
        ToastMagic::error('Permission denied.');
        return redirect()->back();
    }

    // Clean and validate site name
    $siteName = str_replace(' ', '', $request->input('site_name'));
    $request->merge(['site_name' => $siteName]);

    // Validate router name
    $nameErrors = $this->validateRouterName($siteName);
    if (!empty($nameErrors)) {
        ToastMagic::error(implode(', ', $nameErrors));
        return redirect()->route('nas.index');
    }

    // Laravel validation
    $validator = Validator::make($request->all(), [
        'site_name' => [
            'required',
            'string',
            'min:2',
            'max:20',
            Rule::unique('nas', 'shortname')->where(function ($query) {
                return $query->where('created_by', Auth::user()->creatorId());
            })
        ],
        'api_port' => 'nullable|numeric|min:1|max:65535',
    ]);

    if ($validator->fails()) {
        ToastMagic::error($validator->errors()->first());
        return redirect()->route('nas.index');
    }

    // Use database transaction for data integrity
    DB::beginTransaction();

    try {
        // Step 1: Create WireGuard peer via API
        Log::info("Creating WireGuard peer", ['router' => $siteName]);

        $wgResult = $this->wgApiRequest('create_peer', [
            'router_name' => $siteName
        ]);

        if (!($wgResult['success'] ?? false)) {
            $error = $wgResult['message'] ?? $wgResult['error'] ?? 'Failed to create WireGuard peer';
            Log::error("WireGuard peer creation failed", ['error' => $error]);
            ToastMagic::error($error);
            return redirect()->route('nas.index');
        }

        $wgData = $wgResult['data'];
        $wgIp = $wgData['ip_address'] ?? null;

        if (!$wgIp) {
            ToastMagic::error('Failed to get WireGuard IP address.');
            return redirect()->route('nas.index');
        }

        Log::info("WireGuard peer created", [
            'router' => $siteName,
            'ip' => $wgIp,
            'subdomain' => $wgData['subdomain'] ?? ''
        ]);

        // Step 2: Generate credentials
        $nasSecret = Str::random(12);
        $routerPassword = $this->generateSecurePassword();
        $subdomain = $wgData['subdomain'] ?? $this->getSubdomain($siteName);
        $apiPort = $request->api_port ?? 8728;

        // Step 3: Generate MikroTik setup script
        $scriptData = $this->generateMikrotikScript([
            'name' => $siteName,
            'password' => $routerPassword,
            'subdomain' => $subdomain,
            'wg_client_private_key' => $wgData['private_key'] ?? '',
            'wg_server_public_key' => $wgData['server_public_key'] ?? '',
            'wg_preshared_key' => $wgData['preshared_key'] ?? '',
            'wg_client_address' => $wgIp,
            'wg_endpoint' => $wgData['endpoint'] ?? 'vpn.radiaxisp.com:9000',
        ]);

        // Step 4: Store NAS in database (for FreeRADIUS)
        $nas = new Nas();
        $nas->nasname = $wgIp;
        $nas->shortname = $siteName;
        $nas->secret = $nasSecret;
        $nas->api_port = $apiPort;
        $nas->nasapi = 0;
        $nas->type = 'other';
        $nas->server = 'default';
        $nas->community = '';
        $nas->created_by = Auth::user()->creatorId();
        $nas->save();

        // ============================================
        // Step 5: CREATE ROUTER RECORD (THIS WAS MISSING!)
        // ============================================
        $router = new Router();
        $router->nas_id = $nas->id;
        $router->name = $siteName;
        $router->ip_address = $wgIp;
        $router->api_port = $apiPort;
        $router->type = 'WireGuard';
        $router->secret = $nasSecret;
        $router->location = 'Dynamic';
        $router->created_by = Auth::user()->creatorId();

        // Router credentials
        $router->username = self::DEFAULT_USERNAME;
        $router->password = $routerPassword;

        // WireGuard specific fields
        $router->vpn_type = 'wireguard';
        $router->subdomain = $subdomain;
        $router->webfig_url = "https://{$subdomain}";
        $router->winbox_url = "{$subdomain}:8291";
        $router->ssh_url = "ssh://{$subdomain}:22";

        // WireGuard keys and configuration
        $router->wg_public_key = $wgData['public_key'] ?? null;
        $router->wg_client_private_key = $wgData['private_key'] ?? null;
        $router->wg_server_public_key = $wgData['server_public_key'] ?? null;
        $router->wg_preshared_key = $wgData['preshared_key'] ?? null;
        $router->wg_client_address = $wgIp;
        $router->wg_endpoint = $wgData['endpoint'] ?? 'vpn.radiaxisp.com:9000';
        $router->wg_config_content = $wgData['config_content'] ?? null;
        $router->mikrotik_script = $scriptData['script'];

        $router->save();
        // ============================================

        // Commit the transaction
        DB::commit();

        Log::info("Site created successfully", [
            'nas_id' => $nas->id,
            'router_id' => $router->id,
            'ip' => $wgIp,
            'subdomain' => $subdomain
        ]);

        ToastMagic::success('Site successfully created with WireGuard VPN!');
        return redirect()->route('nas.show', ['nas' => encrypt($nas->id)]);

    } catch (\Exception $e) {
        // Rollback database changes
        DB::rollBack();

        Log::error('NAS creation error', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        // Cleanup: Try to delete the WireGuard peer if created
        if (isset($siteName)) {
            $this->wgApiRequest('delete_peer', ['router_name' => $siteName]);
        }

        ToastMagic::error('Error creating site: ' . $e->getMessage());
        return redirect()->route('nas.index');
    }
}

    /**
     * Display the specified NAS with router details
     */
    public function show($ids)
    {
        try {
            $id = Crypt::decrypt($ids);
        } catch (\Exception $e) {
            ToastMagic::error('Site Not Found.');
            return redirect()->back();
        }

        $usr = Auth::user()->creatorId();
        $user = User::find($usr);
        $bridge = strtoupper(trim(explode(' ', $user->name)[0])) . "-BRIDGE";

        // Load NAS with its router(s) and their packages
        $nas = Nas::with(['routers.packages.bandwidth'])->findOrFail($id);
        $nas->status = $this->isNasOnline($nas->nasname, $nas->api_port ?? 8728) ? 'Online' : 'Offline';

        // Get the primary router for this NAS
        $router = $nas->routers->first();

        // Get router IDs for package assignment
        $routerIds = $nas->routers->pluck('id')->toArray();

        // Get all packages with assignment status
        $packages = Package::leftJoin('router_packages', function ($join) use ($routerIds) {
            $join->on('packages.id', '=', 'router_packages.package_id')
                ->whereIn('router_packages.router_id', $routerIds);
        })
        ->where('packages.created_by', Auth::user()->creatorId())
        ->select('packages.*', 'router_packages.router_id as assigned_router_id')
        ->get();

        return view('nas.show', compact('nas', 'router', 'packages', 'bridge'));
    }

    /**
     * Show the form for editing the specified NAS
     */
    public function edit(Nas $nas)
    {
        if (!Auth::user()->can('edit nas')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        // Load the associated router
        $router = Router::where('nas_id', $nas->id)->first();

        return view('nas.edit', compact('nas', 'router'));
    }

    /**
     * Update the specified NAS
     */
    public function update(Request $request, Nas $nas)
    {
        if (!Auth::user()->can('edit nas')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $validator = Validator::make($request->all(), [
            'site_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('nas', 'shortname')
                    ->where('created_by', Auth::user()->creatorId())
                    ->ignore($nas->id)
            ],
            'api_port' => 'nullable|numeric|min:1|max:65535',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->route('nas.index');
        }

        DB::beginTransaction();

        try {
            // Update NAS
            $nas->shortname = $request->site_name;
            if ($request->filled('api_port')) {
                $nas->api_port = $request->api_port;
            }
            $nas->save();

            // Update associated Router
            $router = Router::where('nas_id', $nas->id)->first();
            if ($router) {
                $router->name = $request->site_name;
                if ($request->filled('api_port')) {
                    $router->api_port = $request->api_port;
                }
                $router->save();
            }

            DB::commit();

            ToastMagic::success('Site successfully updated.');
            return redirect()->route('nas.index');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('NAS update error', ['error' => $e->getMessage()]);
            ToastMagic::error('Error updating site: ' . $e->getMessage());
            return redirect()->route('nas.index');
        }
    }

    /**
     * Remove the specified NAS and associated Router
     */
    public function destroy(Nas $nas)
    {
        if (!Auth::user()->can('delete nas')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        if ($nas->created_by != Auth::user()->creatorId()) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        DB::beginTransaction();

        try {
            // Step 1: Delete WireGuard peer from VPN server
            $wgResult = $this->wgApiRequest('delete_peer', ['router_name' => $nas->shortname]);
            
            if (!($wgResult['success'] ?? false)) {
                Log::warning('Failed to delete WireGuard peer', [
                    'router' => $nas->shortname,
                    'error' => $wgResult['error'] ?? 'Unknown error'
                ]);
                // Continue with deletion even if WireGuard deletion fails
            }

            // Step 2: Delete router packages
            $routerIds = Router::where('nas_id', $nas->id)->pluck('id')->toArray();
            if (!empty($routerIds)) {
                RouterPackage::whereIn('router_id', $routerIds)->delete();
            }

            // Step 3: Delete associated routers
            Router::where('nas_id', $nas->id)->delete();

            // Step 4: Delete NAS
            $nas->delete();

            DB::commit();

            ToastMagic::success('Site successfully deleted.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('NAS deletion error', ['error' => $e->getMessage()]);
            ToastMagic::error('Error deleting site: ' . $e->getMessage());
        }

        return redirect()->route('nas.index');
    }

    /**
     * Assign packages to NAS via Router
     */
    public function assignPackage(Request $request, $nasId)
    {
        $request->validate([
            'package_ids' => 'nullable|array',
            'package_ids.*' => 'exists:packages,id',
        ]);

        $router = Router::where('nas_id', $nasId)->firstOrFail();
        $selectedPackages = $request->input('package_ids', []);
        $existingPackages = RouterPackage::where('router_id', $router->id)->pluck('package_id')->toArray();

        DB::beginTransaction();

        try {
            // Remove unselected packages
            $packagesToRemove = array_diff($existingPackages, $selectedPackages);
            if (!empty($packagesToRemove)) {
                RouterPackage::where('router_id', $router->id)
                    ->whereIn('package_id', $packagesToRemove)
                    ->delete();
            }

            // Add new packages
            foreach ($selectedPackages as $packageId) {
                if (!in_array($packageId, $existingPackages)) {
                    RouterPackage::create([
                        'router_id' => $router->id,
                        'package_id' => $packageId,
                    ]);
                }
            }

            DB::commit();

            ToastMagic::success('Packages assigned successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Package assignment error', ['error' => $e->getMessage()]);
            ToastMagic::error('Error assigning packages: ' . $e->getMessage());
        }

        return redirect()->route('nas.show', ['nas' => encrypt($nasId)]);
    }

    /**
     * Download MikroTik setup script
     */
    public function downloadSetupScript($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
            $router = Router::where('nas_id', $id)->firstOrFail();

            if (empty($router->mikrotik_script)) {
                ToastMagic::error('Setup script not available.');
                return redirect()->back();
            }

            $filename = $router->name . '-setup.rsc';

            return response($router->mikrotik_script)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");

        } catch (\Exception $e) {
            ToastMagic::error('Error downloading script.');
            return redirect()->back();
        }
    }

    /**
     * Download WireGuard configuration file
     */
    public function downloadWireGuardConfig($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
            $router = Router::where('nas_id', $id)->firstOrFail();

            if (empty($router->wg_config_content)) {
                ToastMagic::error('WireGuard config not available.');
                return redirect()->back();
            }

            $filename = $router->name . '.conf';

            return response($router->wg_config_content)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");

        } catch (\Exception $e) {
            ToastMagic::error('Error downloading config.');
            return redirect()->back();
        }
    }

    /**
     * Regenerate Nginx configuration for a router
     */
    public function regenerateNginx($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
            $router = Router::where('nas_id', $id)->firstOrFail();

            $result = $this->wgApiRequest('regenerate_nginx', [
                'router_name' => $router->name
            ]);

            if ($result['success'] ?? false) {
                ToastMagic::success('Nginx configuration regenerated.');
            } else {
                ToastMagic::error($result['message'] ?? 'Failed to regenerate Nginx config.');
            }

        } catch (\Exception $e) {
            ToastMagic::error('Error: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Download hotspot login page files
     */
    public function downloadHotspotPage($nas_ip)
    {
        $usr = Auth::user()->creatorId();
        $user = User::find($usr);
        $company = trim(explode(' ', $user->name)[0]);
        $zipFileName = $company . '-' . str_replace('.', '_', $nas_ip) . '.zip';
        $zipPath = storage_path('app/' . $zipFileName);

        $loginContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <meta http-equiv="refresh" content="0; url=https://hotspot.radiaxisp.com/hs/{$nas_ip}/\$(mac)?chapID=\$(chap-id)&chapChallenge=\$(chap-challenge)&loginLink=\$(link-login-only)">
    <meta http-equiv="pragma" content="no-cache">
    <meta http-equiv="expires" content="-1">
</head>
<body>
</body>
</html>
HTML;

        $statusContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Status</title>
    <meta http-equiv="refresh" content="0; url=https://hotspot.radiaxisp.com/hs/{$nas_ip}/\$(mac)?chapID=\$(chap-id)&chapChallenge=\$(chap-challenge)&loginLink=\$(link-login-only)">
    <meta http-equiv="pragma" content="no-cache">
    <meta http-equiv="expires" content="-1">
</head>
<body>
</body>
</html>
HTML;

        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFromString('login.html', $loginContent);
            $zip->addFromString('status.html', $statusContent);
            $zip->close();

            return response()->download($zipPath)->deleteFileAfterSend(true);
        }

        ToastMagic::error('Failed to create ZIP file');
        return redirect()->back();
    }

    /**
     * Test WireGuard VPN API connection
     */
    public function testVpnConnection()
    {
        $result = $this->wgApiRequest('test');
        return response()->json($result);
    }

    /**
     * Get VPN server information
     */
    public function getVpnServerInfo()
    {
        $result = $this->wgApiRequest('get_server_info');
        return response()->json($result);
    }

    /**
     * Refresh router credentials
     */
    public function refreshCredentials($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
            $router = Router::where('nas_id', $id)->firstOrFail();

            // Generate new password
            $newPassword = $this->generateSecurePassword();
            $router->password = $newPassword;

            // Regenerate MikroTik script with new password
            $scriptData = $this->generateMikrotikScript([
                'name' => $router->name,
                'password' => $newPassword,
                'subdomain' => $router->subdomain,
                'wg_client_private_key' => $router->wg_client_private_key,
                'wg_server_public_key' => $router->wg_server_public_key,
                'wg_preshared_key' => $router->wg_preshared_key,
                'wg_client_address' => $router->wg_client_address,
                'wg_endpoint' => $router->wg_endpoint,
            ]);

            $router->mikrotik_script = $scriptData['script'];
            $router->save();

            ToastMagic::success('Credentials refreshed. Download the new setup script.');

        } catch (\Exception $e) {
            Log::error('Credential refresh error', ['error' => $e->getMessage()]);
            ToastMagic::error('Error refreshing credentials.');
        }

        return redirect()->back();
    }

    /**
     * Get router access information (for API/AJAX calls)
     */
    public function getRouterAccess($nasId)
    {
        try {
            $id = Crypt::decrypt($nasId);
            $router = Router::where('nas_id', $id)->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'name' => $router->name,
                    'ip_address' => $router->ip_address,
                    'subdomain' => $router->subdomain,
                    'webfig_url' => $router->webfig_url,
                    'winbox_url' => $router->winbox_url,
                    'ssh_url' => $router->ssh_url,
                    'username' => $router->username,
                    'password' => $router->password,
                    'status' => $this->isNasOnline($router->ip_address, $router->api_port ?? 8728) ? 'Online' : 'Offline',
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Router not found'
            ], 404);
        }
    }
}