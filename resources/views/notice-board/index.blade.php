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
            <li class="text-foreground font-medium">Notice Board</li>
        </ol>
    </nav>

    {{-- Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-clipboard-list class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Notice Board</h1>
                    <p class="text-[11px] text-muted-foreground">Manage announcements, changelogs, and system notices</p>
                </div>
            </div>
            <a href="{{ route('notice-board.create') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-[11px] font-medium rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors">
                <x-lucide-plus class="h-3.5 w-3.5" />
                New Notice
            </a>
        </div>
    </x-card>

    {{-- Filters --}}
    <x-card class="p-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <div class="flex-1 min-w-[200px]">
                <x-input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Search notices..." 
                    class="h-8 text-[11px]"
                />
            </div>
            <select name="type" class="h-8 px-3 text-[11px] rounded-md border border-input bg-background">
                <option value="">All Types</option>
                @foreach($types as $key => $type)
                    <option value="{{ $key }}" {{ request('type') == $key ? 'selected' : '' }}>{{ $type['label'] }}</option>
                @endforeach
            </select>
            <select name="status" class="h-8 px-3 text-[11px] rounded-md border border-input bg-background">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="archived" {{ request('status') == 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
            <x-button type="submit" variant="outline" size="sm" class="h-8 text-[11px]">
                <x-lucide-filter class="h-3 w-3 mr-1" />Filter
            </x-button>
            @if(request()->hasAny(['search', 'type', 'status']))
                <a href="{{ route('notice-board.index') }}" class="h-8 px-3 flex items-center text-[11px] text-muted-foreground hover:text-foreground">
                    <x-lucide-x class="h-3 w-3 mr-1" />Clear
                </a>
            @endif
        </form>
    </x-card>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
        @foreach($types as $key => $type)
            @php $count = \App\Models\NoticeBoard::where('type', $key)->where('status', 'active')->count(); @endphp
            <x-card class="p-2.5">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-md {{ $type['bg'] }}">
                        <i class="{{ $type['icon'] }} {{ $type['text'] }} text-sm"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-foreground">{{ $count }}</p>
                        <p class="text-[9px] text-muted-foreground">{{ $type['label'] }}</p>
                    </div>
                </div>
            </x-card>
        @endforeach
    </div>

    {{-- Notices List --}}
    <x-card class="overflow-hidden">
        @if($notices->count() > 0)
            <div class="divide-y divide-border">
                @foreach($notices as $notice)
                    @php $typeConfig = $notice->type_config; @endphp
                    <div class="p-3 hover:bg-muted/30 transition-colors">
                        <div class="flex items-start gap-3">
                            {{-- Icon --}}
                            <div class="w-9 h-9 rounded-lg {{ $typeConfig['bg'] }} flex items-center justify-center flex-shrink-0">
                                <i class="{{ $typeConfig['icon'] }} {{ $typeConfig['text'] }} text-base"></i>
                            </div>
                            
                            {{-- Content --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-[11px] font-semibold text-foreground">{{ $notice->title }}</h3>
                                    @if($notice->is_pinned)
                                        <span class="inline-flex items-center text-[8px] px-1 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-300 font-medium">
                                            <x-lucide-pin class="h-2 w-2 mr-0.5" />Pinned
                                        </span>
                                    @endif
                                    @if($notice->version)
                                        <span class="text-[8px] px-1 py-0.5 rounded bg-purple-100 text-purple-700 border border-purple-300 font-medium">v{{ $notice->version }}</span>
                                    @endif
                                    <span class="text-[8px] px-1 py-0.5 rounded {{ $typeConfig['bg'] }} {{ $typeConfig['text'] }} font-medium">{{ $typeConfig['label'] }}</span>
                                    @if($notice->status == 'draft')
                                        <span class="text-[8px] px-1 py-0.5 rounded bg-muted text-muted-foreground font-medium">Draft</span>
                                    @elseif($notice->status == 'archived')
                                        <span class="text-[8px] px-1 py-0.5 rounded bg-muted text-muted-foreground font-medium">Archived</span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-muted-foreground mt-1 line-clamp-2">{{ Str::limit(strip_tags($notice->content), 150) }}</p>
                                <div class="flex items-center gap-2 mt-1.5 text-[9px] text-muted-foreground">
                                    <span class="inline-flex items-center">
                                        <x-lucide-calendar class="h-2.5 w-2.5 mr-1" />{{ $notice->created_at->format('M d, Y') }}
                                    </span>
                                    @if($notice->start_date || $notice->end_date)
                                        <span class="text-muted-foreground/30">•</span>
                                        <span class="inline-flex items-center">
                                            <x-lucide-clock class="h-2.5 w-2.5 mr-1" />{{ $notice->start_date?->format('M d') }} - {{ $notice->end_date?->format('M d, Y') }}
                                        </span>
                                    @endif
                                    @if($notice->superadmin_only)
                                        <span class="text-muted-foreground/30">•</span>
                                        <span class="inline-flex items-center text-amber-600">
                                            <x-lucide-lock class="h-2.5 w-2.5 mr-1" />Admin Only
                                        </span>
                                    @endif
                                </div>
                            </div>
                            
                            {{-- Actions --}}
                            <div class="flex items-center gap-1">
                                <a href="{{ route('notice-board.edit', $notice) }}" class="p-1.5 rounded-md text-muted-foreground hover:text-primary hover:bg-primary/10 transition-colors">
                                    <x-lucide-pencil class="h-3.5 w-3.5" />
                                </a>
                                <form action="{{ route('notice-board.destroy', $notice) }}" method="POST" onsubmit="return confirm('Delete this notice?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-md text-muted-foreground hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors">
                                        <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            {{-- Pagination --}}
            <div class="p-3 border-t border-border">
                {{ $notices->links() }}
            </div>
        @else
            {{-- Empty State --}}
            <div class="p-12 text-center">
                <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-muted flex items-center justify-center">
                    <x-lucide-clipboard-list class="h-6 w-6 text-muted-foreground" />
                </div>
                <h3 class="text-sm font-medium text-foreground mb-1">No notices found</h3>
                <p class="text-[11px] text-muted-foreground mb-4">Create your first notice to get started</p>
                <a href="{{ route('notice-board.create') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-[11px] font-medium rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors">
                    <x-lucide-plus class="h-3.5 w-3.5" />
                    Create Notice
                </a>
            </div>
        @endif
    </x-card>
</div>
@endsection