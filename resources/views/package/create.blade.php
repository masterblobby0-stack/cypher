<form action="{{ url('packages') }}" method="POST" enctype="multipart/form-data" id="createPackageForm" class="flex flex-col h-full">
    @csrf
    <input type="hidden" name="device" value="Radius">
    
    {{-- Scrollable content area --}}
    <div x-data="{ 
        limit: false, 
        fup: false,
        selectedType: 'PPPoE',
        offpeakEnabled: false,
        boostType: 'double'
    }" class="space-y-4 max-h-[60vh] overflow-y-auto pr-2 flex-1">
        
        {{-- Basic Info Section --}}
        <div class="p-3 rounded-lg bg-muted/30 border border-border">
            <div class="flex items-center gap-2 mb-3">
                <div class="p-1 rounded bg-primary/10">
                    <x-lucide-info class="h-3.5 w-3.5 text-primary" />
                </div>
                <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Basic Information</h4>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                {{-- Plan Name --}}
                <div class="col-span-2 space-y-1">
                    <x-label class="text-[10px]">Plan Name <span class="text-red-500">*</span></x-label>
                    <x-input type="text" name="name_plan" required placeholder="e.g., Basic 10Mbps" class="h-8 text-[11px]" />
                </div>

                {{-- Price --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Price <span class="text-red-500">*</span></x-label>
                    <x-input type="number" name="price" required placeholder="1000" class="h-8 text-[11px]" />
                </div>

                {{-- Type --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Type <span class="text-red-500">*</span></x-label>
                    <select name="type" x-model="selectedType" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        @foreach ($arrType as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Validity --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Validity <span class="text-red-500">*</span></x-label>
                    <x-input type="number" name="validity" placeholder="30" required class="h-8 text-[11px]" />
                </div>

                {{-- Validity Unit --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Unit <span class="text-red-500">*</span></x-label>
                    <select name="validity_unit" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        @foreach ($arrValidity as $k => $v)
                            <option value="{{ $k }}" {{ $k == 'Days' ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Shared Users --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Shared Users</x-label>
                    <x-input type="number" name="shared_users" placeholder="1" class="h-8 text-[11px]" />
                </div>

                {{-- Tax Value --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Tax %</x-label>
                    <x-input type="number" name="tax_value" placeholder="16" class="h-8 text-[11px]" />
                </div>

                {{-- Tax Type --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Tax Type</x-label>
                    <select name="tax_type" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        <option value="">None</option>
                        @foreach ($arrTax as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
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
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                {{-- Download Speed --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Download <span class="text-red-500">*</span></x-label>
                    <x-input type="number" name="rate_down" step="0.01" placeholder="10" required class="h-8 text-[11px]" />
                </div>

                {{-- Download Unit --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Unit <span class="text-red-500">*</span></x-label>
                    <select name="rate_down_unit" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        @foreach ($arrSpeed as $k => $v)
                            <option value="{{ $k }}" {{ $k == 'M' ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Upload Speed --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Upload <span class="text-red-500">*</span></x-label>
                    <x-input type="number" name="rate_up" step="0.01" placeholder="5" required class="h-8 text-[11px]" />
                </div>

                {{-- Upload Unit --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Unit <span class="text-red-500">*</span></x-label>
                    <select name="rate_up_unit" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                        @foreach ($arrSpeed as $k => $v)
                            <option value="{{ $k }}" {{ $k == 'M' ? 'selected' : '' }}>{{ $v }}</option>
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
            
            {{-- Toggle Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                {{-- Data Limit Toggle --}}
                <div class="flex items-center justify-between p-3 rounded-lg bg-background border border-border hover:border-blue-300 dark:hover:border-blue-700 transition-colors"
                    :class="limit && 'border-blue-300 dark:border-blue-700 bg-blue-50/50 dark:bg-blue-900/10'">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-blue-500/10">
                            <x-lucide-hard-drive class="h-4 w-4 text-blue-500" />
                        </div>
                        <div>
                            <span class="text-[11px] font-medium text-foreground">Data Limit</span>
                            <p class="text-[9px] text-muted-foreground">Hard data cap</p>
                        </div>
                    </div>
                    <x-switch name="enable_limit" value="1" x-model="limit" />
                </div>

                {{-- FUP Toggle --}}
                <div class="flex items-center justify-between p-3 rounded-lg bg-background border border-border hover:border-amber-300 dark:hover:border-amber-700 transition-colors"
                    :class="fup && 'border-amber-300 dark:border-amber-700 bg-amber-50/50 dark:bg-amber-900/10'">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-amber-500/10">
                            <x-lucide-trending-down class="h-4 w-4 text-amber-500" />
                        </div>
                        <div>
                            <span class="text-[11px] font-medium text-foreground">FUP Policy</span>
                            <p class="text-[9px] text-muted-foreground">Throttle after limit</p>
                        </div>
                    </div>
                    <x-switch name="enable_fup" value="1" x-model="fup" />
                </div>
            </div>

            {{-- Data Limit Fields --}}
            <div x-show="limit" x-collapse x-cloak class="mb-3">
                <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Data Limit</x-label>
                            <x-input type="number" name="data_limit" step="0.01" placeholder="50" class="h-8 text-[11px]" />
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Unit</x-label>
                            <select name="data_unit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                @foreach ($arrdata as $k => $v)
                                    <option value="{{ $k }}" {{ $k == 'GB' ? 'selected' : '' }}>{{ $v }}</option>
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
            <div x-show="fup" x-collapse x-cloak>
                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="space-y-1">
                            <x-label class="text-[10px]">FUP Threshold</x-label>
                            <x-input type="number" name="fup_limit" step="0.01" placeholder="100" class="h-8 text-[11px]" />
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Unit</x-label>
                            <select name="fup_unit" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                @foreach ($arrfup as $k => $v)
                                    <option value="{{ $k }}" {{ $k == 'GB' ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Throttle Down</x-label>
                            <div class="flex gap-1">
                                <x-input type="number" name="fup_down_speed" step="0.01" placeholder="2" class="h-8 text-[11px] flex-1" />
                                <select name="fup_down_unit" class="w-14 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                    @foreach ($arrSpeed as $k => $v)
                                        <option value="{{ $k }}" {{ $k == 'M' ? 'selected' : '' }}>{{ $k }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Throttle Up</x-label>
                            <div class="flex gap-1">
                                <x-input type="number" name="fup_up_speed" step="0.01" placeholder="1" class="h-8 text-[11px] flex-1" />
                                <select name="fup_up_unit" class="w-14 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                    @foreach ($arrSpeed as $k => $v)
                                        <option value="{{ $k }}" {{ $k == 'M' ? 'selected' : '' }}>{{ $k }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <p class="text-[10px] text-amber-700 dark:text-amber-400 flex items-center gap-1 mt-2">
                        <x-lucide-info class="h-3 w-3" />
                        Speed reduced after threshold, resets on renewal
                    </p>
                </div>
            </div>
        </div>

        {{-- Off-Peak Settings Section --}}
        @php
            $offPeakSettings = $offPeakSettings ?? \App\Models\OffPeakSettings::getSettings(Auth::user()->creatorId());
            $offPeakEnabled = isset($offPeakSettings) && $offPeakSettings && $offPeakSettings->is_enabled;
        @endphp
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
            {{-- Enable Toggle --}}
            <div class="flex items-center justify-between p-3 rounded-lg bg-background border border-border mb-3"
                :class="offpeakEnabled && 'border-indigo-300 dark:border-indigo-700 bg-indigo-50/50 dark:bg-indigo-900/10'">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md bg-indigo-500/10">
                        <x-lucide-zap class="h-4 w-4 text-indigo-500" />
                    </div>
                    <div>
                        <span class="text-[11px] font-medium text-foreground">Enable Off-Peak Boost</span>
                        <p class="text-[9px] text-muted-foreground">Increase speed during off-peak hours</p>
                    </div>
                </div>
                <x-switch name="offpeak_enabled" value="1" x-model="offpeakEnabled" />
            </div>

            {{-- Off-Peak Settings (shown when enabled) --}}
            <div x-show="offpeakEnabled" x-collapse x-cloak>
                <div class="p-3 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        {{-- Boost Type --}}
                        <div class="col-span-2 space-y-1">
                            <x-label class="text-[10px]">Boost Type</x-label>
                            <select name="offpeak_boost_type" x-model="boostType" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                <option value="unlimited">Unlimited Speed</option>
                                <option value="double">Double Speed (2x)</option>
                                <option value="custom">Custom Multiplier</option>
                                <option value="specific">Specific Speed</option>
                            </select>
                        </div>

                        {{-- Custom Multiplier (shown when boost type is custom) --}}
                        <div x-show="boostType === 'custom'" class="space-y-1">
                            <x-label class="text-[10px]">Multiplier</x-label>
                            <select name="offpeak_multiplier" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                                @for($i = 2; $i <= 10; $i++)
                                    <option value="{{ $i }}">{{ $i }}x Speed</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    {{-- Specific Speed Fields (shown when boost type is specific) --}}
                    <div x-show="boostType === 'specific'" class="grid grid-cols-2 gap-3 mt-3">
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Download Speed</x-label>
                            <div class="flex gap-1">
                                <x-input type="number" name="offpeak_down_speed" placeholder="100" class="h-8 text-[11px] flex-1" />
                                <select name="offpeak_down_unit" class="w-16 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                    <option value="M" selected>Mbps</option>
                                    <option value="K">Kbps</option>
                                </select>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Upload Speed</x-label>
                            <div class="flex gap-1">
                                <x-input type="number" name="offpeak_up_speed" placeholder="50" class="h-8 text-[11px] flex-1" />
                                <select name="offpeak_up_unit" class="w-16 h-8 text-[11px] rounded-md border border-input bg-background px-1">
                                    <option value="M" selected>Mbps</option>
                                    <option value="K">Kbps</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <p class="text-[10px] text-indigo-700 dark:text-indigo-400 flex items-center gap-1 mt-3">
                        <x-lucide-info class="h-3 w-3" />
                        Speed automatically increases during off-peak hours
                    </p>
                </div>
            </div>
            @else
            {{-- Off-Peak Not Configured Message --}}
            <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                <p class="text-[11px] text-amber-700 dark:text-amber-400 flex items-center gap-2">
                    <x-lucide-alert-triangle class="h-4 w-4 flex-shrink-0" />
                    <span>
                        Off-peak speed boost is not configured yet. 
                        @if(Route::has('off-peak.settings'))
                        <a href="{{ route('off-peak.settings') }}" class="underline font-medium hover:text-amber-800 dark:hover:text-amber-300">Configure Off-Peak Settings</a>
                        @endif
                    </span>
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
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="document.querySelectorAll('#createPackageForm input[name=\'router_ids[]\']').forEach(c=>c.checked=true)" class="text-[10px] text-primary hover:underline">Select All</button>
                    <button type="button" onclick="document.querySelectorAll('#createPackageForm input[name=\'router_ids[]\']').forEach(c=>c.checked=false)" class="text-[10px] text-muted-foreground hover:underline">Clear</button>
                </div>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2">
                @foreach($routers as $router)
                <label class="flex items-center gap-2 p-2 rounded-lg bg-background border border-border cursor-pointer hover:border-primary/50 hover:bg-primary/5 transition-all has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                    <x-checkbox name="router_ids[]" value="{{ $router->id }}" />
                    <div class="min-w-0">
                        <span class="block text-[11px] font-medium text-foreground truncate">{{ $router->name }}</span>
                        <span class="block text-[9px] text-muted-foreground truncate">{{ $router->ip_address }}</span>
                    </div>
                </label>
                @endforeach
            </div>
        </div>
        @else
        <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
            <p class="text-[11px] text-amber-700 dark:text-amber-400 flex items-center gap-2">
                <x-lucide-alert-triangle class="h-4 w-4" />
                No sites configured. <a href="{{ route('nas.create') }}" class="underline font-medium">Add a site</a> first.
            </p>
        </div>
        @endif

        {{-- NetPoints Section --}}
        @php
            $netpointsSettings = $netpointsSettings ?? \App\Models\NetPointsSettings::getSettings(Auth::user()->id);
        @endphp
        @if(isset($netpointsSettings) && $netpointsSettings && $netpointsSettings->is_enabled)
        <div class="p-3 rounded-lg bg-muted/30 border border-border">
            <div class="flex items-center gap-2 mb-3">
                <div class="p-1 rounded bg-pink-500/10">
                    <x-lucide-gift class="h-3.5 w-3.5 text-pink-500" />
                </div>
                <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">NetPoints Loyalty</h4>
            </div>
            
            <div class="grid grid-cols-3 gap-3">
                <div class="flex items-center gap-2 p-2.5 rounded-lg bg-background border border-border">
                    <x-checkbox name="netpoints_enabled" value="1" checked id="netpoints_enabled_create" />
                    <x-label for="netpoints_enabled_create" class="text-[11px] font-medium cursor-pointer">Enable Points</x-label>
                </div>
                <div class="space-y-1">
                    <x-label class="text-[10px]">Multiplier</x-label>
                    <x-input type="number" name="netpoints_multiplier" step="0.1" min="0.1" max="10" value="1.0" class="h-8 text-[11px]" />
                </div>
                <div class="space-y-1">
                    <x-label class="text-[10px]">Bonus Points</x-label>
                    <x-input type="number" name="netpoints_bonus" min="0" value="0" class="h-8 text-[11px]" />
                </div>
            </div>
            <p class="text-[9px] text-muted-foreground mt-2 flex items-center gap-1">
                <x-lucide-info class="h-3 w-3" />
                Customers earn points when they pay for this package
            </p>
        </div>
        @endif

    </div>

    {{-- Form Footer - Sticky at bottom --}}
    <div class="flex items-center justify-end gap-2 mt-4 pt-4 border-t border-border bg-background sticky bottom-0 z-10">
        <x-dialog.close variant="outline" class="h-8 text-[11px] px-4">Cancel</x-dialog.close>
        <x-button type="submit" size="sm" class="h-8 text-[11px] px-4">
            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />Create Package
        </x-button>
    </div>
</form>