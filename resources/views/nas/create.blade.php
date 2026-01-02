<form action="{{ route('nas.store') }}" method="POST">
    @csrf
    <div class="space-y-4">
        {{-- Site Configuration --}}
        <div class="p-3 rounded-lg bg-muted/30 border border-border">
            <div class="flex items-center gap-2 mb-3">
                <div class="p-1 rounded bg-primary/10">
                    <x-lucide-server class="h-3.5 w-3.5 text-primary" />
                </div>
                <h4 class="text-[11px] font-semibold text-foreground uppercase tracking-wider">Site Configuration</h4>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <x-label class="text-[10px]">Site Name <span class="text-red-500">*</span></x-label>
                    <x-input 
                        type="text" 
                        name="site_name" 
                        placeholder="e.g. RouterCBD" 
                        class="h-8 text-[11px]" 
                        required 
                    />
                    <p class="text-[9px] text-muted-foreground">A friendly name to identify this NAS</p>
                </div>
                
                <div class="space-y-1">
                    <x-label class="text-[10px]">MikroTik API Port</x-label>
                    <x-input 
                        type="number" 
                        name="api_port" 
                        placeholder="8728" 
                        value="8728" 
                        class="h-8 text-[11px] font-mono" 
                        min="1" 
                        max="65535"
                        required
                    />
                    <p class="text-[9px] text-muted-foreground">Default is 8728, change only if different</p>
                </div>
            </div>
        </div>

    </div>

    {{-- Form Footer --}}
    <div class="flex items-center justify-end gap-2 mt-4 pt-4 border-t border-border">
        <x-dialog.close variant="outline" class="h-8 text-[11px] px-4">Cancel</x-dialog.close>
        <x-button type="submit" size="sm" class="h-8 text-[11px] px-4">
            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />
            Create Site
        </x-button>
    </div>
</form>