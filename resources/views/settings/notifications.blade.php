{{-- resources/views/settings/notifications.blade.php --}}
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
                <a href="{{ route('company.settings') }}" class="text-muted-foreground hover:text-foreground">Settings</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Notifications</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-bell class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Notification Settings</h1>
                    <p class="text-[11px] text-muted-foreground">Control which notifications are sent and through which channels</p>
                </div>
            </div>
            
            {{-- Quick Actions --}}
            <div class="flex items-center gap-2">
                <x-button variant="outline" size="sm" onclick="toggleAllChannel('sms')" class="text-[11px] h-7">
                    <x-lucide-message-square class="h-3 w-3 mr-1" />
                    Toggle All SMS
                </x-button>
                <x-button variant="outline" size="sm" onclick="toggleAllChannel('whatsapp')" class="text-[11px] h-7">
                    <x-lucide-message-circle class="h-3 w-3 mr-1" />
                    Toggle All WhatsApp
                </x-button>
            </div>
        </div>
    </x-card>

    {{-- Legend --}}
    <x-card class="p-2">
        <div class="flex items-center gap-4 text-[10px]">
            <span class="text-muted-foreground">Channels:</span>
            <div class="flex items-center gap-1">
                <x-lucide-message-square class="h-3 w-3 text-cyan-500" />
                <span>SMS</span>
            </div>
            <div class="flex items-center gap-1">
                <x-lucide-message-circle class="h-3 w-3 text-emerald-500" />
                <span>WhatsApp</span>
            </div>
            <div class="flex items-center gap-1">
                <x-lucide-mail class="h-3 w-3 text-blue-500" />
                <span>Email</span>
            </div>
        </div>
    </x-card>

    <form action="{{ route('settings.notifications.bulk-update') }}" method="POST">
        @csrf
        
        @foreach($groupedSettings as $category => $items)
        <x-card class="mb-3">
            <x-card.header class="py-2 px-3 border-b">
                <div class="flex items-center gap-2">
                    @switch($category)
                        @case('account')
                            <x-lucide-user class="h-4 w-4 text-blue-500" />
                            <span class="text-sm font-semibold">Account Notifications</span>
                            @break
                        @case('payment')
                            <x-lucide-credit-card class="h-4 w-4 text-emerald-500" />
                            <span class="text-sm font-semibold">Payment Notifications</span>
                            @break
                        @case('subscription')
                            <x-lucide-calendar class="h-4 w-4 text-purple-500" />
                            <span class="text-sm font-semibold">Subscription Notifications</span>
                            @break
                        @case('usage')
                            <x-lucide-activity class="h-4 w-4 text-orange-500" />
                            <span class="text-sm font-semibold">Usage Notifications</span>
                            @break
                        @case('billing')
                            <x-lucide-receipt class="h-4 w-4 text-indigo-500" />
                            <span class="text-sm font-semibold">Billing Notifications</span>
                            @break
                        @default
                            <x-lucide-bell class="h-4 w-4 text-gray-500" />
                            <span class="text-sm font-semibold">Other Notifications</span>
                    @endswitch
                </div>
            </x-card.header>
            
            <x-card.content class="p-0">
                <div class="divide-y divide-border">
                    @foreach($items as $type => $item)
                    @php
                        $config = $item['config'];
                        $setting = $item['setting'];
                    @endphp
                    <div class="p-3 hover:bg-muted/30 transition-colors">
                        <div class="flex items-center justify-between gap-4">
                            {{-- Notification Info --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-sm font-medium truncate">{{ $config['name'] }}</h4>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-muted text-muted-foreground">
                                        {{ $type }}
                                    </span>
                                </div>
                                <p class="text-[10px] text-muted-foreground mt-0.5">{{ $config['description'] }}</p>
                            </div>
                            
                            {{-- Controls --}}
                            <div class="flex items-center gap-3">
                                {{-- Service Filter --}}
                                <select name="settings[{{ $type }}][service_filter]" 
                                    class="h-7 text-[10px] rounded border-input bg-background px-2 w-20">
                                    <option value="all" {{ ($setting->service_filter ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
                                    <option value="pppoe" {{ ($setting->service_filter ?? '') === 'pppoe' ? 'selected' : '' }}>PPPoE</option>
                                    <option value="hotspot" {{ ($setting->service_filter ?? '') === 'hotspot' ? 'selected' : '' }}>Hotspot</option>
                                </select>
                                
                                {{-- Channel Toggles --}}
                                <div class="flex items-center gap-1">
                                    {{-- SMS --}}
                                    <label class="relative cursor-pointer p-1 rounded hover:bg-muted" title="SMS">
                                        <input type="checkbox" 
                                               name="settings[{{ $type }}][sms_enabled]" 
                                               value="1"
                                               class="sr-only peer"
                                               {{ ($setting->sms_enabled ?? true) ? 'checked' : '' }}>
                                        <x-lucide-message-square class="h-4 w-4 text-muted-foreground peer-checked:text-cyan-500 transition-colors" />
                                    </label>
                                    
                                    {{-- WhatsApp --}}
                                    <label class="relative cursor-pointer p-1 rounded hover:bg-muted" title="WhatsApp">
                                        <input type="checkbox" 
                                               name="settings[{{ $type }}][whatsapp_enabled]" 
                                               value="1"
                                               class="sr-only peer"
                                               {{ ($setting->whatsapp_enabled ?? true) ? 'checked' : '' }}>
                                        <x-lucide-message-circle class="h-4 w-4 text-muted-foreground peer-checked:text-emerald-500 transition-colors" />
                                    </label>
                                    
                                    {{-- Email --}}
                                    <label class="relative cursor-pointer p-1 rounded hover:bg-muted" title="Email">
                                        <input type="checkbox" 
                                               name="settings[{{ $type }}][email_enabled]" 
                                               value="1"
                                               class="sr-only peer"
                                               {{ ($setting->email_enabled ?? false) ? 'checked' : '' }}>
                                        <x-lucide-mail class="h-4 w-4 text-muted-foreground peer-checked:text-blue-500 transition-colors" />
                                    </label>
                                </div>
                                
                                {{-- Main Toggle --}}
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" 
                                           name="settings[{{ $type }}][is_enabled]" 
                                           value="1"
                                           class="sr-only peer"
                                           {{ ($setting->is_enabled ?? true) ? 'checked' : '' }}>
                                    <div class="w-9 h-5 bg-muted rounded-full peer peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></div>
                                </label>
                                
{{-- Edit Template --}}
@if($item['template'])
    <a href="{{ route('sms.edit', ['sms' => $item['template']->id]) }}" 
       class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-foreground"
       title="Edit Template">
        <x-lucide-pencil class="h-3.5 w-3.5" />
    </a>
@else
    <a href="{{ route('sms.create') }}" 
       class="p-1 rounded hover:bg-muted text-muted-foreground hover:text-foreground"
       title="Create Template">
        <x-lucide-plus class="h-3.5 w-3.5" />
    </a>
@endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </x-card.content>
        </x-card>
        @endforeach

        {{-- Save Button --}}
        <div class="flex justify-end">
            <x-button type="submit" size="sm" class="h-8">
                <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                Save All Settings
            </x-button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
async function toggleAllChannel(channel) {
    const checkboxes = document.querySelectorAll(`input[name*="[${channel}_enabled]"]`);
    const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
    const newState = !anyChecked;
    
    checkboxes.forEach(cb => cb.checked = newState);
    
    // Optionally save immediately via AJAX
    try {
        const response = await fetch('{{ route("settings.notifications.toggle-all") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                channel: channel,
                enabled: newState
            })
        });
        
        const data = await response.json();
        if (data.success) {
            // Show toast
            if (typeof toastr !== 'undefined') {
                toastr.success(`All ${channel.toUpperCase()} notifications ${newState ? 'enabled' : 'disabled'}`);
            }
        }
    } catch (error) {
        console.error('Toggle failed:', error);
    }
}
</script>
@endpush