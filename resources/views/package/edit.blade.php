@php
    $package->load('bandwidth');
    
    $offPeakSettings = $offPeakSettings ?? \App\Models\OffPeakSettings::getSettings(Auth::user()->creatorId());
    $offPeakEnabled = isset($offPeakSettings) && $offPeakSettings && $offPeakSettings->is_enabled;
    $offPeakPackageRule = $offPeakPackageRule ?? \App\Models\OffPeakPackageRule::where('package_id', $package->id)->where('created_by', Auth::user()->creatorId())->first();
    $netpointsSettings = $netpointsSettings ?? \App\Models\NetPointsSettings::getSettings(Auth::user()->id);
    $netpointsPackageRule = $netpointsPackageRule ?? \App\Models\NetPointsPackageRule::where('package_id', $package->id)->where('created_by', Auth::user()->id)->first();
    $assignedRouterIds = $assignedRouterIds ?? \App\Models\RouterPackage::where('package_id', $package->id)->pluck('router_id')->toArray();
    $packageStatus = \App\Models\RouterPackage::where('package_id', $package->id)->exists() ? 'Active' : 'Inactive';
    
    $isLimitEnabled = ($package->typebp === 'Limited') || ($package->data_limit && $package->data_limit > 0);
    $isFupEnabled = ($package->fup_limit_status == 1) || ($package->fup_limit && $package->fup_limit > 0);
    $isOffpeakEnabled = (isset($offPeakPackageRule) && $offPeakPackageRule && $offPeakPackageRule->is_enabled);
    $offpeakBoostType = (isset($offPeakPackageRule) && $offPeakPackageRule) ? $offPeakPackageRule->boost_type : 'double';
@endphp

