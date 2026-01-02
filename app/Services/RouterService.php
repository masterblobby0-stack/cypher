<?php
namespace App\Services;

use RouterOS\Client;
use RouterOS\Query;

class RouterService
{
    protected $client;

    public function __construct($host, $user, $pass, $port = 8728)
    {
        try {
            // \Log::info("Attempting to connect to router at {$host}:{$port} with user {$user}");
            
            $this->client = new Client([
                'host'     => $host,
                'user'     => $user,
                'pass'     => $pass,
                'port'     => $port,
                'timeout'  => 5,
                'attempts' => 1,
            ]);

            // Test connection by getting system identity
            $query = new Query('/system/identity/print');
            $identity = $this->client->query($query)->read();
            // \Log::info("Successfully connected to router. Identity: " . json_encode($identity));
            
        } catch (\Exception $e) {
            // \Log::error("Router connection error: " . $e->getMessage());
            throw $e;
        }
    }

    public function getUsers()
    {
        try {
            $query = new Query('/ppp/secret/print');
            $result = $this->client->query($query)->read();
            \Log::info("Retrieved users from router: " . json_encode($result));
            return $result;
        } catch (\Exception $e) {
            \Log::error("Error getting users: " . $e->getMessage());
            throw $e;
        }
    }

    public function addUser($name, $password, $profile)
    {
        $query = new Query('/ppp/secret/add');
        $query->equal('name', $name)
              ->equal('password', $password)
              ->equal('profile', $profile);

        return $this->client->query($query)->read();
    }

    public function removeUser($name)
    {
        // First get the ID
        $query = new Query('/ppp/secret/print');
        $query->where('name', $name);
        $result = $this->client->query($query)->read();

        if (!empty($result)) {
            $id = $result[0]['.id'];

            // Remove
            $removeQuery = new Query('/ppp/secret/remove');
            $removeQuery->equal('.id', $id);
            return $this->client->query($removeQuery)->read();
        }

        return null;
    }

    public function getLiveTrafficSpeed($username)
    {
        try {
            // \Log::info("Getting live traffic for user: {$username}");

            // Get active PPPoE sessions
            $query = new Query('/ppp/active/print');
            $query->where('name', $username);
            $result = $this->client->query($query)->read();
            // \Log::info("Active PPPoE sessions: " . json_encode($result));

            if (empty($result)) {
                // \Log::info("No active PPPoE session found for user: {$username}");
                return [
                    'download' => 0,
                    'upload' => 0,
                    'timestamp' => date('H:i:s')
                ];
            }

            $session = $result[0];
            // \Log::info("Found active session for user {$username} on interface: {$session['name']}");
            
            // First get list of all interfaces
            $interfaceListQuery = new Query('/interface/print');
            $interfaces = $this->client->query($interfaceListQuery)->read();
            // \Log::info("Available interfaces: " . json_encode($interfaces));

            // Find the PPP interface for this user
            $pppInterface = null;
            foreach ($interfaces as $interface) {
                if ($interface['name'] === "<pppoe-{$username}>" || 
                    $interface['name'] === "<{$username}>") {
                    $pppInterface = $interface['name'];
                    break;
                }
            }

            if (!$pppInterface) {
                \Log::info("Could not find PPP interface for user {$username}");
                return [
                    'download' => 0,
                    'upload' => 0,
                    'timestamp' => date('H:i:s')
                ];
            }

            // \Log::info("Found PPP interface: {$pppInterface}");
            
            // Get interface traffic using the found interface name
            $interfaceQuery = new Query('/interface/monitor-traffic');
            $interfaceQuery->equal('interface', $pppInterface);
            $interfaceQuery->equal('once');
            $traffic = $this->client->query($interfaceQuery)->read();
            // \Log::info("Interface traffic data: " . json_encode($traffic));

            if (empty($traffic)) {
                \Log::info("No traffic data found for interface: {$pppInterface}");
                return [
                    'download' => 0,
                    'upload' => 0,
                    'timestamp' => date('H:i:s')
                ];
            }

            // Convert bytes to Mbps - Note: tx-bits-per-second is download, rx-bits-per-second is upload
            $download = ($traffic[0]['tx-bits-per-second'] / 1000000); // Transmit = Download
            $upload = ($traffic[0]['rx-bits-per-second'] / 1000000);   // Receive = Upload

            // \Log::info("Traffic for user {$username}: Download: {$download} Mbps, Upload: {$upload} Mbps");

            // Format the response for the graph
            $response = [
                'download' => round($download, 2),
                'upload' => round($upload, 2),
                'timestamp' => date('H:i:s')
            ];

            // \Log::info("Sending response: " . json_encode($response));
            return $response;

        } catch (\Exception $e) {
            // \Log::error("Error getting live traffic for user {$username}: " . $e->getMessage());
            // \Log::error("Stack trace: " . $e->getTraceAsString());
            return [
                'download' => 0,
                'upload' => 0,
                'timestamp' => date('H:i:s')
            ];
        }
    }
}
