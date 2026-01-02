{{-- resources/views/sms/bulk.blade.php --}}

<form action="{{ route('sms.bulk.send') }}" method="POST" x-data="bulkSmsForm()" novalidate>
    @csrf
    
    <div class="space-y-4">
        {{-- Send Via & Service Row --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            {{-- Send Via --}}
            <div>
                <x-label for="sender" class="mb-1.5">Send Via</x-label>
                <x-select name="sender" id="sender" required>
                    <option value="sms">?? SMS Only</option>
                    <option value="whatsapp">?? WhatsApp Only</option>
                    <option value="both">???? SMS & WhatsApp</option>
                </x-select>
                <p class="text-[10px] text-muted-foreground mt-1">Choose how to deliver messages</p>
            </div>

            {{-- Customer Service --}}
            <div>
                <x-label for="service" class="mb-1.5">Customer Service</x-label>
                <x-select name="service" id="service" required>
                    <option value="all">All Customers</option>
                    <option value="Hotspot">Hotspot Customers</option>
                    <option value="PPPoE">PPPoE Customers</option>
                </x-select>
                <p class="text-[10px] text-muted-foreground mt-1">Filter by service type</p>
            </div>
        </div>

        {{-- Site & Customer Type Row --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            {{-- Select Site --}}
            <div>
                <x-label for="site_id" class="mb-1.5">Select Site</x-label>
                <x-select name="site_id" id="site_id">
                    <option value="0" {{ empty(old('site_id', $site_id ?? '')) ? 'selected' : '' }}>All Sites</option>
                    @foreach ($sites ?? [] as $site)
                        <option value="{{ $site->id }}" {{ old('site_id', $site_id ?? '') == $site->id ? 'selected' : '' }}>
                            {{ $site->name }}
                        </option>
                    @endforeach
                </x-select>
                <p class="text-[10px] text-muted-foreground mt-1">Filter by location</p>
            </div>

            {{-- Customer Type --}}
            <div>
                <x-label for="category" class="mb-1.5">Customer Status</x-label>
                <x-select name="category" id="category" required>
                    <option value="all">All Customers</option>
                    <option value="expired">?? Expired</option>
                    <option value="active">?? Active</option>
                    <option value="suspended">?? Suspended</option>
                    <option value="disabled">? Disabled</option>
                    <option value="new">?? New Customers</option>
                </x-select>
                <p class="text-[10px] text-muted-foreground mt-1">Filter by account status</p>
            </div>
        </div>

        {{-- Message Type --}}
        <div>
            <x-label for="message_type" class="mb-1.5">Message Type</x-label>
            <x-select name="message_type" id="message_type" required x-model="messageType">
                <option value="">Select message type...</option>
                <option value="template">Use Existing Template</option>
                <option value="custom">Write Custom Message</option>
            </x-select>
        </div>

        {{-- Template Section --}}
        <div x-show="messageType === 'template'" x-transition x-cloak class="space-y-3">
            <div class="p-3 rounded-lg bg-primary/5 border border-primary/20">
                <x-label for="template_id" class="mb-1.5">Select Template</x-label>
                <x-select name="template_id" id="template_id" x-bind:required="messageType === 'template'">
                    <option value="">Choose a template...</option>
                    @foreach ($smsTemplates ?? [] as $template)
                        <option value="{{ $template->id }}">{{ $template->type }}</option>
                    @endforeach
                </x-select>
                <p class="text-[10px] text-muted-foreground mt-1">Pre-defined message templates</p>
            </div>
        </div>

        {{-- Custom Message Section --}}
        <div x-show="messageType === 'custom'" x-transition x-cloak class="space-y-3">
            {{-- Placeholders Info --}}
            <div class="p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                <div class="flex items-center gap-2 mb-2">
                    <x-lucide-info class="h-4 w-4 text-blue-500" />
                    <span class="text-[11px] font-semibold text-blue-700 dark:text-blue-400">Available Placeholders</span>
                </div>
                <p class="text-[10px] text-blue-600 dark:text-blue-400 mb-2">Click to insert into your message:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['fullname', 'username', 'contact', 'account', 'balance', 'amount', 'company', 'support', 'package', 'expiry', 'paybill'] as $placeholder)
                        <button 
                            type="button"
                            @@click="insertPlaceholder('{{ $placeholder }}')"
                            class="px-2 py-1 text-[10px] font-mono rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors cursor-pointer"
                        >
                            {!! '{' . $placeholder . '}' !!}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Custom Message Input --}}
            <div>
                <x-label for="message" class="mb-1.5">Your Message</x-label>
                <textarea 
                    name="message" 
                    id="customMessage"
                    rows="4"
                    x-ref="messageInput"
                    x-bind:required="messageType === 'custom'"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring resize-none"
                    placeholder="Type your message here... Use placeholders like {fullname} to personalize."
                ></textarea>
                <div class="flex items-center justify-between mt-1">
                    <p class="text-[10px] text-muted-foreground">Personalize with placeholders for better engagement</p>
                    <span class="text-[10px] text-muted-foreground" x-text="characterCount + ' characters'">0 characters</span>
                </div>
            </div>
        </div>

        {{-- Preview Card --}}
        <div x-show="messageType" x-cloak class="p-3 rounded-lg bg-muted/50 border border-border">
            <div class="flex items-center gap-2 mb-2">
                <x-lucide-users class="h-4 w-4 text-muted-foreground" />
                <span class="text-[11px] font-medium text-foreground">Estimated Recipients</span>
            </div>
            <p class="text-[10px] text-muted-foreground">
                Messages will be sent based on your selected filters. Make sure to verify your targeting options before sending.
            </p>
        </div>

        {{-- Warning Card --}}
        <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20">
            <div class="flex items-start gap-2">
                <x-lucide-alert-triangle class="h-4 w-4 text-amber-500 mt-0.5 flex-shrink-0" />
                <div>
                    <p class="text-[11px] font-medium text-amber-700 dark:text-amber-400">Important Notice</p>
                    <p class="text-[10px] text-amber-600 dark:text-amber-500 mt-0.5">
                        Bulk messages may incur SMS charges. Please review your message and recipients carefully before sending.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Form Actions --}}
    <div class="flex items-center justify-end gap-2 mt-6 pt-4 border-t border-border">
        <x-button type="button" variant="outline" x-on:click="$dispatch('close-dialog')">
            Cancel
        </x-button>
        <x-button type="submit" x-bind:disabled="!messageType">
            <x-lucide-send class="h-4 w-4 mr-1.5" />
            Send Bulk Message
        </x-button>
    </div>
</form>

<script>
function bulkSmsForm() {
    return {
        messageType: '',
        characterCount: 0,
        
        init() {
            this.$watch('messageType', () => {
                if (this.messageType === 'custom') {
                    this.$nextTick(() => {
                        const textarea = this.$refs.messageInput;
                        if (textarea) {
                            textarea.addEventListener('input', () => {
                                this.characterCount = textarea.value.length;
                            });
                        }
                    });
                }
            });
        },
        
        insertPlaceholder(placeholder) {
            const textarea = this.$refs.messageInput;
            if (!textarea) return;
            
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const text = textarea.value;
            const before = text.substring(0, start);
            const after = text.substring(end, text.length);
            
            textarea.value = before + '{' + placeholder + '}' + after;
            textarea.selectionStart = textarea.selectionEnd = start + placeholder.length + 2;
            textarea.focus();
            
            this.characterCount = textarea.value.length;
        }
    };
}
</script>