{{-- Scrollable Form Content --}}
<div class="overflow-y-auto max-h-[60vh] pr-2 -mr-2">
    <form action="{{ route('packages.update', $package->id) }}" method="POST" id="editPackageForm_{{ $package->id }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="device" value="{{ $package->device ?? 'Radius' }}">
        
        <div x-data="{ 
            limit: {{ $isLimitEnabled ? 'true' : 'false' }}, 
            fup: {{ $isFupEnabled ? 'true' : 'false' }},
            selectedType: '{{ $package->type ?? 'PPPoE' }}',
            offpeakEnabled: {{ $isOffpeakEnabled ? 'true' : 'false' }},
            boostType: '{{ $offpeakBoostType }}'
        }" class="space-y-4">
            
            {{-- Basic Info Section --}}
            <div class="p-3 rounded-lg bg-muted/30 border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <div class="p-1 rounded bg-primary/10">
                        <x-lucide-info class="h-3.5 w-3.5 text-primary" />
                    </div>
                    <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Basic Information</h4>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="col-span-2 space-y-1">
                        <x-label class="text-[10px]">Plan Name <span class="text-red-500">*</span></x-label>
                        <x-input type="text" name="name_plan" required placeholder="e.g., Basic 10Mbps" 
                            value="{{ old('name_plan', $package->name_plan) }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Price <span class="text-red-500">*</span></x-label>
                        <x-input type="number" name="price" required placeholder="1000" 
                            value="{{ old('price', $package->price) }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Type <span class="text-red-500">*</span></x-label>
                        <select name="type" x-model="selectedType" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            @foreach ($arrType as $k => $v)
                                <option value="{{ $k }}" {{ old('type', $package->type) == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Validity <span class="text-red-500">*</span></x-label>
                        <x-input type="number" name="validity" placeholder="30" required 
                            value="{{ old('validity', $package->validity) }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Unit <span class="text-red-500">*</span></x-label>
                        <select name="validity_unit" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            @foreach ($arrValidity as $k => $v)
                                <option value="{{ $k }}" {{ old('validity_unit', $package->validity_unit) == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Shared Users</x-label>
                        <x-input type="number" name="shared_users" placeholder="1" 
                            value="{{ old('shared_users', $package->shared_users) }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Tax %</x-label>
                        <x-input type="number" name="tax_value" placeholder="16" 
                            value="{{ old('tax_value', $package->tax_value) }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Tax Type</x-label>
                        <select name="tax_type" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            <option value="">None</option>
                            @foreach ($arrTax as $k => $v)
                                <option value="{{ $k }}" {{ old('tax_type', $package->tax_type) == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Speed Section --}}
            <div class="p-3 rounded-lg bg-muted/30 border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <div class="p-1 rounded bg-blue-500/10">
                        <x-lucide-gauge class="h-3.5 w-3.5 text-blue-500" />
                    </div>
                    <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Bandwidth / Speed</h4>
                    @if($package->bandwidth)
                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 font-mono">
                        {{ $package->bandwidth->rate_down }}{{ $package->bandwidth->rate_down_unit }}/{{ $package->bandwidth->rate_up }}{{ $package->bandwidth->rate_up_unit }}
                    </span>
                    @endif
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Download <span class="text-red-500">*</span></x-label>
                        <x-input type="number" name="rate_down" step="0.01" placeholder="10" required 
                            value="{{ old('rate_down', $package->bandwidth->rate_down ?? '') }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Unit <span class="text-red-500">*</span></x-label>
                        <select name="rate_down_unit" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            @foreach ($arrSpeed as $k => $v)
                                <option value="{{ $k }}" {{ old('rate_down_unit', $package->bandwidth->rate_down_unit ?? 'M') == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Upload <span class="text-red-500">*</span></x-label>
                        <x-input type="number" name="rate_up" step="0.01" placeholder="5" required 
                            value="{{ old('rate_up', $package->bandwidth->rate_up ?? '') }}" class="h-8 text-[11px]" />
                    </div>

                    <div class="space-y-1">
                        <x-label class="text-[10px]">Unit <span class="text-red-500">*</span></x-label>
                        <select name="rate_up_unit" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                            @foreach ($arrSpeed as $k => $v)
                                <option value="{{ $k }}" {{ old('rate_up_unit', $package->bandwidth->rate_up_unit ?? 'M') == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Data Limits Section --}}
            <div class="p-3 rounded-lg bg-muted/30 border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <div class="p-1 rounded bg-purple-500/10">
                        <x-lucide-database class="h-3.5 w-3.5 text-purple-500" />
                    </div>
                    <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Data Limits</h4>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    {{-- Data Limit Toggle --}}
                    <label class="flex items-center justify-between p-3 rounded-lg bg-background border cursor-pointer transition-colors"
                        :class="limit ? 'border-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'border-border hover:border-blue-300'">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-blue-500/10">
                                <x-lucide-hard-drive class="h-4 w-4 text-blue-500" />
                            </div>
                            <div>
                                <span class="text-[11px] font-medium text-foreground">Data Limit</span>
                                <p class="text-[9px] text-muted-foreground">Hard data cap</p>
                            </div>
                        </div>
                        <input type="checkbox" name="enable_limit" value="1" x-model="limit" 
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </label>

                    {{-- FUP Toggle --}}
                    <label class="flex items-center justify-between p-3 rounded-lg bg-background border cursor-pointer transition-colors"
                        :class="fup ? 'border-amber-400 bg-amber-50 dark:bg-amber-900/20' : 'border-border hover:border-amber-300'">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-amber-500/10">
                                <x-lucide-trending-down class="h-4 w-4 text-amber-500" />
                            </div>
                            <div>
                                <span class="text-[11px] font-medium text-foreground">FUP Policy</span>
                                <p class="text-[9px] text-muted-foreground">Throttle after limit</p>
                            </div>
                        </div>
                        <input type="checkbox" name="enable_fup" value="1" x-model="fup" 
                            class="h-4 w-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                </div>

                {{-- Data Limit Fields --}}
                <div x-show="limit" x-collapse class="mb-3">
                    <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Data Limit</x-label>
                                <x-input type="number" name="data_limit" step="0.01" placeholder="50" 
                                    value="{{ old('data_limit', $package->data_limit) }}" class="h-8 text-[11px]" />
                            </div>
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Unit</x-label>
                                <select name="data_unit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                    @foreach ($arrdata as $k => $v)
                                        <option value="{{ $k }}" {{ old('data_unit', $package->data_unit ?? 'GB') == $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2 flex items-center">
                                <p class="text-[10px] text-blue-700 dark:text-blue-400 flex items-center gap-1">
                                    <x-lucide-info class="h-3 w-3" />
                                    User disconnected when limit reached
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FUP Fields --}}
                <div x-show="fup" x-collapse>
                    <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="space-y-1">
                                <x-label class="text-[10px]">FUP Threshold</x-label>
                                <x-input type="number" name="fup_limit" step="0.01" placeholder="100" 
                                    value="{{ old('fup_limit', $package->fup_limit) }}" class="h-8 text-[11px]" />
                            </div>
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Unit</x-label>
                                <select name="fup_unit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                    @foreach ($arrfup as $k => $v)
                                        <option value="{{ $k }}" {{ old('fup_unit', $package->fup_unit ?? 'GB') == $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Throttle Down</x-label>
                                <div class="flex gap-1">
                                    <x-input type="number" name="fup_down_speed" step="0.01" placeholder="2" 
                                        value="{{ old('fup_down_speed', $package->fup_down_speed) }}" class="h-8 text-[11px] flex-1" />
                                    <select name="fup_down_unit" class="w-14 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                        @foreach ($arrSpeed as $k => $v)
                                            <option value="{{ $k }}" {{ old('fup_down_unit', $package->fup_down_unit ?? 'M') == $k ? 'selected' : '' }}>{{ $k }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Throttle Up</x-label>
                                <div class="flex gap-1">
                                    <x-input type="number" name="fup_up_speed" step="0.01" placeholder="1" 
                                        value="{{ old('fup_up_speed', $package->fup_up_speed) }}" class="h-8 text-[11px] flex-1" />
                                    <select name="fup_up_unit" class="w-14 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                        @foreach ($arrSpeed as $k => $v)
                                            <option value="{{ $k }}" {{ old('fup_up_unit', $package->fup_up_unit ?? 'M') == $k ? 'selected' : '' }}>{{ $k }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Off-Peak Settings Section --}}
            <div class="p-3 rounded-lg bg-muted/30 border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <div class="p-1 rounded bg-indigo-500/10">
                        <x-lucide-moon class="h-3.5 w-3.5 text-indigo-500" />
                    </div>
                    <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Off-Peak Speed Boost</h4>
                    @if($offPeakEnabled)
                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400">
                        {{ $offPeakSettings->start_time ? \Carbon\Carbon::parse($offPeakSettings->start_time)->format('H:i') : '00:00' }} - {{ $offPeakSettings->end_time ? \Carbon\Carbon::parse($offPeakSettings->end_time)->format('H:i') : '06:00' }}
                    </span>
                    @else
                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                        Not Configured
                    </span>
                    @endif
                </div>
                
                @if($offPeakEnabled)
                <label class="flex items-center justify-between p-3 rounded-lg bg-background border cursor-pointer transition-colors mb-3"
                    :class="offpeakEnabled ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'border-border hover:border-indigo-300'">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-indigo-500/10">
                            <x-lucide-zap class="h-4 w-4 text-indigo-500" />
                        </div>
                        <div>
                            <span class="text-[11px] font-medium text-foreground">Enable Off-Peak Boost</span>
                            <p class="text-[9px] text-muted-foreground">Increase speed during off-peak hours</p>
                        </div>
                    </div>
                    <input type="checkbox" name="offpeak_enabled" value="1" x-model="offpeakEnabled" 
                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                </label>

                <div x-show="offpeakEnabled" x-collapse>
                    <div class="p-3 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="col-span-2 space-y-1">
                                <x-label class="text-[10px]">Boost Type</x-label>
                                <select name="offpeak_boost_type" x-model="boostType" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                    <option value="unlimited">Unlimited Speed</option>
                                    <option value="double">Double Speed (2x)</option>
                                    <option value="custom">Custom Multiplier</option>
                                    <option value="specific">Specific Speed</option>
                                </select>
                            </div>

                            <div x-show="boostType === 'custom'" class="space-y-1">
                                <x-label class="text-[10px]">Multiplier</x-label>
                                <select name="offpeak_multiplier" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                    @for($i = 2; $i <= 10; $i++)
                                        <option value="{{ $i }}" {{ (isset($offPeakPackageRule) && $offPeakPackageRule && $offPeakPackageRule->custom_multiplier == $i) ? 'selected' : '' }}>{{ $i }}x Speed</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div x-show="boostType === 'specific'" class="grid grid-cols-2 gap-3 mt-3">
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Download Speed</x-label>
                                <div class="flex gap-1">
                                    <x-input type="number" name="offpeak_down_speed" placeholder="100" 
                                        value="{{ isset($offPeakPackageRule) ? $offPeakPackageRule->off_peak_down_speed : '' }}" 
                                        class="h-8 text-[11px] flex-1" />
                                    <select name="offpeak_down_unit" class="w-16 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                        <option value="M" {{ (isset($offPeakPackageRule) && $offPeakPackageRule && $offPeakPackageRule->off_peak_down_unit == 'M') ? 'selected' : 'selected' }}>Mbps</option>
                                        <option value="K" {{ (isset($offPeakPackageRule) && $offPeakPackageRule && $offPeakPackageRule->off_peak_down_unit == 'K') ? 'selected' : '' }}>Kbps</option>
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Upload Speed</x-label>
                                <div class="flex gap-1">
                                    <x-input type="number" name="offpeak_up_speed" placeholder="50" 
                                        value="{{ isset($offPeakPackageRule) ? $offPeakPackageRule->off_peak_up_speed : '' }}" 
                                        class="h-8 text-[11px] flex-1" />
                                    <select name="offpeak_up_unit" class="w-16 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                        <option value="M" {{ (isset($offPeakPackageRule) && $offPeakPackageRule && $offPeakPackageRule->off_peak_up_unit == 'M') ? 'selected' : 'selected' }}>Mbps</option>
                                        <option value="K" {{ (isset($offPeakPackageRule) && $offPeakPackageRule && $offPeakPackageRule->off_peak_up_unit == 'K') ? 'selected' : '' }}>Kbps</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @else
                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                    <p class="text-[11px] text-amber-700 dark:text-amber-400 flex items-center gap-2">
                        <x-lucide-alert-triangle class="h-4 w-4 flex-shrink-0" />
                        Off-peak not configured. Configure in settings first.
                    </p>
                </div>
                @endif
            </div>

            {{-- Site Assignment Section --}}
            @if(isset($routers) && $routers->count() > 0)
            <div class="p-3 rounded-lg bg-muted/30 border border-border">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="p-1 rounded bg-emerald-500/10">
                            <x-lucide-server class="h-3.5 w-3.5 text-emerald-500" />
                        </div>
                        <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Assign to Sites</h4>
                        @if(count($assignedRouterIds) > 0)
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                            {{ count($assignedRouterIds) }} assigned
                        </span>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="document.querySelectorAll('#editPackageForm_{{ $package->id }} input[name=\'router_ids[]\']').forEach(c=>c.checked=true)" class="text-[10px] text-primary hover:underline">All</button>
                        <button type="button" onclick="document.querySelectorAll('#editPackageForm_{{ $package->id }} input[name=\'router_ids[]\']').forEach(c=>c.checked=false)" class="text-[10px] text-muted-foreground hover:underline">None</button>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                    @foreach($routers as $router)
                    @php $isAssigned = in_array($router->id, $assignedRouterIds); @endphp
                    <label class="flex items-center gap-2 p-2 rounded-lg bg-background border cursor-pointer transition-all hover:border-primary/50
                        {{ $isAssigned ? 'border-primary bg-primary/5' : 'border-border' }}">
                        <input type="checkbox" name="router_ids[]" value="{{ $router->id }}" 
                            class="h-3.5 w-3.5 rounded border-gray-300 text-primary focus:ring-primary"
                            {{ $isAssigned ? 'checked' : '' }}>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[10px] font-medium text-foreground truncate">{{ $router->name }}</span>
                            <span class="block text-[9px] text-muted-foreground truncate">{{ $router->ip_address }}</span>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- NetPoints Section --}}
            @if(isset($netpointsSettings) && $netpointsSettings && $netpointsSettings->is_enabled)
            <div class="p-3 rounded-lg bg-muted/30 border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <div class="p-1 rounded bg-pink-500/10">
                        <x-lucide-gift class="h-3.5 w-3.5 text-pink-500" />
                    </div>
                    <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">NetPoints Loyalty</h4>
                </div>
                
                <div class="grid grid-cols-3 gap-3">
                    <label class="flex items-center gap-2 p-2.5 rounded-lg bg-background border border-border cursor-pointer">
                        <input type="checkbox" name="netpoints_enabled" value="1" 
                            class="h-4 w-4 rounded border-gray-300 text-pink-600 focus:ring-pink-500"
                            {{ (isset($netpointsPackageRule) && $netpointsPackageRule && $netpointsPackageRule->is_active) || (!isset($netpointsPackageRule)) ? 'checked' : '' }}>
                        <span class="text-[11px] font-medium">Enable</span>
                    </label>
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Multiplier</x-label>
                        <x-input type="number" name="netpoints_multiplier" step="0.1" min="0.1" max="10" 
                            value="{{ isset($netpointsPackageRule) && $netpointsPackageRule ? $netpointsPackageRule->multiplier : 1.0 }}" class="h-8 text-[11px]" />
                    </div>
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Bonus</x-label>
                        <x-input type="number" name="netpoints_bonus" min="0" 
                            value="{{ isset($netpointsPackageRule) && $netpointsPackageRule ? $netpointsPackageRule->bonus_points : 0 }}" class="h-8 text-[11px]" />
                    </div>
                </div>
            </div>
            @endif

            {{-- Package Info --}}
            <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-700 text-[9px] text-muted-foreground">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span>ID: {{ $package->id }}</span>
                        <span>Created: {{ $package->created_at->format('M d, Y') }}</span>
                    </div>
                    @if($packageStatus == 'Active')
                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">Active</span>
                    @else
                        <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-400 font-medium">Inactive</span>
                    @endif
                </div>
            </div>

        </div>
    </form>
</div>

{{-- Fixed Footer --}}
<div class="flex items-center justify-between gap-2 pt-4 mt-4 border-t border-border">
    <div>
        @can('delete package')
        <button type="button" 
            onclick="if(confirm('Delete this package permanently?')) { document.getElementById('deletePackageForm_{{ $package->id }}').submit(); }"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[10px] font-medium text-red-600 bg-red-50 border border-red-200 rounded-md hover:bg-red-100 transition-all">
            <x-lucide-trash-2 class="h-3.5 w-3.5" />Delete
        </button>
        @endcan
    </div>
    <div class="flex items-center gap-2">
        <x-dialog.close class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent hover:text-accent-foreground">
            Cancel
        </x-dialog.close>
        <button type="submit" form="editPackageForm_{{ $package->id }}" 
            class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium">
            <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />Save Changes
        </button>
    </div>
</div>

{{-- Delete Form --}}
@can('delete package')
<form id="deletePackageForm_{{ $package->id }}" action="{{ route('packages.destroy', $package->id) }}" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>
@endcan