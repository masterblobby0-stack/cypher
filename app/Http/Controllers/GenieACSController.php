<?php

namespace App\Http\Controllers;

use App\Services\GenieACSService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
class GenieACSController extends Controller
{
    protected $genieacs;

    public function __construct(GenieACSService $genieacs)
    {
        $this->genieacs = $genieacs;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $tag = Auth::user()->company_id;

        $devices = $this->genieacs->listDevices();

        Log::info(json_encode($devices, JSON_PRETTY_PRINT));


        $connected = 0;
        $offline = 0;
        $online = 0;
        $withErrors = 0;

        foreach ($devices as $device) {
            $status = $device['_lastInform'] ?? null;
            $hasError = isset($device['_error']);

            if ($status) {
                $connected++;
            }

            if ($hasError) {
                $withErrors++;
            }

        }

        return view('devices.index', compact('devices', 'connected', 'withErrors', 'offline', 'online'));
    }

    public function show($deviceId)
    {
        $device = $this->genieacs->getDevice($deviceId);
        $tags = $this->genieacs->getTags($deviceId);
        $tasks = $this->genieacs->getTasks($deviceId);
        $events = $this->genieacs->getDeviceEvents($deviceId);
        return view('devices.show', compact('device', 'tags', 'tasks', 'events'));
    }

    public function reboot($deviceId)
    {
        $this->genieacs->reboot($deviceId);
        return back()->with('success', 'Device rebooted.');
    }

    public function factoryReset($deviceId)
    {
        $this->genieacs->factoryReset($deviceId);
        return back()->with('success', 'Device reset to factory defaults.');
    }

    public function refresh($deviceId)
    {
        $this->genieacs->refreshDevice($deviceId);
        return back()->with('success', 'Device refresh initiated.');
    }

    public function delete($deviceId)
    {
        $this->genieacs->deleteDevice($deviceId);
        return redirect()->route('devices.index')->with('success', 'Device deleted.');
    }

    public function addTag(Request $request, $deviceId)
    {
        $request->validate(['tag' => 'required|string']);
        $this->genieacs->addTag($deviceId, $request->tag);
        return back()->with('success', 'Tag added.');
    }

    public function deleteTag($deviceId, $tag)
    {
        $this->genieacs->deleteTag($deviceId, $tag);
        return back()->with('success', 'Tag deleted.');
    }
}
