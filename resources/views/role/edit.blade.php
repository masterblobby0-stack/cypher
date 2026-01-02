<form action="{{ route('roles.update', $role->id) }}" method="POST" x-data="{ selectAll: false }">
    @csrf
    @method('PUT')
    
    <div class="space-y-4">
        {{-- Role Name --}}
        <div>
            <x-label for="name" class="mb-1.5">{{ __('Role Name') }}</x-label>
            <x-input type="text" name="name" id="name" required value="{{ $role->name }}" placeholder="{{ __('Enter Role Name') }}" />
            @error('name')
                <p class="text-[11px] text-destructive mt-1">{{ $message }}</p>
            @enderror
        </div>

        @php
            $modules = ['dashboard', 'message', 'report', 'ticket', 'lead', 'voucher', 'customer', 'invoice', 'transaction', 'package', 'expense', 'sites', 'company settings', 'user', 'role', 'revenue', 'payment'];
            $dashboardPermissions = ['show company dashboard'];
            $actions = [
                'dashboard' => ['show'],
                'default' => ['view', 'add', 'move', 'manage', 'create', 'edit', 'delete', 'show', 'send', 'create payment', 'delete payment', 'income', 'expense', 'income vs expense', 'loss & profit', 'tax', 'invoice', 'bill', 'duplicate', 'balance sheet', 'ledger', 'trial balance']
            ];
            
            // Convert to array if it's a Collection
            $permissionsArray = isset($permissions) ? ($permissions instanceof \Illuminate\Support\Collection ? $permissions->toArray() : (is_array($permissions) ? $permissions : [])) : [];
            $rolePermissionsArray = isset($rolePermissions) ? ($rolePermissions instanceof \Illuminate\Support\Collection ? $rolePermissions->toArray() : (is_array($rolePermissions) ? $rolePermissions : [])) : [];
        @endphp

        @if (!empty($permissionsArray))
        {{-- Permissions Section --}}
        <div>
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-semibold text-foreground">{{ __('Assign Permissions') }}</h3>
                    <p class="text-[10px] text-muted-foreground">
                        {{ count($rolePermissionsArray) }} permissions currently assigned
                    </p>
                </div>
                <label class="flex items-center gap-2 text-[11px] cursor-pointer">
                    <input type="checkbox" x-model="selectAll" @change="document.querySelectorAll('.perm-checkbox-{{ $role->id }}').forEach(cb => cb.checked = selectAll)"
                        class="h-3.5 w-3.5 rounded border-input text-primary focus:ring-primary focus:ring-offset-0">
                    <span class="text-muted-foreground">Select All</span>
                </label>
            </div>

            <div class="border border-border rounded-lg overflow-hidden max-h-96 overflow-y-auto">
                @foreach ($modules as $index => $module)
                    @php
                        $modulePermissions = [];
                        foreach (($module === 'dashboard' ? $dashboardPermissions : $actions['default']) as $action) {
                            $perm = $module === 'dashboard' ? $action : "$action $module";
                            $key = array_search($perm, $permissionsArray);
                            if ($key !== false) {
                                $modulePermissions[] = [
                                    'key' => $key, 
                                    'action' => $action, 
                                    'perm' => $perm,
                                    'checked' => in_array($key, $rolePermissionsArray)
                                ];
                            }
                        }
                        $hasChecked = collect($modulePermissions)->where('checked', true)->count() > 0;
                    @endphp
                    
                    @if(count($modulePermissions) > 0)
                    <div class="{{ $index > 0 ? 'border-t border-border' : '' }}" x-data="{ expanded: {{ $hasChecked ? 'true' : 'false' }} }">
                        {{-- Module Header --}}
                        <button type="button" @click="expanded = !expanded" 
                            class="w-full flex items-center justify-between p-3 bg-muted/30 hover:bg-muted/50 transition-colors text-left">
                            <div class="flex items-center gap-2">
                                <div class="h-6 w-6 rounded {{ $hasChecked ? 'bg-emerald-500/10' : 'bg-primary/10' }} flex items-center justify-center">
                                    @switch($module)
                                        @case('dashboard')
                                            <x-lucide-layout-dashboard class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('customer')
                                            <x-lucide-users class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('invoice')
                                            <x-lucide-file-text class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('transaction')
                                            <x-lucide-receipt class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('package')
                                            <x-lucide-package class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('voucher')
                                            <x-lucide-ticket class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('user')
                                        @case('role')
                                            <x-lucide-shield class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('sites')
                                            <x-lucide-radio-tower class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('report')
                                            <x-lucide-bar-chart-3 class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('message')
                                            <x-lucide-message-square class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('ticket')
                                            <x-lucide-headphones class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('expense')
                                            <x-lucide-wallet class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('revenue')
                                        @case('payment')
                                            <x-lucide-banknote class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @case('company settings')
                                            <x-lucide-settings class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                            @break
                                        @default
                                            <x-lucide-folder class="h-3 w-3 {{ $hasChecked ? 'text-emerald-500' : 'text-primary' }}" />
                                    @endswitch
                                </div>
                                <span class="text-[11px] font-medium text-foreground">{{ ucfirst($module) }}</span>
                                @php
                                    $checkedCount = collect($modulePermissions)->where('checked', true)->count();
                                @endphp
                                <span class="text-[9px] px-1.5 py-0.5 rounded-full {{ $checkedCount > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-muted text-muted-foreground' }}">
                                    {{ $checkedCount }}/{{ count($modulePermissions) }}
                                </span>
                            </div>
                            <x-lucide-chevron-down class="h-4 w-4 text-muted-foreground transition-transform" x-bind:class="expanded ? 'rotate-180' : ''" />
                        </button>
                        
                        {{-- Module Permissions --}}
                        <div x-show="expanded" x-collapse class="p-3 bg-background">
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                                @foreach($modulePermissions as $perm)
                                    @php
                                        $permColor = 'gray';
                                        if (str_contains($perm['action'], 'create') || str_contains($perm['action'], 'add')) $permColor = 'emerald';
                                        elseif (str_contains($perm['action'], 'edit')) $permColor = 'blue';
                                        elseif (str_contains($perm['action'], 'delete')) $permColor = 'red';
                                        elseif (str_contains($perm['action'], 'show') || str_contains($perm['action'], 'view')) $permColor = 'purple';
                                        elseif (str_contains($perm['action'], 'manage')) $permColor = 'amber';
                                    @endphp
                                    <label class="flex items-center gap-2 p-2 rounded-lg hover:bg-muted/50 cursor-pointer transition-colors {{ $perm['checked'] ? 'bg-emerald-50 dark:bg-emerald-900/10' : '' }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $perm['key'] }}"
                                            class="perm-checkbox-{{ $role->id }} h-3.5 w-3.5 rounded border-input text-primary focus:ring-primary focus:ring-offset-0"
                                            {{ $perm['checked'] ? 'checked' : '' }}>
                                        <span class="text-[10px] text-foreground">
                                            {{ ucwords(str_replace(['show ', ' dashboard'], '', $perm['action'])) }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif
                @endforeach 
            </div>
        </div>
        @endif
    </div>

    {{-- Form Actions --}}
    <div class="flex items-center justify-end gap-2 mt-6 pt-4 border-t border-border">
        <x-button type="button" variant="outline" x-on:click="$dispatch('close-dialog')">
            Cancel
        </x-button>
        <x-button type="submit">
            <x-lucide-save class="h-4 w-4 mr-1.5" />
            {{ __('Update Role') }}
        </x-button>
    </div>
</form>