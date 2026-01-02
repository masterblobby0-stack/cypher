@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-3">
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
                <a href="{{ route('notice-board.index') }}" class="text-muted-foreground hover:text-foreground">Notice Board</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Edit</li>
        </ol>
    </nav>

    {{-- Header Card --}}
    <x-card class="p-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('notice-board.index') }}" class="p-1.5 rounded-md text-muted-foreground hover:text-foreground hover:bg-muted transition-colors">
                <x-lucide-arrow-left class="h-4 w-4" />
            </a>
            <div>
                <h1 class="text-base font-bold text-foreground">Edit Notice</h1>
                <p class="text-[11px] text-muted-foreground">Update notice details</p>
            </div>
        </div>
    </x-card>

    {{-- Form Card --}}
    <x-card>
        <form action="{{ route('notice-board.update', $noticeBoard) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="p-4 space-y-4">
                {{-- Title --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Title <span class="text-red-500">*</span></x-label>
                    <x-input 
                        type="text" 
                        name="title" 
                        value="{{ old('title', $noticeBoard->title) }}" 
                        required
                        class="h-9 text-[11px]"
                        placeholder="Enter notice title..."
                    />
                </div>

                {{-- Type, Priority & Status --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Type <span class="text-red-500">*</span></x-label>
                        <select name="type" required class="w-full h-9 px-3 text-[11px] rounded-md border border-input bg-background">
                            @foreach($types as $key => $type)
                                <option value="{{ $key }}" {{ old('type', $noticeBoard->type) == $key ? 'selected' : '' }}>{{ $type['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Priority <span class="text-red-500">*</span></x-label>
                        <select name="priority" required class="w-full h-9 px-3 text-[11px] rounded-md border border-input bg-background">
                            @foreach($priorities as $key => $priority)
                                <option value="{{ $key }}" {{ old('priority', $noticeBoard->priority) == $key ? 'selected' : '' }}>{{ $priority['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Status <span class="text-red-500">*</span></x-label>
                        <select name="status" required class="w-full h-9 px-3 text-[11px] rounded-md border border-input bg-background">
                            <option value="active" {{ old('status', $noticeBoard->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="draft" {{ old('status', $noticeBoard->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="archived" {{ old('status', $noticeBoard->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                        </select>
                    </div>
                </div>

                {{-- Version --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Version <span class="text-muted-foreground">(optional)</span></x-label>
                    <x-input 
                        type="text" 
                        name="version" 
                        value="{{ old('version', $noticeBoard->version) }}"
                        class="h-9 text-[11px]"
                        placeholder="e.g., 2.1.0"
                    />
                </div>

                {{-- Content --}}
                <div class="space-y-1">
                    <x-label class="text-[10px]">Content <span class="text-red-500">*</span></x-label>
                    <textarea 
                        name="content" 
                        rows="8" 
                        required
                        class="w-full px-3 py-2 text-[11px] rounded-md border border-input bg-background resize-none focus:ring-2 focus:ring-ring focus:border-ring"
                        placeholder="Write your notice content here..."
                    >{{ old('content', $noticeBoard->content) }}</textarea>
                </div>

                {{-- Date Range --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <x-label class="text-[10px]">Start Date</x-label>
                        <x-input type="date" name="start_date" value="{{ old('start_date', $noticeBoard->start_date?->format('Y-m-d')) }}" class="h-9 text-[11px]" />
                    </div>
                    <div class="space-y-1">
                        <x-label class="text-[10px]">End Date</x-label>
                        <x-input type="date" name="end_date" value="{{ old('end_date', $noticeBoard->end_date?->format('Y-m-d')) }}" class="h-9 text-[11px]" />
                    </div>
                </div>

                {{-- Options --}}
                <div class="p-3 bg-muted/50 rounded-lg space-y-2">
                    <h4 class="text-[10px] font-semibold text-foreground uppercase tracking-wider">Options</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        <label class="flex items-center gap-3 p-2.5 bg-background rounded-lg border border-border cursor-pointer hover:border-primary/50 transition-colors">
                            <input type="checkbox" name="is_pinned" value="1" {{ old('is_pinned', $noticeBoard->is_pinned) ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-input text-primary focus:ring-primary">
                            <div>
                                <span class="text-[11px] font-medium text-foreground">Pin Notice</span>
                                <p class="text-[9px] text-muted-foreground">Keep at top of the list</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-2.5 bg-background rounded-lg border border-border cursor-pointer hover:border-primary/50 transition-colors">
                            <input type="checkbox" name="is_dismissible" value="1" {{ old('is_dismissible', $noticeBoard->is_dismissible) ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-input text-primary focus:ring-primary">
                            <div>
                                <span class="text-[11px] font-medium text-foreground">Dismissible</span>
                                <p class="text-[9px] text-muted-foreground">Users can dismiss this notice</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-2.5 bg-background rounded-lg border border-border cursor-pointer hover:border-primary/50 transition-colors">
                            <input type="checkbox" name="show_on_dashboard" value="1" {{ old('show_on_dashboard', $noticeBoard->show_on_dashboard) ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-input text-primary focus:ring-primary">
                            <div>
                                <span class="text-[11px] font-medium text-foreground">Show on Dashboard</span>
                                <p class="text-[9px] text-muted-foreground">Display in dashboard widget</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-2.5 bg-background rounded-lg border border-border cursor-pointer hover:border-primary/50 transition-colors">
                            <input type="checkbox" name="superadmin_only" value="1" {{ old('superadmin_only', $noticeBoard->superadmin_only) ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-input text-primary focus:ring-primary">
                            <div>
                                <span class="text-[11px] font-medium text-foreground">Super Admin Only</span>
                                <p class="text-[9px] text-muted-foreground">Only visible to super admins</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-between gap-2 p-4 border-t border-border bg-muted/30">
                <div class="text-[9px] text-muted-foreground">
                    <x-lucide-clock class="h-3 w-3 inline mr-1" />Created {{ $noticeBoard->created_at->format('M d, Y') }} • Updated {{ $noticeBoard->updated_at->diffForHumans() }}
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('notice-board.index') }}" class="h-8 px-4 inline-flex items-center justify-center text-[11px] font-medium rounded-md border border-input bg-background hover:bg-muted transition-colors">
                        Cancel
                    </a>
                    <x-button type="submit" size="sm" class="h-8 text-[11px]">
                        <x-lucide-check class="h-3 w-3 mr-1" />Update Notice
                    </x-button>
                </div>
            </div>
        </form>
    </x-card>
</div>
@endsection