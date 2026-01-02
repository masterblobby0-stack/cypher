{{-- resources/views/customer/mikrotik-import-review.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="space-y-3">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li>
                <a href="{{ route('customer.index') }}" class="text-muted-foreground hover:text-foreground">Customers</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Import Review</li>
        </ol>
    </nav>

    {{-- Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-center gap-3">
                {{-- Icon --}}
                <div class="w-12 h-12 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                    <x-lucide-user-plus class="h-6 w-6 text-emerald-600" />
                </div>
                
                {{-- Info --}}
                <div>
                    <h1 class="text-base font-bold text-foreground">Review Import</h1>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Batch: <span class="font-mono">{{ $batchId }}</span>
                    </p>
                </div>
            </div>

            {{-- Stats Badges --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-primary/10 text-primary border border-primary/20 font-medium">
                    <x-lucide-users class="h-3 w-3 mr-1" />Total: {{ $stats['total'] }}
                </span>
                <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                    <x-lucide-check-circle class="h-3 w-3 mr-1" />Selected: {{ $stats['selected'] }}
                </span>
                <span class="inline-flex items-center text-[10px] px-2 py-1 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                    <x-lucide-skip-forward class="h-3 w-3 mr-1" />Skipped: {{ $stats['skipped'] }}
                </span>
            </div>
        </div>
    </x-card>

    {{-- Bulk Actions Card --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-settings class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Bulk Actions</h5>
                    <p class="text-[9px] text-muted-foreground">Configure import settings for multiple customers</p>
                </div>
            </div>
        </div>
        
        <div class="p-3">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                {{-- Profile to Package Mapping --}}
                <div class="p-3 rounded-lg bg-muted/50 space-y-2">
                    <label class="text-[10px] font-medium text-foreground flex items-center gap-1">
                        <x-lucide-package class="h-3 w-3 text-indigo-500" />
                        Map Profile to Package
                    </label>
                    <select id="profileSelect" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        <option value="">All Profiles</option>
                        @foreach($profiles as $profile)
                            <option value="{{ $profile }}">{{ $profile }}</option>
                        @endforeach
                    </select>
                    <select id="packageSelect" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        <option value="">Select Package</option>
                        @foreach($packages as $package)
                            <option value="{{ $package->id }}">{{ $package->name_plan }} - {{ Auth::user()->priceFormat($package->price) }}</option>
                        @endforeach
                    </select>
                    <button type="button" onclick="bulkAssignPackage()" class="w-full h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-indigo-600 text-white hover:bg-indigo-700">
                        <x-lucide-check class="h-3 w-3 mr-1" />Apply Package
                    </button>
                </div>

                {{-- Bulk Expiry --}}
                <div class="p-3 rounded-lg bg-muted/50 space-y-2">
                    <label class="text-[10px] font-medium text-foreground flex items-center gap-1">
                        <x-lucide-calendar class="h-3 w-3 text-amber-500" />
                        Set Expiry
                    </label>
                    <select id="expiryType" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="toggleExpiryInput()">
                        <option value="days">Days from now</option>
                        <option value="date">Specific date</option>
                        <option value="package">Based on package</option>
                    </select>
                    <input type="number" id="expiryDays" value="30" min="1" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-3" placeholder="Days">
                    <input type="datetime-local" id="expiryDate" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-3 hidden">
                    <button type="button" onclick="bulkAssignExpiry()" class="w-full h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-amber-600 text-white hover:bg-amber-700">
                        <x-lucide-clock class="h-3 w-3 mr-1" />Apply Expiry
                    </button>
                </div>

                {{-- Selection Actions --}}
                <div class="p-3 rounded-lg bg-muted/50 space-y-2">
                    <label class="text-[10px] font-medium text-foreground flex items-center gap-1">
                        <x-lucide-check-square class="h-3 w-3 text-blue-500" />
                        Selection
                    </label>
                    <button type="button" onclick="bulkToggle('select_all')" class="w-full h-8 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-emerald-600 text-white hover:bg-emerald-700">
                        <x-lucide-check-circle class="h-3 w-3 mr-1" />Select All
                    </button>
                    <button type="button" onclick="bulkToggle('deselect_all')" class="w-full h-8 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background text-foreground hover:bg-muted">
                        <x-lucide-circle class="h-3 w-3 mr-1" />Deselect All
                    </button>
                </div>

                {{-- Import Button --}}
                <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 flex flex-col justify-center space-y-2">
                    <button type="button" onclick="executeImport()" id="importBtn"
                            class="w-full h-10 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-emerald-600 text-white hover:bg-emerald-700 font-medium">
                        <x-lucide-upload-cloud class="h-4 w-4 mr-1.5" />
                        Import Selected
                    </button>
                    <p class="text-[9px] text-muted-foreground text-center">
                        Make sure packages are assigned
                    </p>
                </div>
            </div>
        </div>
    </x-card>

    {{-- Import Table Card --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-table class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Customers to Import</h5>
                    <p class="text-[9px] text-muted-foreground">Review and configure each customer before import</p>
                </div>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground w-[50px]">
                            <input type="checkbox" id="selectAllCheckbox" class="w-3.5 h-3.5 rounded border-input" onchange="toggleAllVisible()">
                        </th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Username</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Password</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Profile</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">MAC</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Package</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Expiry</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($imports as $import)
                        <tr class="hover:bg-muted/30 transition-colors import-row" 
                            data-id="{{ $import->id }}" 
                            data-profile="{{ $import->profile }}">
                            <td class="px-3 py-2">
                                @if($import->status === 'pending')
                                    <input type="checkbox" class="row-checkbox w-3.5 h-3.5 rounded border-input" 
                                           {{ $import->selected ? 'checked' : '' }}
                                           onchange="toggleRow({{ $import->id }})">
                                @else
                                    <span class="text-muted-foreground">-</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <span class="font-medium text-foreground">{{ $import->name }}</span>
                                @if($import->comment)
                                    <span class="block text-[9px] text-muted-foreground truncate max-w-[200px]">{{ $import->comment }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <code class="text-[10px] bg-muted px-1.5 py-0.5 rounded font-mono">{{ $import->password }}</code>
                            </td>
                            <td class="px-3 py-2">
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-300 font-medium">
                                    {{ $import->profile ?? 'default' }}
                                </span>
                            </td>
                            <td class="px-3 py-2">
                                <span class="text-[10px] text-muted-foreground font-mono">{{ $import->caller_id ?? '-' }}</span>
                            </td>
                            <td class="px-3 py-2">
                                @if($import->package)
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                        <x-lucide-package class="h-2.5 w-2.5 mr-1" />{{ $import->package->name_plan }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                                        <x-lucide-alert-circle class="h-2.5 w-2.5 mr-1" />Not assigned
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                @if($import->expiry)
                                    <span class="text-[10px] text-foreground">{{ $import->expiry->format('M d, Y H:i') }}</span>
                                @else
                                    <span class="text-[10px] text-muted-foreground">Not set</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                @if($import->status === 'pending')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-1"></span>Pending
                                    </span>
                                @elseif($import->status === 'imported')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>Imported
                                    </span>
                                @elseif($import->status === 'skipped')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-300 font-medium" title="{{ $import->error_message }}">
                                        <span class="w-1.5 h-1.5 bg-slate-500 rounded-full mr-1"></span>Skipped
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 font-medium" title="{{ $import->error_message }}">
                                        <span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></span>Error
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center">
                                <x-lucide-inbox class="h-8 w-8 mx-auto text-muted-foreground mb-2" />
                                <p class="text-muted-foreground">No imports found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        {{-- Pagination --}}
        @if($imports->hasPages())
        <div class="p-3 border-t border-border">
            {{ $imports->links() }}
        </div>
        @endif
    </x-card>
</div>

{{-- Loading Overlay --}}
<div id="loadingOverlay" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center">
    <div class="bg-background rounded-lg shadow-xl p-6 text-center max-w-sm mx-4">
        <div class="w-12 h-12 mx-auto mb-4">
            <svg class="animate-spin h-12 w-12 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
        <h5 class="text-sm font-semibold text-foreground mb-1" id="loadingText">Processing...</h5>
        <p class="text-[11px] text-muted-foreground" id="loadingSubtext">Please wait...</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
const batchId = '{{ $batchId }}';
const csrfToken = '{{ csrf_token() }}';

function showLoading(text = 'Processing...', subtext = 'Please wait...') {
    document.getElementById('loadingText').textContent = text;
    document.getElementById('loadingSubtext').textContent = subtext;
    document.getElementById('loadingOverlay').classList.remove('hidden');
    document.getElementById('loadingOverlay').classList.add('flex');
}

function hideLoading() {
    document.getElementById('loadingOverlay').classList.add('hidden');
    document.getElementById('loadingOverlay').classList.remove('flex');
}

function toggleExpiryInput() {
    const type = document.getElementById('expiryType').value;
    document.getElementById('expiryDays').classList.toggle('hidden', type !== 'days');
    document.getElementById('expiryDate').classList.toggle('hidden', type !== 'date');
}

async function toggleRow(id) {
    try {
        const response = await fetch(`/customer/mikrotik-import/toggle/${id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        });
        const data = await response.json();
        if (!data.success) {
            alert('Failed to update selection');
        }
    } catch (error) {
        console.error(error);
    }
}

function toggleAllVisible() {
    const checked = document.getElementById('selectAllCheckbox').checked;
    document.querySelectorAll('.row-checkbox').forEach(cb => {
        if (cb.checked !== checked) {
            cb.checked = checked;
            const row = cb.closest('.import-row');
            if (row) {
                toggleRow(row.dataset.id);
            }
        }
    });
}

async function bulkToggle(action) {
    showLoading('Updating selection...', 'This will only take a moment');
    
    try {
        const profile = document.getElementById('profileSelect').value;
        const response = await fetch('/customer/mikrotik-import/bulk-toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ batch_id: batchId, action, profile })
        });
        
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    } finally {
        hideLoading();
    }
}

async function bulkAssignPackage() {
    const packageId = document.getElementById('packageSelect').value;
    if (!packageId) {
        alert('Please select a package');
        return;
    }
    
    showLoading('Assigning package...', 'Updating selected customers');
    
    try {
        const profile = document.getElementById('profileSelect').value;
        const response = await fetch('/customer/mikrotik-import/bulk-package', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ batch_id: batchId, package_id: packageId, profile })
        });
        
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    } finally {
        hideLoading();
    }
}

async function bulkAssignExpiry() {
    const type = document.getElementById('expiryType').value;
    const days = document.getElementById('expiryDays').value;
    const date = document.getElementById('expiryDate').value;
    const profile = document.getElementById('profileSelect').value;
    
    showLoading('Setting expiry...', 'Updating selected customers');
    
    try {
        const response = await fetch('/customer/mikrotik-import/bulk-expiry', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                batch_id: batchId,
                expiry_type: type,
                expiry_days: days,
                expiry_date: date,
                profile
            })
        });
        
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    } finally {
        hideLoading();
    }
}

async function executeImport() {
    if (!confirm('Are you sure you want to import the selected customers? Make sure all have packages assigned.')) {
        return;
    }
    
    showLoading('Importing customers...', 'This may take a few minutes');
    
    try {
        const response = await fetch('/customer/mikrotik-import/execute', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                batch_id: batchId,
                default_expiry_days: document.getElementById('expiryDays').value
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert(data.message);
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                location.reload();
            }
        } else {
            alert(data.message || 'Import failed');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    } finally {
        hideLoading();
    }
}
</script>
@endpush