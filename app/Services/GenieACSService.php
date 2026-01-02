<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\FirmwareFile;
use Illuminate\Http\Request;
use Exception;

class GenieACSService
{
    protected $baseUrl;
    protected $user;
    protected $pass;

    public function __construct()
    {
        $this->baseUrl = config('services.genieacs.url');
        $this->user = config('services.genieacs.username');
        $this->pass = config('services.genieacs.password');
    }

    protected function request($method, $endpoint, $data = [])
    {
        try {
            $url = "{$this->baseUrl}/" . ltrim($endpoint, '/');
            $response = Http::withBasicAuth($this->user, $this->pass)
                ->acceptJson()
                ->timeout(10)
                ->$method($url, $data);

            if ($response->failed()) {
                Log::error("GenieACS API error: {$response->body()}");
                return ['error' => $response->body()];
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("GenieACS connection error: {$e->getMessage()}");
            return ['error' => $e->getMessage()];
        }
    }

    // Generic HTTP methods
    protected function get($endpoint)
    {
        return $this->request('get', $endpoint);
    }

    protected function post($endpoint, $data = [])
    {
        return $this->request('post', $endpoint, $data);
    }

    protected function delete($endpoint)
    {
        return $this->request('delete', $endpoint);
    }

    // Devices
    public function listDevices()
    {
        return $this->get('/devices');
    }
    // public function getDevicesByTags($tag)
    // {
    //     $url = $this->baseUrl. '/devices?query=' . urlencode(json_encode([
    //         '_tags' => $tag
    //     ]));

    //     $response = Http::withBasicAuth($this->user, $this->pass)->get($url);

    //     if ($response->successful()) {
    //         return $response->json();
    //     }

    //     return [];
    // }

    public function getDevice(string $deviceId)
    {
        return $this->get("/devices/{$deviceId}");
    }

    public function deleteDevice(string $deviceId)
    {
        return $this->delete("/devices/{$deviceId}");
    }

    public function refreshDevice(string $deviceId)
    {
        return $this->post("/devices/{$deviceId}/tasks", ['name' => 'refreshObject']);
    }

    public function getDeviceEvents(string $deviceId)
    {
        return $this->get("/devices/{$deviceId}/events");
    }

    // Parameters
    public function setParameter(string $deviceId, array $parameters)
    {
        return $this->post("/devices/{$deviceId}/tasks", [
            'name' => 'setParameterValues',
            'parameterValues' => $parameters,
        ]);
    }

    public function getTasks(string $deviceId)
    {
        return $this->get("/devices/{$deviceId}/tasks");
    }

    // Actions
    public function reboot(string $deviceId)
    {
        return $this->post("/devices/{$deviceId}/tasks", ['name' => 'reboot']);
    }

    public function factoryReset(string $deviceId)
    {
        return $this->post("/devices/{$deviceId}/tasks", ['name' => 'factoryReset']);
    }

    public function downloadFile(string $deviceId, string $url, string $fileType = '1 Firmware Upgrade Image')
    {
        return $this->post("/devices/{$deviceId}/tasks", [
            'name' => 'download',
            'fileType' => $fileType,
            'url' => $url,
        ]);
    }

    public function pingDiagnostics(string $deviceId, string $host)
    {
        return $this->post("/devices/{$deviceId}/tasks", [
            'name' => 'pingDiagnostics',
            'diagnosticsState' => 'Requested',
            'host' => $host,
        ]);
    }

    // Provisions
    public function createProvision(string $name, array $body)
    {
        return $this->post("/provisions/{$name}", $body);
    }

    public function getProvision(string $name)
    {
        return $this->get("/provisions/{$name}");
    }

    public function deleteProvision(string $name)
    {
        return $this->delete("/provisions/{$name}");
    }

    // Tags
    public function getTags(string $deviceId)
    {
        return $this->get("/devices/{$deviceId}/tags");
    }

    public function addTag(string $deviceId, string $tag)
    {
        return $this->post("/devices/{$deviceId}/tags/{$tag}");
    }

    public function deleteTag(string $deviceId, string $tag)
    {
        return $this->delete("/devices/{$deviceId}/tags/{$tag}");
    }
    public function firmwareUpload(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'type' => 'required|string',
            'firmware_file' => 'required|file',
        ]);

        $path = $request->file('firmware_file')->store('firmware', 'public');

        FirmwareFile::create([
            'name' => $request->name,
            'type' => $request->type,
            'oui' => $request->oui,
            'product_class' => $request->product_class,
            'version' => $request->version,
            'path' => $path,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Firmware uploaded successfully.');
    }
}
