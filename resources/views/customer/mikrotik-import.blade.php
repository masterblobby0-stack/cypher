{{-- resources/views/customer/mikrotik-import.blade.php --}}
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
            <li class="text-foreground font-medium">MikroTik Import</li>
        </ol>
    </nav>

    {{-- Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center">
                    <x-lucide-cloud-download class="h-6 w-6 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Import from MikroTik</h1>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Import PPPoE secrets directly from your MikroTik router
                    </p>
                </div>
            </div>
            
            <a href="{{ route('customer.index') }}" class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-medium text-foreground bg-muted hover:bg-muted/80 border border-border rounded-md transition-colors">
                <x-lucide-arrow-left class="h-3.5 w-3.5" />
                Back to Customers
            </a>
        </div>
    </x-card>

    {{-- Info Alert --}}
    @if($pendingBatches->isNotEmpty())
    <x-card class="p-3 border-amber-200 bg-amber-50/50 dark:bg-amber-900/10">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-amber-100 dark:bg-amber-900/30">
                <x-lucide-alert-triangle class="h-4 w-4 text-amber-600" />
            </div>
            <div class="flex-1">
                <h3 class="text-[11px] font-semibold text-amber-800 dark:text-amber-400">Pending Imports Found</h3>
                <p class="text-[10px] text-amber-700/80 dark:text-amber-300/80 mt-0.5">
                    You have {{ $pendingBatches->count() }} pending import batch(es). Clear them to fetch fresh.
                </p>
            </div>
            <button type="button" onclick="clearPendingImports()" 
                    class="h-7 px-2.5 text-[10px] font-medium bg-amber-600 text-white rounded-md hover:bg-amber-700 transition-colors inline-flex items-center gap-1">
                <x-lucide-trash-2 class="h-3 w-3" />Clear All
            </button>
        </div>
    </x-card>
    @endif

    {{-- Main Content Card --}}
    <x-card>
        {{-- Step 1: Select Router --}}
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-primary text-primary-foreground text-[10px] font-bold flex items-center justify-center">1</span>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Select Router</h5>
                    <p class="text-[9px] text-muted-foreground">Choose the router to import PPPoE secrets from</p>
                </div>
            </div>
        </div>
        
        <div class="p-3">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                @forelse($routers as $router)
                    <div class="router-card p-3 rounded-lg border-2 border-border cursor-pointer hover:border-primary/50 hover:bg-muted/30 transition-all"
                         data-router-id="{{ $router->id }}"
                         data-router-name="{{ $router->name }}">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-md bg-muted flex items-center justify-center">
                                    <x-lucide-router class="h-4 w-4 text-muted-foreground" />
                                </div>
                                <div>
                                    <h6 class="text-[11px] font-semibold text-foreground">{{ $router->name }}</h6>
                                    <span class="text-[10px] text-muted-foreground font-mono">{{ $router->ip_address }}</span>
                                </div>
                            </div>
                            <div class="router-check hidden w-5 h-5 rounded-full bg-primary text-primary-foreground items-center justify-center">
                                <x-lucide-check class="h-3 w-3" />
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-8">
                        <div class="w-14 h-14 rounded-full bg-muted flex items-center justify-center mx-auto mb-3">
                            <x-lucide-router class="h-7 w-7 text-muted-foreground" />
                        </div>
                        <p class="text-[11px] text-muted-foreground mb-1">No routers configured yet.</p>
                        <a href="{{ route('nas.index') }}" class="text-[11px] text-primary hover:underline">Add a router first</a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Import Options --}}
        <div class="p-3 border-t border-border bg-muted/30">
            <div class="flex items-center gap-2 mb-3">
                <span class="w-5 h-5 rounded-full bg-primary text-primary-foreground text-[10px] font-bold flex items-center justify-center">2</span>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Import Method</h5>
                    <p class="text-[9px] text-muted-foreground">Choose based on how many secrets your router has</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                {{-- Quick Fetch --}}
                <div class="p-3 rounded-lg border border-border bg-background">
                    <div class="flex items-start gap-2 mb-2">
                        <x-lucide-zap class="h-4 w-4 text-amber-500 mt-0.5" />
                        <div>
                            <h6 class="text-[11px] font-semibold text-foreground">Quick Fetch</h6>
                            <p class="text-[9px] text-muted-foreground">Best for routers with less than 100 secrets</p>
                        </div>
                    </div>
                    <button type="button" id="fetchBtn" disabled
                            class="w-full h-8 text-[11px] font-medium bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-1.5">
                        <x-lucide-cloud-download class="h-3.5 w-3.5" />
                        <span>Quick Fetch</span>
                    </button>
                </div>
                
                {{-- Chunked Fetch --}}
                <div class="p-3 rounded-lg border border-emerald-200 dark:border-emerald-800 bg-emerald-50/50 dark:bg-emerald-900/10">
                    <div class="flex items-start gap-2 mb-2">
                        <x-lucide-layers class="h-4 w-4 text-emerald-500 mt-0.5" />
                        <div>
                            <h6 class="text-[11px] font-semibold text-foreground">Chunked Fetch</h6>
                            <p class="text-[9px] text-muted-foreground">For large lists (100+ secrets). Fetches in batches to avoid timeout.</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <select id="chunkSize" class="flex-1 h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            <option value="25">25 per batch (slow but safe)</option>
                            <option value="50" selected>50 per batch (recommended)</option>
                            <option value="100">100 per batch (faster)</option>
                        </select>
                        <button type="button" id="fetchChunkedBtn" disabled
                                class="h-8 px-3 text-[11px] font-medium bg-emerald-600 text-white rounded-md hover:bg-emerald-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                            <x-lucide-layers class="h-3.5 w-3.5" />
                            Fetch
                        </button>
                    </div>
                </div>
            </div>
            
            <p class="text-[9px] text-muted-foreground mt-3">
                <x-lucide-info class="h-3 w-3 inline mr-1" />
                If Quick Fetch times out, use Chunked Fetch. Both methods fetch ALL secrets (enabled and disabled).
            </p>
        </div>
    </x-card>

    {{-- Pending Batches --}}
    @if($pendingBatches->isNotEmpty())
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-clock class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">Pending Imports</h5>
                    <p class="text-[9px] text-muted-foreground">Continue or delete previous import batches</p>
                </div>
            </div>
        </div>
        
        <div class="p-3 space-y-2">
            @foreach($pendingBatches as $batch)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-lg bg-muted/50">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-medium text-foreground font-mono">{{ $batch->batch_id }}</span>
                        <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-300 font-medium">
                            <x-lucide-users class="h-2.5 w-2.5 mr-1" />{{ $batch->count }} customers
                        </span>
                        <span class="text-[9px] text-muted-foreground">
                            {{ \Carbon\Carbon::parse($batch->created_at)->diffForHumans() }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('customer.mikrotik-import.review', $batch->batch_id) }}" 
                           class="h-7 px-3 text-[10px] font-medium bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors inline-flex items-center gap-1">
                            <x-lucide-arrow-right class="h-3 w-3" />Continue
                        </a>
                        <form action="{{ route('customer.mikrotik-import.delete', $batch->batch_id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Delete this batch?')"
                                    class="h-7 px-2.5 text-[10px] font-medium bg-red-50 text-red-600 border border-red-200 rounded-md hover:bg-red-100 transition-colors inline-flex items-center">
                                <x-lucide-trash-2 class="h-3 w-3" />
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>
    @endif
