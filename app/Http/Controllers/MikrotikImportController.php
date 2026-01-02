<?php
// app/Http/Controllers/MikrotikImportController.php

namespace App\Http\Controllers;

use App\Models\MikrotikImport;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\Router;
use App\Helpers\CustomHelper;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use RouterOS\Client;
use RouterOS\Query;

class MikrotikImportController extends Controller
{
    /**
     * Show import page with router selection
     */
    public function index()
    {
        if (!Auth::user()->can('create customer')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $createdBy = Auth::user()->creatorId();
        $routers = Router::where('created_by', $createdBy)->get();
        $packages = Package::where('created_by', $createdBy)->where('type', 'PPPoE')->get();
        
        // Get any pending imports for this user
        $pendingBatches = MikrotikImport::where('created_by', $createdBy)
            ->where('status', 'pending')
            ->select('batch_id', DB::raw('COUNT(*) as count'), DB::raw('MIN(created_at) as created_at'))
            ->groupBy('batch_id')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('customer.mikrotik-import', compact('routers', 'packages', 'pendingBatches'));
    }

    /**
     * Fetch PPPoE secrets from MikroTik router (Quick method)
     */
    public function fetchFromRouter(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
        ]);

        $createdBy = Auth::user()->creatorId();
        $router = Router::where('id', $request->router_id)
            ->where('created_by', $createdBy)
            ->firstOrFail();

