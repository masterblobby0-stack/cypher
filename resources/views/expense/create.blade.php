<form action="{{ route('expense.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="grid grid-cols-2 gap-3 py-3">
        {{-- Expense Name --}}
        <div class="space-y-1">
            <x-label class="text-[10px]">Expense Name <span class="text-red-500">*</span></x-label>
            <x-input 
                type="text" 
                name="title" 
                placeholder="Enter expense name" 
                class="h-8 text-[11px]" 
                required 
            />
        </div>

        {{-- Amount --}}
        <div class="space-y-1">
            <x-label class="text-[10px]">Amount <span class="text-red-500">*</span></x-label>
            <x-input 
                type="number" 
                name="amount" 
                placeholder="0.00" 
                min="0" 
                step="0.01"
                class="h-8 text-[11px]" 
                required 
            />
        </div>

        {{-- Category --}}
        <div class="space-y-1">
            <x-label class="text-[10px]">Category <span class="text-red-500">*</span></x-label>
            <select 
                name="category" 
                required
                class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-1"
            >
                <option value="">Select category</option>
                @foreach ($category as $k => $v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        {{-- Payment Method --}}
        <div class="space-y-1">
            <x-label class="text-[10px]">Payment Method <span class="text-red-500">*</span></x-label>
            <select 
                name="payment_method" 
                required
                class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-1"
            >
                <option value="">Select method</option>
                @foreach ($payment as $k => $v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        {{-- Date --}}
        <div class="space-y-1">
            <x-label class="text-[10px]">Date <span class="text-red-500">*</span></x-label>
            <x-input 
                type="date" 
                name="date" 
                value="{{ date('Y-m-d') }}"
                class="h-8 text-[11px]" 
                required 
            />
        </div>

        {{-- Reference --}}
        <div class="space-y-1">
            <x-label class="text-[10px]">Receipt/Invoice Reference</x-label>
            <x-input 
                type="text" 
                name="reference" 
                placeholder="e.g. INV-001234" 
                class="h-8 text-[11px]" 
            />
        </div>

        {{-- Description --}}
        <div class="col-span-2 space-y-1">
            <x-label class="text-[10px]">Description</x-label>
            <textarea 
                name="description" 
                rows="3" 
                placeholder="Enter expense details or notes..."
                class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-1"
            ></textarea>
        </div>

        {{-- File Upload --}}
        <div class="col-span-2 space-y-1">
            <x-label class="text-[10px]">Attachments</x-label>
            <div 
                x-data="{ 
                    files: [],
                    isDragging: false,
                    handleFiles(fileList) {
                        for (let i = 0; i < fileList.length; i++) {
                            this.files.push({
                                file: fileList[i],
                                name: fileList[i].name,
                                size: this.formatSize(fileList[i].size),
                                type: fileList[i].type
                            });
                        }
                    },
                    removeFile(index) {
                        this.files.splice(index, 1);
                    },
                    formatSize(bytes) {
                        if (bytes === 0) return '0 Bytes';
                        const k = 1024;
                        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                        const i = Math.floor(Math.log(bytes) / Math.log(k));
                        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                    },
                    getIcon(type) {
                        if (type.startsWith('image/')) return 'image';
                        if (type === 'application/pdf') return 'file-text';
                        if (type.includes('spreadsheet') || type.includes('excel')) return 'table';
                        if (type.includes('document') || type.includes('word')) return 'file-type';
                        return 'file';
                    }
                }"
                class="space-y-2"
            >
                {{-- Drop Zone --}}
                <div 
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="isDragging = false; handleFiles($event.dataTransfer.files)"
                    :class="isDragging ? 'border-primary bg-primary/5' : 'border-border'"
                    class="relative flex flex-col items-center justify-center p-4 border-2 border-dashed rounded-lg transition-colors cursor-pointer hover:border-primary/50 hover:bg-muted/50"
                >
                    <input 
                        type="file" 
                        name="attachments[]" 
                        multiple 
                        @change="handleFiles($event.target.files)"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        accept="image/*,.pdf,.doc,.docx,.xls,.xlsx"
                    />
                    <div class="p-2 rounded-lg bg-muted mb-2">
                        <x-lucide-upload-cloud class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="text-[11px] text-foreground font-medium">
                        <span class="text-primary">Click to upload</span> or drag and drop
                    </p>
                    <p class="text-[9px] text-muted-foreground mt-0.5">
                        PNG, JPG, PDF, DOC up to 10MB
                    </p>
                </div>

                {{-- File List --}}
                <template x-if="files.length > 0">
                    <div class="space-y-1.5">
                        <template x-for="(file, index) in files" :key="index">
                            <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50 border border-border">
                                <div class="p-1.5 rounded-md bg-background border border-border">
                                    <x-lucide-file class="h-3.5 w-3.5 text-muted-foreground" x-show="getIcon(file.type) === 'file'" />
                                    <x-lucide-image class="h-3.5 w-3.5 text-blue-500" x-show="getIcon(file.type) === 'image'" />
                                    <x-lucide-file-text class="h-3.5 w-3.5 text-red-500" x-show="getIcon(file.type) === 'file-text'" />
                                    <x-lucide-table class="h-3.5 w-3.5 text-emerald-500" x-show="getIcon(file.type) === 'table'" />
                                    <x-lucide-file-type class="h-3.5 w-3.5 text-blue-600" x-show="getIcon(file.type) === 'file-type'" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[10px] font-medium text-foreground truncate" x-text="file.name"></p>
                                    <p class="text-[9px] text-muted-foreground" x-text="file.size"></p>
                                </div>
                                <button 
                                    type="button" 
                                    @click="removeFile(index)"
                                    class="p-1 rounded hover:bg-red-100 dark:hover:bg-red-900/30 text-muted-foreground hover:text-red-500 transition-colors"
                                >
                                    <x-lucide-x class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Footer --}}
    <x-dialog.footer>
        <x-dialog.close variant="outline">Cancel</x-dialog.close>
        <x-button type="submit" size="sm">
            <x-lucide-plus class="h-3 w-3 mr-1" />
            Create Expense
        </x-button>
    </x-dialog.footer>
</form>