<form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        {{-- Customer --}}
        <div class="space-y-1.5">
            <x-label for="customer_id" class="text-[11px]">Customer</x-label>
            <select name="customer_id" id="customer_id" required
                class="h-8 w-full rounded-md border border-input bg-background px-3 text-[11px] text-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2">
                <option value="">Select customer...</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->account }} - {{ $customer->fullname }}</option>
                @endforeach
            </select>
            @error('customer_id')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Technician --}}
        <div class="space-y-1.5">
            <x-label for="technician_id" class="text-[11px]">Assign Technician</x-label>
            <select name="technician_id" id="technician_id" required
                class="h-8 w-full rounded-md border border-input bg-background px-3 text-[11px] text-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2">
                <option value="">Select technician...</option>
                @foreach ($technicians as $tech)
                    <option value="{{ $tech->id }}">{{ $tech->name }} ({{ ucfirst($tech->type) }})</option>
                @endforeach
            </select>
            @error('technician_id')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Installation Date --}}
        <div class="space-y-1.5">
            <x-label for="installation_date" class="text-[11px]">Installation Date</x-label>
            <x-input type="date" name="installation_date" id="installation_date" required 
                class="h-8 text-[11px]" />
            @error('installation_date')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Installation Time --}}
        <div class="space-y-1.5">
            <x-label for="installation_time" class="text-[11px]">Installation Time</x-label>
            <x-input type="time" name="installation_time" id="installation_time" required 
                class="h-8 text-[11px]" />
            @error('installation_time')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Priority --}}
        <div class="space-y-1.5">
            <x-label for="priority" class="text-[11px]">Priority</x-label>
            <select name="priority" id="priority" required
                class="h-8 w-full rounded-md border border-input bg-background px-3 text-[11px] text-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
            @error('priority')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Ticket Type --}}
        <div class="space-y-1.5">
            <x-label for="type" class="text-[11px]">Ticket Type</x-label>
            <select name="type" id="type" required
                class="h-8 w-full rounded-md border border-input bg-background px-3 text-[11px] text-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2">
                <option value="installation">Installation</option>
                <option value="support">Support</option>
                <option value="maintenance">Maintenance</option>
                <option value="billing">Billing</option>
            </select>
            @error('type')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Subject --}}
        <div class="space-y-1.5 sm:col-span-2">
            <x-label for="subject" class="text-[11px]">Subject</x-label>
            <x-input type="text" name="subject" id="subject" required 
                class="h-8 text-[11px]" placeholder="Enter ticket subject..." />
            @error('subject')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Description --}}
        <div class="space-y-1.5 sm:col-span-2">
            <x-label for="description" class="text-[11px]">Ticket Description</x-label>
            <textarea name="description" id="description" rows="4" required
                class="w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] text-foreground placeholder:text-muted-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 resize-none"
                placeholder="Describe the issue or request..."></textarea>
            @error('description')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Installation Notes --}}
        <div class="space-y-1.5 sm:col-span-2">
            <x-label for="notes" class="text-[11px]">Installation Notes</x-label>
            <textarea name="notes" id="notes" rows="3"
                class="w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] text-foreground placeholder:text-muted-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 resize-none"
                placeholder="Additional notes for the technician..."></textarea>
            @error('notes')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Attachments --}}
        <div class="space-y-1.5 sm:col-span-2" x-data="fileUploader()">
            <x-label class="text-[11px]">Attachments</x-label>
            <div class="relative">
                <div 
                    class="border-2 border-dashed border-input rounded-lg p-4 text-center hover:border-primary/50 hover:bg-muted/30 transition-colors cursor-pointer"
                    @dragover.prevent="dragover = true"
                    @dragleave.prevent="dragover = false"
                    @drop.prevent="handleDrop($event)"
                    :class="{ 'border-primary bg-primary/5': dragover }"
                >
                    <input 
                        type="file" 
                        name="attachments[]" 
                        id="fileInput" 
                        multiple 
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                        @change="handleFiles($event)"
                        accept="image/*,.pdf,.doc,.docx,.txt"
                    >
                    <div class="flex flex-col items-center gap-2">
                        <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center">
                            <x-lucide-upload class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="text-[11px] font-medium text-foreground">
                                <span class="text-primary">Click to upload</span> or drag and drop
                            </p>
                            <p class="text-[10px] text-muted-foreground mt-0.5">PNG, JPG, PDF up to 10MB</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- File List --}}
            <div x-show="files.length > 0" class="space-y-1.5 mt-2">
                <template x-for="(file, index) in files" :key="index">
                    <div class="flex items-center justify-between p-2 rounded-md bg-muted/50 border border-border">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-8 h-8 rounded-md bg-primary/10 flex items-center justify-center flex-shrink-0">
                                <x-lucide-file class="h-4 w-4 text-primary" x-show="!isImage(file)" />
                                <x-lucide-image class="h-4 w-4 text-primary" x-show="isImage(file)" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium text-foreground truncate" x-text="file.name"></p>
                                <p class="text-[9px] text-muted-foreground" x-text="formatSize(file.size)"></p>
                            </div>
                        </div>
                        <button 
                            type="button" 
                            @click="removeFile(index)" 
                            class="p-1 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors flex-shrink-0"
                        >
                            <x-lucide-x class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </template>
            </div>
            @error('attachments.*')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Form Actions --}}
    <div class="flex items-center justify-end gap-2 mt-4 pt-4 border-t border-border">
        <x-button type="button" variant="outline" class="h-8 text-[11px] px-4" onclick="history.back()">
            <x-lucide-x class="h-3.5 w-3.5 mr-1.5" />
            Cancel
        </x-button>
        <x-button type="submit" class="h-8 text-[11px] px-4">
            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />
            Create Ticket
        </x-button>
    </div>
</form>

@push('scripts')
<script>
function fileUploader() {
    return {
        files: [],
        dragover: false,

        handleFiles(event) {
            const newFiles = Array.from(event.target.files);
            this.files = [...this.files, ...newFiles];
            this.updateInput();
        },

        handleDrop(event) {
            this.dragover = false;
            const newFiles = Array.from(event.dataTransfer.files);
            this.files = [...this.files, ...newFiles];
            this.updateInput();
        },

        removeFile(index) {
            this.files.splice(index, 1);
            this.updateInput();
        },

        updateInput() {
            const dt = new DataTransfer();
            this.files.forEach(file => dt.items.add(file));
            document.getElementById('fileInput').files = dt.files;
        },

        isImage(file) {
            return file.type.startsWith('image/');
        },

        formatSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    };
}
</script>
@endpush