@extends('layouts.app')

@php
    $allAttachments = $ticket->messages->flatMap->attachments;
@endphp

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
                <a href="{{ route('tickets.index') }}" class="text-muted-foreground hover:text-foreground">Tickets</a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">#{{ $ticket->ticket_id }}</li>
        </ol>
    </nav>

    {{-- Ticket Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                {{-- Ticket Icon --}}
                <div class="relative">
                    <div class="w-12 h-12 rounded-full {{ $ticket->status == 'completed' || $ticket->status == 'closed' ? 'bg-emerald-500/10' : ($ticket->status == 'in_progress' ? 'bg-blue-500/10' : 'bg-amber-500/10') }} flex items-center justify-center">
                        @if($ticket->status == 'completed' || $ticket->status == 'closed')
                            <x-lucide-check-circle class="h-6 w-6 text-emerald-500" />
                        @elseif($ticket->status == 'in_progress')
                            <x-lucide-loader class="h-6 w-6 text-blue-500" />
                        @else
                            <x-lucide-ticket class="h-6 w-6 text-amber-500" />
                        @endif
                    </div>
                </div>
                
                {{-- Ticket Info --}}
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-bold text-foreground">{{ Str::limit($ticket->subject, 40) }}</h1>
                        
                        {{-- Priority Badge --}}
                        @if($ticket->priority == 'urgent')
                            <span class="text-[8px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 font-medium animate-pulse">URGENT</span>
                        @elseif($ticket->priority == 'High')
                            <span class="text-[8px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">HIGH</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                        <span class="text-[11px] text-muted-foreground font-mono">#{{ $ticket->ticket_id }}</span>
                        <span class="text-muted-foreground/30">•</span>
                        
                        {{-- Status Badge --}}
                        @if($ticket->status == 'pending')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                                <x-lucide-clock class="h-2.5 w-2.5 mr-1" />Pending
                            </span>
                        @elseif($ticket->status == 'assigned')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-300 font-medium">
                                <x-lucide-user-check class="h-2.5 w-2.5 mr-1" />Assigned
                            </span>
                        @elseif($ticket->status == 'in_progress')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 border border-indigo-300 font-medium">
                                <x-lucide-loader class="h-2.5 w-2.5 mr-1 animate-spin" />In Progress
                            </span>
                        @elseif($ticket->status == 'completed' || $ticket->status == 'closed')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                <x-lucide-check-circle class="h-2.5 w-2.5 mr-1" />Closed
                            </span>
                        @elseif($ticket->status == 'converted')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 border border-purple-300 font-medium">
                                <x-lucide-user-plus class="h-2.5 w-2.5 mr-1" />Converted
                            </span>
                        @elseif($ticket->status == 'cancelled')
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 font-medium">
                                <x-lucide-x-circle class="h-2.5 w-2.5 mr-1" />Cancelled
                            </span>
                        @endif
                        
                        <span class="text-muted-foreground/30">•</span>
                        <span class="text-[11px] text-muted-foreground">Created {{ $ticket->created_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>

            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @if(Gate::check('edit ticket'))
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
                        <x-lucide-pencil class="h-3 w-3 mr-1" />Edit
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-2xl">
                        <x-dialog.header>
                            <x-dialog.title>Edit Ticket #{{ $ticket->ticket_id }}</x-dialog.title>
                            <x-dialog.description>Update ticket information and status</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3 max-h-[70vh] overflow-y-auto">
                            @include('tickets.edit', [
                                'ticket' => $ticket,
                                'customers' => $customers ?? [],
                                'technicians' => $technicians ?? [],
                                'status' => $status ?? [],
                                'priority' => $priority ?? [],
                            ])
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endif

                @if(Gate::check('delete ticket'))
                <form action="{{ route('tickets.destroy', $ticket->id) }}" method="POST" onsubmit="return confirm('Delete this ticket?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-red-200 bg-red-50 text-red-600 hover:bg-red-100">
                        <x-lucide-trash-2 class="h-3 w-3 mr-1" />Delete
                    </button>
                </form>
                @endif
            </div>
        </div>
    </x-card>

    {{-- Ticket Info Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-2">
        {{-- Customer --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-user class="h-4 w-4 text-primary" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Customer</p>
                    <p class="text-[11px] font-bold text-foreground truncate">
                        @if($ticket->lead)
                            {{ $ticket->lead->name }}
                        @elseif($ticket->customer)
                            {{ $ticket->customer->account }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
            </div>
        </x-card>

        {{-- Technician --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-wrench class="h-4 w-4 text-blue-500" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Technician</p>
                    <p class="text-[11px] font-bold text-foreground truncate">
                        {{ $ticket->technician->name ?? 'Not Assigned' }}
                    </p>
                </div>
            </div>
        </x-card>

        {{-- Due Date --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-calendar class="h-4 w-4 text-purple-500" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Due Date</p>
                    <p class="text-[11px] font-bold text-foreground truncate">
                        @if($ticket->installation_date)
                            {{ \Carbon\Carbon::parse($ticket->installation_date)->format('M d, Y') }}
                        @else
                            Not Scheduled
                        @endif
                    </p>
                </div>
            </div>
        </x-card>

        {{-- Due Time --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-cyan-500/10">
                    <x-lucide-clock class="h-4 w-4 text-cyan-500" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Time</p>
                    <p class="text-[11px] font-bold text-foreground truncate">
                        @if($ticket->installation_time)
                            {{ \Carbon\Carbon::parse($ticket->installation_time)->format('h:i A') }}
                        @else
                            --:--
                        @endif
                    </p>
                </div>
            </div>
        </x-card>

        {{-- Status --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-activity class="h-4 w-4 text-emerald-500" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Status</p>
                    <p class="text-[11px] font-bold text-foreground truncate capitalize">{{ str_replace('_', ' ', $ticket->status) }}</p>
                </div>
            </div>
        </x-card>

        {{-- Priority --}}
        <x-card class="p-2.5 {{ $ticket->priority == 'urgent' ? 'border-red-200 bg-red-50/30' : '' }}">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md {{ $ticket->priority == 'urgent' ? 'bg-red-500/10' : ($ticket->priority == 'High' ? 'bg-amber-500/10' : 'bg-slate-500/10') }}">
                    <x-lucide-flag class="h-4 w-4 {{ $ticket->priority == 'urgent' ? 'text-red-500' : ($ticket->priority == 'High' ? 'text-amber-500' : 'text-slate-500') }}" />
                </div>
                <div class="min-w-0">
                    <p class="text-[9px] text-muted-foreground uppercase">Priority</p>
                    <p class="text-[11px] font-bold {{ $ticket->priority == 'urgent' ? 'text-red-600' : ($ticket->priority == 'High' ? 'text-amber-600' : 'text-foreground') }} truncate capitalize">
                        {{ $ticket->priority == 'normal' ? 'Medium' : $ticket->priority }}
                    </p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Main Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Left Column - Description & Comments --}}
        <div class="lg:col-span-2 space-y-3">
            
            {{-- Ticket Description Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-primary/10">
                            <x-lucide-file-text class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Ticket Details</h5>
                            <p class="text-[9px] text-muted-foreground">Description and notes</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-3 space-y-4">
                    {{-- Subject --}}
                    <div>
                        <h6 class="text-[11px] font-semibold text-foreground mb-1.5">Subject</h6>
                        <p class="text-[11px] text-foreground">{{ $ticket->subject }}</p>
                    </div>
                    
                    {{-- Description --}}
                    <div>
                        <h6 class="text-[11px] font-semibold text-foreground mb-1.5">Description</h6>
                        <div class="p-2.5 rounded-lg bg-muted/50 text-[11px] text-foreground leading-relaxed">
                            {!! nl2br(e($ticket->description)) !!}
                        </div>
                    </div>
                    
                    {{-- Notes --}}
                    @if($ticket->notes)
                    <div>
                        <h6 class="text-[11px] font-semibold text-foreground mb-1.5 flex items-center gap-1.5">
                            <x-lucide-sticky-note class="h-3 w-3 text-amber-500" />Installation Notes
                        </h6>
                        <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-[11px] text-foreground">
                            {!! nl2br(e($ticket->notes)) !!}
                        </div>
                    </div>
                    @endif
                </div>
            </x-card>

            {{-- Comments/Messages Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-purple-500/10">
                                <x-lucide-message-square class="h-4 w-4 text-purple-500" />
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-foreground">Comments</h5>
                                <p class="text-[9px] text-muted-foreground">{{ $ticket->messages->count() }} messages</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-3">
                    {{-- Messages List --}}
                    @if($ticket->messages->count() > 0)
                    <div class="space-y-3 mb-4">
                        @foreach ($ticket->messages as $message)
                        <div class="relative pl-4 border-l-2 {{ $loop->first ? 'border-primary' : 'border-border' }}">
                            {{-- Message Header --}}
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-primary/10 flex items-center justify-center">
                                        <span class="text-[9px] font-bold text-primary">{{ strtoupper(substr($message->user->name ?? 'U', 0, 2)) }}</span>
                                    </div>
                                    <span class="text-[11px] font-medium text-primary">{{ $message->user->name ?? 'Unknown' }}</span>
                                </div>
                                <span class="text-[10px] text-muted-foreground">{{ $message->created_at->format('M d, Y H:i') }}</span>
                                <span class="inline-flex items-center text-[8px] px-1.5 py-0.5 rounded bg-primary/10 text-primary font-medium">
                                    #{{ $ticket->ticket_id }}
                                </span>
                            </div>
                            
                            {{-- Message Content --}}
                            <div class="p-2.5 rounded-lg bg-muted/50 text-[11px] text-foreground leading-relaxed mb-2">
                                {!! nl2br(e($message->message)) !!}
                            </div>
                            
                            {{-- Message Attachments --}}
                            @if ($message->attachments->count())
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-medium text-muted-foreground flex items-center gap-1">
                                    <x-lucide-paperclip class="h-3 w-3" />Attachments ({{ $message->attachments->count() }})
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($message->attachments as $file)
                                    <a href="{{ Storage::url($file->file_path) }}" target="_blank" 
                                        class="inline-flex items-center gap-1.5 px-2 py-1 text-[10px] font-medium text-foreground bg-background border border-border rounded-md hover:bg-muted transition-colors">
                                        @if(Str::startsWith($file->file_type, 'image'))
                                            <x-lucide-image class="h-3 w-3 text-blue-500" />
                                        @elseif($file->file_type == 'pdf')
                                            <x-lucide-file-text class="h-3 w-3 text-red-500" />
                                        @else
                                            <x-lucide-file class="h-3 w-3 text-slate-500" />
                                        @endif
                                        <span class="max-w-[120px] truncate">{{ basename($file->file_path) }}</span>
                                    </a>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="flex flex-col items-center justify-center py-6 text-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                            <x-lucide-message-square class="h-6 w-6 text-muted-foreground" />
                        </div>
                        <p class="text-[11px] text-muted-foreground">No comments yet</p>
                    </div>
                    @endif

                    {{-- Reply Form --}}
                    <div class="border-t border-border pt-4">
                        <form action="{{ route('tickets.message.store', $ticket->id) }}" method="POST" enctype="multipart/form-data" x-data="replyFileUploader()">
                            @csrf
                            
                            <div class="space-y-3">
                                {{-- Message Input --}}
                                <div class="space-y-1.5">
                                    <x-label class="text-[10px]">Post a Reply</x-label>
                                    <textarea name="message" rows="3" required
                                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] text-foreground placeholder:text-muted-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 resize-none"
                                        placeholder="Type your reply..."></textarea>
                                </div>

                                {{-- File Upload --}}
                                <div class="space-y-1.5">
                                    <x-label class="text-[10px]">Attachments (Optional)</x-label>
                                    <div class="relative">
                                        <div 
                                            class="border-2 border-dashed border-input rounded-lg p-3 text-center hover:border-primary/50 hover:bg-muted/30 transition-colors cursor-pointer"
                                            @dragover.prevent="dragover = true"
                                            @dragleave.prevent="dragover = false"
                                            @drop.prevent="handleDrop($event)"
                                            :class="{ 'border-primary bg-primary/5': dragover }"
                                        >
                                            <input 
                                                type="file" 
                                                name="attachments[]" 
                                                id="replyFileInput" 
                                                multiple 
                                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                                @change="handleFiles($event)"
                                                accept="image/*,.pdf,.doc,.docx,.txt"
                                            >
                                            <div class="flex items-center justify-center gap-2">
                                                <x-lucide-upload class="h-4 w-4 text-muted-foreground" />
                                                <p class="text-[10px] text-muted-foreground">
                                                    <span class="text-primary font-medium">Click to upload</span> or drag files here
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- File List --}}
                                    <div x-show="files.length > 0" class="flex flex-wrap gap-1.5 mt-2">
                                        <template x-for="(file, index) in files" :key="index">
                                            <span class="inline-flex items-center gap-1 px-2 py-1 text-[10px] bg-muted rounded-md">
                                                <x-lucide-file class="h-3 w-3 text-muted-foreground" />
                                                <span x-text="file.name" class="max-w-[100px] truncate"></span>
                                                <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700">
                                                    <x-lucide-x class="h-3 w-3" />
                                                </button>
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                {{-- Submit Buttons --}}
                                <div class="flex items-center justify-end gap-2">
                                    <x-button type="submit" name="draft" value="1" variant="outline" class="h-8 text-[11px]">
                                        <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />Save as Draft
                                    </x-button>
                                    <x-button type="submit" class="h-8 text-[11px]">
                                        <x-lucide-send class="h-3.5 w-3.5 mr-1.5" />Submit Reply
                                    </x-button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Right Column - Attachments & Quick Actions --}}
        <div class="lg:col-span-1 space-y-3">
            
            {{-- Quick Actions Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-emerald-500/10">
                            <x-lucide-zap class="h-4 w-4 text-emerald-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Quick Actions</h5>
                            <p class="text-[9px] text-muted-foreground">Manage ticket status</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-3">
                    <div class="grid grid-cols-2 gap-1.5">
                        @if($ticket->status != 'in_progress')
                        <form action="{{ route('tickets.status.update', $ticket->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-2 text-[10px] font-medium text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-all">
                                <x-lucide-play class="h-3.5 w-3.5" />Start Work
                            </button>
                        </form>
                        @endif

                        @if($ticket->status != 'completed' && $ticket->status != 'closed')
                        <form action="{{ route('tickets.status.update', $ticket->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-2 text-[10px] font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-md hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-all">
                                <x-lucide-check-circle class="h-3.5 w-3.5" />Complete
                            </button>
                        </form>
                        @endif

                        @if($ticket->status != 'cancelled')
                        <form action="{{ route('tickets.status.update', $ticket->id) }}" method="POST" onsubmit="return confirm('Cancel this ticket?')">
                            @csrf
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-2 text-[10px] font-medium text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md hover:bg-red-100 dark:hover:bg-red-900/40 transition-all">
                                <x-lucide-x-circle class="h-3.5 w-3.5" />Cancel
                            </button>
                        </form>
                        @endif

                        @if($ticket->lead && $ticket->status != 'converted')
                        <a href="{{ route('tickets.convertToCustomer', $ticket->id) }}" 
                            class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-2 text-[10px] font-medium text-purple-700 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-md hover:bg-purple-100 dark:hover:bg-purple-900/40 transition-all"
                            onclick="return confirm('Convert lead to customer?')">
                            <x-lucide-user-plus class="h-3.5 w-3.5" />Convert
                        </a>
                        @endif
                    </div>
                </div>
            </x-card>

            {{-- Attachments Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-amber-500/10">
                                <x-lucide-paperclip class="h-4 w-4 text-amber-500" />
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-foreground">Attachments</h5>
                                <p class="text-[9px] text-muted-foreground">{{ $allAttachments->count() }} files</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-3">
                    @if ($allAttachments->count())
                    <div class="space-y-2 max-h-[400px] overflow-y-auto">
                        @foreach ($allAttachments as $file)
                        <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50 hover:bg-muted transition-colors">
                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                <div class="w-8 h-8 rounded-md bg-background border border-border flex items-center justify-center flex-shrink-0">
                                    @if(Str::startsWith($file->file_type ?? '', 'image'))
                                        <x-lucide-image class="h-4 w-4 text-blue-500" />
                                    @elseif(strtolower($file->file_type ?? '') == 'pdf')
                                        <x-lucide-file-text class="h-4 w-4 text-red-500" />
                                    @else
                                        <x-lucide-file class="h-4 w-4 text-slate-500" />
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-medium text-foreground truncate">{{ basename($file->file_path) }}</p>
                                    <p class="text-[9px] text-muted-foreground uppercase">{{ $file->file_type ?? 'File' }}</p>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-1 flex-shrink-0">
                                <a href="{{ Storage::url($file->file_path) }}" download 
                                    class="p-1.5 rounded-md hover:bg-primary/10 text-primary transition-colors" title="Download">
                                    <x-lucide-download class="h-3.5 w-3.5" />
                                </a>
                                <a href="{{ Storage::url($file->file_path) }}" target="_blank"
                                    class="p-1.5 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/30 text-blue-500 transition-colors" title="View">
                                    <x-lucide-external-link class="h-3.5 w-3.5" />
                                </a>
@if(Route::has('attachments.destroy') && Gate::check('delete Attachment'))
<form action="{{ route('attachments.destroy', $file->id) }}" method="POST" onsubmit="return confirm('Delete this file?')">
    @csrf @method('DELETE')
    <button type="submit" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 transition-colors" title="Delete">
        <x-lucide-trash-2 class="h-3.5 w-3.5" />
    </button>
</form>
@endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="flex flex-col items-center justify-center py-6 text-center">
                        <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                            <x-lucide-paperclip class="h-6 w-6 text-muted-foreground" />
                        </div>
                        <p class="text-[11px] text-muted-foreground">No attachments found</p>
                    </div>
                    @endif
                </div>
            </x-card>

            {{-- Customer/Lead Info Card --}}
            @if($ticket->customer || $ticket->lead)
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-indigo-500/10">
                            <x-lucide-user class="h-4 w-4 text-indigo-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">
                                {{ $ticket->customer ? 'Customer Info' : 'Lead Info' }}
                            </h5>
                            <p class="text-[9px] text-muted-foreground">Contact details</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-3 space-y-2">
                    @if($ticket->customer)
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-user class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Name</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $ticket->customer->fullname ?? $ticket->customer->account }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-phone class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Phone</p>
                                <a href="tel:{{ $ticket->customer->contact }}" class="text-[11px] font-medium text-primary hover:underline">{{ $ticket->customer->contact }}</a>
                            </div>
                        </div>
                        @if($ticket->customer->location)
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-map-pin class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Location</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $ticket->customer->location }}</p>
                            </div>
                        </div>
                        @endif
                        <a href="{{ route('customer.show', encrypt($ticket->customer->id)) }}" 
                            class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-2 text-[10px] font-medium text-primary bg-primary/10 border border-primary/20 rounded-md hover:bg-primary/20 transition-all mt-2">
                            <x-lucide-external-link class="h-3.5 w-3.5" />View Customer Profile
                        </a>
                    @elseif($ticket->lead)
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-user class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Name</p>
                                <p class="text-[11px] font-medium text-foreground truncate">{{ $ticket->lead->name }}</p>
                            </div>
                        </div>
                        @if($ticket->lead->phone)
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-phone class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Phone</p>
                                <a href="tel:{{ $ticket->lead->phone }}" class="text-[11px] font-medium text-primary hover:underline">{{ $ticket->lead->phone }}</a>
                            </div>
                        </div>
                        @endif
                        @if($ticket->lead->email)
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                            <x-lucide-mail class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                            <div class="min-w-0">
                                <p class="text-[9px] text-muted-foreground">Email</p>
                                <a href="mailto:{{ $ticket->lead->email }}" class="text-[11px] font-medium text-primary hover:underline truncate block">{{ $ticket->lead->email }}</a>
                            </div>
                        </div>
                        @endif
                    @endif
                </div>
            </x-card>
            @endif

            {{-- Technician Info Card --}}
            @if($ticket->technician)
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-cyan-500/10">
                            <x-lucide-wrench class="h-4 w-4 text-cyan-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Assigned Technician</h5>
                            <p class="text-[9px] text-muted-foreground">Contact details</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-3 space-y-2">
                    <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                        <x-lucide-user class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                        <div class="min-w-0">
                            <p class="text-[9px] text-muted-foreground">Name</p>
                            <p class="text-[11px] font-medium text-foreground truncate">{{ $ticket->technician->name }}</p>
                        </div>
                    </div>
                    @if($ticket->technician->phone)
                    <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                        <x-lucide-phone class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                        <div class="min-w-0">
                            <p class="text-[9px] text-muted-foreground">Phone</p>
                            <a href="tel:{{ $ticket->technician->phone }}" class="text-[11px] font-medium text-primary hover:underline">{{ $ticket->technician->phone }}</a>
                        </div>
                    </div>
                    @endif
                    <div class="flex items-center gap-2 p-2 rounded-lg bg-muted/50">
                        <x-lucide-briefcase class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />
                        <div class="min-w-0">
                            <p class="text-[9px] text-muted-foreground">Type</p>
                            <p class="text-[11px] font-medium text-foreground capitalize">{{ $ticket->technician->type ?? 'Technician' }}</p>
                        </div>
                    </div>
                </div>
            </x-card>
            @endif

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function replyFileUploader() {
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
            document.getElementById('replyFileInput').files = dt.files;
        }
    };
}
</script>
@endpush