</div>

{{-- Loading Modal --}}
<div id="loadingModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center">
    <div class="bg-background rounded-lg shadow-xl p-6 text-center max-w-sm mx-4">
        <div class="w-12 h-12 mx-auto mb-4">
            <svg class="animate-spin h-12 w-12 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
        <h5 class="text-sm font-semibold text-foreground mb-1" id="loadingTitle">Fetching PPPoE Secrets</h5>
        <p class="text-[11px] text-muted-foreground" id="loadingText">Please wait while we connect to your router...</p>
        <p class="text-[10px] text-muted-foreground mt-2" id="loadingProgress"></p>
    </div>
</div>

{{-- Result Modal --}}
<div id="resultModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center">
    <div class="bg-background rounded-lg shadow-xl p-6 max-w-md mx-4">
        <div class="text-center mb-4">
            <div id="resultIcon" class="w-12 h-12 mx-auto mb-3 rounded-full flex items-center justify-center"></div>
            <h5 class="text-sm font-semibold" id="resultTitle">Fetch Complete</h5>
        </div>
        
        <div id="resultDetails" class="space-y-2 mb-4"></div>
        
        <div class="flex gap-2">
            <button type="button" onclick="closeResultModal()" class="flex-1 h-8 px-3 text-[11px] font-medium border border-border rounded-md hover:bg-muted transition-colors">
                Close
            </button>
            <a href="#" id="resultContinueBtn" class="flex-1 h-8 px-3 text-[11px] font-medium bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors inline-flex items-center justify-center">
                Continue to Review
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedRouterId = null;
    const fetchBtn = document.getElementById('fetchBtn');
    const fetchChunkedBtn = document.getElementById('fetchChunkedBtn');
    const chunkSizeSelect = document.getElementById('chunkSize');
    
    // Router selection
    document.querySelectorAll('.router-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.router-card').forEach(c => {
                c.classList.remove('border-primary', 'bg-primary/5');
                const check = c.querySelector('.router-check');
                if (check) {
                    check.classList.add('hidden');
                    check.classList.remove('flex');
                }
            });
            
            this.classList.add('border-primary', 'bg-primary/5');
            const check = this.querySelector('.router-check');
            if (check) {
                check.classList.remove('hidden');
                check.classList.add('flex');
            }
            
            selectedRouterId = this.dataset.routerId;
            fetchBtn.disabled = false;
            fetchChunkedBtn.disabled = false;
        });
    });
    
    // Quick Fetch
    fetchBtn.addEventListener('click', function() {
        if (!selectedRouterId) return;
        doFetch('{{ route("customer.mikrotik-import.fetch") }}', {
            router_id: selectedRouterId
        }, 'Quick Fetch');
    });
    
    // Chunked Fetch
    fetchChunkedBtn.addEventListener('click', function() {
        if (!selectedRouterId) return;
        doFetch('{{ route("customer.mikrotik-import.fetch-chunked") }}', {
            router_id: selectedRouterId,
            chunk_size: parseInt(chunkSizeSelect.value)
        }, 'Chunked Fetch');
    });
});