        // Increase PHP execution time
        set_time_limit(300);
        ini_set('max_execution_time', 300);

        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username ?? 'Radiax',
                'pass' => $router->password ?? '',
                'port' => (int)($router->api_port ?? 8728),
                'timeout' => 300,
            ]);

            Log::info('Connected to MikroTik router', [
                'router' => $router->ip_address,
                'name' => $router->name,
            ]);

            // Get the count first
            $totalCount = $this->getSecretCount($client);
            
            Log::info('Router reports total PPPoE secrets', ['count' => $totalCount]);

            // Fetch all secrets
            $query = new Query('/ppp/secret/print');
            $secrets = $client->query($query)->read();

            Log::info('Fetched PPPoE secrets', [
                'expected' => $totalCount,
                'fetched' => count($secrets),
            ]);

            if (empty($secrets)) {
                return response()->json([
                    'success' => false,
                    'message' => "No PPPoE secrets retrieved. Router reports {$totalCount} secrets. Try using Chunked Fetch."
                ]);
            }

            // Process the secrets
            return $this->processSecrets($secrets, $router, $createdBy, $totalCount);

        } catch (\RouterOS\Exceptions\ConnectException $e) {
            Log::error('MikroTik connection error', [
                'router' => $router->ip_address,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage()
            ], 500);

        } catch (\RouterOS\Exceptions\QueryException $e) {
            Log::error('MikroTik query error', [
                'router' => $router->ip_address,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Query failed: ' . $e->getMessage() . '. Try using Chunked Fetch.',
                'suggestion' => 'chunked_import'
            ], 500);

        } catch (\Exception $e) {
            Log::error('MikroTik fetch error', [
                'router' => $router->ip_address,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Check if it's a timeout
            if (stripos($e->getMessage(), 'timed out') !== false || stripos($e->getMessage(), 'timeout') !== false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Connection timed out. The router has many PPPoE secrets. Please use "Chunked Fetch" option.',
                    'suggestion' => 'chunked_import'
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch from router: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Fetch PPPoE secrets in chunks (for large datasets)
     */
    public function fetchFromRouterChunked(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'chunk_size' => 'nullable|integer|min:10|max:100',
        ]);

        $createdBy = Auth::user()->creatorId();
        $router = Router::where('id', $request->router_id)
            ->where('created_by', $createdBy)
            ->firstOrFail();

        $chunkSize = $request->chunk_size ?? 25;

        // Increase PHP limits significantly
        set_time_limit(900); // 15 minutes
        ini_set('max_execution_time', 900);
        ini_set('memory_limit', '512M');

        try {
            // First connection to get count
            $client = $this->createClient($router, 60);
            $totalCount = $this->getSecretCount($client);

            Log::info('Starting chunked import', [
                'router' => $router->name,
                'total_count' => $totalCount,
                'chunk_size' => $chunkSize,
            ]);

            $secrets = [];
            $offset = 0;
            $attempts = 0;
            $maxAttempts = ceil(($totalCount ?: 1000) / $chunkSize) + 20;
            $consecutiveFailures = 0;
            $maxConsecutiveFailures = 5;

            while ($attempts < $maxAttempts && $consecutiveFailures < $maxConsecutiveFailures) {
                $attempts++;
                
                try {
                    // Create fresh connection for each chunk
                    $client = $this->createClient($router, 60);

                    $query = new Query('/ppp/secret/print');
                    $query->add("=offset={$offset}");
                    $query->add("=limit={$chunkSize}");
                    
                    $chunk = $client->query($query)->read();
                    
                    // Reset failure counter on success
                    $consecutiveFailures = 0;
                    
                    if (empty($chunk)) {
                        Log::info('No more secrets to fetch', ['offset' => $offset, 'total' => count($secrets)]);
                        break;
                    }
                    
                    $secrets = array_merge($secrets, $chunk);
                    $offset += count($chunk);
                    
                    Log::info('Chunk fetched', [
                        'attempt' => $attempts,
                        'offset' => $offset,
                        'chunk_count' => count($chunk),
                        'total_so_far' => count($secrets),
                    ]);
                    
                    // If we got less than chunk size, we're done
                    if (count($chunk) < $chunkSize) {
                        Log::info('Last chunk received (partial)', ['count' => count($chunk)]);
                        break;
                    }
                    
                    // Small delay between chunks to not overwhelm router
                    usleep(300000); // 0.3 seconds
                    
                } catch (\Exception $e) {
                    $consecutiveFailures++;
                    
                    Log::warning('Chunk failed', [
                        'offset' => $offset,
                        'attempt' => $attempts,
                        'consecutive_failures' => $consecutiveFailures,
                        'error' => $e->getMessage()
                    ]);
                    
                    // Wait longer before retry
                    sleep(2);
                }
            }

            Log::info('Chunked fetch completed', [
                'total_attempts' => $attempts,
                'total_fetched' => count($secrets),
                'expected' => $totalCount,
            ]);

            if (empty($secrets)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not fetch any secrets after multiple attempts. Router may be busy or connection is unstable.'
                ]);
            }

            // Warn if we got less than expected
            if ($totalCount > 0 && count($secrets) < $totalCount) {
                Log::warning('Fetched less than expected', [
                    'expected' => $totalCount,
                    'got' => count($secrets),
                    'missing' => $totalCount - count($secrets),
                ]);
            }

            return $this->processSecrets($secrets, $router, $createdBy, $totalCount);

        } catch (\Exception $e) {
            Log::error('Chunked fetch error', [
                'router' => $router->ip_address,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Chunked fetch failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create MikroTik client with specified timeout
     */
    private function createClient($router, $timeout = 60)
    {
        return new Client([
            'host' => $router->ip_address,
            'user' => $router->username ?? 'Radiax',
            'pass' => $router->password ?? '',
            'port' => (int)($router->api_port ?? 8728),
            'timeout' => $timeout,
        ]);
    }

    /**
     * Get total secret count from router
     */
    private function getSecretCount($client)
    {
        try {
            $countQuery = new Query('/ppp/secret/print');
            $countQuery->add('=count-only=');
            $countResult = $client->query($countQuery)->read();
            
            return (int)($countResult[0]['ret'] ?? $countResult['ret'] ?? 0);
        } catch (\Exception $e) {
            Log::warning('Could not get secret count', ['error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Process fetched secrets and save to database
     */
    private function processSecrets($secrets, $router, $createdBy, $expectedCount = 0)
    {
        // Generate batch ID
        $batchId = 'IMP-' . strtoupper(Str::random(8)) . '-' . time();

        // Get existing usernames from Customers table (case-insensitive)
        $existingCustomerUsernames = Customer::where('created_by', $createdBy)
            ->pluck('username')
            ->map(fn($u) => strtolower(trim($u)))
            ->toArray();

        // Get usernames from pending import batches
        $existingImportUsernames = MikrotikImport::where('created_by', $createdBy)
            ->whereIn('status', ['pending', 'imported'])
            ->pluck('name')
            ->map(fn($u) => strtolower(trim($u)))
            ->toArray();

        // Stats
        $imported = 0;
        $skipped = 0;
        $skippedNoName = 0;
        $skippedDuplicateCustomer = 0;
        $skippedDuplicateImport = 0;
        $disabledSecrets = 0;
        $enabledSecrets = 0;

        // Use DB transaction for better performance
        DB::beginTransaction();
        
        try {
            // Process in chunks to avoid memory issues
            $chunks = array_chunk($secrets, 100);
            
            foreach ($chunks as $chunk) {
                $insertData = [];
                
                foreach ($chunk as $secret) {
                    $username = isset($secret['name']) ? trim($secret['name']) : null;
                    
                    if (empty($username)) {
                        $skippedNoName++;
                        continue;
                    }

                    $isDisabled = ($secret['disabled'] ?? 'false') === 'true';
                    $isDisabled ? $disabledSecrets++ : $enabledSecrets++;

                    $usernameLower = strtolower($username);

                    $isDuplicateCustomer = in_array($usernameLower, $existingCustomerUsernames);
                    $isDuplicateImport = in_array($usernameLower, $existingImportUsernames);
                    $isDuplicate = $isDuplicateCustomer || $isDuplicateImport;
                    
                    if ($isDuplicateCustomer) $skippedDuplicateCustomer++;
                    if ($isDuplicateImport && !$isDuplicateCustomer) $skippedDuplicateImport++;

                    $errorMessage = null;
                    if ($isDuplicateCustomer) {
                        $errorMessage = 'Username already exists as customer';
                    } elseif ($isDuplicateImport) {
                        $errorMessage = 'Username already in pending import';
                    }

                    $insertData[] = [
                        'batch_id' => $batchId,
                        'router_id' => $router->id,
                        'name' => $username,
                        'password' => $secret['password'] ?? '',
                        'profile' => $secret['profile'] ?? 'default',
                        'service' => 'PPPoE',
                        'caller_id' => $secret['caller-id'] ?? null,
                        'remote_address' => $secret['remote-address'] ?? null,
                        'local_address' => $secret['local-address'] ?? null,
                        'comment' => $secret['comment'] ?? null,
                        'disabled' => $isDisabled,
                        'last_logged_out' => isset($secret['last-logged-out']) ? $this->parseMikrotikDate($secret['last-logged-out']) : null,
                        'status' => $isDuplicate ? 'skipped' : 'pending',
                        'error_message' => $errorMessage,
                        'selected' => !$isDuplicate,
                        'created_by' => $createdBy,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if ($isDuplicate) {
                        $skipped++;
                    } else {
                        $imported++;
                        // Add to existing list to prevent duplicates within same batch
                        $existingImportUsernames[] = $usernameLower;
                    }
                }
                
                // Bulk insert for better performance
                if (!empty($insertData)) {
                    MikrotikImport::insert($insertData);
                }
            }
            
            DB::commit();
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to save imports', ['error' => $e->getMessage()]);
            throw $e;
        }

        Log::info('MikroTik import batch created', [
            'batch_id' => $batchId,
            'router' => $router->name,
            'expected' => $expectedCount,
            'total_from_router' => count($secrets),
            'enabled_secrets' => $enabledSecrets,
            'disabled_secrets' => $disabledSecrets,
            'new_to_import' => $imported,
            'skipped_total' => $skipped,
            'skipped_no_name' => $skippedNoName,
            'skipped_duplicate_customer' => $skippedDuplicateCustomer,
            'skipped_duplicate_import' => $skippedDuplicateImport,
        ]);

        $message = "Fetched " . count($secrets) . " secrets";
        if ($expectedCount > 0) {
            $message .= " of {$expectedCount} reported";
        }
        $message .= " ({$enabledSecrets} enabled, {$disabledSecrets} disabled). ";
        $message .= "{$imported} new, {$skipped} duplicates.";

        return response()->json([
            'success' => true,
            'message' => $message,
            'batch_id' => $batchId,
            'total_from_router' => count($secrets),
            'expected' => $expectedCount,
            'enabled' => $enabledSecrets,
            'disabled' => $disabledSecrets,
            'new' => $imported,
            'skipped' => $skipped,
            'skipped_no_name' => $skippedNoName,
            'skipped_duplicate_customer' => $skippedDuplicateCustomer,
            'skipped_duplicate_import' => $skippedDuplicateImport,
            'redirect' => route('customer.mikrotik-import.review', $batchId)
        ]);
    }

    /**
     * Parse MikroTik date format
     */
    private function parseMikrotikDate($dateStr)
    {
        try {
            return Carbon::parse($dateStr);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Clear all pending imports for this user
     */
    public function clearPendingImports(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        
        $deleted = MikrotikImport::where('created_by', $createdBy)
            ->where('status', 'pending')
            ->delete();

        Log::info('Cleared pending imports', [
            'user' => $createdBy,
            'deleted' => $deleted,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Cleared {$deleted} pending imports.",
            'deleted' => $deleted
        ]);
    }

    /**
     * Review imported data before final import
     */
    public function review($batchId)
    {
        $createdBy = Auth::user()->creatorId();
        
        $imports = MikrotikImport::where('batch_id', $batchId)
            ->where('created_by', $createdBy)
            ->with('package')
            ->orderBy('name')
            ->paginate(50);

        if ($imports->isEmpty()) {
            ToastMagic::error('Import batch not found.');
            return redirect()->route('customer.mikrotik-import');
        }

        $packages = Package::where('created_by', $createdBy)
            ->where('type', 'PPPoE')
            ->get();

        $profiles = MikrotikImport::where('batch_id', $batchId)
            ->where('created_by', $createdBy)
            ->whereNotNull('profile')
            ->distinct()
            ->pluck('profile');

        $stats = [
            'total' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->count(),
            'pending' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'pending')->count(),
            'selected' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('selected', true)->where('status', 'pending')->count(),
            'skipped' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'skipped')->count(),
            'without_package' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'pending')->where('selected', true)->whereNull('package_id')->count(),
            'disabled' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('disabled', true)->count(),
            'enabled' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('disabled', false)->count(),
        ];

        return view('customer.mikrotik-import-review', compact('imports', 'packages', 'profiles', 'batchId', 'stats'));
    }

    /**
     * Toggle selection for single import
     */
    public function toggleSelection(Request $request, $id)
    {
        $import = MikrotikImport::where('id', $id)
            ->where('created_by', Auth::user()->creatorId())
            ->firstOrFail();

        $import->selected = !$import->selected;
        $import->save();

        return response()->json(['success' => true, 'selected' => $import->selected]);
    }

    /**
     * Bulk toggle selection
     */
    public function bulkToggleSelection(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|string',
            'action' => 'required|in:select_all,deselect_all,select_enabled,select_disabled',
            'profile' => 'nullable|string',
        ]);

        $createdBy = Auth::user()->creatorId();

        $query = MikrotikImport::where('batch_id', $request->batch_id)
            ->where('created_by', $createdBy)
            ->where('status', 'pending');

        if ($request->profile) {
            $query->where('profile', $request->profile);
        }

        // Handle different actions
        switch ($request->action) {
            case 'select_all':
                $count = $query->count();
                $query->update(['selected' => true]);
                $message = "Selected {$count} customers";
                break;
                
            case 'deselect_all':
                $count = $query->count();
                $query->update(['selected' => false]);
                $message = "Deselected {$count} customers";
                break;
                
            case 'select_enabled':
                $count = $query->clone()->where('disabled', false)->count();
                $query->where('disabled', false)->update(['selected' => true]);
                $query->where('disabled', true)->update(['selected' => false]);
                $message = "Selected {$count} enabled customers";
                break;
                
            case 'select_disabled':
                $count = $query->clone()->where('disabled', true)->count();
                $query->where('disabled', true)->update(['selected' => true]);
                $query->where('disabled', false)->update(['selected' => false]);
                $message = "Selected {$count} disabled customers";
                break;
                
            default:
                $message = "No action taken";
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }

    /**
     * Bulk assign package to selected imports
     */
    public function bulkAssignPackage(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|string',
            'package_id' => 'required|exists:packages,id',
            'profile' => 'nullable|string',
        ]);

        $createdBy = Auth::user()->creatorId();

        $package = Package::where('id', $request->package_id)
            ->where('created_by', $createdBy)
            ->firstOrFail();

        $query = MikrotikImport::where('batch_id', $request->batch_id)
            ->where('created_by', $createdBy)
            ->where('status', 'pending')
            ->where('selected', true);

        if ($request->profile) {
            $query->where('profile', $request->profile);
        }

        $count = $query->count();
        $query->update(['package_id' => $request->package_id]);

        return response()->json([
            'success' => true,
            'message' => "Package '{$package->name_plan}' assigned to {$count} customers."
        ]);
    }

    /**
     * Bulk assign expiry to selected imports
     */
    public function bulkAssignExpiry(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|string',
            'expiry_type' => 'required|in:date,days,package',
            'expiry_date' => 'required_if:expiry_type,date|nullable|date',
            'expiry_days' => 'required_if:expiry_type,days|nullable|integer|min:1',
            'profile' => 'nullable|string',
        ]);

        $createdBy = Auth::user()->creatorId();

        $query = MikrotikImport::where('batch_id', $request->batch_id)
            ->where('created_by', $createdBy)
            ->where('status', 'pending')
            ->where('selected', true);

        if ($request->profile) {
            $query->where('profile', $request->profile);
        }

        $count = $query->count();

        $expiry = null;
        $expiryMessage = '';
        
        if ($request->expiry_type === 'date') {
            $expiry = Carbon::parse($request->expiry_date);
            $expiryMessage = "Expiry set to " . $expiry->format('M d, Y H:i');
        } elseif ($request->expiry_type === 'days') {
            $expiry = Carbon::now()->addDays($request->expiry_days);
            $expiryMessage = "Expiry set to {$request->expiry_days} days from now";
        } elseif ($request->expiry_type === 'package') {
            $expiryMessage = "Expiry will be calculated from package during import";
        }

        if ($expiry) {
            $query->update(['expiry' => $expiry]);
        }

        return response()->json([
            'success' => true,
            'message' => "{$expiryMessage} for {$count} customers."
        ]);
    }

    /**
     * Map MikroTik profile to package
     */
    public function mapProfileToPackage(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|string',
            'mappings' => 'required|array',
            'mappings.*.profile' => 'required|string',
            'mappings.*.package_id' => 'required|exists:packages,id',
        ]);

        $createdBy = Auth::user()->creatorId();
        $totalUpdated = 0;

        foreach ($request->mappings as $mapping) {
            $count = MikrotikImport::where('batch_id', $request->batch_id)
                ->where('created_by', $createdBy)
                ->where('profile', $mapping['profile'])
                ->where('status', 'pending')
                ->count();
            
            MikrotikImport::where('batch_id', $request->batch_id)
                ->where('created_by', $createdBy)
                ->where('profile', $mapping['profile'])
                ->where('status', 'pending')
                ->update(['package_id' => $mapping['package_id']]);
            
            $totalUpdated += $count;
        }

        return response()->json([
            'success' => true,
            'message' => "Profile mappings applied to {$totalUpdated} customers."
        ]);
    }

    /**
     * Execute the final import
     */
    public function executeImport(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|string',
            'default_expiry_days' => 'nullable|integer|min:1',
            'send_welcome_sms' => 'nullable|boolean',
            'import_disabled' => 'nullable|boolean',
        ]);

        $createdBy = Auth::user()->creatorId();
        $batchId = $request->batch_id;
        $importDisabled = $request->import_disabled ?? true;

        // Check for missing packages
        $missingPackage = MikrotikImport::where('batch_id', $batchId)
            ->where('created_by', $createdBy)
            ->where('status', 'pending')
            ->where('selected', true)
            ->whereNull('package_id')
            ->count();

        if ($missingPackage > 0) {
            return response()->json([
                'success' => false,
                'message' => "{$missingPackage} selected customers don't have packages assigned. Please assign packages first."
            ]);
        }

        $query = MikrotikImport::where('batch_id', $batchId)
            ->where('created_by', $createdBy)
            ->where('status', 'pending')
            ->where('selected', true)
            ->whereNotNull('package_id');

        $imports = $query->get();

        if ($imports->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No customers selected for import.'
            ]);
        }

        Log::info('Starting import execution', [
            'batch_id' => $batchId,
            'total_to_import' => $imports->count(),
            'import_disabled' => $importDisabled,
        ]);

        // Increase limits for large imports
        set_time_limit(600);
        ini_set('max_execution_time', 600);
        ini_set('memory_limit', '512M');

        $defaultLanguage = DB::table('settings')->where('name', 'default_language')->value('value') ?? 'en';
        $defaultExpiryDays = $request->default_expiry_days ?? 30;

        $imported = 0;
        $errors = 0;
        $skipped = 0;
        $errorMessages = [];

        DB::beginTransaction();

        try {
            foreach ($imports as $import) {
                try {
                    // Double-check for duplicates (case-insensitive)
                    $exists = Customer::where('created_by', $createdBy)
                        ->whereRaw('LOWER(username) = ?', [strtolower($import->name)])
                        ->exists();

                    if ($exists) {
                        $import->status = 'skipped';
                        $import->error_message = 'Username already exists';
                        $import->save();
                        $skipped++;
                        continue;
                    }

                    $package = Package::find($import->package_id);
                    if (!$package) {
                        $import->status = 'error';
                        $import->error_message = 'Package not found';
                        $import->save();
                        $errors++;
                        $errorMessages[] = "{$import->name}: Package not found";
                        continue;
                    }

                    // Check bandwidth exists
                    $bandwidth = Bandwidth::where('package_id', $package->id)->first();
                    if (!$bandwidth) {
                        $import->status = 'error';
                        $import->error_message = 'Bandwidth not configured for package';
                        $import->save();
                        $errors++;
                        $errorMessages[] = "{$import->name}: Bandwidth not configured for {$package->name_plan}";
                        continue;
                    }

                    $customerN = $this->generateAccountNumber($createdBy);
                    $expiry = $import->expiry ?? $this->calculateExpiry($package, $defaultExpiryDays);
                    $status = $expiry->isFuture() ? 'on' : 'off';
                    
                    // If the secret was disabled in MikroTik, keep it inactive
                    $isActive = !$import->disabled;

                    $customer = new Customer();
                    $customer->customer_id = $this->customerNumber($createdBy);
                    $customer->fullname = $this->extractNameFromComment($import->comment) ?? $import->name;
                    $customer->username = $import->name;
                    $customer->account = $customerN;
                    $customer->password = $import->password;
                    $customer->email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $customerN)) . '@isp.net';
                    $customer->contact = $this->extractPhoneFromComment($import->comment) ?? '';
                    $customer->created_by = $createdBy;
                    $customer->service = 'PPPoE';
                    $customer->auto_renewal = 1;
                    $customer->is_active = $isActive;
                    $customer->mac_address = $import->caller_id;
                    $customer->maclock = $import->caller_id ? 1 : 0;
                    $customer->package = $package->name_plan;
                    $customer->package_id = $package->id;
                    $customer->location = $this->extractLocationFromComment($import->comment);
                    $customer->expiry = $expiry;
                    $customer->status = $isActive ? $status : 'off';
                    $customer->lang = $defaultLanguage;
                    $customer->balance = 0.00;
                    $customer->save();

                    // Add to RADIUS
                    $this->addToRadius($customer, $package, $createdBy);

                    $import->status = 'imported';
                    $import->error_message = null;
                    $import->save();

                    $imported++;

                } catch (\Exception $e) {
                    Log::error('Import error for ' . $import->name, [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    
                    $import->status = 'error';
                    $import->error_message = Str::limit($e->getMessage(), 250);
                    $import->save();
                    $errors++;
                    $errorMessages[] = "{$import->name}: " . Str::limit($e->getMessage(), 100);
                }
            }

            DB::commit();

            $message = "Successfully imported {$imported} customers.";
            if ($skipped > 0) {
                $message .= " {$skipped} skipped (duplicates).";
            }
            if ($errors > 0) {
                $message .= " {$errors} errors.";
            }

            Log::info('Import execution completed', [
                'batch_id' => $batchId,
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
            ]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
                'error_details' => $errors > 0 ? array_slice($errorMessages, 0, 10) : [],
                'redirect' => route('customer.index')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Batch import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate account number
     */
    private function generateAccountNumber($createdBy)
    {
        $user = \App\Models\User::find($createdBy);
        
        $latestAccount = Customer::where('created_by', $createdBy)
            ->orderBy('id', 'desc')
            ->first();

        if (!$latestAccount) {
            $nextNumber = 1;
        } else {
            // Extract number from account
            preg_match('/(\d+)$/', $latestAccount->account, $matches);
            $nextNumber = isset($matches[1]) ? (int)$matches[1] + 1 : $latestAccount->id + 1;
        }

        return $user->customerNumberFormat($nextNumber);
    }

    /**
     * Generate customer ID number
     */
    private function customerNumber($createdBy)
    {
        $latest = Customer::where('created_by', $createdBy)->max('customer_id');
        return $latest ? $latest + 1 : 1;
    }

    /**
     * Calculate expiry based on package
     */
    private function calculateExpiry($package, $defaultDays = 30)
    {
        $baseTime = Carbon::now();

        if (!$package->validity || !$package->validity_unit) {
            return $baseTime->addDays($defaultDays);
        }

        return match ($package->validity_unit) {
            'Minutes' => $baseTime->addMinutes($package->validity),
            'Hours' => $baseTime->addHours($package->validity),
            'Days' => $baseTime->addDays($package->validity),
            'Months' => $baseTime->addMonths($package->validity),
            default => $baseTime->addDays($defaultDays),
        };
    }

    /**
     * Extract name from comment field
     */
    private function extractNameFromComment($comment)
    {
        if (!$comment) return null;
        
        // Try to find name: pattern
        if (preg_match('/name[:\s]+([^,|;]+)/i', $comment, $matches)) {
            return trim($matches[1]);
        }
        
        // Try first part before delimiter
        $parts = preg_split('/[,|;]/', $comment);
        $firstPart = trim($parts[0] ?? '');
        
        // Check if it looks like a name (not a number, not too short/long)
        if (strlen($firstPart) > 2 && strlen($firstPart) < 50 && !preg_match('/^\d/', $firstPart) && !preg_match('/^[A-F0-9:]{17}$/i', $firstPart)) {
            return $firstPart;
        }
        
        return null;
    }

    /**
     * Extract phone number from comment field
     */
    private function extractPhoneFromComment($comment)
    {
        if (!$comment) return '';
        
        // Try to find labeled phone
        if (preg_match('/(?:phone|tel|mobile|contact|cell)[:\s]*([0-9+\s-]{10,15})/i', $comment, $matches)) {
            return preg_replace('/[^0-9]/', '', $matches[1]);
        }
        
        // Try to find Kenyan phone format
        if (preg_match('/\b(0[17][0-9]{8})\b/', $comment, $matches)) {
            return '254' . substr($matches[1], 1);
        }
        
        if (preg_match('/\b(254[17][0-9]{8})\b/', $comment, $matches)) {
            return $matches[1];
        }
        
        // Try to find any 10+ digit number
        if (preg_match('/\b([0-9]{10,12})\b/', $comment, $matches)) {
            $phone = $matches[1];
            // Convert 07xxx to 2547xxx
            if (strlen($phone) === 10 && substr($phone, 0, 1) === '0') {
                return '254' . substr($phone, 1);
            }
            return $phone;
        }
        
        return '';
    }

    /**
     * Extract location from comment field
     */
    private function extractLocationFromComment($comment)
    {
        if (!$comment) return null;
        
        if (preg_match('/(?:location|address|place|area)[:\s]+([^,|;]+)/i', $comment, $matches)) {
            return trim($matches[1]);
        }
        
        return null;
    }

    /**
     * Add customer to RADIUS tables
     */
    private function addToRadius($customer, $package, $createdBy)
    {
        $bandwidth = Bandwidth::where('package_id', $package->id)->first();
        
        if (!$bandwidth) {
            throw new \Exception('Bandwidth not configured for package: ' . $package->name_plan);
        }

        $MikroRate = "{$bandwidth->rate_down}{$bandwidth->rate_down_unit}/{$bandwidth->rate_up}{$bandwidth->rate_up_unit}";
        $groupName = $customer->status === 'on' ? 'package_' . $package->id : 'Expired_Plan';

        // Delete any existing entries first (in case of re-import)
        DB::table('radcheck')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radreply')->where('username', $customer->username)->where('created_by', $createdBy)->delete();
        DB::table('radusergroup')->where('username', $customer->username)->where('created_by', $createdBy)->delete();

        // Add password
        DB::table('radcheck')->insert([
            'username' => $customer->username,
            'attribute' => 'Cleartext-Password',
            'op' => ':=',
            'value' => $customer->password,
            'created_by' => $createdBy,
        ]);

        // Add rate limit
        DB::table('radreply')->insert([
            'username' => $customer->username,
            'attribute' => 'Mikrotik-Rate-Limit',
            'op' => ':=',
            'value' => $MikroRate,
            'created_by' => $createdBy,
        ]);

        // Add to group
        DB::table('radusergroup')->insert([
            'username' => $customer->username,
            'groupname' => $groupName,
            'priority' => 1,
            'created_by' => $createdBy,
        ]);

        // Add MAC binding if exists
        if ($customer->mac_address) {
            DB::table('radcheck')->insert([
                'username' => $customer->username,
                'attribute' => 'Calling-Station-Id',
                'op' => '==',
                'value' => $customer->mac_address,
                'created_by' => $createdBy,
            ]);
        }
    }

    /**
     * Delete a batch
     */
    public function deleteBatch($batchId)
    {
        $deleted = MikrotikImport::where('batch_id', $batchId)
            ->where('created_by', Auth::user()->creatorId())
            ->delete();

        Log::info('Deleted import batch', [
            'batch_id' => $batchId,
            'deleted' => $deleted,
        ]);

        ToastMagic::success("Import batch deleted ({$deleted} records).");
        return redirect()->route('customer.mikrotik-import');
    }

    /**
     * Update single import record
     */
    public function updateImport(Request $request, $id)
    {
        $request->validate([
            'package_id' => 'nullable|exists:packages,id',
            'expiry' => 'nullable|date',
            'password' => 'nullable|string',
            'selected' => 'nullable|boolean',
        ]);

        $import = MikrotikImport::where('id', $id)
            ->where('created_by', Auth::user()->creatorId())
            ->firstOrFail();

        if ($request->has('package_id')) {
            $import->package_id = $request->package_id;
        }
        if ($request->has('expiry')) {
            $import->expiry = $request->expiry;
        }
        if ($request->has('password')) {
            $import->password = $request->password;
        }
        if ($request->has('selected')) {
            $import->selected = $request->selected;
        }

        $import->save();

        return response()->json(['success' => true, 'import' => $import]);
    }

    /**
     * Get import statistics for a batch
     */
    public function getBatchStats($batchId)
    {
        $createdBy = Auth::user()->creatorId();

        $stats = [
            'total' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->count(),
            'pending' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'pending')->count(),
            'selected' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('selected', true)->where('status', 'pending')->count(),
            'skipped' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'skipped')->count(),
            'imported' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'imported')->count(),
            'errors' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'error')->count(),
            'without_package' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('status', 'pending')->where('selected', true)->whereNull('package_id')->count(),
            'disabled' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('disabled', true)->count(),
            'enabled' => MikrotikImport::where('batch_id', $batchId)->where('created_by', $createdBy)->where('disabled', false)->count(),
        ];

        $profileStats = MikrotikImport::where('batch_id', $batchId)
            ->where('created_by', $createdBy)
            ->where('status', 'pending')
            ->select('profile', DB::raw('COUNT(*) as count'), DB::raw('SUM(CASE WHEN selected = 1 THEN 1 ELSE 0 END) as selected_count'))
            ->groupBy('profile')
            ->get();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'profile_stats' => $profileStats,
        ]);
    }
}