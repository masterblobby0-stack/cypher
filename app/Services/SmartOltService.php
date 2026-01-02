<?php

namespace App\Services;

use App\Models\SmartOltAccount;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request as GuzzleRequest;

class SmartOltService
{
    protected $client;
    protected $token;
    protected $baseUrl;

    public function __construct($createdBy)
    {
        $account = SmartOltAccount::where('created_by', $createdBy)->firstOrFail();
        $this->token = $account->token;
        $this->baseUrl = rtrim($account->domain, '/');
        $this->client = new Client();
    }

    public function getUnconfiguredOnus()
    {
        $headers = [
            'X-Token' => $this->token
        ];

        $request = new GuzzleRequest('GET', "{$this->baseUrl}/api/onu/unconfigured_onus", $headers);
        $response = $this->client->sendAsync($request)->wait();
        return json_decode($response->getBody(), true);
    }

    public function getZones()
    {
        $headers = [
            'X-Token' => $this->token
        ];

        $request = new GuzzleRequest('GET', "{$this->baseUrl}/api/system/get_zones", $headers);
        $response = $this->client->sendAsync($request)->wait();
        return json_decode($response->getBody(), true);
    }

    public function getVlans()
    {
        $headers = [
            'X-Token' => $this->token
        ];

        $request = new GuzzleRequest('GET', "{$this->baseUrl}/api/olt/get_vlans/{{olt_id}}", $headers);
        $response = $this->client->sendAsync($request)->wait();
        return json_decode($response->getBody(), true);
    }

    public function getODB()
    {
        $headers = [
            'X-Token' => $this->token
        ];

        $request = new GuzzleRequest('GET', "{$this->baseUrl}/api/system/get_odbs", $headers);
        $response = $this->client->sendAsync($request)->wait();
        return json_decode($response->getBody(), true);
    }

    public function getProfiles()
    {
        $headers = [
            'X-Token' => $this->token
        ];

        $request = new GuzzleRequest('GET', "{$this->baseUrl}/api/system/get_speed_profiles", $headers);
        $response = $this->client->sendAsync($request)->wait();
        return json_decode($response->getBody(), true);
    }

    public function getOlts()
    {
        $headers = [
            'X-Token' => $this->token
        ];

        $request = new GuzzleRequest('GET', "{$this->baseUrl}/api/system/get_olts", $headers);
        $response = $this->client->sendAsync($request)->wait();
        return json_decode($response->getBody(), true);
    }
}