async function doFetch(url, data, method) {
    showLoading('Fetching PPPoE Secrets', `Using ${method}. This may take several minutes for large lists...`, '');
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        hideLoading();
        
        if (result.success) {
            showResult(true, result);
        } else {
            showResult(false, result);
        }
    } catch (error) {
        hideLoading();
        showResult(false, { message: 'Network error: ' + error.message });
    }
}

function showLoading(title, text, progress = '') {
    document.getElementById('loadingTitle').textContent = title;
    document.getElementById('loadingText').textContent = text;
    document.getElementById('loadingProgress').textContent = progress;
    document.getElementById('loadingModal').classList.remove('hidden');
    document.getElementById('loadingModal').classList.add('flex');
}

function hideLoading() {
    document.getElementById('loadingModal').classList.add('hidden');
    document.getElementById('loadingModal').classList.remove('flex');
}

function showResult(success, data) {
    const modal = document.getElementById('resultModal');
    const icon = document.getElementById('resultIcon');
    const title = document.getElementById('resultTitle');
    const details = document.getElementById('resultDetails');
    const continueBtn = document.getElementById('resultContinueBtn');
    
    if (success) {
        icon.className = 'w-12 h-12 mx-auto mb-3 rounded-full flex items-center justify-center bg-emerald-100 dark:bg-emerald-900/30';
        icon.innerHTML = '<svg class="h-6 w-6 text-emerald-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>';
        title.textContent = 'Fetch Complete';
        title.className = 'text-sm font-semibold text-emerald-600';
        
        details.innerHTML = `
            <div class="p-3 rounded-lg bg-muted/50 space-y-1.5">
                ${data.expected ? `
                <div class="flex justify-between text-[11px]">
                    <span class="text-muted-foreground">Router Reports:</span>
                    <span class="font-semibold text-foreground">${data.expected} secrets</span>
                </div>
                ` : ''}
                <div class="flex justify-between text-[11px]">
                    <span class="text-muted-foreground">Fetched:</span>
                    <span class="font-semibold text-foreground">${data.total_from_router || 0} secrets</span>
                </div>
                <div class="flex justify-between text-[11px]">
                    <span class="text-muted-foreground">Enabled:</span>
                    <span class="font-semibold text-emerald-600">${data.enabled || 0}</span>
                </div>
                <div class="flex justify-between text-[11px]">
                    <span class="text-muted-foreground">Disabled:</span>
                    <span class="font-semibold text-amber-600">${data.disabled || 0}</span>
                </div>
                <hr class="border-border my-1">
                <div class="flex justify-between text-[11px]">
                    <span class="text-muted-foreground">New to Import:</span>
                    <span class="font-semibold text-primary">${data.new || 0}</span>
                </div>
                <div class="flex justify-between text-[11px]">
                    <span class="text-muted-foreground">Duplicates Skipped:</span>
                    <span class="font-semibold text-slate-500">${data.skipped || 0}</span>
                </div>
            </div>
            ${data.new === 0 ? `
            <div class="p-2 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 text-[10px] text-amber-700 dark:text-amber-400">
                All fetched secrets already exist as customers or in pending imports.
            </div>
            ` : ''}
        `;
        
        continueBtn.href = data.redirect || '#';
        continueBtn.classList.toggle('hidden', !data.redirect || data.new === 0);
    } else {
        icon.className = 'w-12 h-12 mx-auto mb-3 rounded-full flex items-center justify-center bg-red-100 dark:bg-red-900/30';
        icon.innerHTML = '<svg class="h-6 w-6 text-red-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>';
        title.textContent = 'Fetch Failed';
        title.className = 'text-sm font-semibold text-red-600';
        
        let suggestion = '';
        if (data.suggestion === 'chunked_import' || (data.message && data.message.includes('timed out'))) {
            suggestion = `
            <div class="p-2 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 text-[10px] text-blue-700 dark:text-blue-400">
                <strong>Tip:</strong> Try using "Chunked Fetch" with a smaller batch size (25 per batch).
            </div>
            `;
        }
        
        details.innerHTML = `
            <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
                <p class="text-[11px] text-red-700 dark:text-red-400">${data.message}</p>
            </div>
            ${suggestion}
        `;
        
        continueBtn.classList.add('hidden');
    }
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeResultModal() {
    document.getElementById('resultModal').classList.add('hidden');
    document.getElementById('resultModal').classList.remove('flex');
}

async function clearPendingImports() {
    if (!confirm('This will delete ALL pending import batches. Continue?')) return;
    
    showLoading('Clearing Imports', 'Removing pending import batches...');
    
    try {
        const response = await fetch('{{ route("customer.mikrotik-import.clear-pending") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
        
        const data = await response.json();
        hideLoading();
        
        if (data.success) {
            window.location.reload();
        } else {
            alert('Failed to clear imports');
        }
    } catch (error) {
        hideLoading();
        alert('Error: ' + error.message);
    }
}
</script>
@endpush