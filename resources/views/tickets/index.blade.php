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
            <li class="text-foreground font-medium">Tickets</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground">Support Tickets</h1>
            <p class="text-[11px] text-muted-foreground">Manage and track all support tickets</p>
        </div>
        @can('create ticket')
        <x-dialog>
            <x-dialog.trigger class="h-8 px-3 text-[11px] inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                <x-lucide-plus class="h-3 w-3 mr-1" />Create Ticket
            </x-dialog.trigger>
            <x-dialog.content class="sm:max-w-xl">
                <x-dialog.header>
                    <x-dialog.title>Create New Ticket</x-dialog.title>
                    <x-dialog.description>Create a new support ticket</x-dialog.description>
                </x-dialog.header>
                @include('tickets.create')
            </x-dialog.content>
        </x-dialog>
        @endcan
    </div>

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        {{-- Resolved Tickets --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Resolved</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $tickets->where('status', 'closed')->count() }}</p>
                    <p class="text-[9px] text-muted-foreground">Tickets</p>
                </div>
            </div>
        </x-card>

        {{-- In Progress Tickets --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-loader class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">In Progress</p>
                    <p class="text-sm font-bold text-blue-600">{{ $tickets->where('status', 'in_progress')->count() }}</p>
                    <p class="text-[9px] text-muted-foreground">Tickets</p>
                </div>
            </div>
        </x-card>

        {{-- Due/Assigned Tickets --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-clock class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Due</p>
                    <p class="text-sm font-bold text-amber-600">{{ $tickets->where('status', 'assigned')->count() }}</p>
                    <p class="text-[9px] text-muted-foreground">Tickets</p>
                </div>
            </div>
        </x-card>

        {{-- Converted Tickets --}}
        <x-card class="p-2.5">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-user-check class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Converted</p>
                    <p class="text-sm font-bold text-purple-600">{{ $tickets->where('status', 'converted')->count() }}</p>
                    <p class="text-[9px] text-muted-foreground">Tickets</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- All Tickets Table --}}
    <x-card>
        <div class="p-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-ticket class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">All Tickets</h5>
                    <p class="text-[10px] text-muted-foreground">{{ $tickets->total() }} total tickets</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Ticket #</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Subject</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Customer</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Technician</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Due Date</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Status</th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($tickets as $ticket)
                    <tr class="hover:bg-muted/30">
                        <td class="px-3 py-2">
                            <a href="{{ route('tickets.show', $ticket->id) }}" class="text-primary hover:underline font-medium">
                                #{{ $ticket->ticket_id }}
                            </a>
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ route('tickets.show', $ticket->id) }}" class="text-foreground hover:text-primary font-medium">
                                {{ \Str::limit($ticket->subject, 30) }}
                            </a>
                        </td>
                        <td class="px-3 py-2">
                            @if($ticket->lead)
                                <div class="flex items-center gap-1.5">
                                    <div class="w-5 h-5 rounded-full bg-amber-500/10 flex items-center justify-center">
                                        <x-lucide-user class="h-2.5 w-2.5 text-amber-500" />
                                    </div>
                                    <span class="text-foreground">{{ $ticket->lead->name }}</span>
                                </div>
                            @elseif($ticket->customer)
                                <div class="flex items-center gap-1.5">
                                    <div class="w-5 h-5 rounded-full bg-emerald-500/10 flex items-center justify-center">
                                        <x-lucide-user class="h-2.5 w-2.5 text-emerald-500" />
                                    </div>
                                    <span class="text-foreground">{{ $ticket->customer->account }}</span>
                                </div>
                            @else
                                <span class="text-muted-foreground">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if($ticket->technician)
                                <div class="flex items-center gap-1.5">
                                    <div class="w-5 h-5 rounded-full bg-blue-500/10 flex items-center justify-center">
                                        <x-lucide-wrench class="h-2.5 w-2.5 text-blue-500" />
                                    </div>
                                    <span class="text-foreground">{{ $ticket->technician->name }}</span>
                                </div>
                            @else
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-medium">
                                    Not Assigned
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if($ticket->installation_date)
                                <div class="flex items-center gap-1">
                                    <x-lucide-calendar class="h-3 w-3 text-muted-foreground" />
                                    <span>{{ \Carbon\Carbon::parse($ticket->installation_date)->format('M d, Y') }}</span>
                                </div>
                                <div class="flex items-center gap-1 text-muted-foreground">
                                    <x-lucide-clock class="h-2.5 w-2.5" />
                                    <span class="text-[9px]">{{ \Carbon\Carbon::parse($ticket->installation_time)->format('h:i A') }}</span>
                                </div>
                            @else
                                <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-medium">
                                    Not Scheduled
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @switch($ticket->status)
                                @case('pending')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-1"></span>Pending
                                    </span>
                                    @break
                                @case('assigned')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-blue-500 rounded-full mr-1"></span>Assigned
                                    </span>
                                    @break
                                @case('in_progress')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 border border-indigo-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-1 animate-pulse"></span>In Progress
                                    </span>
                                    @break
                                @case('completed')
                                @case('closed')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1"></span>Closed
                                    </span>
                                    @break
                                @case('converted')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 border border-purple-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-purple-500 rounded-full mr-1"></span>Converted
                                    </span>
                                    @break
                                @case('cancelled')
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-red-100 text-red-700 border border-red-300 font-medium">
                                        <span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></span>Cancelled
                                    </span>
                                    @break
                                @default
                                    <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-300 font-medium">
                                        {{ ucfirst($ticket->status) }}
                                    </span>
                            @endswitch
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1">
                                @can('show ticket')
                                <a href="{{ route('tickets.show', $ticket->id) }}" class="p-1.5 rounded-md hover:bg-primary/10 text-muted-foreground hover:text-primary transition-colors" title="View">
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                </a>
                                @endcan
                                
                                @can('delete ticket')
                                <form action="{{ route('tickets.destroy', $ticket->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" onclick="return confirm('Are you sure you want to delete this ticket?')" class="p-1.5 rounded-md hover:bg-red-100 dark:hover:bg-red-900/30 text-muted-foreground hover:text-red-500 transition-colors" title="Delete">
                                        <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-ticket class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <p class="text-sm font-medium text-foreground">No tickets found</p>
                                <p class="text-[11px] text-muted-foreground mt-1">Create your first ticket to get started</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($tickets->hasPages())
        <div class="p-3 border-t border-border">
            {{ $tickets->links() }}
        </div>
        @endif
    </x-card>
</div>
@endsection