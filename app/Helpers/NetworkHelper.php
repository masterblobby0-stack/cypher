<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use RouterOS\Client;
use RouterOS\Query;
use Illuminate\Support\Facades\Log;

class NetworkHelper
{
    protected $client;

    public function __construct($host, $user, $pass, $port)
    {
        $this->client = new Client([
            'host' => $host,
            'user' => $user,
            'pass' => $pass,
            'port' => $port,
            'timeout' => 10,
            'attempts' => 2,
            'delay' => 1
        ]);
    }

    public function getPppoeUptime($username)
    {
        $query = new Query('/ppp/active/print');
        $query->where('name', $username);

        $response = $this->client->query($query)->read();
        
        if (!empty($response)) {
            return $response[0]['uptime'] ?? null;
        }

        return null;
    }

    public function getHotspotUptime($username)
    {
        $query = new Query('/ip/hotspot/active/print');
        $query->where('user', $username);

        $response = $this->client->query($query)->read();
        
        if (!empty($response)) {
            return $response[0]['uptime'] ?? null;
        }

        return null;
    }

   public static function getLiveTrafficSpeed($routerIp, $apiUsername, $apiPassword, $apiPort, $username, $serviceType = 'PPPoE', $waitSeconds = 1)
{
    try {
        $client = new Client([
            'host' => $routerIp,
            'user' => $apiUsername,
            'pass' => $apiPassword,
            'port' => $apiPort,
            'timeout' => 10,
            'attempts' => 2,
            'delay' => 1
        ]);

        Log::info("NetworkHelper: Connecting to router", [
            'ip' => $routerIp,
            'user' => $apiUsername,
            'customer' => $username,
            'service' => $serviceType
        ]);

        // Check if user is active
        if (strtolower($serviceType) === 'hotspot') {
            $query = (new Query('/ip/hotspot/active/print'))
                ->where('user', $username);
        } else {
            $query = (new Query('/ppp/active/print'))
                ->where('name', $username);
        }

        $firstResponse = $client->query($query)->read();
        
        if (empty($firstResponse)) {
            Log::info("NetworkHelper: User not active", ['username' => $username]);
            return null;
        }

        $first = $firstResponse[0];
        Log::info("NetworkHelper: Active session found", ['session' => $first]);

        // Determine interface name based on service type
        if (strtolower($serviceType) === 'hotspot') {
            // For Hotspot, we need to get traffic differently
            // Hotspot active sessions have bytes-in and bytes-out
            
            // First measurement
            $firstBytesIn = (int)($first['bytes-in'] ?? 0);
            $firstBytesOut = (int)($first['bytes-out'] ?? 0);
            
            // Wait
            sleep($waitSeconds);
            
            // Second measurement
            $secondResponse = $client->query($query)->read();
            if (empty($secondResponse)) {
                return null;
            }
            $second = $secondResponse[0];
            
            $secondBytesIn = (int)($second['bytes-in'] ?? 0);
            $secondBytesOut = (int)($second['bytes-out'] ?? 0);
            
            // Calculate bits per second
            // bytes-in = data received by hotspot (upload from client)
            // bytes-out = data sent by hotspot (download to client)
            $uploadBps = (($secondBytesIn - $firstBytesIn) * 8) / $waitSeconds;
            $downloadBps = (($secondBytesOut - $firstBytesOut) * 8) / $waitSeconds;
            
        } else {
            // PPPoE - use interface monitor
            $interfaceName = '<pppoe-' . $first['name'] . '>';
            
            Log::info("NetworkHelper: Monitoring interface", ['interface' => $interfaceName]);
            
            // Query interface traffic
            $trafficQuery = new Query('/interface/monitor-traffic');
            $trafficQuery->equal('interface', $interfaceName);
            $trafficQuery->equal('once');
            
            // First measurement
            $firstTraffic = $client->query($trafficQuery)->read();
            if (empty($firstTraffic)) {
                Log::warning("NetworkHelper: No traffic data for interface", ['interface' => $interfaceName]);
                return null;
            }
            
            // For PPPoE, the monitor-traffic already gives us bits per second
            // tx-bits-per-second = data sent by router (download to client)
            // rx-bits-per-second = data received by router (upload from client)
            $downloadBps = (int)($firstTraffic[0]['tx-bits-per-second'] ?? 0);
            $uploadBps = (int)($firstTraffic[0]['rx-bits-per-second'] ?? 0);
        }

        Log::info("NetworkHelper: Traffic calculated", [
            'username' => $username,
            'download_bps' => $downloadBps,
            'upload_bps' => $uploadBps
        ]);

        return [
            'username' => $username,
            'upload_bps' => max(0, $uploadBps),
            'download_bps' => max(0, $downloadBps),
            'upload_kbps' => round(max(0, $uploadBps) / 1000, 2),
            'download_kbps' => round(max(0, $downloadBps) / 1000, 2),
            'address' => $first['address'] ?? null,
        ];

    } catch (\Exception $e) {
        Log::error("NetworkHelper: Failed to fetch real-time speed", [
            'error' => $e->getMessage(),
            'router' => $routerIp,
            'username' => $username
        ]);
        return null;
    }
}

}
