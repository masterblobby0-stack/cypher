<form action="{{ url('vouchers') }}" method="POST" x-data="{ codeType: 'auto', sendSms: false }">
    @csrf
    <div class="space-y-4">
        {{-- Code Type Selection --}}
        <div>
            <x-label class="mb-2">Code Generation Type</x-label>
            <div class="flex items-center gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" value="auto" name="code_type" x-model="codeType"
                        class="h-4 w-4 text-primary border-input focus:ring-primary focus:ring-offset-0">
                    <span class="text-sm text-foreground">Auto Generate</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" value="manual" name="code_type" x-model="codeType"
                        class="h-4 w-4 text-primary border-input focus:ring-primary focus:ring-offset-0">
                    <span class="text-sm text-foreground">Manual</span>
                </label>
            </div>
        </div>

        {{-- Manual Code Input --}}
        <div x-show="codeType === 'manual'" x-transition x-cloak>
            <x-label for="manualCode" class="mb-1.5">Access Code</x-label>
            <x-input type="text" name="manualCode" id="manualCode" x-bind:required="codeType === 'manual'"
                placeholder="Enter access code" />
            <p class="text-[10px] text-muted-foreground mt-1">Enter a unique code for this access code</p>
        </div>

        {{-- Quantity Input (Auto Generate) --}}
        <div x-show="codeType === 'auto'" x-transition>
            <x-label for="quantity" class="mb-1.5">Number of Access Codes</x-label>
            <x-input type="number" name="quantity" id="quantity" min="1" max="1000"
                placeholder="e.g., 10" x-bind:required="codeType === 'auto'" />
            <p class="text-[10px] text-muted-foreground mt-1">Maximum 1000 codes per batch</p>
        </div>

        {{-- Package Selection --}}
        <div>
            <x-label for="package" class="mb-1.5">Select Package</x-label>
            <x-select name="package" id="package" required>
                <option value="" disabled selected>Choose a package...</option>
                @foreach ($arrPackage as $pkg)
                    <option value="{{ $pkg }}">{{ $pkg }}</option>
                @endforeach
            </x-select>
            <p class="text-[10px] text-muted-foreground mt-1">Access codes will be created for this package</p>
        </div>

        {{-- Compensation Toggle --}}
        <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 border border-border">
            <div>
                <p class="text-sm font-medium text-foreground">Compensation Code</p>
                <p class="text-[10px] text-muted-foreground">Mark as compensation for service issues</p>
            </div>
            <x-switch name="is_compensation" id="is_compensation" value="1" />
        </div>

        {{-- Send SMS Toggle --}}
        <div class="flex items-center justify-between p-3 rounded-lg bg-blue-500/5 border border-blue-500/20">
            <div>
                <p class="text-sm font-medium text-foreground flex items-center gap-2">
                    <x-lucide-send class="h-4 w-4 text-blue-500" />
                    Send via SMS
                </p>
                <p class="text-[10px] text-muted-foreground">Send access code(s) to a phone number after creation</p>
            </div>
            <x-switch name="send_sms" id="send_sms" value="1" x-model="sendSms" />
        </div>

        {{-- Phone Number Input (shown when SMS is enabled) --}}
        <div x-show="sendSms" x-transition x-cloak>
            <x-label for="phone_number" class="mb-1.5">Recipient Phone Number</x-label>
            <x-input type="text" name="phone_number" id="phone_number" 
                placeholder="e.g., 254712345678" x-bind:required="sendSms" />
            <p class="text-[10px] text-muted-foreground mt-1">Enter phone number with country code (e.g., 254 for Kenya)</p>
        </div>

        {{-- Info Box --}}
        <div class="flex items-start gap-2 p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
            <x-lucide-info class="h-4 w-4 text-blue-500 mt-0.5 flex-shrink-0" />
            <div>
                <p class="text-[11px] text-blue-700 dark:text-blue-400">
                    <span x-show="codeType === 'auto'">Auto-generated access codes are 6 characters long and contain letters and numbers.</span>
                    <span x-show="codeType === 'manual'" x-cloak>Manual codes should be unique and easy to remember for your customers.</span>
                </p>
            </div>
        </div>
    </div>

    {{-- Form Actions --}}
    <div class="flex items-center justify-end gap-2 mt-6 pt-4 border-t border-border">
        <x-button type="button" variant="outline" x-on:click="$dispatch('close-dialog')">
            Cancel
        </x-button>
        <x-button type="submit">
            <x-lucide-plus class="h-4 w-4 mr-1.5" />
            <span x-text="codeType === 'auto' ? 'Generate Access Codes' : 'Create Access Code'">Create Access Code</span>
        </x-button>
    </div>
</form>