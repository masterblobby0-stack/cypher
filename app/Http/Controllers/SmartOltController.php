<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SmartOltService;
use App\Models\SmartOltAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SmartOltController extends Controller
{
    public function index()
    {
        $id = Auth::user()->creatorId();
        // $smartOlt = new SmartOltService($id);
        $accounts = SmartOltAccount::where('created_by', $id)->get();
        // $unconfigured = $smartOlt->getUnconfiguredOnus();
        $unconfigured = [];
        $zones = [];
        $vlans = [];
        $odbs = [];
        $profiles = [];
        $olts = [];

        // Only fetch if SmartOLT credentials exist
        if ($accounts->isNotEmpty()) {
            try {
                $smartOlt = new SmartOltService($id);
                $unconfigured = $smartOlt->getUnconfiguredOnus();
                $zones = $smartOlt->getZones();
                $vlans = $smartOlt->getVlans();
                $odbs = $smartOlt->getODB();
                $profiles = $smartOlt->getProfiles();
                $olts = $smartOlt->getOlts();
            } catch (\Exception $e) {
                // Log or ignore silently to keep page load clean
                Log::error('SmartOLT Error: ' . $e->getMessage());
            }
        }

        // $configured = $smartOlt->getconfiguredOnus();
        return view('smartolt.index', compact('accounts', 'unconfigured', 'zones', 'vlans', 'odbs', 'profiles', 'olts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'domain' => 'required|url',
            'token' => 'required|string',
        ]);

        SmartOltAccount::updateOrCreate([
            'name' => $request->name,
            'domain' => $request->domain,
            'token' => $request->token,
            'created_by' => Auth::id(),
            'deactivate_onu' => $request->has('deactivate_onu'),
        ]);

        return redirect()->route('smartolt.index')->with('success', 'SmartOLT account saved.');
    }

    public function edit(SmartOltAccount $account)
    {
        return view('smartolt.edit', compact('account'));
    }

    public function update(Request $request, SmartOltAccount $account)
    {

        $request->validate([
            'domain' => 'required|url',
            'token' => 'required|string',
        ]);

        $account->update([
            'name' => $request->name,
            'domain' => $request->domain,
            'token' => $request->token,
            'deactivate_onu' => $request->has('deactivate_onu'),
        ]);

        return redirect()->route('smartolt.index')->with('success', 'Updated successfully.');
    }

    public function destroy(SmartOltAccount $account)
    {
        $account->delete();
        return redirect()->route('smartolt.index')->with('success', 'Deleted.');
    }
}
